<?php
declare(strict_types=1);

/**
 * Safe, idempotent CLI upgrade script to apply the Task-Oriented 6-category One-Stop Portal catalog.
 * - Preserves all admin/teacher accounts, passwords, public_url, contact, notice, and any real URLs already configured.
 * - Replaces only legacy unlinked placeholder demo items (url IS NULL) with the curated 21-item catalog.
 * - Updates SENA Asset in place while preserving its real URL.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__).'/app/bootstrap.php';

$pdo = db();
$legacyPlaceholders = [
    'ข้อมูลนักศึกษา',
    'ระบบสอบ N-NET',
    'SENA Guidance',
    'ผลการเรียน',
    'กิจกรรม กพช.',
    'ระบบคะแนนนักศึกษา',
    'E-Library',
    'รายงานและสถิติ',
    'แบบฟอร์มและเอกสาร',
];

$pdo->beginTransaction();
try {
    // Remove only unlinked legacy placeholder rows so custom/linked systems are never touched.
    $placeholdersSql = implode(',', array_fill(0, count($legacyPlaceholders), '?'));
    $findLegacy = $pdo->prepare("SELECT id FROM systems WHERE (url IS NULL OR url='') AND name IN ($placeholdersSql)");
    $findLegacy->execute($legacyPlaceholders);
    $legacyIds = $findLegacy->fetchAll(PDO::FETCH_COLUMN);
    if ($legacyIds) {
        $delSys = $pdo->prepare('DELETE FROM systems WHERE id=?');
        $delSet = $pdo->prepare('DELETE FROM settings WHERE setting_key=?');
        foreach ($legacyIds as $oldId) {
            $delSys->execute([(int)$oldId]);
            foreach (['system_categories_', 'system_icon_', 'favicon_rev_', 'system_upload_', 'system_meta_'] as $prefix) {
                $delSet->execute([$prefix.(int)$oldId]);
            }
        }
    }

    $setStmt = $pdo->prepare('INSERT INTO settings(setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
    $delCat = $pdo->prepare('DELETE FROM system_categories WHERE system_id=?');
    $insCat = $pdo->prepare('INSERT IGNORE INTO system_categories(system_id,category_key) VALUES (?,?)');
    $hasRelTable = management_ready($pdo);

    foreach (portal_v2_seed_catalog() as $idx => $item) {
        $sortOrder = $idx + 1;
        // Match existing SENA Asset by prefix or exact name so its live URL is preserved.
        $existing = null;
        if (str_starts_with($item['name'], 'SENA Asset')) {
            $find = $pdo->prepare("SELECT * FROM systems WHERE name='SENA Asset' OR name LIKE 'SENA Asset%' ORDER BY id LIMIT 1");
            $find->execute();
            $existing = $find->fetch();
        } else {
            $find = $pdo->prepare('SELECT * FROM systems WHERE name=? ORDER BY id LIMIT 1');
            $find->execute([$item['name']]);
            $existing = $find->fetch();
        }

        if ($existing) {
            $id = (int)$existing['id'];
            $url = !empty($existing['url']) ? $existing['url'] : $item['url'];
            $upd = $pdo->prepare('UPDATE systems SET name=?,description=?,url=?,icon=?,color=?,category=?,sort_order=?,featured=? WHERE id=?');
            $upd->execute([
                $item['name'],
                $item['description'],
                $url,
                $item['icon'],
                $item['color'],
                $item['category'],
                $sortOrder,
                $item['featured'],
                $id,
            ]);
        } else {
            $ins = $pdo->prepare('INSERT INTO systems(name,description,url,icon,color,category,sort_order,active,featured) VALUES (?,?,?,?,?,?,?,1,?)');
            $ins->execute([
                $item['name'],
                $item['description'],
                $item['url'],
                $item['icon'],
                $item['color'],
                $item['category'],
                $sortOrder,
                $item['featured'],
            ]);
            $id = (int)$pdo->lastInsertId();
        }

        $setStmt->execute(['system_categories_'.$id, json_encode($item['categories'], JSON_UNESCAPED_UNICODE)]);
        $setStmt->execute(['system_icon_'.$id, 'icon']);
        $setStmt->execute(['system_meta_'.$id, json_encode($item['meta'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
        if ($hasRelTable) {
            $delCat->execute([$id]);
            foreach ($item['categories'] as $catKey) {
                $insCat->execute([$id, $catKey]);
            }
        }
    }

    // Refresh default hub_categories only if not customized by admin.
    $pdo->commit();
    echo "อัปเกรดข้อมูลศูนย์รวมบริการดิจิทัล 6 หมวดหมู่ (" . count(portal_v2_seed_catalog()) . " ระบบ) สำเร็จแล้ว\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
}
