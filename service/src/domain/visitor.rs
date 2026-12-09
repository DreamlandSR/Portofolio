//! Hash pengunjung anonim (docs/ARSITEKTUR.md K-07).
//!
//! `HMAC-SHA256(salt_harian, ip ‖ 0x1F ‖ user_agent)`. Pemisah 0x1F (unit separator)
//! mencegah tabrakan antara pasangan (ip, ua) yang berbeda. Salt diganti setiap hari
//! dan salt lama dihapus, sehingga hash tidak bisa dibalik atau dikaitkan antarhari.

use hmac::{Hmac, KeyInit, Mac};
use sha2::Sha256;

pub const PANJANG_SALT: usize = 32;

/// Ukuran blok SHA-256. Kunci HMAC yang lebih pendek diisi nol hingga ukuran ini
/// (RFC 2104), jadi salt 32 byte + 32 byte nol menghasilkan HMAC yang identik.
const BLOK_SHA256: usize = 64;

pub type Salt = [u8; PANJANG_SALT];

pub fn salt_baru() -> Salt {
    let mut salt = [0_u8; PANJANG_SALT];
    rand::fill(&mut salt);
    salt
}

pub fn hash(salt: &Salt, ip: &str, user_agent: &str) -> [u8; 32] {
    // Kunci sebesar blok: konstruktor `new` infalibel (tanpa unwrap/panic di jalur request).
    let mut kunci = [0_u8; BLOK_SHA256];
    kunci[..PANJANG_SALT].copy_from_slice(salt);

    let mut mac = <Hmac<Sha256> as KeyInit>::new(&kunci.into());
    mac.update(ip.as_bytes());
    mac.update(&[0x1F]);
    mac.update(user_agent.as_bytes());
    mac.finalize().into_bytes().into()
}

#[cfg(test)]
mod tests {
    use super::*;

    fn hex(bytes: &[u8]) -> String {
        bytes.iter().map(|b| format!("{b:02x}")).collect()
    }

    #[test]
    fn sesuai_vektor_acuan_independen() {
        // Dihitung dengan Node `crypto.createHmac('sha256', key)` (kunci 32 byte).
        assert_eq!(
            hex(&hash(&[0_u8; 32], "ip", "ua")),
            "efedcc2f1357fe0f18366eb48b09ededd319ac7c4e1e9d0915b61045c5343bd7"
        );
        assert_eq!(
            hex(&hash(&[7_u8; 32], "203.0.113.10", "Mozilla/5.0")),
            "d446990c0bd8a04943b02cdf0e2e2bb6b1e0d5d042f83ac97d1b375c62049a20"
        );
    }

    #[test]
    fn identik_dengan_kunci_32_byte_tanpa_padding() {
        let salt = [42_u8; 32];
        let mut acuan = <Hmac<Sha256> as KeyInit>::new_from_slice(&salt).unwrap();
        acuan.update(b"1.2.3.4\x1FUA");
        let acuan: [u8; 32] = acuan.finalize().into_bytes().into();

        assert_eq!(hash(&salt, "1.2.3.4", "UA"), acuan);
    }

    #[test]
    fn hash_berbeda_bila_salt_ip_atau_ua_berbeda() {
        let salt = [7_u8; 32];
        let dasar = hash(&salt, "203.0.113.10", "UA");
        assert_eq!(dasar, hash(&salt, "203.0.113.10", "UA"));
        assert_ne!(dasar, hash(&[8_u8; 32], "203.0.113.10", "UA"));
        assert_ne!(dasar, hash(&salt, "203.0.113.11", "UA"));
        assert_ne!(dasar, hash(&salt, "203.0.113.10", "Firefox"));
    }

    #[test]
    fn pemisah_mencegah_tabrakan_gabungan() {
        let salt = [1_u8; 32];
        assert_ne!(hash(&salt, "1.2.3.4", "5UA"), hash(&salt, "1.2.3.45", "UA"));
    }

    #[test]
    fn salt_baru_acak() {
        assert_ne!(salt_baru(), salt_baru());
    }
}
