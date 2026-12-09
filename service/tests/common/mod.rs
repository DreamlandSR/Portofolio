//! Utilitas bersama untuk test integrasi.
#![allow(dead_code)]

use axum::{Router, body::Body, http::Request, response::Response};
use http_body_util::BodyExt;
use secrecy::SecretString;
use service::{AppState, config::ImageConfig};
use sqlx::{MySqlPool, mysql::MySqlPoolOptions};
use tower::ServiceExt;

pub const TOKEN: &str = "token-uji-0123456789abcdef0123456789";

/// State dengan pool lazy: tidak membuka koneksi sampai ada query,
/// sehingga test yang tidak menyentuh DB tidak butuh MySQL.
pub fn state_tanpa_db() -> AppState {
    state_gambar(ImageConfig::default())
}

/// Seperti [`state_tanpa_db`] tetapi dengan batas gambar khusus.
pub fn state_gambar(image: ImageConfig) -> AppState {
    let pool = MySqlPoolOptions::new()
        .connect_lazy("mysql://uji:uji@127.0.0.1:1/tidak_dipakai")
        .expect("URL uji valid");
    AppState::new(pool, SecretString::from(TOKEN), image)
}

pub fn state_dengan_db(pool: MySqlPool) -> AppState {
    AppState::new(pool, SecretString::from(TOKEN), ImageConfig::default())
}

pub fn app() -> Router {
    service::app(state_tanpa_db())
}

pub async fn kirim(app: Router, request: Request<Body>) -> Response {
    app.oneshot(request).await.expect("router tidak gagal")
}

pub async fn body_json(response: Response) -> serde_json::Value {
    let bytes = response.into_body().collect().await.unwrap().to_bytes();
    serde_json::from_slice(&bytes).expect("body berupa JSON")
}
