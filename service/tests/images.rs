//! `POST /v1/images/optimize`. Fixture dibuat di kode agar tidak ada file biner di repo.
mod common;

use std::{io::Cursor, time::Duration};

use axum::{
    body::Body,
    http::{Request, StatusCode, header},
    response::Response,
};
use base64::{Engine, engine::general_purpose::STANDARD};
use image::{DynamicImage, ImageFormat, Rgb, RgbImage, Rgba, RgbaImage, codecs::jpeg::JpegEncoder};
use serde_json::Value;
use service::config::ImageConfig;

const BATAS: &str = "batas-uji-7MA4YWxkTrZu0gW";
const PENANDA_RAHASIA: &[u8] = b"LOKASI-RAHASIA";

// ---------- pembuat fixture ----------

fn gradien(lebar: u32, tinggi: u32) -> RgbImage {
    RgbImage::from_fn(lebar, tinggi, |x, y| {
        Rgb([(x * 255 / lebar) as u8, (y * 255 / tinggi) as u8, 128])
    })
}

fn png(gambar: DynamicImage) -> Vec<u8> {
    let mut isi = Vec::new();
    gambar
        .write_to(&mut Cursor::new(&mut isi), ImageFormat::Png)
        .unwrap();
    isi
}

fn jpeg(gambar: &RgbImage) -> Vec<u8> {
    let mut isi = Vec::new();
    JpegEncoder::new_with_quality(&mut isi, 90)
        .encode_image(gambar)
        .unwrap();
    isi
}

fn webp_masukan(gambar: &RgbImage) -> Vec<u8> {
    webp::Encoder::from_rgb(gambar.as_raw(), gambar.width(), gambar.height())
        .encode_simple(false, 90.0)
        .unwrap()
        .to_vec()
}

/// Segmen EXIF (TIFF little-endian): Orientation=6 (putar 90° searah jarum jam),
/// ImageDescription berisi penanda, dan GPS IFD (lintang).
fn exif_tiff() -> Vec<u8> {
    let entri = |t: &mut Vec<u8>, tag: u16, tipe: u16, jumlah: u32, nilai: [u8; 4]| {
        t.extend(tag.to_le_bytes());
        t.extend(tipe.to_le_bytes());
        t.extend(jumlah.to_le_bytes());
        t.extend(nilai);
    };

    let mut deskripsi = PENANDA_RAHASIA.to_vec();
    deskripsi.push(0);
    let offset_deskripsi: u32 = 8 + 2 + 3 * 12 + 4;
    let offset_gps = offset_deskripsi + deskripsi.len() as u32 + 1;
    let offset_lintang = offset_gps + 2 + 2 * 12 + 4;

    let mut t = b"II\x2a\x00".to_vec();
    t.extend(8_u32.to_le_bytes());
    // IFD0 (tag urut naik)
    t.extend(3_u16.to_le_bytes());
    entri(
        &mut t,
        0x010E,
        2,
        deskripsi.len() as u32,
        offset_deskripsi.to_le_bytes(),
    );
    entri(&mut t, 0x0112, 3, 1, [6, 0, 0, 0]);
    entri(&mut t, 0x8825, 4, 1, offset_gps.to_le_bytes());
    t.extend(0_u32.to_le_bytes());
    t.extend(&deskripsi);
    t.push(0); // padding ke offset genap
    // GPS IFD
    t.extend(2_u16.to_le_bytes());
    entri(&mut t, 0x0001, 2, 2, *b"S\0\0\0");
    entri(&mut t, 0x0002, 5, 3, offset_lintang.to_le_bytes());
    t.extend(0_u32.to_le_bytes());
    for (pembilang, penyebut) in [(6_u32, 1_u32), (10, 1), (30, 1)] {
        t.extend(pembilang.to_le_bytes());
        t.extend(penyebut.to_le_bytes());
    }
    t
}

