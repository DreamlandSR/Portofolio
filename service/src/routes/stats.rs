//! `GET /v1/stats` — lihat docs/api/openapi.yaml.

use std::collections::BTreeMap;

use axum::{
    Json,
    extract::{Query, State, rejection::QueryRejection},
};
use serde::Deserialize;
use serde_json::{Value, json};
use time::{Date, format_description::BorrowedFormatItem, macros::format_description};
use validator::Validate;

use crate::{
    domain::stats::{self, Interval},
    error::AppError,
    repo::stats::{self as repo, Dimensi},
    state::AppState,
};

/// Rentang maksimum (inklusif) dalam hari.
pub const MAKS_HARI: i64 = 400;

const FORMAT_TANGGAL: &[BorrowedFormatItem<'static>] = format_description!("[year]-[month]-[day]");

/// Semua parameter dibaca sebagai teks lalu divalidasi manual, agar setiap kesalahan
/// muncul di `fields` dengan pesan yang jelas (bukan galat deserialisasi generik).
#[derive(Debug, Deserialize)]
pub struct Mentah {
    from: Option<String>,
    to: Option<String>,
    interval: Option<String>,
    limit: Option<String>,
}

#[derive(Debug, Validate)]
struct Batas {
    #[validate(range(min = 1, max = 50, message = "Harus antara 1 dan 50."))]
    limit: i64,
}

struct Parameter {
    dari: Date,
    sampai: Date,
    interval: Interval,
    limit: u32,
}

pub async fn stats(
    State(state): State<AppState>,
    mentah: Result<Query<Mentah>, QueryRejection>,
) -> Result<Json<Value>, AppError> {
    // Mis. parameter ganda (`from=..&from=..`): axum menolak dengan 400 teks; kontrak meminta 422 JSON.
    let Query(mentah) = mentah.map_err(|_| {
        AppError::Validation(BTreeMap::from([(
            "query".to_owned(),
            vec!["Query string tidak valid (mis. parameter ganda).".to_owned()],
        )]))
    })?;
    let p = validasi(mentah)?;
    let pool = &state.pool;

    let harian = repo::harian(pool, p.dari, p.sampai).await?;
    let deret = stats::deret(&harian, p.dari, p.sampai, p.interval);
    let pageviews: u64 = harian.values().map(|h| h.pageviews).sum();
    let unik_harian: u64 = harian.values().map(|h| h.unique_visitors).sum();

    let cv = repo::unduhan_cv(pool, p.dari, p.sampai).await?;
    let batas = Some(p.limit);
    let halaman = repo::teratas(pool, Dimensi::Path, p.dari, p.sampai, batas).await?;
    let referrer = repo::teratas(pool, Dimensi::Referrer, p.dari, p.sampai, batas).await?;
    let perangkat = repo::teratas(pool, Dimensi::Device, p.dari, p.sampai, None).await?;
    let browser = repo::teratas(pool, Dimensi::Browser, p.dari, p.sampai, batas).await?;
    let negara = repo::teratas(pool, Dimensi::Country, p.dari, p.sampai, batas).await?;

    Ok(Json(json!({
        "range": { "from": tanggal(p.dari), "to": tanggal(p.sampai), "interval": p.interval },
        "summary": { "pageviews": pageviews, "unique_visitors": unik_harian, "cv_downloads": cv },
        "timeseries": deret.iter().map(|d| json!({
            "period": tanggal(d.period),
            "pageviews": d.pageviews,
            "unique_visitors": d.unique_visitors,
        })).collect::<Vec<_>>(),
        "top_pages": halaman.into_iter().map(|j| json!({ "path": j.kunci, "pageviews": j.pageviews })).collect::<Vec<_>>(),
        "referrers": referrer.into_iter().map(|j| json!({ "host": (!j.kunci.is_empty()).then_some(j.kunci), "pageviews": j.pageviews })).collect::<Vec<_>>(),
        "devices": perangkat.into_iter().map(|j| json!({ "device": j.kunci, "pageviews": j.pageviews })).collect::<Vec<_>>(),
        "browsers": browser.into_iter().map(|j| json!({ "browser": j.kunci, "pageviews": j.pageviews })).collect::<Vec<_>>(),
        "countries": negara.into_iter().map(|j| json!({ "country": j.kunci, "pageviews": j.pageviews })).collect::<Vec<_>>(),
    })))
}

fn tanggal(d: Date) -> String {
    d.format(FORMAT_TANGGAL).unwrap_or_default()
}

fn validasi(m: Mentah) -> Result<Parameter, AppError> {
    let mut galat: BTreeMap<String, Vec<String>> = BTreeMap::new();
    let mut tambah = |field: &str, pesan: &str| {
        galat
            .entry(field.to_owned())
            .or_default()
            .push(pesan.to_owned())
    };

    let mut baca_tanggal = |field: &str, nilai: Option<&str>| match nilai.map(str::trim) {
        None | Some("") => {
            tambah(field, "Wajib diisi.");
            None
        }
        Some(teks) => Date::parse(teks, FORMAT_TANGGAL)
            .map_err(|_| tambah(field, "Harus tanggal dengan format YYYY-MM-DD."))
            .ok(),
    };
    let dari = baca_tanggal("from", m.from.as_deref());
    let sampai = baca_tanggal("to", m.to.as_deref());

    let interval = match m.interval.as_deref().map(str::trim) {
        None | Some("") | Some("day") => Some(Interval::Day),
        Some("week") => Some(Interval::Week),
        Some("month") => Some(Interval::Month),
        Some(_) => {
            tambah("interval", "Harus salah satu dari: day, week, month.");
            None
        }
    };

    let limit = match m.limit.as_deref().map(str::trim) {
        None | Some("") => Some(10),
        Some(teks) => match teks.parse::<i64>() {
            Ok(nilai) => match (Batas { limit: nilai }).validate() {
                Ok(()) => u32::try_from(nilai).ok(),
                Err(_) => {
                    tambah("limit", "Harus antara 1 dan 50.");
                    None
                }
            },
            Err(_) => {
                tambah("limit", "Harus bilangan bulat.");
                None
            }
        },
    };

    if let (Some(d), Some(s)) = (dari, sampai) {
        if d > s {
            tambah("to", "Tidak boleh sebelum tanggal from.");
        } else if (s - d).whole_days() + 1 > MAKS_HARI {
            tambah("to", "Rentang maksimal 400 hari.");
        }
    }

    match (dari, sampai, interval, limit) {
        (Some(dari), Some(sampai), Some(interval), Some(limit)) if galat.is_empty() => {
            Ok(Parameter {
                dari,
                sampai,
                interval,
                limit,
            })
        }
        _ => Err(AppError::Validation(galat)),
    }
}
