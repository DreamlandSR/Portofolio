mod common;

use axum::{
    body::Body,
    http::{Request, StatusCode, header::AUTHORIZATION},
};
use serde_json::json;

fn get_v1(path: &str, authorization: Option<&str>) -> Request<Body> {
    let mut builder = Request::builder().uri(format!("/v1{path}"));
    if let Some(nilai) = authorization {
        builder = builder.header(AUTHORIZATION, nilai);
    }
    builder.body(Body::empty()).unwrap()
}

async fn harus_401(authorization: Option<&str>) {
    let res = common::kirim(common::app(), get_v1("/apa-saja", authorization)).await;

    assert_eq!(res.status(), StatusCode::UNAUTHORIZED);
    assert_eq!(
        common::body_json(res).await,
        json!({ "error": { "code": "unauthorized", "message": "Tidak diizinkan." } })
    );
}

#[tokio::test]
async fn tanpa_header_authorization_ditolak() {
    harus_401(None).await;
}

#[tokio::test]
async fn token_salah_ditolak() {
    harus_401(Some("Bearer token-salah-0123456789abcdef0123456789")).await;
}

#[tokio::test]
async fn token_benar_dengan_skema_lain_ditolak() {
    harus_401(Some(&format!("Basic {}", common::TOKEN))).await;
}

#[tokio::test]
async fn awalan_token_saja_ditolak() {
    harus_401(Some(&format!("Bearer {}", &common::TOKEN[..10]))).await;
}

#[tokio::test]
async fn token_benar_ke_route_tidak_dikenal_mendapat_404() {
    let auth = format!("Bearer {}", common::TOKEN);
    let res = common::kirim(common::app(), get_v1("/apa-saja", Some(&auth))).await;

    assert_eq!(res.status(), StatusCode::NOT_FOUND);
    assert_eq!(
        common::body_json(res).await,
        json!({ "error": { "code": "not_found", "message": "Tidak ditemukan." } })
    );
}

#[tokio::test]
async fn skema_bearer_tidak_peka_huruf_besar() {
    let auth = format!("bearer {}", common::TOKEN);
    let res = common::kirim(common::app(), get_v1("/apa-saja", Some(&auth))).await;

    assert_eq!(res.status(), StatusCode::NOT_FOUND);
}

#[tokio::test]
async fn route_di_luar_v1_mendapat_404_json() {
    let res = common::kirim(
        common::app(),
        Request::builder()
            .uri("/tidak-ada")
            .body(Body::empty())
            .unwrap(),
    )
    .await;

    assert_eq!(res.status(), StatusCode::NOT_FOUND);
    assert_eq!(common::body_json(res).await["error"]["code"], "not_found");
}
