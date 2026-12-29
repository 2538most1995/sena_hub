<?php
// =====================================================
// Database Configuration (Hosting local file -> ENV -> MAMP fallback)
// =====================================================
$__senaLocalDb = [];
if (is_file(__DIR__ . '/database.local.php')) {
    $loaded = require __DIR__ . '/database.local.php';
    if (is_array($loaded)) {
        $__senaLocalDb = $loaded;
    }
}

define('DB_DSN', isset($__senaLocalDb['dsn']) && is_string($__senaLocalDb['dsn']) ? $__senaLocalDb['dsn'] : '');
define('DB_HOST', (string)($__senaLocalDb['host'] ?? (getenv('SENA_DB_HOST') !== false ? getenv('SENA_DB_HOST') : '127.0.0.1')));
define('DB_PORT', (string)($__senaLocalDb['port'] ?? (getenv('SENA_DB_PORT') !== false ? getenv('SENA_DB_PORT') : (isset($__senaLocalDb['host']) ? '3306' : '8889'))));
define('DB_NAME', (string)($__senaLocalDb['dbname'] ?? (getenv('SENA_DB_NAME') !== false ? getenv('SENA_DB_NAME') : 'sena_web')));
define('DB_USER', (string)($__senaLocalDb['username'] ?? (getenv('SENA_DB_USER') !== false ? getenv('SENA_DB_USER') : 'root')));
define('DB_PASS', (string)($__senaLocalDb['password'] ?? (getenv('SENA_DB_PASS') !== false ? getenv('SENA_DB_PASS') : 'root')));
define('DB_CHARSET', (string)($__senaLocalDb['charset'] ?? 'utf8mb4'));
unset($__senaLocalDb);

/**
 * Resolve the application's public base path.
 *
 * Examples:
 * - Document root = /var/www/html and project = /var/www/html => ''
 * - Document root = /var/www/html and project = /var/www/html/sena_web => '/sena_web'
 *
 * You can override this by setting APP_BASE_URL in the server environment.
 */
function detectBaseUrl() {
    $envBaseUrl = getenv('APP_BASE_URL');
    if ($envBaseUrl !== false && $envBaseUrl !== '') {
        return rtrim($envBaseUrl, '/');
    }

    $documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $projectRoot = realpath(__DIR__ . '/..');

    if ($documentRoot && $projectRoot) {
        $documentRoot = rtrim(str_replace('\\', '/', $documentRoot), '/');
        $projectRoot = rtrim(str_replace('\\', '/', $projectRoot), '/');

        if ($projectRoot === $documentRoot) {
            return '';
        }

        $prefix = $documentRoot . '/';
        if (strpos($projectRoot, $prefix) === 0) {
            return '/' . ltrim(substr($projectRoot, strlen($documentRoot)), '/');
        }
    }

    return '';
}

// Base URL
define('BASE_URL', detectBaseUrl());
define('UPLOAD_DIR', __DIR__ . '/../uploads/');

// Session
if (!defined('SENA_NO_SESSION') && session_status() === PHP_SESSION_NONE) {
    $reqUri = (string)($_SERVER['REQUEST_URI'] ?? '');
    if (in_array(strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')), ['GET', 'HEAD'], true) && !preg_match('~/(?:admin|api)(?:/|$)~i', $reqUri)) {
        session_cache_limiter('private_no_expire');
    }
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly'=>true,
        'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite'=>'Lax',
        'path'=>'/',
    ]);
    session_start();
}

require_once __DIR__ . '/../includes/cms.php';

/**
 * Get PDO database connection
 */