/// JPEG 40×20 dengan APP1 EXIF disisipkan tepat setelah SOI.
fn jpeg_dengan_exif() -> Vec<u8> {
    let polos = jpeg(&gradien(40, 20));
    let tiff = exif_tiff();

    let mut app1 = vec![0xFF, 0xE1];
    app1.extend(((2 + 6 + tiff.len()) as u16).to_be_bytes());
    app1.extend(b"Exif\0\0");
    app1.extend(tiff);

    let mut isi = polos[..2].to_vec();
    isi.extend(app1);
    isi.extend(&polos[2..]);
    isi
}

fn crc32(data: &[u8]) -> u32 {
    let mut crc = 0xFFFF_FFFF_u32;
    for &b in data {
        crc ^= u32::from(b);
        for _ in 0..8 {
            crc = if crc & 1 == 1 {
                (crc >> 1) ^ 0xEDB8_8320
            } else {
                crc >> 1
            };
        }
    }
    !crc
}

fn chunk_png(jenis: &[u8; 4], data: &[u8]) -> Vec<u8> {
    let mut c = (data.len() as u32).to_be_bytes().to_vec();
    let mut isi_crc = jenis.to_vec();
    isi_crc.extend(data);
    c.extend(&isi_crc);
    c.extend(crc32(&isi_crc).to_be_bytes());
    c
}

/// PNG yang header-nya mengklaim `lebar × tinggi` tetapi data pikselnya hampir kosong:
/// hanya bisa "lolos" sampai pemeriksaan header, decode penuh pasti gagal.
fn png_header_saja(lebar: u32, tinggi: u32) -> Vec<u8> {
    let mut ihdr = lebar.to_be_bytes().to_vec();
    ihdr.extend(tinggi.to_be_bytes());
    ihdr.extend([8, 2, 0, 0, 0]);

    let mut isi = b"\x89PNG\r\n\x1a\n".to_vec();
    isi.extend(chunk_png(b"IHDR", &ihdr));
    isi.extend(chunk_png(b"IDAT", &[0x78, 0x9c, 0x03, 0x00]));
    isi.extend(chunk_png(b"IEND", &[]));
    isi
}

/// Noise RGB: PNG-nya besar (jauh di atas batas body default 64 KB).
fn png_noise(sisi: u32) -> Vec<u8> {
    let mut acak = 0x1234_5678_u32;
    let gambar = RgbImage::from_fn(sisi, sisi, |_, _| {
        acak = acak.wrapping_mul(1_664_525).wrapping_add(1_013_904_223);
        let [a, b, c, _] = acak.to_le_bytes();
        Rgb([a, b, c])
    });
    png(DynamicImage::ImageRgb8(gambar))
}

// ---------- pembantu request ----------

fn multipart(bagian: &[(&str, Option<&str>, &[u8])]) -> Vec<u8> {
    let mut body = Vec::new();
    for (nama, nama_file, isi) in bagian {
        body.extend(format!("--{BATAS}\r\n").as_bytes());
        match nama_file {
            Some(f) => body.extend(
                format!(
                    "Content-Disposition: form-data; name=\"{nama}\"; filename=\"{f}\"\r\nContent-Type: application/octet-stream\r\n\r\n"
                )
                .as_bytes(),
            ),
            None => body.extend(
                format!("Content-Disposition: form-data; name=\"{nama}\"\r\n\r\n").as_bytes(),
            ),
        }
        body.extend(*isi);
        body.extend(b"\r\n");
    }
    body.extend(format!("--{BATAS}--\r\n").as_bytes());
    body
}

fn request(body: Vec<u8>) -> Request<Body> {
    Request::builder()
        .method("POST")
        .uri("/v1/images/optimize")
        .header(header::AUTHORIZATION, format!("Bearer {}", common::TOKEN))
        .header(
            header::CONTENT_TYPE,
            format!("multipart/form-data; boundary={BATAS}"),
        )
        .body(Body::from(body))
        .unwrap()
}

async fn kirim_file(isi: &[u8], tambahan: &[(&str, Option<&str>, &[u8])]) -> Response {
    kirim_dengan(common::state_tanpa_db(), isi, tambahan).await
}

