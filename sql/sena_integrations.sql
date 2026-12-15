CREATE TABLE IF NOT EXISTS facebook_news_sync_runs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    page_id VARCHAR(30) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    feed_revision INT UNSIGNED NOT NULL,
    trigger_kind ENUM('manual','traffic','schedule') NOT NULL,
    sync_mode ENUM('incremental','full') NOT NULL,
    outcome ENUM('updated','failed') NOT NULL,
    started_at BIGINT UNSIGNED NOT NULL,
    ended_at BIGINT UNSIGNED NOT NULL,
    fetched_count INT UNSIGNED NOT NULL DEFAULT 0,
    error_code VARCHAR(32) DEFAULT NULL,
    failure_count INT UNSIGNED NOT NULL DEFAULT 0,
    retry_at BIGINT UNSIGNED NOT NULL DEFAULT 0,
    KEY facebook_sync_page (page_id, id),
    KEY facebook_sync_revision (page_id, feed_revision, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
