//! `POST /v1/events` dan tugas retensi. Membutuhkan MySQL (`DATABASE_URL`).
mod common;

use std::{
    io::Write,
    sync::{Arc, Mutex},
};

use axum::{
    Router,
    body::Body,
    http::{Request, StatusCode, header},
};
use serde_json::{Value, json};
use service::{config::EventsConfig, jobs::retention};
use sqlx::MySqlPool;
use time::{Duration, OffsetDateTime, format_description::well_known::Rfc3339, macros::date};

const IP: &str = "203.0.113.10";
const UA_HP: &str = "Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36";

fn app(pool: MySqlPool) -> Router {
    service::app(common::state_dengan_db(pool).with_events(EventsConfig {
        retention_days: 400,
        site_hosts: vec!["contoh.id".to_owned()],
    }))
}

fn event(ganti: Value) -> Value {
    let mut dasar = json!({
        "kind": "pageview",
        "path": "/proyek/contoh",
        "referrer": "https://www.linkedin.com/feed/?trk=x",
        "user_agent": UA_HP,
        "ip": IP,
    });
    if let (Some(d), Some(g)) = (dasar.as_object_mut(), ganti.as_object()) {
        for (k, v) in g {
            if v.is_null() && k != "referrer" {
                d.remove(k);
            } else {
                d.insert(k.clone(), v.clone());
            }
        }
    }
    dasar
}