async fn kirim_dengan(
    state: service::AppState,
    isi: &[u8],
    tambahan: &[(&str, Option<&str>, &[u8])],
) -> Response {
    let mut bagian = vec![("file", Some("apa-saja.bin"), isi)];
    bagian.extend_from_slice(tambahan);
    common::kirim(service::app(state), request(multipart(&bagian))).await
}

/// Mengurai varian dari JSON, memastikan field sesuai kontrak, lalu decode WebP-nya.
fn varian(json: &Value, nama: &str) -> (Vec<u8>, DynamicImage) {
    let v = &json[nama];
    assert_eq!(v["format"], "webp");
    let data = STANDARD.decode(v["data_base64"].as_str().unwrap()).unwrap();
    assert_eq!(v["size_bytes"].as_u64().unwrap() as usize, data.len());
    assert_eq!(&data[..4], b"RIFF");
    assert_eq!(&data[8..12], b"WEBP");

    let gambar = image::load_from_memory_with_format(&data, ImageFormat::WebP).unwrap();
    assert_eq!(v["width"].as_u64().unwrap() as u32, gambar.width());
    assert_eq!(v["height"].as_u64().unwrap() as u32, gambar.height());
    (data, gambar)
}

async fn json_ok(res: Response) -> Value {
    assert_eq!(res.status(), StatusCode::OK);
    common::body_json(res).await
}

async fn harus_galat(res: Response, status: StatusCode, kode: &str) -> Value {
    assert_eq!(res.status(), status);
    let json = common::body_json(res).await;
    assert_eq!(json["error"]["code"], kode, "{json}");
    json
}

fn mengandung(tumpukan: &[u8], jarum: &[u8]) -> bool {
    tumpukan.windows(jarum.len()).any(|w| w == jarum)
}

// ---------- test ----------

#[tokio::test]
async fn jpeg_exif_diputar_dan_semua_metadata_dibuang() {
    let masukan = jpeg_dengan_exif();
    assert!(
        mengandung(&masukan, PENANDA_RAHASIA),
        "fixture memuat penanda"
    );
    assert!(mengandung(&masukan, b"Exif\0\0"));

    let json = json_ok(kirim_file(&masukan, &[]).await).await;

    for nama in ["full", "thumb"] {
        let (data, gambar) = varian(&json, nama);
        // Orientasi 6: 40×20 menjadi 20×40.
        assert_eq!((gambar.width(), gambar.height()), (20, 40), "{nama}");
        assert!(!mengandung(&data, PENANDA_RAHASIA), "{nama} bebas penanda");
        assert!(!mengandung(&data, b"Exif"), "{nama} tanpa EXIF");
        assert!(!mengandung(&data, b"EXIF"), "{nama} tanpa chunk EXIF");
        assert!(!mengandung(&data, b"XMP "), "{nama} tanpa XMP");
    }
}

#[tokio::test]
async fn png_transparan_mempertahankan_alpha() {
    let gambar = RgbaImage::from_fn(64, 32, |x, _| {
        if x < 32 {
            Rgba([255, 0, 0, 0])
        } else {
            Rgba([0, 0, 255, 255])
        }
    });

    let json = json_ok(kirim_file(&png(DynamicImage::ImageRgba8(gambar)), &[]).await).await;
    let (_, hasil) = varian(&json, "full");

    assert!(hasil.color().has_alpha());
    let rgba = hasil.to_rgba8();
    assert!(rgba.get_pixel(4, 16)[3] < 10, "sisi kiri tetap transparan");
    assert!(rgba.get_pixel(60, 16)[3] > 245, "sisi kanan tetap buram");
}

#[tokio::test]
async fn webp_diperkecil_sesuai_parameter_dengan_rasio_tetap() {
    let masukan = webp_masukan(&gradien(1000, 500));

    let json = json_ok(
        kirim_file(
            &masukan,
            &[("max_width", None, b"400"), ("thumb_width", None, b"200")],
        )
        .await,
    )
    .await;

    let (_, full) = varian(&json, "full");
    let (_, thumb) = varian(&json, "thumb");
    assert_eq!((full.width(), full.height()), (400, 200));
    assert_eq!((thumb.width(), thumb.height()), (200, 100));
}

