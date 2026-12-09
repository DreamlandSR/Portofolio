//! Referrer → host saja (tanpa path/query yang bisa berisi data pribadi). Referrer dari
//! situs sendiri (SITE_HOSTS dan subdomainnya) dibuang.

use url::Url;

pub fn host(referrer: Option<&str>, site_hosts: &[String]) -> Option<String> {
    let url = Url::parse(referrer?.trim()).ok()?;
    if !matches!(url.scheme(), "http" | "https") {
        return None;
    }

    let host = url.host_str()?.trim_end_matches('.').to_ascii_lowercase();
    let host = host.strip_prefix("www.").map(str::to_owned).unwrap_or(host);

    let milik_sendiri = site_hosts.iter().any(|situs| {
        let situs = situs.strip_prefix("www.").unwrap_or(situs);
        host == situs || host.ends_with(&format!(".{situs}"))
    });

    (!milik_sendiri && !host.is_empty() && host.len() <= 255).then_some(host)
}

#[cfg(test)]
mod tests {
    use super::*;

    fn situs() -> Vec<String> {
        vec!["contoh.id".to_owned()]
    }

    #[test]
    fn mengambil_host_saja_tanpa_path_query_port_dan_www() {
        assert_eq!(
            host(Some("https://www.linkedin.com/feed/?trk=abc"), &situs()),
            Some("linkedin.com".to_owned())
        );
        assert_eq!(
            host(
                Some("http://Google.CO.ID:8080/search?q=nama+saya"),
                &situs()
            ),
            Some("google.co.id".to_owned())
        );
        assert_eq!(
            host(Some("https://user:pass@github.com/x"), &situs()),
            Some("github.com".to_owned())
        );
    }

    #[test]
    fn membuang_referrer_situs_sendiri_dan_subdomainnya() {
        assert_eq!(host(Some("https://contoh.id/blog"), &situs()), None);
        assert_eq!(host(Some("https://www.contoh.id/"), &situs()), None);
        assert_eq!(host(Some("https://staging.contoh.id/"), &situs()), None);
        assert_eq!(
            host(Some("https://bukancontoh.id/"), &situs()),
            Some("bukancontoh.id".to_owned())
        );
    }

    #[test]
    fn membuang_referrer_kosong_rusak_atau_skema_lain() {
        for r in [
            None,
            Some(""),
            Some("bukan url"),
            Some("android-app://com.google"),
            Some("javascript:alert(1)"),
            Some("file:///etc/passwd"),
        ] {
            assert_eq!(host(r, &situs()), None, "{r:?}");
        }
    }

    #[test]
    fn tanpa_site_hosts_tidak_ada_yang_dibuang() {
        assert_eq!(
            host(Some("https://contoh.id/"), &[]),
            Some("contoh.id".to_owned())
        );
    }
}
