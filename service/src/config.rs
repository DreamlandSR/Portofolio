//! Konfigurasi service dari environment.

use std::{net::SocketAddr, ops::RangeInclusive, str::FromStr, time::Duration};

use secrecy::SecretString;

/// Panjang minimum `SERVICE_TOKEN` (lihat docs/ARSITEKTUR.md §8).
pub const PANJANG_TOKEN_MINIMUM: usize = 32;

const ADDR_DEFAULT: &str = "127.0.0.1:8090";

#[derive(Debug, thiserror::Error, PartialEq, Eq)]
pub enum ConfigError {
    #[error("variabel environment {0} wajib diisi")]
    Wajib(&'static str),
    #[error("variabel environment {0} tidak valid")]
    TidakValid(&'static str),
    #[error("SERVICE_TOKEN minimal {PANJANG_TOKEN_MINIMUM} karakter")]
    TokenTerlaluPendek,
}

/// Batas & pengaturan optimasi gambar (`IMAGE_*`, docs/ARSITEKTUR.md §9).
#[derive(Debug, Clone, Copy, PartialEq)]
pub struct ImageConfig {
    /// Ukuran file maksimum (byte).
    pub max_bytes: usize,
    /// Resolusi maksimum (lebar × tinggi), diperiksa dari header sebelum decode penuh.
    pub max_pixels: u64,
    /// Jumlah proses gambar paralel (semaphore).
    pub concurrency: usize,
    /// Kualitas WebP lossy (1–100).
    pub webp_quality: f32,
    /// Lama menunggu giliran sebelum menjawab `503 busy`.
    pub queue_wait: Duration,
}

impl Default for ImageConfig {
    fn default() -> Self {
        Self {
            max_bytes: 6 * 1024 * 1024,
            max_pixels: 40_000_000,
            concurrency: 2,
            webp_quality: 82.0,
            queue_wait: Duration::from_secs(5),
        }
    }
}

/// Pengaturan pencatatan event kunjungan.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct EventsConfig {
    /// Event lebih tua dari ini dihapus tugas retensi harian.
    pub retention_days: u32,
    /// Host situs sendiri; referrer dari host ini (dan subdomainnya) tidak disimpan.
    pub site_hosts: Vec<String>,
}

impl EventsConfig {
    pub const RETENSI_DEFAULT: u32 = 400;
}

impl Default for EventsConfig {
    fn default() -> Self {
        Self {
            retention_days: Self::RETENSI_DEFAULT,
            site_hosts: Vec::new(),
        }
    }
}

/// Konfigurasi hasil baca environment. Secret disimpan sebagai [`SecretString`]
/// sehingga tidak ikut tercetak lewat `Debug`.
#[derive(Debug)]
pub struct Config {
    pub addr: SocketAddr,
    pub database_url: SecretString,
    pub service_token: SecretString,
    pub image: ImageConfig,
    pub events: EventsConfig,
}

impl Config {
    /// Membaca konfigurasi dari environment proses.
    pub fn from_env() -> Result<Self, ConfigError> {
        Self::from_lookup(|kunci| std::env::var(kunci).ok())
    }