#[tokio::test]
async fn memakai_lebar_default_dan_menerima_file_di_atas_batas_body_umum() {
    let masukan = png_noise(700);
    assert!(
        masukan.len() > 64 * 1024,
        "lebih besar dari batas body default"
    );

    let json = json_ok(kirim_file(&masukan, &[]).await).await;

    let (_, full) = varian(&json, "full");
    let (_, thumb) = varian(&json, "thumb");
    assert_eq!(
        (full.width(), full.height()),
        (700, 700),
        "tidak diperbesar ke 1600"
    );
    assert_eq!((thumb.width(), thumb.height()), (480, 480));
}

#[tokio::test]
async fn gambar_kecil_tidak_diperbesar() {
    let json = json_ok(kirim_file(&jpeg(&gradien(300, 200)), &[]).await).await;

    let (_, full) = varian(&json, "full");
    let (_, thumb) = varian(&json, "thumb");
    assert_eq!((full.width(), full.height()), (300, 200));
    assert_eq!((thumb.width(), thumb.height()), (300, 200));
}

#[tokio::test]
async fn file_teks_ditolak_415() {
    let json = harus_galat(
        kirim_file(b"ini hanya teks, bukan gambar", &[]).await,
        StatusCode::UNSUPPORTED_MEDIA_TYPE,
        "unsupported_media_type",
    )
    .await;
    assert_eq!(
        json["error"]["message"],
        "Format gambar tidak didukung atau file rusak."
    );
}

#[tokio::test]
async fn format_gambar_lain_ditolak_415() {
    // GIF 1×1 dan BMP: dikenali sebagai gambar, tetapi bukan format yang diterima.
    let gif = b"GIF89a\x01\x00\x01\x00\x80\x00\x00\x00\x00\x00\xff\xff\xff!\xf9\x04\x01\x00\x00\x00\x00,\x00\x00\x00\x00\x01\x00\x01\x00\x00\x02\x02D\x01\x00;".to_vec();
    let mut bmp = b"BM".to_vec();
    bmp.extend([0_u8; 60]);

    for isi in [gif, bmp] {
        harus_galat(
            kirim_file(&isi, &[]).await,
            StatusCode::UNSUPPORTED_MEDIA_TYPE,
            "unsupported_media_type",
        )
        .await;
    }
}

#[tokio::test]
async fn file_rusak_ditolak_415() {
    let jpeg_terpotong = jpeg(&gradien(200, 200));
    let png_terpotong = png(DynamicImage::ImageRgb8(gradien(200, 200)));

    for (nama, rusak) in [
        (
            "jpeg terpotong",
            jpeg_terpotong[..jpeg_terpotong.len() / 3].to_vec(),
        ),
        ("png terpotong", png_terpotong[..60].to_vec()),
        ("png tanpa data piksel", png_header_saja(50, 50)),
        ("webp terpotong", {
            let webp = webp_masukan(&gradien(200, 200));
            webp[..webp.len() / 2].to_vec()
        }),
    ] {
        let res = kirim_file(&rusak, &[]).await;
        assert_eq!(res.status(), StatusCode::UNSUPPORTED_MEDIA_TYPE, "{nama}");
    }
}

#[tokio::test]
async fn file_melebihi_batas_byte_ditolak_413() {
    let state = common::state_gambar(ImageConfig {
        max_bytes: 2_000,
        ..ImageConfig::default()
    });

    harus_galat(
        kirim_dengan(state, &vec![0_u8; 3_000], &[]).await,
        StatusCode::PAYLOAD_TOO_LARGE,
        "payload_too_large",
    )
    .await;
}

#[tokio::test]
async fn body_melebihi_batas_endpoint_ditolak_413() {
    let state = common::state_gambar(ImageConfig {
        max_bytes: 1_000,
        ..ImageConfig::default()
    });

    // Melebihi max_bytes + ruang multipart (1 MB) sekaligus.
    harus_galat(
        kirim_dengan(state, &vec![0_u8; 1_200_000], &[]).await,
        StatusCode::PAYLOAD_TOO_LARGE,
        "payload_too_large",
    )
    .await;
}

