#![forbid(unsafe_code)]

use axum::{Router, routing::get};
use tower_http::trace::TraceLayer;

/// Membangun router aplikasi. Dipisah dari `main` agar bisa diuji di `tests/`.
pub fn app() -> Router {
    Router::new()
        .route("/health", get(health))
        .layer(TraceLayer::new_for_http())
}

async fn health() -> &'static str {
    "ok"
}
