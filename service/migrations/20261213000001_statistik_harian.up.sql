-- Ringkasan harian untuk /v1/stats (docs/ARSITEKTUR.md §5.2): agregasi langsung dari
-- `events` terlalu lambat untuk rentang panjang (>10 s untuk 1 juta baris). Diperbarui
-- bersama setiap event; `events` tetap sumber data mentah.

CREATE TABLE daily_stats (
    day DATE NOT NULL PRIMARY KEY,
    pageviews INT UNSIGNED NOT NULL DEFAULT 0,
    unique_visitors INT UNSIGNED NOT NULL DEFAULT 0,
    cv_downloads INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pengunjung (hash harian) yang sudah tercatat per hari; INSERT IGNORE menentukan "baru".
CREATE TABLE daily_visitors (
    day DATE NOT NULL,
    visitor_hash BINARY(32) NOT NULL,
    PRIMARY KEY (day, visitor_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jumlah pageview per dimensi per hari. `value` biner agar path beda huruf tidak bergabung;
-- referrer NULL (langsung) disimpan sebagai string kosong.
CREATE TABLE daily_dimensions (
    dimension ENUM('path', 'referrer', 'device', 'browser', 'country') NOT NULL,
    day DATE NOT NULL,
    value VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
    pageviews INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (dimension, day, value)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Isi dari event yang sudah ada.
INSERT INTO daily_visitors (day, visitor_hash)
SELECT DISTINCT occurred_on, visitor_hash FROM events WHERE kind = 'pageview';

INSERT INTO daily_stats (day, pageviews, unique_visitors, cv_downloads)
SELECT occurred_on,
       SUM(kind = 'pageview'),
       COUNT(DISTINCT IF(kind = 'pageview', visitor_hash, NULL)),
       SUM(kind = 'cv_download')
FROM events
GROUP BY occurred_on;

INSERT INTO daily_dimensions (dimension, day, value, pageviews)
SELECT 'path', occurred_on, path COLLATE utf8mb4_bin, COUNT(*) FROM events WHERE kind = 'pageview' GROUP BY occurred_on, path COLLATE utf8mb4_bin
UNION ALL
SELECT 'referrer', occurred_on, IFNULL(referrer_host, '') COLLATE utf8mb4_bin, COUNT(*) FROM events WHERE kind = 'pageview' GROUP BY occurred_on, IFNULL(referrer_host, '') COLLATE utf8mb4_bin
UNION ALL
SELECT 'device', occurred_on, CAST(device AS CHAR) COLLATE utf8mb4_bin, COUNT(*) FROM events WHERE kind = 'pageview' GROUP BY occurred_on, device
UNION ALL
SELECT 'browser', occurred_on, browser COLLATE utf8mb4_bin, COUNT(*) FROM events WHERE kind = 'pageview' GROUP BY occurred_on, browser COLLATE utf8mb4_bin
UNION ALL
SELECT 'country', occurred_on, country COLLATE utf8mb4_bin, COUNT(*) FROM events WHERE kind = 'pageview' AND country IS NOT NULL GROUP BY occurred_on, country COLLATE utf8mb4_bin;
