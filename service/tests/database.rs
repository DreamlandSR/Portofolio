//! Membutuhkan MySQL (`DATABASE_URL`); `#[sqlx::test]` membuat database sementara per test.
mod common;

use sqlx::MySqlPool;

#[sqlx::test(migrations = "./migrations")]
async fn migrasi_berjalan_dan_tercatat(pool: MySqlPool) {
    let jumlah: i64 = sqlx::query_scalar("SELECT COUNT(*) FROM _sqlx_migrations WHERE success = 1")
        .fetch_one(&pool)
        .await
        .unwrap();

    assert!(jumlah >= 1);
}

#[sqlx::test(migrations = "./migrations")]
async fn state_dengan_pool_nyata_dapat_dipakai(pool: MySqlPool) {
    let state = common::state_dengan_db(pool);
    let satu: i32 = sqlx::query_scalar("SELECT 1")
        .fetch_one(&state.pool)
        .await
        .unwrap();

    assert_eq!(satu, 1);
}
