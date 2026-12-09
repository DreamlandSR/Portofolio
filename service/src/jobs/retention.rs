//! Retensi data (docs/ARSITEKTUR.md K-12): hapus event lebih tua dari
//! `EVENTS_RETENTION_DAYS` dan semua salt selain hari ini (UTC).

use std::time::Duration as StdDuration;

use sqlx::MySqlPool;
use time::{Date, Duration, OffsetDateTime};

use crate::repo::{events, salts};

/// Dijalankan setiap jam agar salt kemarin terhapus paling lambat ±1 jam setelah tengah malam UTC.
pub const INTERVAL: StdDuration = StdDuration::from_secs(60 * 60);

#[derive(Debug, PartialEq, Eq)]
pub struct Hasil {
    pub event_dihapus: u64,
    pub salt_dihapus: u64,
}

pub async fn jalankan_sekali(
    pool: &MySqlPool,
    retention_days: u32,
    hari_ini: Date,
) -> Result<Hasil, sqlx::Error> {
    let batas = hari_ini - Duration::days(i64::from(retention_days));

    Ok(Hasil {
        event_dihapus: events::hapus_sebelum(pool, batas).await?,
        salt_dihapus: salts::hapus_selain(pool, hari_ini).await?,
    })
}

/// Menjalankan retensi segera lalu setiap `INTERVAL`, selamanya (dipanggil dari `main`).
pub fn mulai(pool: MySqlPool, retention_days: u32) -> tokio::task::JoinHandle<()> {
    tokio::spawn(async move {
        let mut jadwal = tokio::time::interval(INTERVAL);
        jadwal.set_missed_tick_behavior(tokio::time::MissedTickBehavior::Delay);
        loop {
            jadwal.tick().await;
            match jalankan_sekali(&pool, retention_days, OffsetDateTime::now_utc().date()).await {
                Ok(hasil) => tracing::info!(
                    event = hasil.event_dihapus,
                    salt = hasil.salt_dihapus,
                    "retensi selesai"
                ),
                Err(e) => tracing::error!(error = %e, "retensi gagal"),
            }
        }
    })
}
