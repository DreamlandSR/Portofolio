//! `GET /v1/stats` dengan data seed di MySQL (`#[sqlx::test]`).
mod common;

use axum::{
    Router,
    body::Body,
    http::{Request, StatusCode, header},
};
use serde_json::{Value, json};
use service::{domain::user_agent::Device, repo::events};
use sqlx::MySqlPool;
use time::{PrimitiveDateTime, macros::format_description};

/// Seperti [`Baris`] tetapi memiliki string-nya (untuk data yang dibangun di test).
type BarisMilik = (
    String,
    String,
    Option<&'static str>,
    &'static str,
    &'static str,
    u8,
    String,
);

/// (kind, path, referrer_host, device, browser, pengunjung, waktu UTC)
type Baris<'a> = (
    &'a str,
    &'a str,
    Option<&'a str>,
    &'a str,
    &'a str,
    u8,
    &'a str,
);

/// Lewat jalur produksi (`repo::events::simpan`) agar ringkasan harian ikut terisi.
async fn seed(pool: &MySqlPool, data: &[Baris<'_>]) {
    let format = format_description!("[year]-[month]-[day] [hour]:[minute]:[second]");
    for &(kind, path, referrer, device, browser, pengunjung, waktu) in data {
        let device = match device {
            "desktop" => Device::Desktop,
            "mobile" => Device::Mobile,
            "tablet" => Device::Tablet,
            _ => Device::Other,
        };
        events::simpan(
            pool,
            &events::EventBaru {
                kind,
                path,
                referrer_host: referrer,
                device,
                browser,
                visitor_hash: [pengunjung; 32],
                occurred_at: PrimitiveDateTime::parse(waktu, format).unwrap(),
            },
        )
        .await
        .unwrap();
    }
}

fn app(pool: MySqlPool) -> Router {
    service::app(common::state_dengan_db(pool))
}

async fn get(app: Router, query: &str) -> (StatusCode, Value) {
    let res = common::kirim(
        app,
        Request::builder()
            .uri(format!("/v1/stats?{query}"))
            .header(header::AUTHORIZATION, format!("Bearer {}", common::TOKEN))
            .body(Body::empty())
            .unwrap(),
    )
    .await;
    let status = res.status();
    (status, common::body_json(res).await)
}

/// Data uji: Senin 2026-11-30 s.d. Rabu 2026-12-02, plus event di luar rentang.
fn data_dasar() -> Vec<Baris<'static>> {
    vec![
        // 2026-11-29 (Minggu): di luar rentang `from=2026-11-30`.
        (
            "pageview",
            "/",
            None,
            "desktop",
            "Chrome",
            9,
            "2026-11-29 23:59:59",
        ),
        // 2026-11-30: 3 pageview dari 2 pengunjung (1 dan 2).
        (
            "pageview",
            "/",
            Some("linkedin.com"),
            "mobile",
            "Chrome",
            1,
            "2026-11-30 00:00:00",
        ),
        (
            "pageview",
            "/proyek",
            Some("linkedin.com"),
            "mobile",
            "Chrome",
            1,
            "2026-11-30 08:00:00",
        ),
        (
            "pageview",
            "/",
            None,
            "desktop",
            "Firefox",
            2,
            "2026-11-30 12:00:00",
        ),
        (
            "cv_download",
            "/cv/unduh",
            None,
            "desktop",
            "Firefox",
            2,
            "2026-11-30 12:01:00",
        ),
        // 2026-12-01: kosong.
        // 2026-12-02: 2 pageview dari pengunjung 1 (hash harian sama dipakai ulang untuk uji agregasi).
        (
            "pageview",
            "/blog",
            Some("google.com"),
            "tablet",
            "Safari",
            1,
            "2026-12-02 10:00:00",
        ),
        (
            "pageview",
            "/",
            None,
            "mobile",
            "Chrome",
            1,
            "2026-12-02 23:59:59",
        ),
        // 2026-12-03: di luar rentang `to=2026-12-02`.
        (
            "pageview",
            "/",
            None,
            "desktop",
            "Chrome",
            9,
            "2026-12-03 00:00:00",
        ),
    ]
}

