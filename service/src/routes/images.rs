//! `POST /v1/images/optimize` — lihat docs/api/openapi.yaml.

use std::collections::BTreeMap;

use axum::{
    Json,
    body::Bytes,
    extract::{
        Multipart, State,
        multipart::{Field, MultipartError, MultipartRejection},
    },
    http::StatusCode,
};
use base64::{Engine, engine::general_purpose::STANDARD};
use serde::Serialize;
use validator::Validate;

use crate::{
    domain::image::{self, Opsi, Varian},
    error::AppError,
    state::AppState,
};

const MAX_WIDTH_DEFAULT: u32 = 1600;
const THUMB_WIDTH_DEFAULT: u32 = 480;

#[derive(Debug, Validate)]
struct Parameter {
    #[validate(range(min = 320, max = 2560, message = "Harus antara 320 dan 2560."))]
    max_width: u32,
    #[validate(range(min = 120, max = 800, message = "Harus antara 120 dan 800."))]
    thumb_width: u32,
}

#[derive(Debug, Serialize)]
pub struct VarianJson {
    format: &'static str,
    width: u32,
    height: u32,
    size_bytes: usize,
    data_base64: String,
}

#[derive(Debug, Serialize)]
pub struct OptimizedImage {
    full: VarianJson,
    thumb: VarianJson,
}

impl From<Varian> for VarianJson {
    fn from(varian: Varian) -> Self {
        Self {
            format: "webp",
            width: varian.width,
            height: varian.height,
            size_bytes: varian.data.len(),
            data_base64: STANDARD.encode(&varian.data),
        }
    }
}

pub async fn optimize(
    State(state): State<AppState>,
    multipart: Result<Multipart, MultipartRejection>,
) -> Result<Json<OptimizedImage>, AppError> {
    let mut multipart = multipart.map_err(|_| AppError::UnsupportedMediaType)?;

    let mut file: Option<Bytes> = None;
    let mut max_width: Option<String> = None;
    let mut thumb_width: Option<String> = None;

    while let Some(field) = multipart.next_field().await.map_err(galat_multipart)? {
        match field.name() {
            Some("file") => file = Some(baca_terbatas(field, state.image.max_bytes).await?),
            Some("max_width") => max_width = Some(field.text().await.map_err(galat_multipart)?),
            Some("thumb_width") => {
                thumb_width = Some(field.text().await.map_err(galat_multipart)?);
            }
            _ => {}
        }
    }

    let mut galat: BTreeMap<String, Vec<String>> = BTreeMap::new();
    let parameter = Parameter {
        max_width: bilangan(max_width, MAX_WIDTH_DEFAULT, "max_width", &mut galat),
        thumb_width: bilangan(thumb_width, THUMB_WIDTH_DEFAULT, "thumb_width", &mut galat),
    };
    if let Err(errors) = parameter.validate() {
        for (nama, daftar) in errors.field_errors() {
            galat.entry(nama.to_string()).or_default().extend(
                daftar
                    .iter()
                    .map(|e| e.message.as_deref().unwrap_or("Tidak valid.").to_owned()),
            );
        }
    }
    let Some(file) = file else {
        galat
            .entry("file".to_owned())
            .or_default()
            .push("Wajib diisi.".to_owned());
        return Err(AppError::Validation(galat));
    };
    if !galat.is_empty() {
        return Err(AppError::Validation(galat));
    }

    // Antre giliran; bila terlalu lama, minta web mencoba lagi (503 + Retry-After).
    let izin = tokio::time::timeout(
        state.image.queue_wait,
        state.image_semaphore.clone().acquire_owned(),
    )
    .await
    .map_err(|_| AppError::Busy)?
    .map_err(|_| AppError::Internal("semaphore gambar ditutup".to_owned()))?;

    let opsi = Opsi {
        max_width: parameter.max_width,
        thumb_width: parameter.thumb_width,
        quality: state.image.webp_quality,
        max_pixels: state.image.max_pixels,
    };

    let hasil = tokio::task::spawn_blocking(move || {
        let _izin = izin;
        image::optimasi(&file, opsi)
    })
    .await
    .map_err(|e| AppError::Internal(format!("tugas gambar gagal: {e}")))??;

    Ok(Json(OptimizedImage {
        full: hasil.full.into(),
        thumb: hasil.thumb.into(),
    }))
}

/// Membaca field file per potongan dan berhenti segera bila melebihi batas.
async fn baca_terbatas(mut field: Field<'_>, batas: usize) -> Result<Bytes, AppError> {
    let mut isi = Vec::new();

    while let Some(potongan) = field.chunk().await.map_err(galat_multipart)? {
        if isi.len() + potongan.len() > batas {
            return Err(AppError::PayloadTooLarge);
        }
        isi.extend_from_slice(&potongan);
    }

    Ok(Bytes::from(isi))
}

fn bilangan(
    teks: Option<String>,
    bawaan: u32,
    nama: &str,
    galat: &mut BTreeMap<String, Vec<String>>,
) -> u32 {
    match teks.as_deref().map(str::trim) {
        None | Some("") => bawaan,
        Some(teks) => teks.parse().unwrap_or_else(|_| {
            galat
                .entry(nama.to_owned())
                .or_default()
                .push("Harus berupa bilangan bulat.".to_owned());
            bawaan
        }),
    }
}

fn galat_multipart(e: MultipartError) -> AppError {
    if e.status() == StatusCode::PAYLOAD_TOO_LARGE {
        AppError::PayloadTooLarge
    } else {
        tracing::debug!(error = %e, "body multipart tidak valid");
        AppError::Validation(BTreeMap::from([(
            "file".to_owned(),
            vec!["Body multipart tidak valid.".to_owned()],
        )]))
    }
}
