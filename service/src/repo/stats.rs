//! Query statistik dari ringkasan harian (`daily_stats`, `daily_dimensions`), bukan dari
//! `events` mentah: rentang 400 hari tetap cepat walau jumlah event besar.

use std::collections::BTreeMap;

use sqlx::MySqlPool;
use time::Date;

use crate::domain::stats::Harian;

pub struct Jumlah<K> {
    pub kunci: K,
    pub pageviews: u64,
}

#[derive(Clone, Copy)]
pub enum Dimensi {
    Path,
    Referrer,
    Device,
    Browser,
    Country,
}

impl Dimensi {
    fn as_str(self) -> &'static str {
        match self {
            Self::Path => "path",
            Self::Referrer => "referrer",
            Self::Device => "device",
            Self::Browser => "browser",
            Self::Country => "country",
        }
    }
}

fn n(x: i64) -> u64 {
    u64::try_from(x).unwrap_or(0)
}

/// Pageview dan pengunjung unik per hari dalam rentang (inklusif).
pub async fn harian(
    pool: &MySqlPool,
    dari: Date,
    sampai: Date,
) -> Result<BTreeMap<Date, Harian>, sqlx::Error> {
    let baris = sqlx::query!(
        r#"SELECT day AS "hari!: Date", pageviews AS "pageviews!: i64", unique_visitors AS "unik!: i64"
           FROM daily_stats
           WHERE day BETWEEN ? AND ? AND pageviews > 0"#,
        dari,
        sampai,
    )
    .fetch_all(pool)
    .await?;

    Ok(baris
        .into_iter()
        .map(|b| {
            (
                b.hari,
                Harian {
                    pageviews: n(b.pageviews),
                    unique_visitors: n(b.unik),
                },
            )
        })
        .collect())
}

pub async fn unduhan_cv(pool: &MySqlPool, dari: Date, sampai: Date) -> Result<u64, sqlx::Error> {
    let jumlah = sqlx::query_scalar!(
        r#"SELECT CAST(COALESCE(SUM(cv_downloads), 0) AS SIGNED) AS "jumlah!: i64" FROM daily_stats WHERE day BETWEEN ? AND ?"#,
        dari,
        sampai,
    )
    .fetch_one(pool)
    .await?;

    Ok(n(jumlah))
}

/// Daftar teratas satu dimensi: jumlah terbanyak lalu nilai (stabil). `batas = None` = semua.
pub async fn teratas(
    pool: &MySqlPool,
    dimensi: Dimensi,
    dari: Date,
    sampai: Date,
    batas: Option<u32>,
) -> Result<Vec<Jumlah<String>>, sqlx::Error> {
    let baris = sqlx::query!(
        r#"SELECT value AS "nilai!: String", CAST(SUM(pageviews) AS SIGNED) AS "pageviews!: i64"
           FROM daily_dimensions
           WHERE dimension = ? AND day BETWEEN ? AND ?
           GROUP BY value
           ORDER BY 2 DESC, value ASC
           LIMIT ?"#,
        dimensi.as_str(),
        dari,
        sampai,
        batas.unwrap_or(u32::MAX),
    )
    .fetch_all(pool)
    .await?;

    Ok(baris
        .into_iter()
        .map(|b| Jumlah {
            kunci: b.nilai,
            pageviews: n(b.pageviews),
        })
        .collect())
}
