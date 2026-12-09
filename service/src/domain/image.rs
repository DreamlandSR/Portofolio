//! Optimasi gambar: format dideteksi dari isi, resolusi dicek dari header sebelum
//! decode penuh, orientasi EXIF diterapkan, ukuran diperkecil tanpa upscale, lalu
//! di-encode ulang ke WebP lossy. Re-encode dari piksel membuang semua metadata
//! (EXIF, GPS, XMP, ICC).

use std::io::Cursor;

use ::image::{DynamicImage, ImageDecoder, ImageFormat, ImageReader, imageops::FilterType};

/// Parameter satu kali optimasi.
#[derive(Debug, Clone, Copy)]
pub struct Opsi {
    pub max_width: u32,
    pub thumb_width: u32,
    pub quality: f32,
    pub max_pixels: u64,
}

/// Satu varian WebP hasil encode.
#[derive(Debug)]
pub struct Varian {
    pub width: u32,
    pub height: u32,
    pub data: Vec<u8>,
}

#[derive(Debug)]
pub struct Hasil {
    pub full: Varian,
    pub thumb: Varian,
}

#[derive(Debug, thiserror::Error, PartialEq, Eq)]
pub enum ImageError {
    #[error("format gambar tidak didukung")]
    FormatTidakDidukung,
    #[error("gambar rusak: {0}")]
    Rusak(String),
    #[error("resolusi {0} piksel melebihi batas")]
    ResolusiTerlaluBesar(u64),
    #[error("gagal encode WebP: {0}")]
    Encode(String),
}

/// Format masukan yang diterima.
const FORMAT_DITERIMA: [ImageFormat; 3] = [ImageFormat::Jpeg, ImageFormat::Png, ImageFormat::WebP];

pub fn optimasi(bytes: &[u8], opsi: Opsi) -> Result<Hasil, ImageError> {
    let reader = ImageReader::new(Cursor::new(bytes))
        .with_guessed_format()
        .map_err(rusak)?;

    let format = reader
        .format()
        .filter(|format| FORMAT_DITERIMA.contains(format))
        .ok_or(ImageError::FormatTidakDidukung)?;

    // Decoder JPEG toleran: file terpotong tetap "berhasil" dengan sisa gambar abu-abu.
    if format == ImageFormat::Jpeg && !jpeg_lengkap(bytes) {
        return Err(ImageError::Rusak(
            "JPEG terpotong (tanpa marker EOI)".to_owned(),
        ));
    }

    let mut decoder = reader.into_decoder().map_err(rusak)?;

    // Hanya membaca header: gambar raksasa ditolak sebelum memori piksel dialokasikan.
    let (lebar, tinggi) = decoder.dimensions();
    let piksel = u64::from(lebar) * u64::from(tinggi);
    if piksel == 0 {
        return Err(ImageError::Rusak("dimensi nol".to_owned()));
    }
    if piksel > opsi.max_pixels {
        return Err(ImageError::ResolusiTerlaluBesar(piksel));
    }

    let orientasi = decoder.orientation().map_err(rusak)?;
    let mut gambar = DynamicImage::from_decoder(decoder).map_err(rusak)?;
    gambar.apply_orientation(orientasi);

    let full = perkecil(&gambar, opsi.max_width).unwrap_or(gambar);
    let thumb = match perkecil(&full, opsi.thumb_width) {
        Some(kecil) => encode(&kecil, opsi.quality)?,
        None => encode(&full, opsi.quality)?,
    };

    Ok(Hasil {
        full: encode(&full, opsi.quality)?,
        thumb,
    })
}

/// Ukuran baru dengan rasio aspek tetap, atau `None` bila gambar sudah cukup kecil
/// (tidak pernah memperbesar).
pub fn ukuran_target(lebar: u32, tinggi: u32, lebar_maks: u32) -> Option<(u32, u32)> {
    if lebar <= lebar_maks || lebar == 0 {
        return None;
    }

    let tinggi_baru =
        (u64::from(tinggi) * u64::from(lebar_maks) + u64::from(lebar) / 2) / u64::from(lebar);

    Some((
        lebar_maks,
        u32::try_from(tinggi_baru).unwrap_or(u32::MAX).max(1),
    ))
}

/// JPEG utuh memiliki marker EOI (`FF D9`) setelah marker SOS (`FF DA`) terakhir.
/// Byte `FF` di data scan selalu di-*stuff* (`FF 00`), sehingga kedua marker tidak
/// muncul di tengah data; EOI milik thumbnail EXIF berada sebelum scan gambar utama.
pub fn jpeg_lengkap(bytes: &[u8]) -> bool {
    bytes
        .windows(2)
        .rposition(|w| w == [0xFF, 0xDA])
        .is_some_and(|sos| bytes[sos..].windows(2).any(|w| w == [0xFF, 0xD9]))
}

fn perkecil(gambar: &DynamicImage, lebar_maks: u32) -> Option<DynamicImage> {
    ukuran_target(gambar.width(), gambar.height(), lebar_maks)
        .map(|(lebar, tinggi)| gambar.resize_exact(lebar, tinggi, FilterType::CatmullRom))
}

fn encode(gambar: &DynamicImage, quality: f32) -> Result<Varian, ImageError> {
    let (lebar, tinggi) = (gambar.width(), gambar.height());

    let hasil = if gambar.color().has_alpha() {
        let rgba = gambar.to_rgba8();
        webp::Encoder::from_rgba(rgba.as_raw(), lebar, tinggi).encode_simple(false, quality)
    } else {
        let rgb = gambar.to_rgb8();
        webp::Encoder::from_rgb(rgb.as_raw(), lebar, tinggi).encode_simple(false, quality)
    }
    .map_err(|e| ImageError::Encode(format!("{e:?}")))?;

    Ok(Varian {
        width: lebar,
        height: tinggi,
        data: hasil.to_vec(),
    })
}

fn rusak(e: impl std::fmt::Display) -> ImageError {
    ImageError::Rusak(e.to_string())
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn tidak_memperbesar_gambar_kecil() {
        assert_eq!(ukuran_target(300, 200, 480), None);
        assert_eq!(ukuran_target(480, 200, 480), None);
    }

    #[test]
    fn mempertahankan_rasio_aspek_dengan_pembulatan() {
        assert_eq!(ukuran_target(1000, 500, 400), Some((400, 200)));
        assert_eq!(ukuran_target(3000, 2000, 1600), Some((1600, 1067)));
        assert_eq!(ukuran_target(1920, 1080, 480), Some((480, 270)));
    }

    #[test]
    fn mengenali_jpeg_terpotong() {
        assert!(jpeg_lengkap(&[
            0xFF, 0xD8, 0xFF, 0xDA, 0x12, 0x34, 0xFF, 0xD9
        ]));
        assert!(!jpeg_lengkap(&[0xFF, 0xD8, 0xFF, 0xDA, 0x12, 0x34]));
        assert!(!jpeg_lengkap(&[0xFF, 0xD8, 0xFF, 0xD9]), "tanpa SOS");
        // EOI milik thumbnail sebelum scan utama tidak dihitung.
        assert!(!jpeg_lengkap(&[
            0xFF, 0xD8, 0xFF, 0xD9, 0xFF, 0xDA, 0x12, 0x34
        ]));
    }

    #[test]
    fn tinggi_minimal_satu_piksel() {
        assert_eq!(ukuran_target(10_000, 1, 320), Some((320, 1)));
    }
}
