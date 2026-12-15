-- Apply after smart_cms.sql. MySQL DDL commits automatically. Safe to run again.
ALTER TABLE smart_documents MODIFY stage ENUM('draft','review','approved') NOT NULL DEFAULT 'draft';
ALTER TABLE smart_versions MODIFY event ENUM('import','checkpoint','review','release','restore','disable','approve') NOT NULL;

CREATE TABLE IF NOT EXISTS smart_release_sections (
    version_id BIGINT UNSIGNED PRIMARY KEY,
    sections JSON NOT NULL,
    FOREIGN KEY (version_id) REFERENCES smart_versions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS smart_component_library (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    label VARCHAR(160) NOT NULL,
    document JSON NOT NULL,
    actor_id INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS smart_builder_audit (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    page_id INT NOT NULL,
    actor_id INT NOT NULL,
    event VARCHAR(24) NOT NULL,
    revision INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY page_audit (page_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
