//! Konfigurasi service dari environment.

use std::net::SocketAddr;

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

/// Konfigurasi hasil baca environment. Secret disimpan sebagai [`SecretString`]
/// sehingga tidak ikut tercetak lewat `Debug`.
#[derive(Debug)]
pub struct Config {
    pub addr: SocketAddr,
    pub database_url: SecretString,
    pub service_token: SecretString,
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

        Ok(Self {
            addr,
            database_url: SecretString::from(database_url),
            service_token: SecretString::from(service_token),
        })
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
    fn debug_tidak_membocorkan_secret() {
        let config =
            Config::from_lookup(env(&[("DATABASE_URL", URL), ("SERVICE_TOKEN", TOKEN)])).unwrap();
        let teks = format!("{config:?}");

        assert!(!teks.contains(TOKEN));
        assert!(!teks.contains(URL));
    }
}
