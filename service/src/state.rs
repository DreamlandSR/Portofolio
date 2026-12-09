//! State bersama yang dibagikan ke semua handler.

use std::sync::Arc;

use secrecy::SecretString;
use sqlx::MySqlPool;
use tokio::sync::Semaphore;

use crate::config::{EventsConfig, ImageConfig};

#[derive(Clone)]
pub struct AppState {
    pub pool: MySqlPool,
    pub token: Arc<SecretString>,
    pub image: ImageConfig,
    /// Membatasi jumlah proses gambar paralel (`IMAGE_CONCURRENCY`).
    pub image_semaphore: Arc<Semaphore>,
    pub events: Arc<EventsConfig>,
}

impl AppState {
    pub fn new(pool: MySqlPool, token: SecretString, image: ImageConfig) -> Self {
        Self {
            pool,
            token: Arc::new(token),
            image_semaphore: Arc::new(Semaphore::new(image.concurrency)),
            image,
            events: Arc::new(EventsConfig::default()),
        }
    }

    #[must_use]
    pub fn with_events(mut self, events: EventsConfig) -> Self {
        self.events = Arc::new(events);
        self
    }
}