    /// Membaca konfigurasi lewat fungsi pencarian (memudahkan test tanpa mengubah env proses).
    pub fn from_lookup(cari: impl Fn(&str) -> Option<String>) -> Result<Self, ConfigError> {
        let ambil = |kunci: &'static str| cari(kunci).filter(|nilai| !nilai.trim().is_empty());

        let addr = ambil("SERVICE_ADDR")
            .unwrap_or_else(|| ADDR_DEFAULT.to_owned())
            .parse()
            .map_err(|_| ConfigError::TidakValid("SERVICE_ADDR"))?;

        let database_url = ambil("DATABASE_URL").ok_or(ConfigError::Wajib("DATABASE_URL"))?;

        let service_token = ambil("SERVICE_TOKEN").ok_or(ConfigError::Wajib("SERVICE_TOKEN"))?;
        if service_token.chars().count() < PANJANG_TOKEN_MINIMUM {
            return Err(ConfigError::TokenTerlaluPendek);
        }

        let bawaan = ImageConfig::default();
        let image = ImageConfig {
            max_bytes: angka(
                &ambil,
                "IMAGE_MAX_BYTES",
                bawaan.max_bytes,
                1..=50 * 1024 * 1024,
            )?,
            max_pixels: angka(
                &ambil,
                "IMAGE_MAX_PIXELS",
                bawaan.max_pixels,
                1..=200_000_000,
            )?,
            concurrency: angka(&ambil, "IMAGE_CONCURRENCY", bawaan.concurrency, 1..=16)?,
            webp_quality: f32::from(angka(&ambil, "IMAGE_WEBP_QUALITY", 82_u8, 1..=100)?),
            queue_wait: bawaan.queue_wait,
        };

        let events = EventsConfig {
            retention_days: angka(
                &ambil,
                "EVENTS_RETENTION_DAYS",
                EventsConfig::RETENSI_DEFAULT,
                1..=3650,
            )?,
            site_hosts: host_situs(ambil("SITE_HOSTS").as_deref())?,
        };

        Ok(Self {
            addr,
            database_url: SecretString::from(database_url),
            service_token: SecretString::from(service_token),
            image,
            events,
        })
    }
}

/// Mengurai `SITE_HOSTS` (dipisah koma) menjadi daftar host huruf kecil yang valid.
fn host_situs(teks: Option<&str>) -> Result<Vec<String>, ConfigError> {
    let Some(teks) = teks else {
        return Ok(Vec::new());
    };

    teks.split(',')
        .map(|h| h.trim().trim_end_matches('.').to_ascii_lowercase())
        .filter(|h| !h.is_empty())
        .map(|h| {
            let valid = h.len() <= 253
                && h.split('.').all(|label| {
                    !label.is_empty()
                        && label.len() <= 63
                        && label.chars().all(|c| c.is_ascii_alphanumeric() || c == '-')
                });
            if valid {
                Ok(h)
            } else {
                Err(ConfigError::TidakValid("SITE_HOSTS"))
            }
        })
        .collect()
}

/// Membaca angka opsional dari env: default bila kosong, galat bila bukan angka atau di luar rentang.
fn angka<T>(
    ambil: &impl Fn(&'static str) -> Option<String>,
    kunci: &'static str,
    bawaan: T,
    rentang: RangeInclusive<T>,
) -> Result<T, ConfigError>
where
    T: FromStr + PartialOrd,
{
    match ambil(kunci) {
        None => Ok(bawaan),
        Some(teks) => teks
            .trim()
            .parse::<T>()
            .ok()
            .filter(|nilai| rentang.contains(nilai))
            .ok_or(ConfigError::TidakValid(kunci)),
    }
}

#[cfg(test)]
mod tests {
    use super::*;
    use secrecy::ExposeSecret;

    fn env<'a>(pasangan: &'a [(&'a str, &'a str)]) -> impl Fn(&str) -> Option<String> + 'a {
        move |kunci| {
            pasangan
                .iter()
                .find(|(k, _)| *k == kunci)
                .map(|(_, v)| (*v).to_owned())
        }
    }

    const TOKEN: &str = "0123456789abcdef0123456789abcdef";
    const URL: &str = "mysql://root:@127.0.0.1:3306/portofolio_service";

    #[test]
    fn membaca_konfigurasi_lengkap() {
        let config = Config::from_lookup(env(&[
            ("SERVICE_ADDR", "127.0.0.1:9000"),
            ("DATABASE_URL", URL),
            ("SERVICE_TOKEN", TOKEN),
        ]))
        .unwrap();

        assert_eq!(config.addr, "127.0.0.1:9000".parse().unwrap());
        assert_eq!(config.service_token.expose_secret(), TOKEN);
        assert_eq!(config.database_url.expose_secret(), URL);
    }

    #[test]
    fn memakai_alamat_default() {
        let config =
            Config::from_lookup(env(&[("DATABASE_URL", URL), ("SERVICE_TOKEN", TOKEN)])).unwrap();

        assert_eq!(config.addr, ADDR_DEFAULT.parse().unwrap());
    }

    #[test]
    fn menolak_token_kosong_atau_tidak_ada() {
        assert_eq!(
            Config::from_lookup(env(&[("DATABASE_URL", URL)])).unwrap_err(),
            ConfigError::Wajib("SERVICE_TOKEN")
        );
        assert_eq!(
            Config::from_lookup(env(&[("DATABASE_URL", URL), ("SERVICE_TOKEN", "   ")]))
                .unwrap_err(),
            ConfigError::Wajib("SERVICE_TOKEN")
        );
    }

    #[test]
    fn menolak_token_terlalu_pendek() {
        assert_eq!(
            Config::from_lookup(env(&[("DATABASE_URL", URL), ("SERVICE_TOKEN", "pendek")]))
                .unwrap_err(),
            ConfigError::TokenTerlaluPendek
        );
    }

