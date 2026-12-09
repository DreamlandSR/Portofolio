//! Penyimpanan event kunjungan. Tidak ada kolom IP.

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
    .execute(pool)
    .await?;

    Ok(())
}

/// Menghapus event yang `occurred_on`-nya sebelum `batas`.
pub async fn hapus_sebelum(pool: &MySqlPool, batas: Date) -> Result<u64, sqlx::Error> {
    Ok(
        sqlx::query!("DELETE FROM events WHERE occurred_on < ?", batas)
            .execute(pool)
            .await?
            .rows_affected(),
    )
}
