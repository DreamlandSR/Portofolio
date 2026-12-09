-- Event kunjungan & unduhan CV (docs/ARSITEKTUR.md §5.2). Tidak ada kolom IP.
CREATE TABLE events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    kind ENUM('pageview', 'cv_download') NOT NULL,
    path VARCHAR(255) NOT NULL,
    referrer_host VARCHAR(255) NULL,
    device ENUM('desktop', 'mobile', 'tablet', 'other') NOT NULL,
    browser VARCHAR(32) NOT NULL,
    country CHAR(2) NULL,
    visitor_hash BINARY(32) NOT NULL,
    occurred_at DATETIME NOT NULL,
    occurred_on DATE AS (DATE(occurred_at)) STORED,
    INDEX events_occurred_on_kind (occurred_on, kind),
    INDEX events_kind_occurred_on_path (kind, occurred_on, path),
    INDEX events_occurred_on_visitor (occurred_on, visitor_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Salt acak per hari (UTC); hanya baris hari ini dipertahankan oleh tugas retensi.
CREATE TABLE daily_salts (
    day DATE NOT NULL PRIMARY KEY,
    salt BINARY(32) NOT NULL,
    created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