    #[test]
    fn menolak_database_url_kosong_dan_alamat_rusak() {
        assert_eq!(
            Config::from_lookup(env(&[("SERVICE_TOKEN", TOKEN)])).unwrap_err(),
            ConfigError::Wajib("DATABASE_URL")
        );
        assert_eq!(
            Config::from_lookup(env(&[
                ("SERVICE_ADDR", "bukan-alamat"),
                ("DATABASE_URL", URL),
                ("SERVICE_TOKEN", TOKEN),
            ]))
            .unwrap_err(),
            ConfigError::TidakValid("SERVICE_ADDR")
        );
    }

    #[test]
    fn memakai_batas_gambar_default() {
        let config =
            Config::from_lookup(env(&[("DATABASE_URL", URL), ("SERVICE_TOKEN", TOKEN)])).unwrap();

        assert_eq!(config.image, ImageConfig::default());
        assert_eq!(config.image.max_bytes, 6_291_456);
        assert_eq!(config.image.max_pixels, 40_000_000);
        assert_eq!(config.image.concurrency, 2);
        assert_eq!(config.image.webp_quality, 82.0);
    }

    #[test]
    fn membaca_batas_gambar_dari_env() {
        let config = Config::from_lookup(env(&[
            ("DATABASE_URL", URL),
            ("SERVICE_TOKEN", TOKEN),
            ("IMAGE_MAX_BYTES", "1048576"),
            ("IMAGE_MAX_PIXELS", "1000000"),
            ("IMAGE_CONCURRENCY", "4"),
            ("IMAGE_WEBP_QUALITY", "75"),
        ]))
        .unwrap();

        assert_eq!(config.image.max_bytes, 1_048_576);
        assert_eq!(config.image.max_pixels, 1_000_000);
        assert_eq!(config.image.concurrency, 4);
        assert_eq!(config.image.webp_quality, 75.0);
    }

    #[test]
    fn menolak_batas_gambar_tidak_valid() {
        for (kunci, nilai) in [
            ("IMAGE_MAX_BYTES", "0"),
            ("IMAGE_MAX_BYTES", "enam"),
            ("IMAGE_MAX_PIXELS", "-1"),
            ("IMAGE_CONCURRENCY", "0"),
            ("IMAGE_CONCURRENCY", "99"),
            ("IMAGE_WEBP_QUALITY", "0"),
            ("IMAGE_WEBP_QUALITY", "101"),
        ] {
            assert_eq!(
                Config::from_lookup(env(&[
                    ("DATABASE_URL", URL),
                    ("SERVICE_TOKEN", TOKEN),
                    (kunci, nilai),
                ]))
                .unwrap_err(),
                ConfigError::TidakValid(kunci),
                "{kunci}={nilai}"
            );
        }
    }

    #[test]
    fn membaca_pengaturan_event() {
        let bawaan =
            Config::from_lookup(env(&[("DATABASE_URL", URL), ("SERVICE_TOKEN", TOKEN)])).unwrap();
        assert_eq!(bawaan.events, EventsConfig::default());

        let config = Config::from_lookup(env(&[
            ("DATABASE_URL", URL),
            ("SERVICE_TOKEN", TOKEN),
            ("EVENTS_RETENTION_DAYS", "30"),
            ("SITE_HOSTS", " Contoh.ID , www.contoh.id., "),
        ]))
        .unwrap();
        assert_eq!(config.events.retention_days, 30);
        assert_eq!(config.events.site_hosts, vec!["contoh.id", "www.contoh.id"]);
    }

    #[test]
    fn menolak_pengaturan_event_tidak_valid() {
        for (kunci, nilai) in [
            ("EVENTS_RETENTION_DAYS", "0"),
            ("EVENTS_RETENTION_DAYS", "9999"),
            ("SITE_HOSTS", "https://contoh.id"),
            ("SITE_HOSTS", "contoh..id"),
        ] {
            assert_eq!(
                Config::from_lookup(env(&[
                    ("DATABASE_URL", URL),
                    ("SERVICE_TOKEN", TOKEN),
                    (kunci, nilai)
                ]))
                .unwrap_err(),
                ConfigError::TidakValid(kunci),
                "{kunci}={nilai}"
            );
        }
    }

    #[test]
    fn debug_tidak_membocorkan_secret() {
        let config =
            Config::from_lookup(env(&[("DATABASE_URL", URL), ("SERVICE_TOKEN", TOKEN)])).unwrap();
        let teks = format!("{config:?}");

        assert!(!teks.contains(TOKEN));
        assert!(!teks.contains(URL));
    }
}