#[sqlx::test(migrations = "./migrations")]
async fn agregat_harian_tepat_dan_hari_kosong_bernilai_nol(pool: MySqlPool) {
    seed(&pool, &data_dasar()).await;

    let (status, s) = get(app(pool), "from=2026-11-30&to=2026-12-02").await;

    assert_eq!(status, StatusCode::OK, "{s}");
    assert_eq!(
        s["range"],
        json!({ "from": "2026-11-30", "to": "2026-12-02", "interval": "day" })
    );
    assert_eq!(
        s["summary"],
        json!({ "pageviews": 5, "unique_visitors": 3, "cv_downloads": 1 })
    );
    assert_eq!(
        s["timeseries"],
        json!([
            { "period": "2026-11-30", "pageviews": 3, "unique_visitors": 2 },
            { "period": "2026-12-01", "pageviews": 0, "unique_visitors": 0 },
            { "period": "2026-12-02", "pageviews": 2, "unique_visitors": 1 },
        ])
    );
    assert_eq!(
        s["top_pages"],
        json!([{ "path": "/", "pageviews": 3 }, { "path": "/blog", "pageviews": 1 }, { "path": "/proyek", "pageviews": 1 }])
    );
    assert_eq!(
        s["referrers"],
        json!([{ "host": null, "pageviews": 2 }, { "host": "linkedin.com", "pageviews": 2 }, { "host": "google.com", "pageviews": 1 }])
    );
    assert_eq!(
        s["devices"],
        json!([{ "device": "mobile", "pageviews": 3 }, { "device": "desktop", "pageviews": 1 }, { "device": "tablet", "pageviews": 1 }])
    );
    assert_eq!(
        s["browsers"],
        json!([{ "browser": "Chrome", "pageviews": 3 }, { "browser": "Firefox", "pageviews": 1 }, { "browser": "Safari", "pageviews": 1 }])
    );
    assert_eq!(s["countries"], json!([]));
}

#[sqlx::test(migrations = "./migrations")]
async fn mingguan_menjumlahkan_unik_harian_dengan_periode_parsial(pool: MySqlPool) {
    seed(&pool, &data_dasar()).await;

    // Rentang Selasa 2026-12-01 .. Rabu 2026-12-02 → satu periode berawal Senin 2026-11-30
    // tetapi hanya menghitung data 12-01 dan 12-02.
    let (_, s) = get(
        app(pool.clone()),
        "from=2026-12-01&to=2026-12-02&interval=week",
    )
    .await;
    assert_eq!(
        s["timeseries"],
        json!([{ "period": "2026-11-30", "pageviews": 2, "unique_visitors": 1 }])
    );

    // Pengunjung 1 datang 11-30 dan 12-02 → dihitung 2 (unik harian, bukan unik mingguan).
    // Rentang sampai 12-06 juga memuat event 12-03 (pengunjung 9): 6 pageview, 2 + 1 + 1 = 4 unik.
    let (_, s) = get(app(pool), "from=2026-11-30&to=2026-12-06&interval=week").await;
    assert_eq!(
        s["timeseries"],
        json!([{ "period": "2026-11-30", "pageviews": 6, "unique_visitors": 4 }])
    );
    assert_eq!(s["summary"]["unique_visitors"], 4);
}

#[sqlx::test(migrations = "./migrations")]
async fn bulanan_dengan_bulan_kosong_bernilai_nol(pool: MySqlPool) {
    seed(&pool, &data_dasar()).await;

    let (_, s) = get(app(pool), "from=2026-10-15&to=2027-01-05&interval=month").await;

    assert_eq!(
        s["timeseries"],
        json!([
            { "period": "2026-10-01", "pageviews": 0, "unique_visitors": 0 },
            { "period": "2026-11-01", "pageviews": 4, "unique_visitors": 3 },
            { "period": "2026-12-01", "pageviews": 3, "unique_visitors": 2 },
            { "period": "2027-01-01", "pageviews": 0, "unique_visitors": 0 },
        ])
    );
}