function getDB() {
    static $pdo = null;
    static $schemaChecked = false;
    if ($pdo === null) {
        try {
            $dsn = DB_DSN !== '' ? DB_DSN : ("mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET);
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            error_log('SENA database connection failed ('.$e->getCode().')');
            http_response_code(503);
            $hubHref = htmlspecialchars(BASE_URL . '/hub/', ENT_QUOTES, 'UTF-8');
            header('Content-Type: text/html; charset=utf-8');
            exit('<!doctype html><html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ตั้งค่าฐานข้อมูลเว็บไซต์หลัก · สกร.ระดับอำเภอเสนา</title><style>body{margin:0;min-height:100dvh;display:grid;place-items:center;padding:24px;background:#f6f7fb;color:#0f172a;font-family:system-ui,-apple-system,Tahoma,sans-serif}.card{max-width:520px;width:100%;background:#fff;border:1px solid #e2e8f0;border-radius:18px;padding:28px;box-shadow:0 10px 30px rgba(15,23,42,.06)}h1{font-size:20px;margin:0 0 10px}p{font-size:14px;line-height:1.7;color:#475569;margin:0 0 16px}code{background:#f1f5f9;padding:2px 6px;border-radius:6px;font-size:13px;color:#5b21b6}.btn{display:inline-flex;align-items:center;gap:8px;padding:11px 18px;border-radius:10px;background:#6d28d9;color:#fff;text-decoration:none;font-weight:700;font-size:14px}</style></head><body><main class="card"><h1>เว็บไซต์หลักยังไม่พร้อมเชื่อมต่อฐานข้อมูล</h1><p>สำหรับผู้ดูแลระบบ: กรุณาคัดลอกไฟล์ <code>config/database.local.example.php</code> เป็น <code>config/database.local.php</code> และกรอกข้อมูลฐานข้อมูล <code>sena_web</code> ของโฮสติ้ง</p><a class="btn" href="'.$hubHref.'">เข้าใช้งานศูนย์รวมระบบครู (SENA Digital Hub) →</a></main></body></html>');
        }
    }

    if (!$schemaChecked && !defined('SENA_FAST_ENDPOINT')) {
        ensureContentColumnsAreLongText($pdo);
        ensureOperationReportsTable($pdo);
        ensureBasicPagesTable($pdo);
        ensureNewsletterCategorySupport($pdo);
        ensureSharedContentCategories($pdo);
        ensureQuickLinksIconLength($pdo);
        ensureContactRequestsTable($pdo);
        ensureSidebarExecutivesTable($pdo);
        ensureDownloadsDocCategory($pdo);
        ensureMenuVisibilityColumns($pdo);
        ensureCustomPagesTable($pdo);
        ensureHomepageSectionsTable($pdo);
        cmsEnsureTables($pdo);
        $schemaChecked = true;
    }

    return $pdo;
}

/**
 * Auto-create custom pages that can reuse the Main Content section builder.
 */
function ensureCustomPagesTable(PDO $pdo) {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `custom_pages` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `slug` VARCHAR(160) NOT NULL UNIQUE,
                `title` VARCHAR(255) NOT NULL,
                `intro_text` TEXT DEFAULT NULL,
                `sort_order` INT DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY `idx_custom_pages_active` (`is_active`, `sort_order`, `id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    } catch (Throwable $e) {
        // Keep the app running even if schema sync cannot be applied automatically.
    }
}

function ensureQuickLinksIconLength(PDO $pdo) {
    try {
        $pdo->exec("ALTER TABLE `quick_links` MODIFY `icon` VARCHAR(255) DEFAULT 'link'");
        
        $stmt = $pdo->query("SHOW COLUMNS FROM `quick_links` LIKE 'icon_type'");
        if (!$stmt->fetch()) {
            $pdo->exec("ALTER TABLE `quick_links` ADD COLUMN `icon_type` ENUM('lucide', 'image') DEFAULT 'lucide' AFTER `url`");
        }

        $stmt = $pdo->query("SHOW COLUMNS FROM `quick_links` LIKE 'image_url'");
        if (!$stmt->fetch()) {
            $pdo->exec("ALTER TABLE `quick_links` ADD COLUMN `image_url` VARCHAR(500) DEFAULT NULL AFTER `icon_type`");
        }
    } catch (Throwable $e) {}
}

function ensureContactRequestsTable(PDO $pdo) {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `contact_requests` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `contact_type` VARCHAR(50) NOT NULL DEFAULT 'general',
                `name` VARCHAR(150) NOT NULL,
                `phone` VARCHAR(50) DEFAULT NULL,
                `email` VARCHAR(190) DEFAULT NULL,
                `subject` VARCHAR(255) NOT NULL,
                `message` TEXT NOT NULL,
                `page_url` VARCHAR(500) DEFAULT NULL,
                `ip_address` VARCHAR(45) DEFAULT NULL,
                `user_agent` VARCHAR(255) DEFAULT NULL,
                `status` ENUM('new', 'in_progress', 'done') NOT NULL DEFAULT 'new',
                `telegram_sent` TINYINT(1) NOT NULL DEFAULT 0,
                `telegram_error` TEXT DEFAULT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $stmt = $pdo->query("SHOW COLUMNS FROM `contact_requests` LIKE 'telegram_sent'");
        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            $pdo->exec("ALTER TABLE `contact_requests` ADD COLUMN `telegram_sent` TINYINT(1) NOT NULL DEFAULT 0 AFTER `status`");
        }

        $stmt = $pdo->query("SHOW COLUMNS FROM `contact_requests` LIKE 'telegram_error'");
        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            $pdo->exec("ALTER TABLE `contact_requests` ADD COLUMN `telegram_error` TEXT DEFAULT NULL AFTER `telegram_sent`");
        }
    } catch (Throwable $e) {
        // Keep the app running even if the local schema cannot be upgraded automatically.
    }
}

/**
 * Bring older local schemas in line with the editor's content size needs.
 */
function ensureContentColumnsAreLongText(PDO $pdo) {
    $tables = ['news', 'articles', 'newsletters'];

    foreach ($tables as $table) {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM `$table` LIKE 'content'");
            $column = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$column) {
                continue;
            }

            $type = strtolower($column['Type'] ?? '');
            if (in_array($type, ['longtext', 'mediumtext'], true)) {
                continue;
            }

            $pdo->exec("ALTER TABLE `$table` MODIFY `content` LONGTEXT");
        } catch (Throwable $e) {
            // Keep the app running even if schema sync cannot be applied automatically.
        }
    }
}

/**
 * Auto-create the operation_reports table for the 3 report pages.
 */
function ensureOperationReportsTable(PDO $pdo) {
    try {
        $role = $pdo->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch();
        if (($role['Type'] ?? '') === "enum('admin','editor')") {
            $pdo->exec("ALTER TABLE users MODIFY role ENUM('admin','editor','teacher') DEFAULT 'editor'");
        }

        $stmt = $pdo->query("SHOW TABLES LIKE 'operation_reports'");
        if ($stmt->fetch()) {
            $columns = $pdo->query("SHOW COLUMNS FROM operation_reports LIKE 'is_activity_report'");
            if (!$columns->fetch()) {
                $pdo->exec("
                    ALTER TABLE operation_reports
                        ADD COLUMN is_activity_report TINYINT(1) NOT NULL DEFAULT 0,
                        ADD COLUMN target_group VARCHAR(255) DEFAULT NULL,
                        ADD COLUMN target_count INT UNSIGNED DEFAULT NULL,
                        ADD COLUMN result_summary TEXT DEFAULT NULL,
                        ADD COLUMN result_count INT UNSIGNED DEFAULT NULL,
                        ADD COLUMN budget_used DECIMAL(12,2) DEFAULT NULL,
                        ADD COLUMN responsible_user_id INT DEFAULT NULL,
                        ADD KEY operation_reports_teacher_type (responsible_user_id, report_type),
                        ADD KEY operation_reports_type_public (report_type, is_active, sort_order, created_at, id),
                        ADD CONSTRAINT fk_operation_reports_responsible_user
                            FOREIGN KEY (responsible_user_id) REFERENCES users(id) ON DELETE SET NULL
                ");
            }
            return;
        }

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS operation_reports (
                id INT AUTO_INCREMENT PRIMARY KEY,
                report_type ENUM('lifelong','self_development','qualification') NOT NULL,
                title VARCHAR(500) NOT NULL,
                content LONGTEXT,
                excerpt VARCHAR(500),
                image VARCHAR(255),
                fiscal_year VARCHAR(20),
                sort_order INT DEFAULT 0,
                is_active TINYINT DEFAULT 1,
                views INT DEFAULT 0,
                author_id INT,
                is_activity_report TINYINT(1) NOT NULL DEFAULT 0,
                target_group VARCHAR(255) DEFAULT NULL,
                target_count INT UNSIGNED DEFAULT NULL,
                result_summary TEXT DEFAULT NULL,
                result_count INT UNSIGNED DEFAULT NULL,
                budget_used DECIMAL(12,2) DEFAULT NULL,
                responsible_user_id INT DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY operation_reports_teacher_type (responsible_user_id, report_type),
                KEY operation_reports_type_public (report_type, is_active, sort_order, created_at, id),
                FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL,
                CONSTRAINT fk_operation_reports_responsible_user
                    FOREIGN KEY (responsible_user_id) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    } catch (Throwable $e) {
        // Keep the app running even if table creation fails.
    }
}

/**
 * Auto-create editable basic info pages used by the "ข้อมูลพื้นฐาน" menu.
 */
function ensureBasicPagesTable(PDO $pdo) {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS basic_pages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                slug VARCHAR(120) NOT NULL UNIQUE,
                menu_title VARCHAR(255) NOT NULL,
                page_title VARCHAR(255) NOT NULL,
                hero_kicker VARCHAR(255) DEFAULT NULL,
                intro_text TEXT,
                summary_title VARCHAR(255) DEFAULT NULL,
                summary_text TEXT,
                highlight_items LONGTEXT,
                content LONGTEXT,
                hero_image VARCHAR(255) DEFAULT NULL,
                accent_color VARCHAR(20) DEFAULT NULL,
                card_radius INT DEFAULT 20,
                media_ratio VARCHAR(20) DEFAULT '16-7',
                sort_order INT DEFAULT 0,
                is_active TINYINT DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $columns = [
            'accent_color' => "ALTER TABLE basic_pages ADD COLUMN accent_color VARCHAR(20) DEFAULT NULL AFTER hero_image",
            'card_radius' => "ALTER TABLE basic_pages ADD COLUMN card_radius INT DEFAULT 20 AFTER accent_color",
            'media_ratio' => "ALTER TABLE basic_pages ADD COLUMN media_ratio VARCHAR(20) DEFAULT '16-7' AFTER card_radius",
        ];

        foreach ($columns as $column => $sql) {
            $stmt = $pdo->query("SHOW COLUMNS FROM basic_pages LIKE '$column'");
            if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                $pdo->exec($sql);
            }
        }

        $defaults = [
            [
                'slug' => 'history',
                'menu_title' => 'ประวัติความเป็นมา',
                'page_title' => 'ประวัติความเป็นมาของหน่วยงาน',
                'hero_kicker' => 'เรื่องราวของหน่วยงาน',
                'intro_text' => 'จากภารกิจการศึกษานอกระบบสู่ศูนย์ส่งเสริมการเรียนรู้ที่ทำงานใกล้ชิดกับชุมชน สกร.อำเภอเสนาเติบโตบนเป้าหมายเดียวกันคือสร้างโอกาสการเรียนรู้ตลอดชีวิตให้ประชาชนทุกช่วงวัยเข้าถึงได้จริง',
                'summary_title' => 'พัฒนาการของ สกร.อำเภอเสนา',
                'summary_text' => 'หน่วยงานขับเคลื่อนการเรียนรู้ด้วยการประสานงานระหว่างสถานศึกษา ชุมชน ภาคีเครือข่าย และท้องถิ่น เพื่อยกระดับคุณภาพชีวิตผ่านการศึกษาอย่างต่อเนื่อง',
                'highlight_items' => [
                    'พัฒนาจากฐานงานการศึกษานอกระบบสู่การเรียนรู้ตลอดชีวิต',
                    'เชื่อมโยงการทำงานร่วมกับชุมชนและภาคีเครือข่ายในพื้นที่',
                    'ยกระดับบริการการศึกษาให้ยืดหยุ่น เข้าถึงง่าย และตอบโจทย์ประชาชน'
                ],
                'content' => <<<'HTML'
<p>สกร.อำเภอเสนา มีบทบาทสำคัญในการจัดและส่งเสริมการเรียนรู้นอกระบบโรงเรียน โดยมุ่งขยายโอกาสทางการศึกษาให้ประชาชนทุกกลุ่มสามารถเข้าถึงการเรียนรู้ได้อย่างต่อเนื่อง เหมาะสมกับบริบทของพื้นที่ และตอบสนองต่อความเปลี่ยนแปลงของสังคมในแต่ละช่วงเวลา</p>
<h2>จุดเริ่มต้นและการพัฒนา</h2>
<p>หน่วยงานได้พัฒนางานจากรูปแบบการจัดการศึกษาพื้นฐานนอกระบบ ไปสู่การส่งเสริมการเรียนรู้ที่มีความหลากหลายมากขึ้น ทั้งการศึกษาขั้นพื้นฐาน การศึกษาต่อเนื่อง การพัฒนาอาชีพ และกิจกรรมการเรียนรู้ตามอัธยาศัย โดยเน้นการเข้าถึงประชาชนในระดับชุมชนเป็นสำคัญ</p>
<h2>บทบาทต่อชุมชน</h2>
<p>การดำเนินงานของ สกร.อำเภอเสนา เน้นการทำงานร่วมกับภาคีเครือข่ายในพื้นที่ เช่น องค์กรปกครองส่วนท้องถิ่น ผู้นำชุมชน สถานศึกษา หน่วยงานภาครัฐ และภาคประชาสังคม เพื่อสร้างระบบสนับสนุนการเรียนรู้ที่สอดคล้องกับความต้องการของประชาชน</p>
<ul>
    <li>จัดการศึกษานอกระบบที่ยืดหยุ่นตามบริบทของผู้เรียน</li>
    <li>ส่งเสริมกิจกรรมการอ่าน การเรียนรู้ และทักษะชีวิตในชุมชน</li>
    <li>ขยายรูปแบบการเรียนรู้ด้วยเทคโนโลยีและสื่อร่วมสมัย</li>
</ul>
<h2>ทิศทางในปัจจุบัน</h2>
<p>ปัจจุบันหน่วยงานมุ่งพัฒนาให้เป็นศูนย์กลางการเรียนรู้ที่มีคุณภาพ ทันสมัย และมีความเชื่อมโยงกับการพัฒนาคนในทุกมิติ ทั้งด้านความรู้ ทักษะอาชีพ และการมีส่วนร่วมในสังคม</p>
HTML,
                'hero_image' => null,
                'sort_order' => 1,
                'is_active' => 1,
            ],
            [
                'slug' => 'vision-mission-philosophy',
                'menu_title' => 'วิสัยทัศน์ / พันธกิจ/ปรัชญา',
                'page_title' => 'วิสัยทัศน์ พันธกิจ และปรัชญา',
                'hero_kicker' => 'ทิศทางการพัฒนาองค์กร',
                'intro_text' => 'กำหนดเป้าหมายการทำงานร่วมกันอย่างชัดเจน เพื่อให้การจัดการเรียนรู้ของหน่วยงานมีคุณภาพ ทันสมัย และสอดคล้องกับความต้องการของประชาชนในพื้นที่',
                'summary_title' => 'กรอบคิดที่ใช้ขับเคลื่อนงาน',
                'summary_text' => 'วิสัยทัศน์ พันธกิจ และปรัชญา เป็นฐานสำคัญของการตัดสินใจและการพัฒนางานทุกด้าน ตั้งแต่การวางแผน การจัดกิจกรรม ไปจนถึงการสร้างความร่วมมือกับภาคีเครือข่าย',
                'highlight_items' => [
                    'วิสัยทัศน์: การเรียนรู้ที่มีคุณภาพ เข้าถึงได้ และตอบโจทย์ชีวิตจริง',
                    'พันธกิจ: พัฒนาผู้เรียน บุคลากร ระบบงาน และภาคีเครือข่ายไปพร้อมกัน',
                    'ปรัชญา: เรียนรู้ได้ทุกที่ ทุกเวลา และเติบโตได้ตลอดชีวิต'
                ],
                'content' => <<<'HTML'
<h2>วิสัยทัศน์</h2>
<p>มุ่งเป็นองค์กรส่งเสริมการเรียนรู้ที่มีคุณภาพ ทันสมัย เข้าถึงประชาชนทุกกลุ่ม และสนับสนุนการเรียนรู้ตลอดชีวิตอย่างเป็นรูปธรรม</p>
<h2>พันธกิจ</h2>
<ul>
    <li>จัดและส่งเสริมการเรียนรู้ที่หลากหลาย สอดคล้องกับศักยภาพและความต้องการของผู้เรียน</li>
    <li>พัฒนาระบบบริหารจัดการและบุคลากรให้มีประสิทธิภาพ โปร่งใส และพร้อมต่อการเปลี่ยนแปลง</li>
    <li>สร้างความร่วมมือกับเครือข่ายภาครัฐ เอกชน และชุมชนในการพัฒนาการศึกษา</li>
    <li>ส่งเสริมการใช้เทคโนโลยี นวัตกรรม และสื่อการเรียนรู้ที่เหมาะสมกับบริบทท้องถิ่น</li>
</ul>
<h2>ปรัชญา</h2>
<p>การเรียนรู้เป็นโอกาสของทุกคน และควรเกิดขึ้นได้อย่างต่อเนื่องในชีวิตประจำวัน ไม่จำกัดเฉพาะในห้องเรียน แต่ต้องเชื่อมโยงกับการทำงาน การดำรงชีวิต และการพัฒนาตนเองอย่างยั่งยืน</p>
<h2>แนวทางการใช้ในงานจริง</h2>
<p>ทุกโครงการและกิจกรรมของหน่วยงานยึดโยงกับกรอบทิศทางนี้ เพื่อให้การทำงานมีเป้าหมายชัดเจน วัดผลได้ และเกิดประโยชน์ต่อผู้เรียนและชุมชนอย่างแท้จริง</p>
HTML,
                'hero_image' => null,
                'sort_order' => 2,
                'is_active' => 1,
            ],
            [
                'slug' => 'organization-structure',
                'menu_title' => 'โครงสร้างองค์กร',
                'page_title' => 'โครงสร้างองค์กร',
                'hero_kicker' => 'ภาพรวมการบริหารงาน',
                'intro_text' => 'โครงสร้างองค์กรที่ชัดเจนช่วยให้การบริหาร การประสานงาน และการจัดบริการการเรียนรู้เป็นระบบมากขึ้น ทั้งในระดับนโยบาย การปฏิบัติงาน และการสนับสนุนภาคีเครือข่าย',
                'summary_title' => 'การทำงานที่เชื่อมกันเป็นระบบ',
                'summary_text' => 'หน่วยงานจัดบทบาทหน้าที่ให้ครอบคลุมทั้งงานบริหาร งานวิชาการ งานส่งเสริมการเรียนรู้ และงานสนับสนุน เพื่อให้ทุกภารกิจเชื่อมโยงกันได้อย่างมีประสิทธิภาพ',
                'highlight_items' => [
                    'สายบริหารและอำนวยการดูแลภาพรวมการดำเนินงาน',
                    'สายวิชาการและการจัดการเรียนรู้ขับเคลื่อนคุณภาพผู้เรียน',
                    'สายสนับสนุนและภาคีเครือข่ายช่วยเชื่อมงานกับพื้นที่และชุมชน'
                ],
                'content' => <<<'HTML'
<p>โครงสร้างองค์กรของ สกร.อำเภอเสนา ถูกออกแบบเพื่อรองรับการดำเนินงานด้านการจัดการศึกษาและการส่งเสริมการเรียนรู้ในทุกมิติ โดยคำนึงถึงความคล่องตัวในการประสานงานและการตอบสนองต่อความต้องการของประชาชนในพื้นที่</p>
<h2>องค์ประกอบหลักของโครงสร้าง</h2>
<ul>
    <li>ผู้บริหารและงานอำนวยการ</li>
    <li>งานจัดการศึกษาขั้นพื้นฐานและการศึกษาต่อเนื่อง</li>
    <li>งานส่งเสริมการเรียนรู้และกิจกรรมชุมชน</li>
    <li>งานเทคโนโลยี สื่อ และงานสนับสนุนระบบ</li>
</ul>
<h2>การนำเสนอข้อมูล</h2>
<p>สามารถอัปโหลดภาพผังโครงสร้างองค์กรจากระบบผู้ดูแล เพื่อให้ประชาชนเห็นลำดับการบังคับบัญชาและบทบาทการทำงานได้อย่างชัดเจนมากขึ้น โดยใช้ร่วมกับคำอธิบายประกอบในหน้านี้</p>
<h2>จุดเน้น</h2>
<p>การจัดวางโครงสร้างเน้นให้เกิดความร่วมมือระหว่างบุคลากรและภาคีเครือข่าย พร้อมทั้งสนับสนุนการตัดสินใจ การติดตามงาน และการพัฒนาคุณภาพบริการให้มีความต่อเนื่อง</p>
HTML,
                'hero_image' => null,
                'sort_order' => 3,
                'is_active' => 1,
            ],
            [
                'slug' => 'authority',
                'menu_title' => 'อำนาจหน้าที่',
                'page_title' => 'อำนาจหน้าที่ของหน่วยงาน',
                'hero_kicker' => 'ขอบเขตภารกิจและบทบาท',
                'intro_text' => 'อำนาจหน้าที่ของหน่วยงานเป็นกรอบสำคัญที่กำหนดบทบาทการดำเนินงาน เพื่อให้การจัดการศึกษา การส่งเสริมการเรียนรู้ และการบริการประชาชนเป็นไปอย่างมีเป้าหมายและตรวจสอบได้',
                'summary_title' => 'ภารกิจที่รับผิดชอบโดยตรง',
                'summary_text' => 'หน่วยงานทำหน้าที่ทั้งด้านการจัดการศึกษา การประสานภาคีเครือข่าย การพัฒนาระบบการเรียนรู้ และการสนับสนุนประชาชนให้เข้าถึงโอกาสทางการศึกษาอย่างทั่วถึง',
                'highlight_items' => [
                    'จัดและส่งเสริมการศึกษานอกระบบและการเรียนรู้ตามอัธยาศัย',
                    'พัฒนาหลักสูตร กิจกรรม และบริการการเรียนรู้ที่เหมาะกับพื้นที่',
                    'ประสานเครือข่ายเพื่อสร้างระบบสนับสนุนการเรียนรู้ที่เข้มแข็ง'
                ],
                'content' => <<<'HTML'
<h2>ขอบเขตอำนาจหน้าที่</h2>
<p>สกร.อำเภอเสนา มีภารกิจหลักในการจัด ส่งเสริม และสนับสนุนการเรียนรู้ของประชาชน โดยเน้นความยืดหยุ่น ความเสมอภาค และการเชื่อมโยงการศึกษากับการพัฒนาคุณภาพชีวิต</p>
<ul>
    <li>จัดการศึกษาขั้นพื้นฐานนอกระบบให้กับกลุ่มเป้าหมายทุกช่วงวัย</li>
    <li>ส่งเสริมการศึกษาต่อเนื่องและการพัฒนาทักษะอาชีพในชุมชน</li>
    <li>จัดกิจกรรมการเรียนรู้ตามอัธยาศัยเพื่อสร้างสังคมแห่งการเรียนรู้</li>
    <li>พัฒนาแหล่งเรียนรู้ สื่อ และเทคโนโลยีเพื่อสนับสนุนผู้เรียน</li>
    <li>ส่งเสริมการมีส่วนร่วมของภาคีเครือข่ายในระดับพื้นที่</li>
</ul>
<h2>บทบาทต่อประชาชน</h2>
<p>หน่วยงานทำหน้าที่เป็นตัวกลางสำคัญในการเชื่อมโยงโอกาสทางการศึกษากับประชาชน โดยช่วยให้ผู้เรียนสามารถเข้าถึงรูปแบบการเรียนรู้ที่เหมาะสมกับบริบทชีวิต การทำงาน และความพร้อมของแต่ละคน</p>
<h2>การขับเคลื่อนเชิงระบบ</h2>
<p>อำนาจหน้าที่ของหน่วยงานยังรวมถึงการวางแผน ติดตาม ประเมินผล และพัฒนาคุณภาพงานอย่างต่อเนื่อง เพื่อให้การบริการมีมาตรฐานและตอบสนองต่อความต้องการของพื้นที่อย่างแท้จริง</p>
HTML,
                'hero_image' => null,
                'sort_order' => 4,
                'is_active' => 1,
            ],
            [
                'slug' => 'personnel',
                'menu_title' => 'ข้อมูลบุคลากร',
                'page_title' => 'ข้อมูลบุคลากร',
                'hero_kicker' => 'ทีมงานของหน่วยงาน',
                'intro_text' => 'บุคลากรคือกลไกสำคัญที่ทำให้การส่งเสริมการเรียนรู้เกิดขึ้นจริงในพื้นที่ หน้านี้สามารถใช้แสดงข้อมูลผู้บริหาร ครู และเจ้าหน้าที่ เพื่อให้ประชาชนเข้าถึงข้อมูลผู้ประสานงานได้สะดวกยิ่งขึ้น',
                'summary_title' => 'ทีมผู้ขับเคลื่อนการเรียนรู้',
                'summary_text' => 'สามารถอัปเดตรายชื่อ ตำแหน่ง บทบาท และข้อมูลติดต่อของบุคลากรได้จากระบบผู้ดูแล เพื่อให้ข้อมูลบนเว็บไซต์เป็นปัจจุบันและค้นหาได้ง่าย',
                'highlight_items' => [
                    'แสดงข้อมูลผู้บริหาร ครู และบุคลากรสนับสนุนในหน้าเดียว',
                    'รองรับการจัดทำตารางหรือรายการบุคลากรผ่านตัวแก้ไขเนื้อหา',
                    'เหมาะสำหรับอัปเดตบทบาท หน่วยงานย่อย และช่องทางติดต่อ'
                ],
                'content' => <<<'HTML'
<p>หน้านี้ใช้สำหรับนำเสนอข้อมูลบุคลากรของหน่วยงานในรูปแบบที่ประชาชนเข้าถึงได้ง่าย โดยสามารถจัดวางเป็นรายการ ตาราง หรือกลุ่มตามบทบาทหน้าที่ เพื่อให้การค้นหาข้อมูลมีความชัดเจน</p>
<h2>ตัวอย่างการจัดกลุ่มบุคลากร</h2>
<ul>
    <li>ผู้บริหาร</li>
    <li>ครูและบุคลากรทางการศึกษา</li>
    <li>เจ้าหน้าที่สนับสนุน</li>
</ul>
<h2>ตัวอย่างตารางบุคลากร</h2>
<table>
    <thead>
        <tr>
            <th>ชื่อ - สกุล</th>
            <th>ตำแหน่ง</th>
            <th>ภารกิจ/หน้าที่</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>ตัวอย่าง นายบุคลากร</td>
            <td>ครู</td>
            <td>รับผิดชอบงานการศึกษาขั้นพื้นฐาน</td>
        </tr>
        <tr>
            <td>ตัวอย่าง นางบุคลากร</td>
            <td>เจ้าหน้าที่</td>
            <td>สนับสนุนงานธุรการและประสานเครือข่าย</td>
        </tr>
    </tbody>
</table>
<p>สามารถแก้ไขรายละเอียดให้เป็นข้อมูลจริงของหน่วยงานได้จากระบบผู้ดูแล และเพิ่มรูปภาพหน้าปกของทีมงานหรือกิจกรรมภายในได้ตามความเหมาะสม</p>
HTML,
                'hero_image' => null,
                'sort_order' => 5,
                'is_active' => 1,
            ],
        ];

        $selectStmt = $pdo->prepare("SELECT id FROM basic_pages WHERE slug = ? LIMIT 1");
        $insertStmt = $pdo->prepare("
            INSERT INTO basic_pages (
                slug, menu_title, page_title, hero_kicker, intro_text, summary_title, summary_text,
                highlight_items, content, hero_image, sort_order, is_active
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        foreach ($defaults as $page) {
            $selectStmt->execute([$page['slug']]);
            if ($selectStmt->fetch()) {
                continue;
            }

            $insertStmt->execute([
                $page['slug'],
                $page['menu_title'],
                $page['page_title'],
                $page['hero_kicker'],
                $page['intro_text'],
                $page['summary_title'],
                $page['summary_text'],
                json_encode($page['highlight_items'], JSON_UNESCAPED_UNICODE),
                $page['content'],
                $page['hero_image'],
                $page['sort_order'],
                $page['is_active'],
            ]);
        }
    } catch (Throwable $e) {
        // Keep the app running even if table creation fails.
    }
}

/**
 * Keep all public content on one shared category set.
 *
 * Older versions copied news categories into newsletter/article category types.
 * That made the admin list look duplicated and deleted categories could be
 * recreated on the next request. This migration folds those copies back into
 * the canonical `news` category rows and leaves unique legacy categories intact.
 */
function ensureSharedContentCategories(PDO $pdo) {
    try {
        $canonicalStmt = $pdo->prepare("SELECT id FROM categories WHERE type = 'news' AND name = ? ORDER BY id ASC LIMIT 1");
        $updateRefsStmt = [
            'news' => $pdo->prepare("UPDATE news SET category_id = ? WHERE category_id = ?"),
            'newsletters' => $pdo->prepare("UPDATE newsletters SET category_id = ? WHERE category_id = ?"),
            'articles' => $pdo->prepare("UPDATE articles SET category_id = ? WHERE category_id = ?"),
        ];
        $deleteStmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");

        $legacyRows = $pdo->query("
            SELECT id, name, slug, type
            FROM categories
            WHERE type <> 'news'
            ORDER BY id ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        foreach ($legacyRows as $row) {
            $name = trim((string)($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $canonicalStmt->execute([$name]);
            $canonical = $canonicalStmt->fetch(PDO::FETCH_ASSOC);
            $legacyId = (int)$row['id'];

            if ($canonical) {
                $canonicalId = (int)$canonical['id'];
                foreach ($updateRefsStmt as $stmt) {
                    $stmt->execute([$canonicalId, $legacyId]);
                }
                $deleteStmt->execute([$legacyId]);
                continue;
            }

            $slug = resolveCategoryCoverageSlug($pdo, (string)($row['slug'] ?? $name), 'news', $name);
            $stmt = $pdo->prepare("UPDATE categories SET type = 'news', slug = ? WHERE id = ?");
            $stmt->execute([$slug, $legacyId]);
        }

        mergeDuplicateNewsCategories($pdo);
    } catch (Throwable $e) {
        // Keep the app running even if the local schema cannot be cleaned automatically.
    }
}

function mergeDuplicateNewsCategories(PDO $pdo) {
    $groups = $pdo->query("
        SELECT name, MIN(id) AS keep_id, GROUP_CONCAT(id ORDER BY id ASC) AS ids, COUNT(*) AS total
        FROM categories
        WHERE type = 'news'
        GROUP BY name
        HAVING total > 1
    ")->fetchAll(PDO::FETCH_ASSOC);

    if (empty($groups)) {
        return;
    }

    $updateRefsStmt = [
        'news' => $pdo->prepare("UPDATE news SET category_id = ? WHERE category_id = ?"),
        'newsletters' => $pdo->prepare("UPDATE newsletters SET category_id = ? WHERE category_id = ?"),
        'articles' => $pdo->prepare("UPDATE articles SET category_id = ? WHERE category_id = ?"),
    ];
    $deleteStmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");

    foreach ($groups as $group) {
        $keepId = (int)$group['keep_id'];
        $ids = array_map('intval', explode(',', (string)$group['ids']));
        foreach ($ids as $duplicateId) {
            if ($duplicateId === $keepId) {
                continue;
            }
            foreach ($updateRefsStmt as $stmt) {
                $stmt->execute([$keepId, $duplicateId]);
            }
            $deleteStmt->execute([$duplicateId]);
        }
    }
}

/**
 * Add category support to newsletters for older local schemas.
 */
function ensureNewsletterCategorySupport(PDO $pdo) {
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `newsletters` LIKE 'category_id'");
        $column = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$column) {
            $pdo->exec("ALTER TABLE `newsletters` ADD COLUMN `category_id` INT NULL AFTER `image`");
        }

        $indexStmt = $pdo->query("SHOW INDEX FROM `newsletters` WHERE Key_name = 'idx_newsletters_category_id'");
        if (!$indexStmt->fetch(PDO::FETCH_ASSOC)) {
            $pdo->exec("ALTER TABLE `newsletters` ADD INDEX `idx_newsletters_category_id` (`category_id`)");
        }

        $fkStmt = $pdo->query("
            SELECT CONSTRAINT_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'newsletters'
              AND COLUMN_NAME = 'category_id'
              AND REFERENCED_TABLE_NAME = 'categories'
            LIMIT 1
        ");
        if (!$fkStmt->fetch(PDO::FETCH_ASSOC)) {
            $pdo->exec("
                ALTER TABLE `newsletters`
                ADD CONSTRAINT `fk_newsletters_category`
                FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL
            ");
        }
    } catch (Throwable $e) {
        // Keep the app running even if the local schema cannot be upgraded automatically.
    }
}

/**
 * Keep newsletter/article categories aligned with the available news categories.
 */
function ensureContentCategoryCoverage(PDO $pdo) {
    try {
        $newsCategories = $pdo->query("
            SELECT name, slug
            FROM categories
            WHERE type = 'news'
            ORDER BY name ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        if (empty($newsCategories)) {
            return;
        }

        $checkStmt = $pdo->prepare("SELECT id FROM categories WHERE type = ? AND name = ? LIMIT 1");
        $insertStmt = $pdo->prepare("INSERT INTO categories (name, slug, type) VALUES (?, ?, ?)");

        foreach (['newsletter', 'article'] as $targetType) {
            foreach ($newsCategories as $category) {
                $name = trim((string)($category['name'] ?? ''));
                if ($name === '') {
                    continue;
                }

                $checkStmt->execute([$targetType, $name]);
                if ($checkStmt->fetch(PDO::FETCH_ASSOC)) {
                    continue;
                }

                $slugSeed = $targetType . '-' . trim((string)($category['slug'] ?? ''));
                $slug = resolveCategoryCoverageSlug($pdo, $slugSeed, $targetType, $name);
                $insertStmt->execute([$name, $slug, $targetType]);
            }
        }
    } catch (Throwable $e) {
        // Keep the app running even if default categories cannot be synced automatically.
    }
}

function resolveCategoryCoverageSlug(PDO $pdo, $slugSeed, $targetType, $name) {
    $baseSlug = normalizeCoverageSlug($slugSeed);

    if ($baseSlug === '') {
        $baseSlug = normalizeCoverageSlug($targetType . '-' . substr(md5((string)$name), 0, 8));
    }

    if ($baseSlug === '') {
        $baseSlug = $targetType . '-category';
    }

    $candidate = $baseSlug;
    $counter = 2;
    $checkStmt = $pdo->prepare("SELECT id FROM categories WHERE slug = ? LIMIT 1");

    while (true) {
        $checkStmt->execute([$candidate]);
        if (!$checkStmt->fetch(PDO::FETCH_ASSOC)) {
            return $candidate;
        }

        $candidate = $baseSlug . '-' . $counter;
        $counter++;
    }
}

function normalizeCoverageSlug($value) {
    $slug = strtolower(trim((string)$value));
    $slug = preg_replace('/\s+/', '-', $slug);
    $slug = preg_replace('/[^a-z0-9\-]/', '', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    return trim((string)$slug, '-');
}

/**
 * Auto-create sidebar_executives table and related settings.
 */
function ensureSidebarExecutivesTable(PDO $pdo) {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sidebar_executives` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `name` TEXT NOT NULL,
                `position` TEXT DEFAULT NULL,
                `name_font_size` TINYINT UNSIGNED NOT NULL DEFAULT 17,
                `position_font_size` TINYINT UNSIGNED NOT NULL DEFAULT 13,
                `image` VARCHAR(255) DEFAULT NULL,
                `image_position_x` TINYINT UNSIGNED NOT NULL DEFAULT 50,
                `image_position_y` TINYINT UNSIGNED NOT NULL DEFAULT 50,
                `image_zoom` SMALLINT UNSIGNED NOT NULL DEFAULT 100,
                `image_fit` VARCHAR(7) NOT NULL DEFAULT 'cover',
                `sort_order` INT DEFAULT 0,
                `is_active` TINYINT DEFAULT 1,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $columns = array_column($pdo->query("SHOW COLUMNS FROM `sidebar_executives`")->fetchAll(), 'Type', 'Field');
        $changes = [];
        if ($columns['name'] !== 'text') {
            $changes[] = "MODIFY `name` TEXT NOT NULL";
        }
        if ($columns['position'] !== 'text') {
            $changes[] = "MODIFY `position` TEXT DEFAULT NULL";
        }
        $optionalColumns = [
            'name_font_size' => 'TINYINT UNSIGNED NOT NULL DEFAULT 17',
            'position_font_size' => 'TINYINT UNSIGNED NOT NULL DEFAULT 13',
            'image_position_x' => 'TINYINT UNSIGNED NOT NULL DEFAULT 50',
            'image_position_y' => 'TINYINT UNSIGNED NOT NULL DEFAULT 50',
            'image_zoom' => 'SMALLINT UNSIGNED NOT NULL DEFAULT 100',
            'image_fit' => "VARCHAR(7) NOT NULL DEFAULT 'cover'",
        ];
        foreach ($optionalColumns as $column => $definition) {
            if (!isset($columns[$column])) {
                $changes[] = "ADD COLUMN `{$column}` {$definition}";
            }
        }
        if ($changes) {
            $pdo->exec("ALTER TABLE `sidebar_executives` " . implode(', ', $changes));
        }

        // Ensure settings exist
        $settingsToEnsure = [
            'google_calendar_embed_url' => '',
            'sidebar_executives_title' => 'ผู้บริหาร',
        ];
        $checkStmt = $pdo->prepare("SELECT setting_key FROM settings WHERE setting_key = ? LIMIT 1");
        $insertStmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)");
        foreach ($settingsToEnsure as $key => $value) {
            $checkStmt->execute([$key]);
            if (!$checkStmt->fetch()) {
                $insertStmt->execute([$key, $value]);
            }
        }
    } catch (Throwable $e) {}
}

