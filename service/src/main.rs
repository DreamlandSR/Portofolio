#![forbid(unsafe_code)]

use std::time::Duration;

use anyhow::Context;
use secrecy::ExposeSecret;
use service::{AppState, config::Config};
use sqlx::mysql::MySqlPoolOptions;

#[tokio::main]
async fn main() -> anyhow::Result<()> {
    dotenvy::dotenv().ok();
    tracing_subscriber::fmt()
        .with_env_filter(tracing_subscriber::EnvFilter::from_default_env())
        .init();

    let config = Config::from_env().context("konfigurasi tidak valid")?;

    let pool = MySqlPoolOptions::new()
        .max_connections(5)
        .acquire_timeout(Duration::from_secs(5))
        .connect(config.database_url.expose_secret())
        .await
        .context("gagal terhubung ke database")?;

    sqlx::migrate!("./migrations")
        .run(&pool)
        .await
        .context("gagal menjalankan migrasi")?;

    service::jobs::retention::mulai(pool.clone(), config.events.retention_days);

    let listener = tokio::net::TcpListener::bind(config.addr)
        .await
        .with_context(|| format!("gagal bind ke {}", config.addr))?;
    tracing::info!(addr = %config.addr, "service berjalan");

    axum::serve(
        listener,
        service::app(
            AppState::new(pool, config.service_token, config.image).with_events(config.events),
        ),
    )
    .with_graceful_shutdown(async {
        tokio::signal::ctrl_c().await.ok();
        tracing::info!("service berhenti");
    })
    .await?;

    Ok(())
}
