//! Handler per domain. Endpoint `/v1/*` ditambahkan per tugas (T-08a, T-16a, T-17a).

pub mod events;
pub mod health;
pub mod images;
pub mod stats;

use crate::error::AppError;

/// Fallback untuk route yang tidak dikenal.
pub async fn tidak_ditemukan() -> AppError {
    AppError::NotFound
}
