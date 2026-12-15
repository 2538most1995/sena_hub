CREATE TABLE IF NOT EXISTS smart_documents (
    page_id INT PRIMARY KEY,
    draft JSON NOT NULL,
    legacy_sections JSON NOT NULL,
    revision INT UNSIGNED NOT NULL DEFAULT 1,
    stage ENUM('draft','review') NOT NULL DEFAULT 'draft',
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (page_id) REFERENCES cms_pages(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS smart_versions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    page_id INT NOT NULL,
    document JSON NOT NULL,
    event ENUM('import','checkpoint','review','release','restore','disable') NOT NULL,
    actor_id INT NOT NULL,
    starts_at DATETIME DEFAULT NULL,
    expires_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY page_timeline (page_id, id),
    KEY page_release (page_id, starts_at, id),
    FOREIGN KEY (page_id) REFERENCES smart_documents(page_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS smart_change_limits (
    actor_id INT PRIMARY KEY,
    window_start BIGINT NOT NULL,
    requests INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS smart_content_types (
    slug VARCHAR(64) PRIMARY KEY,
    label VARCHAR(160) NOT NULL,
    fields JSON NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS smart_content_entries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type_slug VARCHAR(64) NOT NULL,
    title VARCHAR(250) NOT NULL,
    category VARCHAR(120) NOT NULL DEFAULT '',
    fiscal_year VARCHAR(20) NOT NULL DEFAULT '',
    fields JSON NOT NULL,
    is_published TINYINT NOT NULL DEFAULT 0,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY public_content (type_slug, is_published, category, fiscal_year, id),
    FOREIGN KEY (type_slug) REFERENCES smart_content_types(slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS smart_sources (
    slug VARCHAR(64) PRIMARY KEY,
    url VARCHAR(1000) NOT NULL,
    mapping JSON NOT NULL,
    items JSON DEFAULT NULL,
    refreshed_at DATETIME DEFAULT NULL,
    problem VARCHAR(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO smart_content_types (slug,label,fields)
SELECT modules.slug,modules.label,JSON_OBJECT(
    'summary',JSON_OBJECT('label','รายละเอียด','type','textarea','default','','choices',JSON_OBJECT()),
    'url',JSON_OBJECT('label','ลิงก์รายละเอียดหรือเอกสาร','type','url','default','','choices',JSON_OBJECT()),
    'image',JSON_OBJECT('label','URL รูปภาพ','type','url','default','','choices',JSON_OBJECT()),
    'alt',JSON_OBJECT('label','คำอธิบายรูปภาพ','type','text','default','','choices',JSON_OBJECT())
)
FROM (
    SELECT 'personnel' AS slug,'บุคลากร' AS label
    UNION ALL SELECT 'learning-centers','ศูนย์การเรียนรู้ระดับตำบล'
    UNION ALL SELECT 'courses','หลักสูตร'
    UNION ALL SELECT 'projects','โครงการ'
    UNION ALL SELECT 'learning-resources','แหล่งเรียนรู้'
    UNION ALL SELECT 'procurement','จัดซื้อจัดจ้าง'
    UNION ALL SELECT 'budget','งบประมาณ'
    UNION ALL SELECT 'open-data','ข้อมูลเปิด'
    UNION ALL SELECT 'ita','ผลประเมิน ITA'
    UNION ALL SELECT 'oit','ข้อมูล OIT'
) AS modules;
