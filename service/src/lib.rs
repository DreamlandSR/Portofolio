#![forbid(unsafe_code)]

pub mod auth;
pub mod config;
pub mod error;
pub mod routes;
pub mod state;

use std::time::Duration;

use axum::{Router, extract::DefaultBodyLimit, http::StatusCode, middleware, routing::get};
use tower_http::{timeout::TimeoutLayer, trace::TraceLayer};

pub use state::AppState;

/// Batas body default; endpoint gambar menaikkan batasnya sendiri (T-08a).
pub const BATAS_BODY_DEFAULT: usize = 64 * 1024;

/// Batas waktu per request (docs/api/openapi.yaml: 408 bila terlampaui).
pub const BATAS_WAKTU_REQUEST: Duration = Duration::from_secs(30);

/// Membangun router aplikasi. Dipisah dari `main` agar bisa diuji di `tests/`.
pub fn app(state: AppState) -> Router {
    let v1 = Router::new()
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