async fn kirim(app: Router, body: &Value) -> (StatusCode, Value) {
    let res = common::kirim(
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
    let status = res.status();
    (status, common::body_json(res).await)
}

async fn semua_hash(pool: &MySqlPool) -> Vec<Vec<u8>> {
    sqlx::query_scalar("SELECT visitor_hash FROM events ORDER BY id")
        .fetch_all(pool)
        .await
        .unwrap()
}

/// Semua isi tabel service sebagai teks (untuk memastikan IP tidak tersimpan di mana pun).
async fn isi_tabel(pool: &MySqlPool) -> String {
    let events: Vec<String> = sqlx::query_scalar(
        "SELECT CONCAT_WS('|', kind, path, IFNULL(referrer_host, ''), device, browser, IFNULL(country, ''), HEX(visitor_hash), occurred_at) FROM events",
    )
    .fetch_all(pool)
    .await
    .unwrap();
    let salts: Vec<String> =
        sqlx::query_scalar("SELECT CONCAT_WS('|', day, HEX(salt), created_at) FROM daily_salts")
            .fetch_all(pool)
            .await
            .unwrap();
    [events, salts].concat().join("\n")
}

#[sqlx::test(migrations = "./migrations")]
async fn menyimpan_event_tanpa_ip(pool: MySqlPool) {
    let (status, body) = kirim(app(pool.clone()), &event(json!({}))).await;

    assert_eq!(status, StatusCode::ACCEPTED);
    assert_eq!(body, json!({ "recorded": true }));

    let (kind, path, referrer, device, browser, hash): (
        String,
        String,
        Option<String>,
        String,
        String,
        Vec<u8>,
    ) = sqlx::query_as(
        "SELECT kind, path, referrer_host, device, browser, visitor_hash FROM events",
    )
    .fetch_one(&pool)
    .await
    .unwrap();
    assert_eq!(
        (kind.as_str(), path.as_str()),
        ("pageview", "/proyek/contoh")
    );
    assert_eq!(referrer.as_deref(), Some("linkedin.com"));
    assert_eq!((device.as_str(), browser.as_str()), ("mobile", "Chrome"));
    assert_eq!(hash.len(), 32);

    let kolom: Vec<String> = sqlx::query_scalar(
        "SELECT LOWER(column_name) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name IN ('events', 'daily_salts')",
    )
    .fetch_all(&pool)
    .await
    .unwrap();
    assert!(
        !kolom.iter().any(|k| k.contains("ip")),
        "tidak ada kolom IP: {kolom:?}"
    );

    let isi = isi_tabel(&pool).await;
    let ip_hex: String = IP.bytes().map(|b| format!("{b:02X}")).collect();
    assert!(
        !isi.contains(IP) && !isi.contains(&ip_hex),
        "IP tidak tersimpan"
    );
}

#[sqlx::test(migrations = "./migrations")]
async fn mencatat_unduhan_cv(pool: MySqlPool) {
    let (status, _) = kirim(
        app(pool.clone()),
        &event(json!({ "kind": "cv_download", "path": "/cv/unduh" })),
    )
    .await;
    assert_eq!(status, StatusCode::ACCEPTED);

    let kind: String = sqlx::query_scalar("SELECT kind FROM events")
        .fetch_one(&pool)
        .await
        .unwrap();
    assert_eq!(kind, "cv_download");
}

#[sqlx::test(migrations = "./migrations")]
async fn bot_diabaikan(pool: MySqlPool) {
    let (status, body) = kirim(
        app(pool.clone()),
        &event(json!({ "user_agent": "Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)" })),
    )
    .await;

    assert_eq!(status, StatusCode::ACCEPTED);
    assert_eq!(body, json!({ "recorded": false }));
    assert!(semua_hash(&pool).await.is_empty());
    let salt: i64 = sqlx::query_scalar("SELECT COUNT(*) FROM daily_salts")
        .fetch_one(&pool)
        .await
        .unwrap();
    assert_eq!(salt, 0, "bot tidak membuat salt");
}

#[sqlx::test(migrations = "./migrations")]
async fn hash_sama_di_hari_sama_beda_di_hari_lain_atau_ip_lain(pool: MySqlPool) {
    let kemarin = (OffsetDateTime::now_utc() - Duration::days(1))
        .format(&Rfc3339)
        .unwrap();

    for body in [
        event(json!({})),
        event(json!({ "path": "/blog" })),
        event(json!({ "occurred_at": kemarin })),
        event(json!({ "ip": "203.0.113.11" })),
        event(json!({ "ip": "2001:db8::1" })),
    ] {
        assert_eq!(
            kirim(app(pool.clone()), &body).await.0,
            StatusCode::ACCEPTED
        );
    }

    let h = semua_hash(&pool).await;
    assert_eq!(h[0], h[1], "IP+UA sama, hari sama -> hash sama");
    assert_ne!(h[0], h[2], "hari berbeda -> salt berbeda -> hash berbeda");
    assert_ne!(h[0], h[3], "IP berbeda -> hash berbeda");
    assert_ne!(h[0], h[4]);
}

#[sqlx::test(migrations = "./migrations")]
async fn salt_hari_ini_aman_dari_race(pool: MySqlPool) {
    let tugas: Vec<_> = (0..8)
        .map(|_| {
            let app = app(pool.clone());
            tokio::spawn(async move { kirim(app, &event(json!({}))).await.0 })
        })
        .collect();
    for t in tugas {
        assert_eq!(t.await.unwrap(), StatusCode::ACCEPTED);
    }

    let salt: i64 = sqlx::query_scalar("SELECT COUNT(*) FROM daily_salts")
        .fetch_one(&pool)
        .await
        .unwrap();
    assert_eq!(salt, 1);
    let h = semua_hash(&pool).await;
    assert_eq!(h.len(), 8);
    assert!(
        h.windows(2).all(|w| w[0] == w[1]),
        "semua memakai salt yang sama"
    );
}

#[sqlx::test(migrations = "./migrations")]
async fn referrer_situs_sendiri_dan_kosong_disimpan_null(pool: MySqlPool) {
    for referrer in [
        json!("https://www.contoh.id/blog"),
        json!(null),
        json!("bukan-url"),
    ] {
        assert_eq!(
            kirim(app(pool.clone()), &event(json!({ "referrer": referrer })))
                .await
                .0,
            StatusCode::ACCEPTED
        );
    }

    let host: Vec<Option<String>> = sqlx::query_scalar("SELECT referrer_host FROM events")
        .fetch_all(&pool)
        .await
        .unwrap();
    assert_eq!(host, vec![None, None, None]);
}

#[sqlx::test(migrations = "./migrations")]
async fn input_tidak_valid_ditolak_422_dengan_fields(pool: MySqlPool) {
    let terlalu_lama = (OffsetDateTime::now_utc() - Duration::days(401))
        .format(&Rfc3339)
        .unwrap();
    let masa_depan = (OffsetDateTime::now_utc() + Duration::hours(1))
        .format(&Rfc3339)
        .unwrap();

    for (body, field) in [
        (event(json!({ "path": "proyek" })), "path"),
        (event(json!({ "path": "/cari?q=nama" })), "path"),
        (event(json!({ "path": "/a#b" })), "path"),
        (
            event(json!({ "path": format!("/{}", "a".repeat(255)) })),
            "path",
        ),
        (event(json!({ "ip": "999.1.1.1" })), "ip"),
        (event(json!({ "ip": "bukan-ip" })), "ip"),
        (
            event(json!({ "user_agent": "a".repeat(513) })),
            "user_agent",
        ),
        (
            event(json!({ "referrer": format!("https://a.id/{}", "a".repeat(2050)) })),
            "referrer",
        ),
        (event(json!({ "occurred_at": terlalu_lama })), "occurred_at"),
        (event(json!({ "occurred_at": masa_depan })), "occurred_at"),
        (event(json!({ "kind": "klik" })), "body"),
        (event(json!({ "ip": null })), "body"),
        (event(json!({ "occurred_at": "kemarin" })), "body"),
        (event(json!({ "tambahan": "x" })), "body"),
    ] {
        let (status, json) = kirim(app(pool.clone()), &body).await;
        assert_eq!(status, StatusCode::UNPROCESSABLE_ENTITY, "{body}");
        assert_eq!(json["error"]["code"], "validation_failed");
        assert!(
            json["error"]["fields"][field].is_array(),
            "field {field}: {json}"
        );
    }

    assert!(semua_hash(&pool).await.is_empty());
}

#[sqlx::test(migrations = "./migrations")]
async fn tanpa_token_ditolak_401(pool: MySqlPool) {
    let res = common::kirim(
        app(pool),
        Request::builder()
            .method("POST")
            .uri("/v1/events")
            .header(header::CONTENT_TYPE, "application/json")
            .body(Body::from(event(json!({})).to_string()))
            .unwrap(),
    )
    .await;
    assert_eq!(res.status(), StatusCode::UNAUTHORIZED);
}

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

#[sqlx::test(migrations = "./migrations")]
async fn ip_tidak_muncul_di_log(pool: MySqlPool) {
    let tangkapan = Tangkapan::default();
    let tulis = tangkapan.clone();
    let subscriber = tracing_subscriber::fmt()
        .with_max_level(tracing::Level::TRACE)
        .with_ansi(false)
        .with_writer(move || tulis.clone())
        .finish();
    let _jaga = tracing::subscriber::set_default(subscriber);

    kirim(app(pool.clone()), &event(json!({}))).await;
    kirim(
        app(pool.clone()),
        &event(json!({ "user_agent": "curl/8.5.0" })),
    )
    .await;
    kirim(app(pool.clone()), &event(json!({ "path": "tanpa-garis" }))).await;
    kirim(app(pool.clone()), &event(json!({ "kind": "salah" }))).await;

    let log = String::from_utf8(tangkapan.0.lock().unwrap().clone()).unwrap();
    assert!(!log.is_empty(), "log tertangkap");
    assert!(!log.contains(IP), "IP tidak boleh ada di log");
    assert!(
        !log.contains("203.0.113"),
        "potongan IP tidak boleh ada di log"
    );
}

#[sqlx::test(migrations = "./migrations")]
async fn retensi_menghapus_event_lama_dan_salt_selain_hari_ini(pool: MySqlPool) {
    for (waktu, path) in [
        ("2025-11-01 10:00:00", "/lama"),
        ("2025-11-06 10:00:00", "/batas"),
        ("2026-12-12 10:00:00", "/baru"),
    ] {
        sqlx::query("INSERT INTO events (kind, path, device, browser, visitor_hash, occurred_at) VALUES ('pageview', ?, 'desktop', 'Chrome', ?, ?)")
            .bind(path)
            .bind(vec![0_u8; 32])
            .bind(waktu)
            .execute(&pool)
            .await
            .unwrap();
    }
    for hari in ["2026-12-10", "2026-12-11", "2026-12-12"] {
        sqlx::query("INSERT INTO daily_salts (day, salt, created_at) VALUES (?, ?, NOW())")
            .bind(hari)
            .bind(vec![1_u8; 32])
            .execute(&pool)
            .await
            .unwrap();
    }

    // 2026-12-12 dikurangi 400 hari = 2025-11-07: event sebelum tanggal itu dihapus.
    let hasil = retention::jalankan_sekali(&pool, 400, date!(2026 - 12 - 12))
        .await
        .unwrap();

    assert_eq!(
        hasil,
        retention::Hasil {
            event_dihapus: 2,
            salt_dihapus: 2
        }
    );
    let path: Vec<String> = sqlx::query_scalar("SELECT path FROM events")
        .fetch_all(&pool)
        .await
        .unwrap();
    assert_eq!(path, vec!["/baru"]);
    let hari: Vec<String> = sqlx::query_scalar("SELECT CAST(day AS CHAR) FROM daily_salts")
        .fetch_all(&pool)
        .await
        .unwrap();
    assert_eq!(hari, vec!["2026-12-12"]);
}
