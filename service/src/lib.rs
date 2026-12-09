#![forbid(unsafe_code)]

pub mod auth;
pub mod config;
pub mod domain;
pub mod error;
pub mod jobs;
pub mod repo;
pub mod routes;
pub mod state;

use std::time::Duration;

use axum::{
    Router,
    extract::DefaultBodyLimit,
    http::StatusCode,
    middleware,
    routing::{get, post},
};
use tower_http::{timeout::TimeoutLayer, trace::TraceLayer};

pub use state::AppState;

/// Batas body default untuk semua endpoint selain gambar.
pub const BATAS_BODY_DEFAULT: usize = 64 * 1024;

/// Ruang tambahan di atas `IMAGE_MAX_BYTES` untuk header multipart dan field lain.
pub const RUANG_MULTIPART: usize = 1024 * 1024;

/// Batas waktu per request (docs/api/openapi.yaml: 408 bila terlampaui).
pub const BATAS_WAKTU_REQUEST: Duration = Duration::from_secs(30);

/// Membangun router aplikasi. Dipisah dari `main` agar bisa diuji di `tests/`.
pub fn app(state: AppState) -> Router {
    let v1 = Router::new()
        .route("/events", post(routes::events::record))
        .route("/stats", get(routes::stats::stats))
        .route(
            "/images/optimize",
            post(routes::images::optimize).layer(DefaultBodyLimit::max(
                state.image.max_bytes.saturating_add(RUANG_MULTIPART),
            )),
        )
        .fallback(routes::tidak_ditemukan)
        .layer(middleware::from_fn_with_state(
            state.clone(),
            auth::wajib_token,
        ));

    Router::new()
        .route("/health", get(routes::health::health))
        .nest("/v1", v1)
        .fallback(routes::tidak_ditemukan)
        .layer(DefaultBodyLimit::max(BATAS_BODY_DEFAULT))
        .layer(TimeoutLayer::with_status_code(
            StatusCode::REQUEST_TIMEOUT,
            BATAS_WAKTU_REQUEST,
        ))
        .layer(TraceLayer::new_for_http())
        .with_state(state)
}