#[sqlx::test(migrations = "./migrations")]
async fn limit_membatasi_daftar_teratas(pool: MySqlPool) {
    seed(&pool, &data_dasar()).await;

    let (_, s) = get(app(pool), "from=2026-11-30&to=2026-12-02&limit=1").await;

    assert_eq!(s["top_pages"], json!([{ "path": "/", "pageviews": 3 }]));
    assert_eq!(s["referrers"].as_array().unwrap().len(), 1);
    assert_eq!(s["browsers"].as_array().unwrap().len(), 1);
    assert_eq!(
        s["devices"].as_array().unwrap().len(),
        3,
        "devices tidak dibatasi limit"
    );
}

#[sqlx::test(migrations = "./migrations")]
async fn database_kosong_tetap_valid(pool: MySqlPool) {
    let (status, s) = get(app(pool), "from=2026-12-01&to=2026-12-02").await;

    assert_eq!(status, StatusCode::OK);
    assert_eq!(
        s["summary"],
        json!({ "pageviews": 0, "unique_visitors": 0, "cv_downloads": 0 })
    );
    assert_eq!(s["timeseries"].as_array().unwrap().len(), 2);
    for kunci in ["top_pages", "referrers", "devices", "browsers", "countries"] {
        assert_eq!(s[kunci], json!([]), "{kunci}");
    }
}

#[sqlx::test(migrations = "./migrations")]
async fn rentang_400_hari_diterima(pool: MySqlPool) {
    // 2026-01-01 .. 2027-02-04 = 400 hari inklusif.
    let (status, s) = get(app(pool), "from=2026-01-01&to=2027-02-04").await;

    assert_eq!(status, StatusCode::OK, "{s}");
    assert_eq!(s["timeseries"].as_array().unwrap().len(), 400);
}

#[sqlx::test(migrations = "./migrations")]
async fn parameter_tidak_valid_ditolak_422(pool: MySqlPool) {
    for (query, field) in [
        ("to=2026-12-02", "from"),
        ("from=2026-12-01", "to"),
        ("from=01-12-2026&to=2026-12-02", "from"),
        ("from=2026-02-30&to=2026-03-02", "from"),
        ("from=2026-12-03&to=2026-12-02", "to"),
        ("from=2026-01-01&to=2027-02-05", "to"),
        ("from=2026-12-01&to=2026-12-02&interval=year", "interval"),
        ("from=2026-12-01&to=2026-12-02&limit=0", "limit"),
        ("from=2026-12-01&to=2026-12-02&limit=51", "limit"),
        ("from=2026-12-01&to=2026-12-02&limit=sepuluh", "limit"),
        ("from=%FF&to=2026-12-02", "from"),
        ("from=2026-12-01&from=2026-12-02&to=2026-12-02", "query"),
    ] {
        let (status, json) = get(app(pool.clone()), query).await;
        assert_eq!(status, StatusCode::UNPROCESSABLE_ENTITY, "{query}: {json}");
        assert_eq!(json["error"]["code"], "validation_failed");
        assert!(
            json["error"]["fields"][field].is_array(),
            "{query} → field {field}: {json}"
        );
    }
}

#[sqlx::test(migrations = "./migrations")]
async fn tanpa_token_ditolak_401(pool: MySqlPool) {
    let res = common::kirim(
        app(pool),
        Request::builder()
            .uri("/v1/stats?from=2026-12-01&to=2026-12-02")
            .body(Body::empty())
            .unwrap(),
    )
    .await;
    assert_eq!(res.status(), StatusCode::UNAUTHORIZED);
}

