//! Deteksi bot, jenis perangkat, dan browser dari User-Agent (pola sederhana, tanpa
//! database UA eksternal). Cukup untuk statistik kasar situs personal.

#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub enum Device {
    Desktop,
    Mobile,
    Tablet,
    Other,
}

impl Device {
    pub fn as_str(self) -> &'static str {
        match self {
            Self::Desktop => "desktop",
            Self::Mobile => "mobile",
            Self::Tablet => "tablet",
            Self::Other => "other",
        }
    }
}

/// Penanda bot/crawler/alat otomatis yang umum (huruf kecil).
const POLA_BOT: &[&str] = &[
    "bot",
    "crawl",
    "spider",
    "slurp",
    "scrap",
    "fetch",
    "monitor",
    "uptime",
    "preview",
    "facebookexternalhit",
    "headless",
    "lighthouse",
    "pagespeed",
    "curl/",
    "wget/",
    "python-",
    "go-http-client",
    "java/",
    "okhttp",
    "axios/",
    "node-fetch",
    "httpclient",
    "libwww",
    "phantomjs",
    "feedly",
    "inoreader",
    "newsblur",
    "rss",
];

pub fn is_bot(user_agent: &str) -> bool {
    let ua = user_agent.trim().to_ascii_lowercase();
    ua.is_empty()
        || !ua.starts_with("mozilla/") && !ua.starts_with("opera/")
        || POLA_BOT.iter().any(|p| ua.contains(p))
}

pub fn device(user_agent: &str) -> Device {
    let ua = user_agent.to_ascii_lowercase();
    if ua.contains("ipad")
        || ua.contains("tablet")
        || (ua.contains("android") && !ua.contains("mobile"))
    {
        Device::Tablet
    } else if ua.contains("mobi") || ua.contains("iphone") || ua.contains("android") {
        Device::Mobile
    } else if ua.contains("windows")
        || ua.contains("macintosh")
        || ua.contains("x11")
        || ua.contains("linux")
        || ua.contains("cros")
    {
        Device::Desktop
    } else {
        Device::Other
    }
}

/// Nama browser (maks. 32 karakter, sesuai kolom `events.browser`).
pub fn browser(user_agent: &str) -> &'static str {
    let ua = user_agent.to_ascii_lowercase();
    // Urutan penting: banyak browser menyertakan "chrome"/"safari" di UA-nya.
    if ua.contains("edg/") || ua.contains("edga/") || ua.contains("edgios/") {
        "Edge"
    } else if ua.contains("opr/") || ua.contains("opera") {
        "Opera"
    } else if ua.contains("samsungbrowser") {
        "Samsung Internet"
    } else if ua.contains("firefox/") || ua.contains("fxios/") {
        "Firefox"
    } else if ua.contains("chrome/") || ua.contains("crios/") || ua.contains("chromium/") {
        "Chrome"
    } else if ua.contains("safari/") && ua.contains("version/") {
        "Safari"
    } else {
        "Lainnya"
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    const CHROME_WIN: &str = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36";
    const CHROME_ANDROID: &str = "Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36";
    const SAFARI_IPHONE: &str = "Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1";
    const SAFARI_IPAD: &str = "Mozilla/5.0 (iPad; CPU OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1";
    const FIREFOX_LINUX: &str =
        "Mozilla/5.0 (X11; Linux x86_64; rv:133.0) Gecko/20100101 Firefox/133.0";
    const EDGE: &str = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0";
    const SAMSUNG_TAB: &str = "Mozilla/5.0 (Linux; Android 13; SM-X700) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/26.0 Chrome/122.0.0.0 Safari/537.36";

    #[test]
    fn mengenali_bot_dan_alat_otomatis() {
        for ua in [
            "",
            "   ",
            "Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)",
            "Mozilla/5.0 (compatible; bingbot/2.0)",
            "facebookexternalhit/1.1",
            "curl/8.5.0",
            "python-requests/2.32",
            "Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 HeadlessChrome/131.0.0.0 Safari/537.36",
            "Mozilla/5.0 (compatible; UptimeRobot/2.0)",
            "Feedly/1.0",
        ] {
            assert!(is_bot(ua), "seharusnya bot: {ua:?}");
        }
    }

    #[test]
    fn browser_manusia_bukan_bot() {
        for ua in [
            CHROME_WIN,
            CHROME_ANDROID,
            SAFARI_IPHONE,
            SAFARI_IPAD,
            FIREFOX_LINUX,
            EDGE,
            SAMSUNG_TAB,
        ] {
            assert!(!is_bot(ua), "bukan bot: {ua}");
        }
    }

    #[test]
    fn mendeteksi_perangkat() {
        assert_eq!(device(CHROME_WIN), Device::Desktop);
        assert_eq!(device(FIREFOX_LINUX), Device::Desktop);
        assert_eq!(device(CHROME_ANDROID), Device::Mobile);
        assert_eq!(device(SAFARI_IPHONE), Device::Mobile);
        assert_eq!(device(SAFARI_IPAD), Device::Tablet);
        assert_eq!(device(SAMSUNG_TAB), Device::Tablet);
        assert_eq!(device("Mozilla/5.0 (PlayStation 5)"), Device::Other);
    }

    #[test]
    fn mendeteksi_browser() {
        assert_eq!(browser(CHROME_WIN), "Chrome");
        assert_eq!(browser(CHROME_ANDROID), "Chrome");
        assert_eq!(browser(SAFARI_IPHONE), "Safari");
        assert_eq!(browser(FIREFOX_LINUX), "Firefox");
        assert_eq!(browser(EDGE), "Edge");
        assert_eq!(browser(SAMSUNG_TAB), "Samsung Internet");
        assert_eq!(browser("Mozilla/5.0 (Unknown)"), "Lainnya");
    }
}
