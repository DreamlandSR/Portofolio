//! Penyimpanan event kunjungan. Tidak ada kolom IP.
//!
//! Setiap event juga memperbarui ringkasan harian (`daily_stats`, `daily_visitors`,
//! `daily_dimensions`) dalam transaksi yang sama, sehingga `/v1/stats` cukup membaca
//! ringkasan (cepat untuk rentang 400 hari) dan tidak pernah berbeda dengan `events`.

use sqlx::MySqlPool;
use time::{Date, PrimitiveDateTime};

use crate::domain::user_agent::Device;

pub struct EventBaru<'a> {
    pub kind: &'a str,
    pub path: &'a str,
    pub referrer_host: Option<&'a str>,
    pub device: Device,
    pub browser: &'a str,
    pub visitor_hash: [u8; 32],
    pub occurred_at: PrimitiveDateTime,
}

pub async fn simpan(pool: &MySqlPool, event: &EventBaru<'_>) -> Result<(), sqlx::Error> {
    let hari = event.occurred_at.date();
    let mut tx = pool.begin().await?;

    sqlx::query!(
        "INSERT INTO events (kind, path, referrer_host, device, browser, visitor_hash, occurred_at)
         VALUES (?, ?, ?, ?, ?, ?, ?)",
        event.kind,
        event.path,
        event.referrer_host,
        event.device.as_str(),
        event.browser,
        &event.visitor_hash[..],
        event.occurred_at,
    )
    .execute(&mut *tx)
    .await?;

    if event.kind == "cv_download" {
        sqlx::query!(
            "INSERT INTO daily_stats (day, cv_downloads) VALUES (?, 1)
             ON DUPLICATE KEY UPDATE cv_downloads = cv_downloads + 1",
            hari,
        )
        .execute(&mut *tx)
        .await?;

        return tx.commit().await;
    }

    // Pengunjung baru hari ini bila baris (hari, hash) belum ada (aman dari race lewat PK).
    let baru = sqlx::query!(
        "INSERT IGNORE INTO daily_visitors (day, visitor_hash) VALUES (?, ?)",
        hari,
        &event.visitor_hash[..],
    )
    .execute(&mut *tx)
    .await?
    .rows_affected();

    sqlx::query!(
        "INSERT INTO daily_stats (day, pageviews, unique_visitors) VALUES (?, 1, ?)
         ON DUPLICATE KEY UPDATE pageviews = pageviews + 1, unique_visitors = unique_visitors + VALUES(unique_visitors)",
        hari,
        baru,
    )
    .execute(&mut *tx)
    .await?;

    sqlx::query!(
        "INSERT INTO daily_dimensions (dimension, day, value, pageviews) VALUES
             ('path', ?, ?, 1), ('referrer', ?, ?, 1), ('device', ?, ?, 1), ('browser', ?, ?, 1)
         ON DUPLICATE KEY UPDATE pageviews = pageviews + 1",
        hari,
        event.path,
        hari,
        event.referrer_host.unwrap_or(""),
        hari,
        event.device.as_str(),
        hari,
        event.browser,
    )
    .execute(&mut *tx)
    .await?;

    tx.commit().await
}

/// Menghapus event dan ringkasan harian yang tanggalnya sebelum `batas`.
pub async fn hapus_sebelum(pool: &MySqlPool, batas: Date) -> Result<u64, sqlx::Error> {
    let mut tx = pool.begin().await?;

    let event = sqlx::query!("DELETE FROM events WHERE occurred_on < ?", batas)
        .execute(&mut *tx)
        .await?
        .rows_affected();
    sqlx::query!("DELETE FROM daily_stats WHERE day < ?", batas)
        .execute(&mut *tx)
        .await?;
    sqlx::query!("DELETE FROM daily_visitors WHERE day < ?", batas)
        .execute(&mut *tx)
        .await?;
    sqlx::query!(
        "DELETE FROM daily_dimensions WHERE dimension IN ('path', 'referrer', 'device', 'browser', 'country') AND day < ?",
        batas
    )
    .execute(&mut *tx)
    .await?;

    tx.commit().await?;
    Ok(event)
}
