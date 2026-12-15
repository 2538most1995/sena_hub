-- =====================================================
-- ตาราง menus - ระบบจัดการเมนูเว็บไซต์
-- =====================================================

CREATE TABLE IF NOT EXISTS menus (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parent_id INT DEFAULT NULL,
    title VARCHAR(255) NOT NULL,
    url VARCHAR(500) DEFAULT '#',
    type ENUM('link','dropdown') DEFAULT 'link',
    icon VARCHAR(50) DEFAULT NULL,
    target ENUM('_self','_blank') DEFAULT '_self',
    sort_order INT DEFAULT 0,
    is_active TINYINT DEFAULT 1,
    location ENUM('header','footer','both') DEFAULT 'header',
    show_header TINYINT(1) NOT NULL DEFAULT 1,
    show_sidebar TINYINT(1) NOT NULL DEFAULT 1,
    show_mobile TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES menus(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ข้อมูลเริ่มต้น - เมนูปัจจุบัน
INSERT INTO menus (parent_id, title, url, type, icon, target, sort_order, is_active, location, show_header, show_sidebar, show_mobile) VALUES
-- เมนูหลัก Header
(NULL, 'หน้าแรก', '/', 'link', 'home', '_self', 1, 1, 'both', 1, 1, 1),
(NULL, 'ข่าวสาร', '/news.php', 'link', 'newspaper', '_self', 2, 1, 'both', 1, 1, 1),
(NULL, 'จดหมายข่าว', '/news.php?type=newsletter', 'link', 'mail-open', '_self', 3, 1, 'both', 1, 1, 1),
(NULL, 'บทความ', '/news.php?type=article', 'link', 'book-open', '_self', 4, 1, 'both', 1, 1, 1),
(NULL, 'สารสนเทศ', '/information.php', 'link', 'database', '_self', 5, 1, 'both', 1, 1, 1),
(NULL, 'จัดและส่งเสริมการเรียนรู้', '/learning_promotion.php', 'link', 'graduation-cap', '_self', 6, 1, 'both', 1, 1, 1),
(NULL, 'ข้อมูลสถิติประชากร', '/population_stats.php', 'link', 'users', '_self', 7, 1, 'both', 1, 1, 1),
(NULL, 'เกี่ยวกับเรา', '/about.php', 'link', 'info', '_self', 8, 1, 'both', 1, 1, 1),
(NULL, 'ติดต่อเรา', '/contact.php', 'link', 'phone', '_self', 9, 1, 'both', 1, 1, 1);
