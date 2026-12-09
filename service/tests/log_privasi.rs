//! IP pengunjung tidak boleh muncul di log.
//!
//! Sengaja di file (dan proses test) tersendiri dengan subscriber `tracing` GLOBAL:
//! subscriber per-thread (`set_default`) bersama test lain yang berjalan paralel bisa
//! membuat cache "interest" callsite `tracing` menganggap tidak ada pendengar, sehingga
//! log kosong secara acak (flaky). Satu test per proses menghilangkan race itu.
mod common;

use std::{
    io::Write,
    sync::{Arc, Mutex, OnceLock},
};

use axum::{
    body::Body,
    http::{Request, header},
};
use serde_json::{Value, json};
use service::config::EventsConfig;
use sqlx::MySqlPool;

const IP: &str = "203.0.113.10";

/// Penampung keluaran `tracing` untuk diperiksa.
#[derive(Clone, Default)]
struct Tangkapan(Arc<Mutex<Vec<u8>>>);

impl Write for Tangkapan {
    fn write(&mut self, buf: &[u8]) -> std::io::Result<usize> {
        self.0.lock().unwrap().extend_from_slice(buf);
        Ok(buf.len())
    }
    fn flush(&mut self) -> std::io::Result<()> {
        Ok(())
    }
}

/// Subscriber global dipasang sekali untuk seluruh proses test ini.
fn tangkapan() -> &'static Tangkapan {
    static TANGKAPAN: OnceLock<Tangkapan> = OnceLock::new();
    TANGKAPAN.get_or_init(|| {
        let tangkapan = Tangkapan::default();
        let tulis = tangkapan.clone();
        tracing_subscriber::fmt()
            .with_max_level(tracing::Level::TRACE)
            .with_ansi(false)
            .with_writer(move || tulis.clone())
            .init();
        tangkapan
    })
}

async fn kirim(pool: &MySqlPool, body: Value) {
    let app =
        service::app(common::state_dengan_db(pool.clone()).with_events(EventsConfig::default()));
    common::kirim(
        app,
        Request::builder()
            .method("POST")
            .uri("/v1/events")
            .header(header::AUTHORIZATION, format!("Bearer {}", common::TOKEN))
            .header(header::CONTENT_TYPE, "application/json")
            .body(Body::from(body.to_string()))
            .unwrap(),
    )
    .await;
}

#[sqlx::test(migrations = "./migrations")]
async fn ip_tidak_muncul_di_log(pool: MySqlPool) {
    let tangkapan = tangkapan();
    let ua = "Mozilla/5.0 (Windows NT 10.0) Chrome/131.0";

    // Sukses, bot, galat validasi, dan body rusak: semua jalur yang bisa menulis log.
    kirim(
        &pool,
        json!({ "kind": "pageview", "path": "/x", "user_agent": ua, "ip": IP }),
    )
    .await;
    kirim(
        &pool,
        json!({ "kind": "pageview", "path": "/x", "user_agent": "curl/8.5.0", "ip": IP }),
    )
    .await;
    kirim(
        &pool,
        json!({ "kind": "pageview", "path": "tanpa-garis", "user_agent": ua, "ip": IP }),
    )
    .await;
    kirim(
        &pool,
        json!({ "kind": "salah", "path": "/x", "user_agent": ua, "ip": IP }),
    )
    .await;

    let log = String::from_utf8(tangkapan.0.lock().unwrap().clone()).unwrap();
    assert!(log.contains("/v1/events"), "log request tertangkap:\n{log}");
    assert!(!log.contains(IP), "IP tidak boleh ada di log");
    assert!(
        !log.contains("203.0.113"),
        "potongan IP tidak boleh ada di log"
    );
}
