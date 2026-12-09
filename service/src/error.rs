//! Error domain → respons HTTP dengan format seragam `{"error":{"code","message"}}`
//! (lihat `components.schemas.Error` di docs/api/openapi.yaml). Detail internal hanya ke log.

use std::collections::BTreeMap;

use axum::{
    Json,
    http::{HeaderValue, StatusCode, header::RETRY_AFTER},
    response::{IntoResponse, Response},
};
use serde_json::json;

use crate::domain::image::ImageError;

/// Saran jeda (detik) untuk header `Retry-After` pada `503 busy`.
pub const RETRY_AFTER_DETIK: u32 = 2;

#[derive(Debug, thiserror::Error)]
pub enum AppError {
    #[error("tidak diizinkan")]
    Unauthorized,
    #[error("tidak ditemukan")]
    NotFound,
    #[error("input tidak valid")]
    Validation(BTreeMap<String, Vec<String>>),
    #[error("ukuran melebihi batas")]
    PayloadTooLarge,
    #[error("format tidak didukung")]
    UnsupportedMediaType,
    #[error("service sibuk")]
    Busy,
    #[error("kesalahan basis data: {0}")]
    Database(#[from] sqlx::Error),
    #[error("kesalahan internal: {0}")]
    Internal(String),
}

impl AppError {
    fn status_kode_pesan(&self) -> (StatusCode, &'static str, &'static str) {
        match self {
            Self::Unauthorized => (StatusCode::UNAUTHORIZED, "unauthorized", "Tidak diizinkan."),
            Self::NotFound => (StatusCode::NOT_FOUND, "not_found", "Tidak ditemukan."),
            Self::Validation(_) => (
                StatusCode::UNPROCESSABLE_ENTITY,
                "validation_failed",
                "Input tidak valid.",
            ),
            Self::PayloadTooLarge => (
                StatusCode::PAYLOAD_TOO_LARGE,
                "payload_too_large",
                "Ukuran file melebihi batas.",
            ),
            Self::UnsupportedMediaType => (
                StatusCode::UNSUPPORTED_MEDIA_TYPE,
                "unsupported_media_type",
                "Format gambar tidak didukung atau file rusak.",
            ),
            Self::Busy => (
                StatusCode::SERVICE_UNAVAILABLE,
                "busy",
                "Service sedang sibuk, coba lagi.",
            ),
            Self::Database(_) | Self::Internal(_) => (
                StatusCode::INTERNAL_SERVER_ERROR,
                "internal_error",
                "Terjadi kesalahan.",
            ),
        }
    }
}

impl IntoResponse for AppError {
    fn into_response(self) -> Response {
        let (status, code, message) = self.status_kode_pesan();

        if status.is_server_error() {
            // Detail (mis. pesan SQL) hanya di log, tidak ke klien.
            tracing::error!(error = %self, "permintaan gagal");
        }

        let mut error = json!({ "code": code, "message": message });
        if let Self::Validation(fields) = &self {
            error["fields"] = json!(fields);
        }

        let mut respons = (status, Json(json!({ "error": error }))).into_response();
        if matches!(self, Self::Busy) {
            respons
                .headers_mut()
                .insert(RETRY_AFTER, HeaderValue::from(RETRY_AFTER_DETIK));
        }

        respons
    }
}

impl From<ImageError> for AppError {
    fn from(e: ImageError) -> Self {
        match e {
            ImageError::FormatTidakDidukung | ImageError::Rusak(_) => {
                tracing::debug!(error = %e, "gambar ditolak");
                Self::UnsupportedMediaType
            }
            ImageError::ResolusiTerlaluBesar(_) => Self::PayloadTooLarge,
            ImageError::Encode(pesan) => Self::Internal(pesan),
        }
    }
}
