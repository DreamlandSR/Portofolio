# Aturan Layanan: service/ (Rust)

Mewarisi aturan global dan `../AGENTS.md`.

## Stack
- Rust stable (lihat rust-toolchain.toml) · Axum · Tokio · SQLx + MySQL
- Logging: tracing · Error: thiserror (domain) + anyhow (startup)

## Perintah (jalankan dari folder service/)
- Jalankan: `cargo run`
- Format:   `cargo fmt`               (cek saja: `cargo fmt --check`)
- Lint:     `cargo clippy --all-targets -- -D warnings`
- Test:     `cargo test`
- Audit:    `cargo deny check`         (lisensi + kerentanan + sumber crate)
- Migrasi:  `sqlx migrate add -r <nama>` (wajib reversible), `sqlx migrate run`
- Sebelum menyatakan tugas selesai, jalankan fmt --check, clippy, test.

## Struktur
- `src/lib.rs`  fungsi `app()` yang membangun Router (agar bisa diuji)
- `src/main.rs` hanya startup: env, tracing, bind, serve
- `src/routes/` handler per domain · `src/error.rs` tipe error → respons HTTP
- `tests/` test integrasi memakai `app().oneshot(...)`

## Konvensi
- Query wajib `sqlx::query!` / `query_as!` dengan bind parameter.
- Error domain memakai `thiserror` dan diubah ke respons HTTP lewat `IntoResponse`;
  respons ke klien tidak memuat detail internal, detail hanya ke log.
- Input divalidasi dengan crate `validator` di setiap handler.
- Semua endpoint selain `/health` wajib memeriksa header `Authorization: Bearer <SERVICE_TOKEN>`.
- Konfigurasi dari env; secret disimpan sebagai `secrecy::SecretString`.
- Endpoint baru harus sesuai `../docs/api/openapi.yaml` (perbarui kontrak dulu).
- Format error seragam `{"error":{"code","message"}}` (lihat `openapi.yaml`).
- `app(state: AppState)` menerima state (pool, token, batas gambar); test membangun state sendiri.
- Test yang butuh DB memakai `#[sqlx::test]`; metadata query di `.sqlx/` di-commit
  (`cargo sqlx prepare`) agar CI bisa kompilasi dengan `SQLX_OFFLINE=true`.
- Kerja CPU berat (gambar) di `tokio::task::spawn_blocking` dan dibatasi semaphore; batas byte & piksel wajib.
- Service tidak menyimpan file; IP klien tidak boleh disimpan atau di-log (hanya untuk HMAC hash harian).
- Waktu disimpan dalam UTC.

## Larangan
- `unsafe` (crate memakai `#![forbid(unsafe_code)]`).
- `unwrap()` / `expect()` di jalur request (handler, service, repository).
  Boleh di test dan saat startup.
- `println!` / `dbg!`; gunakan `tracing`.
- Menyusun SQL dengan `format!`.
- Mencatat password/token/data pribadi; gunakan `#[instrument(skip(password, token))]`.
- Menambah crate tanpa memastikan crate itu ada di crates.io, aktif, dan lolos `cargo deny`.
