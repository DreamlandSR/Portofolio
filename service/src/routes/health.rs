/// `GET /health` — publik (tanpa token), untuk pemantauan.
pub async fn health() -> &'static str {
    "ok"
}
