//! Salt harian untuk hash pengunjung.

use sqlx::MySqlPool;
use time::{Date, OffsetDateTime};

use crate::domain::visitor::{self, Salt};

/// Salt untuk `hari` (UTC). Aman dari race: beberapa request bersamaan mencoba
/// `INSERT IGNORE` salt acak masing-masing, lalu semuanya membaca salt yang menang.
pub async fn untuk_hari(pool: &MySqlPool, hari: Date) -> Result<Salt, sqlx::Error> {
    let calon = visitor::salt_baru();
    let sekarang = OffsetDateTime::now_utc();
    let waktu = time::PrimitiveDateTime::new(sekarang.date(), sekarang.time());

    sqlx::query!(
        "INSERT IGNORE INTO daily_salts (day, salt, created_at) VALUES (?, ?, ?)",
        hari,
        &calon[..],
        waktu,
    )
    .execute(pool)
    .await?;

    let baris = sqlx::query!("SELECT salt FROM daily_salts WHERE day = ?", hari)
        .fetch_one(pool)
        .await?;

    baris
        .salt
        .try_into()
        .map_err(|_| sqlx::Error::Decode("panjang salt tidak 32 byte".into()))
}

/// Menghapus semua salt selain hari ini (hash lama tidak bisa dihitung ulang).
pub async fn hapus_selain(pool: &MySqlPool, hari: Date) -> Result<u64, sqlx::Error> {
    Ok(sqlx::query!("DELETE FROM daily_salts WHERE day <> ?", hari)
        .execute(pool)
        .await?
        .rows_affected())
}
