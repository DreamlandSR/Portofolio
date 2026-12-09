//! `POST /v1/events` — lihat docs/api/openapi.yaml. IP hanya dipakai untuk hash dan
//! tidak pernah disimpan maupun di-log.

use std::collections::BTreeMap;

use axum::{
    Json,
    extract::{State, rejection::JsonRejection},
    http::StatusCode,
};
use serde::Deserialize;
use serde_json::{Value, json};
use time::{Duration, OffsetDateTime, PrimitiveDateTime};
use validator::{Validate, ValidationError};

use crate::{
    domain::{referrer, user_agent, visitor},
    error::AppError,
    repo::{events, salts},
    state::AppState,
};

/// Toleransi jam web vs service untuk `occurred_at` di masa depan.
const TOLERANSI_MASA_DEPAN: Duration = Duration::minutes(5);

#[derive(Debug, Deserialize, Clone, Copy)]
#[serde(rename_all = "snake_case")]
pub enum Kind {
    Pageview,
    CvDownload,
}

impl Kind {
    fn as_str(self) -> &'static str {
        match self {
            Self::Pageview => "pageview",
            Self::CvDownload => "cv_download",
        }
    }
}

#[derive(Debug, Deserialize, Validate)]
#[serde(deny_unknown_fields)]
pub struct EventInput {
    kind: Kind,
    #[validate(
        length(min = 1, max = 255, message = "Panjang 1–255 karakter."),
        custom(function = "path_valid")
    )]
    path: String,
    #[validate(length(max = 2048, message = "Maksimal 2048 karakter."))]
    #[serde(default)]
    referrer: Option<String>,
    #[validate(length(max = 512, message = "Maksimal 512 karakter."))]
    user_agent: String,
    #[validate(ip(message = "Harus alamat IPv4 atau IPv6."))]
    ip: String,
    #[serde(default, with = "time::serde::rfc3339::option")]
    occurred_at: Option<OffsetDateTime>,
}

fn path_valid(path: &str) -> Result<(), ValidationError> {
    if path.starts_with('/') && !path.contains(['?', '#']) && !path.chars().any(char::is_control) {
        Ok(())
    } else {
        Err(ValidationError::new("path")
            .with_message("Harus diawali \"/\", tanpa query string atau fragmen.".into()))
    }
}

pub async fn record(
    State(state): State<AppState>,
    input: Result<Json<EventInput>, JsonRejection>,
) -> Result<(StatusCode, Json<Value>), AppError> {
    // Pesan galat generik: isi body (yang memuat IP) tidak dipantulkan atau di-log.
    let Json(input) = input.map_err(|_| {
        galat(
            "body",
            "JSON tidak valid, field wajib hilang, atau ada field yang tidak dikenal.",
        )
    })?;

    let mut daftar_galat = galat_validasi(&input);
    let sekarang = OffsetDateTime::now_utc();
    let terjadi = input
        .occurred_at
        .map_or(sekarang, |t| t.to_offset(time::UtcOffset::UTC));
    let paling_lama = sekarang - Duration::days(i64::from(state.events.retention_days));
    if terjadi > sekarang + TOLERANSI_MASA_DEPAN || terjadi < paling_lama {
        daftar_galat
            .entry("occurred_at".to_owned())
            .or_default()
            .push("Di luar rentang yang diterima (masa retensi s.d. 5 menit ke depan).".to_owned());
    }
    if !daftar_galat.is_empty() {
        return Err(AppError::Validation(daftar_galat));
    }

    if user_agent::is_bot(&input.user_agent) {
        return Ok((StatusCode::ACCEPTED, Json(json!({ "recorded": false }))));
    }

    let salt = salts::untuk_hari(&state.pool, terjadi.date()).await?;
    let referrer_host = referrer::host(input.referrer.as_deref(), &state.events.site_hosts);

    events::simpan(
        &state.pool,
        &events::EventBaru {
            kind: input.kind.as_str(),
            path: &input.path,
            referrer_host: referrer_host.as_deref(),
            device: user_agent::device(&input.user_agent),
            browser: user_agent::browser(&input.user_agent),
            visitor_hash: visitor::hash(&salt, &input.ip, &input.user_agent),
            occurred_at: PrimitiveDateTime::new(terjadi.date(), terjadi.time()),
        },
    )
    .await?;

    Ok((StatusCode::ACCEPTED, Json(json!({ "recorded": true }))))
}

fn galat_validasi(input: &EventInput) -> BTreeMap<String, Vec<String>> {
    let mut hasil: BTreeMap<String, Vec<String>> = BTreeMap::new();
    if let Err(errors) = input.validate() {
        for (nama, daftar) in errors.field_errors() {
            hasil.entry(nama.to_string()).or_default().extend(
                daftar
                    .iter()
                    .map(|e| e.message.as_deref().unwrap_or("Tidak valid.").to_owned()),
            );
        }
    }
    hasil
}

fn galat(field: &str, pesan: &str) -> AppError {
    AppError::Validation(BTreeMap::from([(field.to_owned(), vec![pesan.to_owned()])]))
}