/**
 * Add doc_category column to downloads table for tab-based display.
 */
function ensureDownloadsDocCategory(PDO $pdo) {
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `downloads` LIKE 'doc_category'");
        if (!$stmt->fetch()) {
            $pdo->exec("ALTER TABLE `downloads` ADD COLUMN `doc_category` VARCHAR(100) DEFAULT 'ทั่วไป' AFTER `file_size`");
        }
    } catch (Throwable $e) {}
}

/**
 * Add per-surface menu visibility controls without breaking older menu data.
 */
function ensureMenuVisibilityColumns(PDO $pdo) {
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'menus'");
        if (!$stmt->fetch()) {
            return;
        }

        $columnDefaults = [
            'show_header' => "CASE WHEN `location` IN ('header', 'both') THEN 1 ELSE 0 END",
            'show_sidebar' => "CASE WHEN `location` IN ('header', 'both') THEN 1 ELSE 0 END",
            'show_mobile' => "CASE WHEN `location` IN ('header', 'both') THEN 1 ELSE 0 END",
        ];

        foreach ($columnDefaults as $column => $defaultExpression) {
            $stmt = $pdo->query("SHOW COLUMNS FROM `menus` LIKE '$column'");
            if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                $pdo->exec("ALTER TABLE `menus` ADD COLUMN `$column` TINYINT(1) NOT NULL DEFAULT 1 AFTER `location`");
                $pdo->exec("UPDATE `menus` SET `$column` = $defaultExpression");
            }
        }
    } catch (Throwable $e) {
        // Keep the app running even if schema sync cannot be applied automatically.
    }
}