#[tokio::test]
async fn resolusi_berlebih_ditolak_413_dari_header_tanpa_decode_penuh() {
    let state = common::state_gambar(ImageConfig {
        max_pixels: 1_000_000,
        ..ImageConfig::default()
    });

    // 2000×2000 = 4 MP > 1 MP. Data piksel kosong: bila decode penuh dicoba, hasilnya 415.
    harus_galat(
        kirim_dengan(state, &png_header_saja(2_000, 2_000), &[]).await,
        StatusCode::PAYLOAD_TOO_LARGE,
        "payload_too_large",
    )
    .await;
}

#[tokio::test]
async fn parameter_tidak_valid_ditolak_422() {
    let gambar = jpeg(&gradien(50, 50));

    for (tambahan, field) in [
        (vec![("max_width", None, &b"100"[..])], "max_width"),
        (vec![("max_width", None, &b"3000"[..])], "max_width"),
        (vec![("max_width", None, &b"lebar"[..])], "max_width"),
        (vec![("thumb_width", None, &b"100"[..])], "thumb_width"),
        (vec![("thumb_width", None, &b"900"[..])], "thumb_width"),
    ] {
        let json = harus_galat(
            kirim_file(&gambar, &tambahan).await,
            StatusCode::UNPROCESSABLE_ENTITY,
            "validation_failed",
        )
        .await;
        assert!(json["error"]["fields"][field].is_array(), "{json}");
    }
}

#[tokio::test]
async fn tanpa_file_ditolak_422() {
    let body = multipart(&[("max_width", None, b"800")]);

    let json = harus_galat(
        common::kirim(common::app(), request(body)).await,
        StatusCode::UNPROCESSABLE_ENTITY,
        "validation_failed",
    )
    .await;
    assert_eq!(json["error"]["fields"]["file"][0], "Wajib diisi.");
}

#[tokio::test]
async fn body_bukan_multipart_ditolak_415() {
    let req = Request::builder()
        .method("POST")
        .uri("/v1/images/optimize")
        .header(header::AUTHORIZATION, format!("Bearer {}", common::TOKEN))
        .header(header::CONTENT_TYPE, "application/json")
        .body(Body::from("{}"))
        .unwrap();

    harus_galat(
        common::kirim(common::app(), req).await,
        StatusCode::UNSUPPORTED_MEDIA_TYPE,
        "unsupported_media_type",
    )
    .await;
}

#[tokio::test]
async fn tanpa_token_ditolak_401() {
    let mut req = request(multipart(&[(
        "file",
        Some("a.jpg"),
        &jpeg(&gradien(10, 10)),
    )]));
    req.headers_mut().remove(header::AUTHORIZATION);

    harus_galat(
        common::kirim(common::app(), req).await,
        StatusCode::UNAUTHORIZED,
        "unauthorized",
    )
    .await;
}

#[tokio::test]
async fn antrean_penuh_dijawab_503_dengan_retry_after() {
    let state = common::state_gambar(ImageConfig {
        concurrency: 1,
        queue_wait: Duration::from_millis(50),
        ..ImageConfig::default()
    });
    let _sedang_dipakai = state.image_semaphore.clone().try_acquire_owned().unwrap();

    let res = kirim_dengan(state.clone(), &jpeg(&gradien(50, 50)), &[]).await;

    assert_eq!(
        res.headers().get(header::RETRY_AFTER).unwrap(),
        &service::error::RETRY_AFTER_DETIK.to_string()
    );
    harus_galat(res, StatusCode::SERVICE_UNAVAILABLE, "busy").await;
}

#[tokio::test]
async fn izin_semaphore_dikembalikan_setelah_selesai() {
    let state = common::state_gambar(ImageConfig {
        concurrency: 1,
        queue_wait: Duration::from_millis(50),
        ..ImageConfig::default()
    });

    for _ in 0..3 {
        let res = kirim_dengan(state.clone(), &jpeg(&gradien(50, 50)), &[]).await;
        assert_eq!(res.status(), StatusCode::OK);
    }
    assert_eq!(state.image_semaphore.available_permits(), 1);
}
