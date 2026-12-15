CREATE TABLE IF NOT EXISTS sena_account_access (
    user_id INT PRIMARY KEY,
    disabled_at TIMESTAMP NULL DEFAULT NULL,
    session_version INT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT sena_account_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sena_operator_audit (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_id INT NOT NULL,
    event VARCHAR(48) NOT NULL,
    subject_id INT NULL,
    detail VARCHAR(255) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY by_actor (actor_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sena_request_tracking (
    request_id INT PRIMARY KEY,
    code_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    UNIQUE KEY by_code_hash (code_hash),
    CONSTRAINT sena_tracking_request FOREIGN KEY (request_id) REFERENCES contact_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sena_rate_windows (
    scope_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    window_start BIGINT UNSIGNED NOT NULL,
    requests INT UNSIGNED NOT NULL,
    KEY by_window (window_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
