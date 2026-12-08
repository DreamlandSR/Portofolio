//! State bersama yang dibagikan ke semua handler.

use std::sync::Arc;

use secrecy::SecretString;
use sqlx::MySqlPool;

#[derive(Clone)]
pub struct AppState {
    pub pool: MySqlPool,
    pub token: Arc<SecretString>,
}

impl AppState {
    pub fn new(pool: MySqlPool, token: SecretString) -> Self {
        Self {
            pool,
            token: Arc::new(token),
        }
    }
}
