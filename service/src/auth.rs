//! Autentikasi web → service: `Authorization: Bearer <SERVICE_TOKEN>`.

use axum::{
    extract::{Request, State},
    http::header::AUTHORIZATION,
    middleware::Next,
    response::Response,
};
use secrecy::ExposeSecret;
use subtle::ConstantTimeEq;

use crate::{error::AppError, state::AppState};

/// Menolak request tanpa token yang benar dengan `401`. Perbandingan token
/// dilakukan constant-time agar tidak bocor lewat waktu respons.
pub async fn wajib_token(
    State(state): State<AppState>,
    request: Request,
    next: Next,
) -> Result<Response, AppError> {
    let token = request
        .headers()
        .get(AUTHORIZATION)
        .and_then(|nilai| nilai.to_str().ok())
        .and_then(|nilai| nilai.split_once(' '))
        .filter(|(skema, _)| skema.eq_ignore_ascii_case("bearer"))
        .map(|(_, token)| token.trim());

    let cocok = token.is_some_and(|token| {
        bool::from(
            token
                .as_bytes()
                .ct_eq(state.token.expose_secret().as_bytes()),
        )
    });

    if !cocok {
        return Err(AppError::Unauthorized);
    }

    Ok(next.run(request).await)
}