#[sqlx::test(migrations = "./migrations")]
async fn ringkasan_harian_konsisten_dengan_event_mentah(pool: MySqlPool) {
    // Data semu-acak: 600 event, 40 pengunjung, 10 hari, beberapa path/referrer/perangkat/browser.
    let path = ["/", "/proyek", "/blog", "/tentang", "/Proyek"]; // "/Proyek" beda huruf dari "/proyek"
    let referrer = [None, Some("linkedin.com"), Some("google.com")];
    let device = ["desktop", "mobile", "tablet", "other"];
    let browser = ["Chrome", "Safari", "Firefox"];
    let mut data: Vec<BarisMilik> = Vec::new();
    for i in 0..600_usize {
        let kind = if i % 13 == 0 {
            "cv_download"
        } else {
            "pageview"
        };
        data.push((
            kind.to_owned(),
            path[i % path.len()].to_owned(),
            referrer[i % 7 % referrer.len()],
            device[i % 11 % device.len()],
            browser[i % 5 % browser.len()],
            u8::try_from(i * 7 % 40).unwrap(),
            format!("2026-12-{:02} {:02}:{:02}:00", 1 + i % 10, i % 24, i % 60),
        ));
    }
    let baris: Vec<Baris> = data
        .iter()
        .map(|d| (d.0.as_str(), d.1.as_str(), d.2, d.3, d.4, d.5, d.6.as_str()))
        .collect();
    seed(&pool, &baris).await;

    let (_, s) = get(app(pool.clone()), "from=2026-12-01&to=2026-12-10&limit=50").await;

    let mentah_harian: Vec<(String, i64, i64)> = sqlx::query_as(
        "SELECT CAST(occurred_on AS CHAR), COUNT(*), COUNT(DISTINCT visitor_hash) FROM events WHERE kind = 'pageview' GROUP BY occurred_on ORDER BY occurred_on",
    )
    .fetch_all(&pool)
    .await
    .unwrap();
    let dari_api: Vec<(String, i64, i64)> = s["timeseries"]
        .as_array()
        .unwrap()
        .iter()
        .map(|p| {
            (
                p["period"].as_str().unwrap().to_owned(),
                p["pageviews"].as_i64().unwrap(),
                p["unique_visitors"].as_i64().unwrap(),
            )
        })
        .collect();
    assert_eq!(dari_api, mentah_harian);

    let cv: i64 = sqlx::query_scalar("SELECT COUNT(*) FROM events WHERE kind = 'cv_download'")
        .fetch_one(&pool)
        .await
        .unwrap();
    assert_eq!(s["summary"]["cv_downloads"].as_i64().unwrap(), cv);

    let mentah_path: Vec<(String, i64)> = sqlx::query_as(
        "SELECT path COLLATE utf8mb4_bin AS p, COUNT(*) FROM events WHERE kind = 'pageview' GROUP BY p ORDER BY 2 DESC, p",
    )
    .fetch_all(&pool)
    .await
    .unwrap();
    let api_path: Vec<(String, i64)> = s["top_pages"]
        .as_array()
        .unwrap()
        .iter()
        .map(|p| {
            (
                p["path"].as_str().unwrap().to_owned(),
                p["pageviews"].as_i64().unwrap(),
            )
        })
        .collect();
    assert_eq!(api_path, mentah_path, "path beda huruf tetap terpisah");
}

#[sqlx::test(migrations = "./migrations")]
async fn pengunjung_unik_aman_dari_race(pool: MySqlPool) {
    let tugas: Vec<_> = (0..10)
        .map(|i| {
            let pool = pool.clone();
            tokio::spawn(async move {
                let waktu = format!("2026-12-05 10:00:{i:02}");
                seed(
                    &pool,
                    &[(
                        "pageview",
                        "/",
                        None,
                        "desktop",
                        "Chrome",
                        7,
                        waktu.as_str(),
                    )],
                )
                .await;
            })
        })
        .collect();
    for t in tugas {
        t.await.unwrap();
    }

    let (_, s) = get(app(pool), "from=2026-12-05&to=2026-12-05").await;
    assert_eq!(
        s["summary"],
        json!({ "pageviews": 10, "unique_visitors": 1, "cv_downloads": 0 })
    );
}