/**
 * Auto-create configurable homepage main content sections.
 */
function ensureHomepageSectionsTable(PDO $pdo) {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `homepage_sections` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `page_id` INT DEFAULT NULL,
                `section_type` ENUM('preset','content','cards','embed') NOT NULL DEFAULT 'content',
                `preset_key` VARCHAR(80) DEFAULT NULL,
                `title` VARCHAR(255) DEFAULT NULL,
                `subtitle` VARCHAR(500) DEFAULT NULL,
                `icon` VARCHAR(80) DEFAULT 'layout-template',
                `content` LONGTEXT DEFAULT NULL,
                `embed_url` TEXT DEFAULT NULL,
                `embeds_json` LONGTEXT DEFAULT NULL,
                `cards_json` LONGTEXT DEFAULT NULL,
                `layout` VARCHAR(50) DEFAULT 'default',
                `background_style` VARCHAR(50) DEFAULT 'plain',
                `accent_color` VARCHAR(20) DEFAULT '#0d47a1',
                `padding_size` VARCHAR(20) DEFAULT 'normal',
                `show_header` TINYINT(1) NOT NULL DEFAULT 1,
                `sort_order` INT DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY `idx_homepage_sections_page_order` (`page_id`, `is_active`, `sort_order`, `id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $columns = [
            'page_id' => "ALTER TABLE `homepage_sections` ADD COLUMN `page_id` INT DEFAULT NULL AFTER `id`",
            'subtitle' => "ALTER TABLE `homepage_sections` ADD COLUMN `subtitle` VARCHAR(500) DEFAULT NULL AFTER `title`",
            'icon' => "ALTER TABLE `homepage_sections` ADD COLUMN `icon` VARCHAR(80) DEFAULT 'layout-template' AFTER `subtitle`",
            'content' => "ALTER TABLE `homepage_sections` ADD COLUMN `content` LONGTEXT DEFAULT NULL AFTER `icon`",
            'embed_url' => "ALTER TABLE `homepage_sections` ADD COLUMN `embed_url` TEXT DEFAULT NULL AFTER `content`",
            'embeds_json' => "ALTER TABLE `homepage_sections` ADD COLUMN `embeds_json` LONGTEXT DEFAULT NULL AFTER `embed_url`",
            'cards_json' => "ALTER TABLE `homepage_sections` ADD COLUMN `cards_json` LONGTEXT DEFAULT NULL AFTER `embeds_json`",
            'layout' => "ALTER TABLE `homepage_sections` ADD COLUMN `layout` VARCHAR(50) DEFAULT 'default' AFTER `cards_json`",
            'background_style' => "ALTER TABLE `homepage_sections` ADD COLUMN `background_style` VARCHAR(50) DEFAULT 'plain' AFTER `layout`",
            'accent_color' => "ALTER TABLE `homepage_sections` ADD COLUMN `accent_color` VARCHAR(20) DEFAULT '#0d47a1' AFTER `background_style`",
            'padding_size' => "ALTER TABLE `homepage_sections` ADD COLUMN `padding_size` VARCHAR(20) DEFAULT 'normal' AFTER `accent_color`",
            'show_header' => "ALTER TABLE `homepage_sections` ADD COLUMN `show_header` TINYINT(1) NOT NULL DEFAULT 1 AFTER `padding_size`",
        ];

        foreach ($columns as $column => $sql) {
            $stmt = $pdo->query("SHOW COLUMNS FROM `homepage_sections` LIKE '$column'");
            if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                $pdo->exec($sql);
            }
        }

        $countStmt = $pdo->query("SELECT COUNT(*) AS total FROM `homepage_sections` WHERE `page_id` IS NULL");
        $total = (int)($countStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
        if ($total > 0) {
            return;
        }

        $defaults = [
            ['news_ticker', 'ข่าวแถบเลื่อน', '', 'megaphone', 0, 1, 0],
            ['latest_news', 'ข่าวประชาสัมพันธ์', '', 'megaphone', 10, 1, 1],
            ['downloads', 'เอกสาร / ดาวน์โหลด', 'เอกสาร คู่มือ และแบบฟอร์มต่างๆ', 'download', 20, 1, 1],
            ['document_tabs', 'เอกสาร', '', 'file-text', 30, 1, 1],
            ['calendar', 'แผนปฏิบัติงาน', '', 'calendar', 40, 1, 1],
        ];

        $insert = $pdo->prepare("
            INSERT INTO `homepage_sections` (
                `page_id`, `section_type`, `preset_key`, `title`, `subtitle`, `icon`, `sort_order`, `is_active`, `show_header`
            ) VALUES (NULL, 'preset', ?, ?, ?, ?, ?, ?, ?)
        ");

        foreach ($defaults as $section) {
            $insert->execute($section);
        }
    } catch (Throwable $e) {
        // Keep the app running even if schema sync cannot be applied automatically.
    }
}
