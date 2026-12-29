<?php
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'กรุณาเข้าสู่ระบบใหม่'], 401);
}
if (isReportTeacher()) {
    jsonResponse(['success' => false, 'message' => 'บัญชีครูมีสิทธิ์ใช้งานเมนูรายงานผลการดำเนินงาน'], 403);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

requireValidCsrfToken();

$db = getDB();
$action = $_POST['action'] ?? '';
$adminUserId = (int)($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);

function cmsUpdateLinkedHomepageSection(PDO $db, array $section, array $post) {
    $settings = is_array($section['settings'] ?? null) ? $section['settings'] : [];
    $legacyId = (int)($settings['legacy_homepage_section_id'] ?? 0);
    if ($legacyId <= 0) {
        return;
    }

    $stmt = $db->prepare("SELECT * FROM homepage_sections WHERE id = ? LIMIT 1");
    $stmt->execute([$legacyId]);
    $legacy = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$legacy) {
        return;
    }

    $legacyType = normalizeHomepageSectionType($legacy['section_type'] ?? 'content');
    $presetKey = $legacyType === 'preset' ? normalizeHomepagePresetKey($legacy['preset_key'] ?? '') : null;
    $title = trim((string)($post['title'] ?? $legacy['title'] ?? ''));
    $subtitle = trim((string)($post['subtitle'] ?? $legacy['subtitle'] ?? ''));
    $icon = normalizeLucideIconName($post['icon'] ?? $legacy['icon'] ?? 'layout-template', 'layout-template');
    $layout = normalizeHomepageLayout($post['layout'] ?? $legacy['layout'] ?? 'default');
    $background = normalizeHomepageBackgroundStyle($post['background'] ?? $legacy['background_style'] ?? 'plain');
    $accent = normalizeHexColor($post['accent'] ?? $legacy['accent_color'] ?? '#0d47a1', '#0d47a1');
    $spacing = normalizeHomepagePaddingSize($post['spacing'] ?? $legacy['padding_size'] ?? 'normal');
    $showHeader = isset($post['show_header']) ? (int)!empty($post['show_header']) : (int)($legacy['show_header'] ?? 1);
    $isActive = isset($post['is_active']) ? 1 : 0;
    $sortOrder = (int)($post['sort_order'] ?? $legacy['sort_order'] ?? 0);
    $content = (string)($legacy['content'] ?? '');
    $embedUrl = (string)($legacy['embed_url'] ?? '');
    $embedsJson = (string)($legacy['embeds_json'] ?? '[]');
    $cardsJson = (string)($legacy['cards_json'] ?? '[]');

    if ($legacyType === 'embed') {
        $embedPost = $post;
        if (is_array($post['embed_url'] ?? null)) {
            $expanded = [
                'embed_title' => [],
                'embed_url' => [],
                'embed_code' => [],
                'embed_title_font_size' => [],
                'embed_width' => [],
                'embed_x' => [],
                'embed_y' => [],
                'embed_height' => [],
            ];
            $count = max(
                count($post['embed_title'] ?? []),
                count($post['embed_url'] ?? []),
                count($post['embed_code'] ?? [])
            );
            for ($i = 0; $i < $count; $i++) {
                $rawUrl = (string)($post['embed_url'][$i] ?? '');
                $urls = array_values(array_filter(array_map('trim', explode(',', $rawUrl))));
                if (empty($urls)) {
                    $urls = [''];
                }
                foreach ($urls as $urlIndex => $url) {
                    $expanded['embed_title'][] = $post['embed_title'][$i] ?? '';
                    $expanded['embed_url'][] = $url;
                    $expanded['embed_code'][] = $urlIndex === 0 ? ($post['embed_code'][$i] ?? '') : '';
                    $expanded['embed_title_font_size'][] = $post['embed_title_font_size'][$i] ?? 16;
                    $expanded['embed_width'][] = $post['embed_width'][$i] ?? 0;
                    $expanded['embed_x'][] = $post['embed_x'][$i] ?? 0;
                    $expanded['embed_y'][] = ((int)($post['embed_y'][$i] ?? 0)) + ($urlIndex * 280);
                    $expanded['embed_height'][] = $post['embed_height'][$i] ?? 0;
                }
            }
            $embedPost = array_merge($post, $expanded);
        }
        $embedsJson = buildHomepageEmbedsJsonFromPost($embedPost);
        $embeds = json_decode($embedsJson, true);
        $embedUrl = '';
        $content = '';
        if (is_array($embeds) && !empty($embeds)) {
            $first = $embeds[0];
            $embedUrl = (string)($first['url'] ?? '');
            $content = (string)($first['code'] ?? '');
        }
    } elseif ($legacyType === 'content') {
        $content = sanitizeRichContent($post['content'] ?? '');
        $embedUrl = '';
        $embedsJson = json_encode([], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } elseif ($legacyType !== 'cards') {
        $embedUrl = '';
        $embedsJson = json_encode([], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($legacyType !== 'preset') {
            $content = '';
        }
    }

    if ($legacyType !== 'cards') {
        $cardsJson = json_encode([], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    $update = $db->prepare("
        UPDATE homepage_sections
        SET section_type = ?, preset_key = ?, title = ?, subtitle = ?, icon = ?, content = ?,
            embed_url = ?, embeds_json = ?, cards_json = ?, layout = ?, background_style = ?, accent_color = ?,
            padding_size = ?, show_header = ?, sort_order = ?, is_active = ?
        WHERE id = ?
    ");
    $update->execute([
        $legacyType,
        $presetKey,
        $title !== '' ? $title : ($legacy['title'] ?? 'Section'),
        $subtitle,
        $icon,
        $content,
        $embedUrl,
        $embedsJson,
        $cardsJson,
        $layout,
        $background,
        $accent,
        $spacing,
        $showHeader,
        $sortOrder,
        $isActive,
        $legacyId,
    ]);
}

function cmsSaveSettingValue(PDO $db, $key, $value) {
    $stmt = $db->prepare("
        INSERT INTO settings (setting_key, setting_value)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
    ");
    $stmt->execute([(string)$key, (string)$value]);
}

function cmsSyncBasicPageFromBuilder(PDO $db, $pageId) {
    $page = cmsGetPageById($db, (int)$pageId);
    if (!$page || (string)($page['page_type'] ?? '') !== 'basic') {
        return;
    }

    $legacySource = (string)($page['legacy_source'] ?? '');
    $slug = strpos($legacySource, 'basic:') === 0 ? substr($legacySource, 6) : (string)($page['slug'] ?? '');
    $slug = preg_replace('/[^a-z0-9-]/', '', strtolower(trim($slug)));
    if ($slug === '') {
        return;
    }

    $sections = cmsGetSectionsByPageId($db, (int)$pageId, true);
    $hero = null;
    $summary = null;
    $content = null;
    $highlights = [];

    foreach ($sections as $section) {
        $type = (string)($section['section_type'] ?? '');
        if ($hero === null && $type === 'hero') {
            $hero = $section;
            continue;
        }
        if ($type === 'card_grid' && empty($highlights)) {
            foreach (($section['blocks'] ?? []) as $block) {
                if (empty($block['is_active'])) {
                    continue;
                }
                $text = trim(strip_tags((string)($block['content'] ?? '')));
                if ($text === '') {
                    $text = trim((string)($block['title'] ?? ''));
                }
                if ($text !== '') {
                    $highlights[] = $text;
                }
            }
            continue;
        }
        if ($summary === null && $type === 'rich_text') {
            $summary = $section;
            $content = $section;
        } elseif ($content === null && $type === 'rich_text') {
            $content = $section;
        }
    }

    $heroSettings = is_array($hero['settings'] ?? null) ? $hero['settings'] : [];
    $menuTitle = trim((string)($page['title'] ?? ''));
    $pageTitle = trim((string)($hero['title'] ?? $menuTitle));
    $introText = trim((string)($hero['subtitle'] ?? $page['summary'] ?? ''));
    $summaryTitle = trim((string)($summary['title'] ?? $pageTitle));
    $summaryText = trim((string)($hero['content'] ?? ''));
    if ($summaryText === '' && $content) {
        $summaryText = trim(strip_tags((string)($content['subtitle'] ?? '')));
    }

    $update = $db->prepare("
        UPDATE basic_pages
        SET menu_title = ?, page_title = ?, hero_kicker = ?, intro_text = ?, summary_title = ?,
            summary_text = ?, highlight_items = ?, content = ?, hero_image = ?, accent_color = ?,
            card_radius = ?, is_active = ?, updated_at = CURRENT_TIMESTAMP
        WHERE slug = ?
    ");
    $update->execute([
        $menuTitle !== '' ? $menuTitle : $pageTitle,
        $pageTitle !== '' ? $pageTitle : $menuTitle,
        trim((string)($heroSettings['kicker'] ?? 'ข้อมูลพื้นฐาน')),
        $introText,
        $summaryTitle !== '' ? $summaryTitle : 'รายละเอียด',
        $summaryText,
        json_encode(array_values($highlights), JSON_UNESCAPED_UNICODE),
        (string)($content['content'] ?? ''),
        trim((string)($heroSettings['image_url'] ?? '')),
        normalizeHexColor($page['accent_color'] ?? '', '#1d4ed8'),
        normalizeManagedCardRadius($page['card_radius'] ?? 20, 20),
        (string)($page['status'] ?? '') === 'published' ? 1 : 0,
        $slug,
    ]);

    if (function_exists('syncBasicInfoMenuTitle')) {
        syncBasicInfoMenuTitle($db, $slug, $menuTitle !== '' ? $menuTitle : $pageTitle);
    }
}

function cmsUpdateBlockPositionsFromPost(PDO $db, $sectionId, array $post) {
    $blockIds = is_array($post['block_position_id'] ?? null) ? $post['block_position_id'] : [];
    if (empty($blockIds)) {
        return;
    }

    $widths = is_array($post['block_width'] ?? null) ? $post['block_width'] : [];
    $xs = is_array($post['block_x'] ?? null) ? $post['block_x'] : [];
    $ys = is_array($post['block_y'] ?? null) ? $post['block_y'] : [];
    $heights = is_array($post['block_height'] ?? null) ? $post['block_height'] : [];
    $find = $db->prepare("SELECT id, settings_json FROM cms_blocks WHERE id = ? AND section_id = ? LIMIT 1");
    $update = $db->prepare("UPDATE cms_blocks SET settings_json = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND section_id = ?");

    foreach ($blockIds as $index => $rawBlockId) {
        $blockId = (int)$rawBlockId;
        if ($blockId <= 0) {
            continue;
        }

        $find->execute([$blockId, (int)$sectionId]);
        $block = $find->fetch(PDO::FETCH_ASSOC);
        if (!$block) {
            continue;
        }

        $settings = cmsJsonDecode($block['settings_json'] ?? '{}', []);
        $settings['width'] = function_exists('normalizeHomepageItemWidth') ? normalizeHomepageItemWidth($widths[$index] ?? 0) : max(0, min(100, (int)($widths[$index] ?? 0)));
        $settings['x'] = function_exists('normalizeHomepageItemPosition') ? normalizeHomepageItemPosition($xs[$index] ?? 0) : max(0, min(100, (int)($xs[$index] ?? 0)));
        $settings['y'] = function_exists('normalizeHomepageItemOffset') ? normalizeHomepageItemOffset($ys[$index] ?? 0) : max(0, min(4000, (int)($ys[$index] ?? 0)));
        $settings['height'] = function_exists('normalizeHomepageItemHeight') ? normalizeHomepageItemHeight($heights[$index] ?? 0) : max(0, min(1400, (int)($heights[$index] ?? 0)));

        $update->execute([cmsJsonEncode($settings), $blockId, (int)$sectionId]);
    }
}

function cmsBuildSectionEmbedsFromPost(array $post) {
    $titles = is_array($post['embed_title'] ?? null) ? $post['embed_title'] : [];
    $urls = is_array($post['embed_url'] ?? null) ? $post['embed_url'] : [];
    $codes = is_array($post['embed_code'] ?? null) ? $post['embed_code'] : [];
    $fontSizes = is_array($post['embed_title_font_size'] ?? null) ? $post['embed_title_font_size'] : [];
    $widths = is_array($post['embed_width'] ?? null) ? $post['embed_width'] : [];
    $xs = is_array($post['embed_x'] ?? null) ? $post['embed_x'] : [];
    $ys = is_array($post['embed_y'] ?? null) ? $post['embed_y'] : [];
    $heights = is_array($post['embed_height'] ?? null) ? $post['embed_height'] : [];
    $count = max(count($titles), count($urls), count($codes), 1);
    $embeds = [];

    for ($i = 0; $i < $count; $i++) {
        $embeds[] = [
            'title' => $titles[$i] ?? ('วิดีโอ ' . ($i + 1)),
            'url' => $urls[$i] ?? '',
            'code' => $codes[$i] ?? '',
            'title_font_size' => $fontSizes[$i] ?? 16,
            'width' => $widths[$i] ?? ($count === 1 ? 100 : 48),
            'x' => $xs[$i] ?? 0,
            'y' => $ys[$i] ?? ($i * 300),
            'height' => $heights[$i] ?? 360,
        ];
    }

    return cmsNormalizeSectionEmbeds($embeds);
}

try {
    switch ($action) {
        case 'save_page':
            $pageId = (int)($_POST['page_id'] ?? 0);
            $payload = [
                'title' => $_POST['title'] ?? '',
                'slug' => $_POST['slug'] ?? '',
                'page_type' => $_POST['page_type'] ?? 'custom',
                'summary' => $_POST['summary'] ?? '',
                'status' => $_POST['status'] ?? 'draft',
                'template' => $_POST['template'] ?? 'standard',
                'accent_color' => $_POST['accent_color'] ?? '#0d47a1',
                'card_radius' => $_POST['card_radius'] ?? 18,
                'layout_width' => $_POST['layout_width'] ?? 1280,
                'sort_order' => $_POST['sort_order'] ?? 0,
                'user_id' => $adminUserId,
            ];
            if ($pageId > 0) {
                cmsUpdatePage($db, $pageId, $payload);
            } else {
                $pageId = cmsCreatePage($db, $payload);
            }
            cmsSyncBasicPageFromBuilder($db, $pageId);
            $selectedSectionId = (int)($_POST['section_id'] ?? 0);
            $redirect = BASE_URL . '/admin/cms_builder.php?id=' . $pageId;
            if ($selectedSectionId > 0) {
                $redirect .= '&section_id=' . $selectedSectionId;
            }
            jsonResponse([
                'success' => true,
                'message' => 'บันทึกหน้าเรียบร้อยแล้ว',
                'page_id' => $pageId,
                'redirect' => $redirect,
            ]);
            break;

        case 'delete_page':
            cmsDeletePage($db, (int)($_POST['page_id'] ?? 0));
            jsonResponse(['success' => true, 'message' => 'ลบหน้าเรียบร้อยแล้ว']);
            break;

        case 'add_section':
            $pageId = (int)($_POST['page_id'] ?? 0);
            $type = cmsNormalizeSectionType($_POST['section_type'] ?? 'rich_text');
            $types = cmsGetSectionTypeOptions();
            $sectionId = cmsCreateSection($db, $pageId, [
                'section_type' => $type,
                'title' => $_POST['title'] ?? ($types[$type]['label'] ?? 'Section'),
                'subtitle' => $_POST['subtitle'] ?? '',
                'content' => cmsDefaultSectionContent($type),
                'settings' => cmsDefaultSectionSettings($type),
            ]);
            cmsSeedSectionStarterBlocks($db, $sectionId, $type);
            cmsSaveRevision($db, $pageId, 'เพิ่ม Section', $adminUserId);
            jsonResponse([
                'success' => true,
                'message' => 'เพิ่ม Section เรียบร้อยแล้ว',
                'section_id' => $sectionId,
                'redirect' => BASE_URL . '/admin/cms_builder.php?id=' . $pageId . '&section_id=' . $sectionId,
            ]);
            break;

        case 'save_section':
            $sectionId = (int)($_POST['section_id'] ?? 0);
            $section = cmsGetSectionById($db, $sectionId);
            if (!$section) {
                throw new RuntimeException('ไม่พบ Section');
            }
            $settings = [
                'background' => $_POST['background'] ?? 'white',
                'spacing' => $_POST['spacing'] ?? 'normal',
                'layout' => $_POST['layout'] ?? 'default',
                'columns' => isset($_POST['columns']) ? (int)$_POST['columns'] : null,
                'accent' => $_POST['accent'] ?? '',
                'image_url' => $_POST['image_url'] ?? '',
                'embed_url' => is_array($_POST['embed_url'] ?? null) ? '' : ($_POST['embed_url'] ?? ''),
                'button_text' => $_POST['button_text'] ?? '',
                'link_url' => $_POST['link_url'] ?? '',
                'kicker' => $_POST['kicker'] ?? '',
            ];
            if (is_array($_POST['embed_title'] ?? null) || is_array($_POST['embed_url'] ?? null) || is_array($_POST['embed_code'] ?? null)) {
                $embeds = cmsBuildSectionEmbedsFromPost($_POST);
                $settings['embeds'] = $embeds;
                $firstEmbed = $embeds[0] ?? [];
                $settings['embed_url'] = (string)($firstEmbed['url'] ?? '');
            }
            if (array_key_exists('news_grid_style', $_POST)) {
                $settings['news_grid_style'] = function_exists('cmsNormalizeNewsGridStyle') ? cmsNormalizeNewsGridStyle($_POST['news_grid_style'] ?? '') : ($_POST['news_grid_style'] ?? '');
                $settings['news_items_limit'] = max(4, min(12, (int)($_POST['news_items_limit'] ?? 6)));
                $settings['news_layout_free'] = isset($_POST['news_layout_free']) ? 1 : 0;
                $newsIndexes = is_array($_POST['news_item_index'] ?? null) ? $_POST['news_item_index'] : [];
                $newsWidths = is_array($_POST['news_item_width'] ?? null) ? $_POST['news_item_width'] : [];
                $newsXs = is_array($_POST['news_item_x'] ?? null) ? $_POST['news_item_x'] : [];
                $newsYs = is_array($_POST['news_item_y'] ?? null) ? $_POST['news_item_y'] : [];
                $newsHeights = is_array($_POST['news_item_height'] ?? null) ? $_POST['news_item_height'] : [];
                $newsLayoutItems = [];
                $newsLayoutCount = min(12, count($newsIndexes));
                for ($i = 0; $i < $newsLayoutCount; $i++) {
                    $newsLayoutItems[] = [
                        'index' => max(0, min(50, (int)($newsIndexes[$i] ?? $i))),
                        'width' => max(10, min(100, (int)($newsWidths[$i] ?? 30))),
                        'x' => max(0, min(100, (int)($newsXs[$i] ?? 0))),
                        'y' => max(0, min(4000, (int)($newsYs[$i] ?? 0))),
                        'height' => max(100, min(1600, (int)($newsHeights[$i] ?? 220))),
                    ];
                }
                $settings['news_layout_items'] = $newsLayoutItems;
            }
            $settings = array_filter($settings, static function ($value) {
                return $value !== null;
            });
            cmsUpdateSection($db, $sectionId, [
                'section_type' => $_POST['section_type'] ?? $section['section_type'],
                'title' => $_POST['title'] ?? '',
                'subtitle' => $_POST['subtitle'] ?? '',
                'icon' => $_POST['icon'] ?? 'layout-template',
                'content' => $_POST['content'] ?? '',
                'settings' => $settings,
                'sort_order' => $_POST['sort_order'] ?? 0,
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
            ]);
            $updatedSection = cmsGetSectionById($db, $sectionId);
            $updatedType = cmsNormalizeSectionType($updatedSection['section_type'] ?? $section['section_type']);
            if (in_array($updatedType, ['card_grid', 'gallery', 'faq'], true) && empty($updatedSection['blocks'])) {
                cmsSeedSectionStarterBlocks($db, $sectionId, $updatedType);
            }
            cmsUpdateLinkedHomepageSection($db, $section, $_POST);
            $nextSettings = cmsJsonDecode($section['settings_json'] ?? '{}', []);
            $legacyPreset = trim((string)($nextSettings['legacy_preset'] ?? ''));
            if ($legacyPreset === 'calendar' && array_key_exists('calendar_embed_url', $_POST)) {
                cmsSaveSettingValue($db, 'google_calendar_embed_url', normalizeGoogleCalendarEmbedUrl($_POST['calendar_embed_url'] ?? '', ''));
            }
            cmsUpdateBlockPositionsFromPost($db, $sectionId, $_POST);
            cmsSaveRevision($db, (int)$section['page_id'], 'บันทึก Section', $adminUserId);
            cmsSyncBasicPageFromBuilder($db, (int)$section['page_id']);
            jsonResponse([
                'success' => true,
                'message' => 'บันทึก Section เรียบร้อยแล้ว',
                'redirect' => BASE_URL . '/admin/cms_builder.php?id=' . (int)$section['page_id'] . '&section_id=' . $sectionId,
            ]);
            break;

        case 'delete_section':
            $section = cmsGetSectionById($db, (int)($_POST['section_id'] ?? 0));
            if (!$section) {
                throw new RuntimeException('ไม่พบ Section');
            }
            cmsDeleteSection($db, (int)$section['id']);
            cmsSaveRevision($db, (int)$section['page_id'], 'ลบ Section', $adminUserId);
            cmsSyncBasicPageFromBuilder($db, (int)$section['page_id']);
            jsonResponse([
                'success' => true,
                'message' => 'ลบ Section เรียบร้อยแล้ว',
                'redirect' => BASE_URL . '/admin/cms_builder.php?id=' . (int)$section['page_id'],
            ]);
            break;

        case 'move_section':
            $sectionId = (int)($_POST['section_id'] ?? 0);
            $section = cmsGetSectionById($db, $sectionId);
            if (!$section) {
                throw new RuntimeException('ไม่พบ Section');
            }
            cmsMoveSection($db, $sectionId, $_POST['direction'] ?? 'down');
            cmsSaveRevision($db, (int)$section['page_id'], 'เลื่อนตำแหน่ง Section', $adminUserId);
            cmsSyncBasicPageFromBuilder($db, (int)$section['page_id']);
            jsonResponse([
                'success' => true,
                'message' => 'เลื่อนตำแหน่ง Section แล้ว',
                'redirect' => BASE_URL . '/admin/cms_builder.php?id=' . (int)$section['page_id'] . '&section_id=' . $sectionId,
            ]);
            break;

        case 'duplicate_section':
            $sectionId = (int)($_POST['section_id'] ?? 0);
            $section = cmsGetSectionById($db, $sectionId);
            if (!$section) {
                throw new RuntimeException('ไม่พบ Section');
            }
            $newSectionId = cmsDuplicateSection($db, $sectionId);
            cmsSaveRevision($db, (int)$section['page_id'], 'คัดลอก Section', $adminUserId);
            cmsSyncBasicPageFromBuilder($db, (int)$section['page_id']);
            jsonResponse([
                'success' => true,
                'message' => 'คัดลอก Section เรียบร้อยแล้ว',
                'redirect' => BASE_URL . '/admin/cms_builder.php?id=' . (int)$section['page_id'] . '&section_id=' . $newSectionId,
            ]);
            break;

        case 'add_block':
            $sectionId = (int)($_POST['section_id'] ?? 0);
            $section = cmsGetSectionById($db, $sectionId);
            if (!$section) {
                throw new RuntimeException('ไม่พบ Section');
            }
            $sectionType = cmsNormalizeSectionType($section['section_type'] ?? 'card_grid');
            $defaultBlocks = cmsDefaultBlocksForSection($sectionType);
            $defaultBlock = $defaultBlocks[0] ?? [];
            $nextNumber = count($section['blocks'] ?? []) + 1;
            $defaultSettings = is_array($defaultBlock['settings'] ?? null) ? $defaultBlock['settings'] : [];
            if (in_array($sectionType, ['card_grid', 'gallery'], true)) {
                $defaultSettings = array_merge($defaultSettings, [
                    'width' => 32,
                    'x' => (($nextNumber - 1) % 3) * 34,
                    'y' => intdiv($nextNumber - 1, 3) * ($sectionType === 'gallery' ? 290 : 310),
                    'height' => $sectionType === 'gallery' ? 260 : 280,
                ]);
            }
            $blockId = cmsCreateBlock($db, $sectionId, [
                'block_type' => $_POST['block_type'] ?? ($defaultBlock['block_type'] ?? ($sectionType === 'gallery' ? 'image' : ($sectionType === 'faq' ? 'faq' : 'card'))),
                'title' => $_POST['title'] ?? ($sectionType === 'gallery' ? 'รูปภาพ ' . $nextNumber : ($sectionType === 'faq' ? 'คำถามที่พบบ่อย ' . $nextNumber : 'การ์ดใหม่ ' . $nextNumber)),
                'content' => $_POST['content'] ?? ($defaultBlock['content'] ?? ''),
                'icon' => $_POST['icon'] ?? ($defaultBlock['icon'] ?? ($sectionType === 'gallery' ? 'image' : ($sectionType === 'faq' ? 'circle-help' : 'sparkles'))),
                'button_text' => $_POST['button_text'] ?? '',
                'link_url' => $_POST['link_url'] ?? '',
                'image_url' => $_POST['image_url'] ?? '',
                'settings' => $defaultSettings,
            ]);
            cmsSaveRevision($db, (int)$section['page_id'], 'เพิ่มการ์ด', $adminUserId);
            cmsSyncBasicPageFromBuilder($db, (int)$section['page_id']);
            jsonResponse([
                'success' => true,
                'message' => 'เพิ่มการ์ดเรียบร้อยแล้ว',
                'block_id' => $blockId,
                'redirect' => BASE_URL . '/admin/cms_builder.php?id=' . (int)$section['page_id'] . '&section_id=' . $sectionId . '&block_id=' . $blockId,
            ]);
            break;

        case 'save_block':
            $blockId = (int)($_POST['block_id'] ?? 0);
            $block = cmsGetBlockById($db, $blockId);
            if (!$block) {
                throw new RuntimeException('ไม่พบการ์ด');
            }
            $section = cmsGetSectionById($db, (int)$block['section_id']);
            $blockSettings = is_array($block['settings'] ?? null) ? $block['settings'] : [];
            $blockSettings['color'] = $_POST['color'] ?? '#0d47a1';
            $blockSettings['width'] = function_exists('normalizeHomepageItemWidth') ? normalizeHomepageItemWidth($_POST['width'] ?? 0) : max(0, min(100, (int)($_POST['width'] ?? 0)));
            $blockSettings['x'] = function_exists('normalizeHomepageItemPosition') ? normalizeHomepageItemPosition($_POST['x'] ?? 0) : max(0, min(100, (int)($_POST['x'] ?? 0)));
            $blockSettings['y'] = function_exists('normalizeHomepageItemOffset') ? normalizeHomepageItemOffset($_POST['y'] ?? 0) : max(0, min(4000, (int)($_POST['y'] ?? 0)));
            $blockSettings['height'] = function_exists('normalizeHomepageItemHeight') ? normalizeHomepageItemHeight($_POST['height'] ?? 0) : max(0, min(1400, (int)($_POST['height'] ?? 0)));
            cmsUpdateBlock($db, $blockId, [
                'block_type' => $_POST['block_type'] ?? ($block['block_type'] ?? 'card'),
                'title' => $_POST['title'] ?? '',
                'content' => $_POST['content'] ?? '',
                'icon' => $_POST['icon'] ?? 'sparkles',
                'button_text' => $_POST['button_text'] ?? '',
                'link_url' => $_POST['link_url'] ?? '',
                'image_url' => $_POST['image_url'] ?? '',
                'sort_order' => $_POST['sort_order'] ?? 0,
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
                'settings' => $blockSettings,
            ]);
            if ($section) {
                cmsSaveRevision($db, (int)$section['page_id'], 'บันทึกการ์ด', $adminUserId);
                cmsSyncBasicPageFromBuilder($db, (int)$section['page_id']);
            }
            jsonResponse([
                'success' => true,
                'message' => 'บันทึกการ์ดเรียบร้อยแล้ว',
                'redirect' => $section ? BASE_URL . '/admin/cms_builder.php?id=' . (int)$section['page_id'] . '&section_id=' . (int)$section['id'] . '&block_id=' . $blockId : null,
            ]);
            break;

        case 'delete_block':
            $block = cmsGetBlockById($db, (int)($_POST['block_id'] ?? 0));
            if (!$block) {
                throw new RuntimeException('ไม่พบการ์ด');
            }
            $section = cmsGetSectionById($db, (int)$block['section_id']);
            cmsDeleteBlock($db, (int)$block['id']);
            if ($section) {
                cmsSaveRevision($db, (int)$section['page_id'], 'ลบการ์ด', $adminUserId);
                cmsSyncBasicPageFromBuilder($db, (int)$section['page_id']);
            }
            jsonResponse([
                'success' => true,
                'message' => 'ลบการ์ดเรียบร้อยแล้ว',
                'redirect' => $section ? BASE_URL . '/admin/cms_builder.php?id=' . (int)$section['page_id'] . '&section_id=' . (int)$section['id'] : null,
            ]);
            break;

        case 'move_block':
            $blockId = (int)($_POST['block_id'] ?? 0);
            $block = cmsGetBlockById($db, $blockId);
            if (!$block) {
                throw new RuntimeException('ไม่พบการ์ด');
            }
            $section = cmsGetSectionById($db, (int)$block['section_id']);
            cmsMoveBlock($db, $blockId, $_POST['direction'] ?? 'down');
            if ($section) {
                cmsSaveRevision($db, (int)$section['page_id'], 'เลื่อนตำแหน่งการ์ด', $adminUserId);
                cmsSyncBasicPageFromBuilder($db, (int)$section['page_id']);
            }
            jsonResponse([
                'success' => true,
                'message' => 'เลื่อนตำแหน่งการ์ดแล้ว',
                'redirect' => $section ? BASE_URL . '/admin/cms_builder.php?id=' . (int)$section['page_id'] . '&section_id=' . (int)$section['id'] . '&block_id=' . $blockId : null,
            ]);
            break;

        case 'duplicate_block':
            $blockId = (int)($_POST['block_id'] ?? 0);
            $block = cmsGetBlockById($db, $blockId);
            if (!$block) {
                throw new RuntimeException('ไม่พบการ์ด');
            }
            $section = cmsGetSectionById($db, (int)$block['section_id']);
            $newBlockId = cmsDuplicateBlock($db, $blockId);
            if ($section) {
                cmsSaveRevision($db, (int)$section['page_id'], 'คัดลอกการ์ด', $adminUserId);
                cmsSyncBasicPageFromBuilder($db, (int)$section['page_id']);
            }
            jsonResponse([
                'success' => true,
                'message' => 'คัดลอกการ์ดเรียบร้อยแล้ว',
                'redirect' => $section ? BASE_URL . '/admin/cms_builder.php?id=' . (int)$section['page_id'] . '&section_id=' . (int)$section['id'] . '&block_id=' . $newBlockId : null,
            ]);
            break;

        case 'publish_page':
            $pageId = (int)($_POST['page_id'] ?? 0);
            $page = cmsGetPageById($db,$pageId);
            if (($page['page_type'] ?? '') === 'home') {
                require_once __DIR__ . '/../includes/smart_documents.php';
                if (smartRelease($db,$page) !== null) {
                    jsonResponse(['success'=>false,'message'=>'จัดการฉบับเผยแพร่ของหน้าแรกในแท็บจัดวางขั้นสูง'],409);
                }
            }
            cmsPublishPage($db, $pageId, $adminUserId);
            cmsSyncBasicPageFromBuilder($db, $pageId);
            jsonResponse([
                'success' => true,
                'message' => 'เผยแพร่หน้าเรียบร้อยแล้ว',
                'redirect' => BASE_URL . '/admin/cms_builder.php?id=' . $pageId,
            ]);
            break;

        case 'upload_media':
            if (empty($_FILES['file']['name'])) {
                throw new RuntimeException('กรุณาเลือกไฟล์รูปภาพ');
            }
            require_once __DIR__ . '/../includes/gdrive_storage.php';
            $folderId = cmsResolveMediaFolderId($db, (int)($_POST['folder_id'] ?? 0), 'cms');
            $folder = $folderId ? cmsGetMediaFolderById($db, $folderId) : null;
            $uploadDirectory = 'cms';
            if ($folder && !empty($folder['slug']) && $folder['slug'] !== 'cms') {
                $uploadDirectory .= '/' . cmsNormalizeMediaFolderSlug($folder['slug'], 'cms');
            }

            if (gdriveIsModuleActive($db, 'news')) {
                $origSize = (int)($_FILES['file']['size'] ?? 0);
                $imgDim = !empty($_FILES['file']['tmp_name']) ? @getimagesize((string)$_FILES['file']['tmp_name']) : null;
                $gdUpload = gdriveHandleAdminUpload($db, $_FILES['file'], 'news', '', $uploadDirectory, true, pathinfo((string)$_FILES['file']['name'], PATHINFO_FILENAME));
                if (!empty($gdUpload['success']) && ($gdUpload['storage'] ?? '') === 'gdrive') {
                    $driveUrl = (string)$gdUpload['image_url'];
                    $assetId = cmsSaveMediaAsset($db, [
                        'filename' => (string)($gdUpload['filename'] ?? basename((string)$_FILES['file']['name'])),
                        'original_name' => (string)($_FILES['file']['name'] ?? ''),
                        'path' => $driveUrl,
                        'folder_id' => $folderId,
                        'mime_type' => $imgDim['mime'] ?? 'image/jpeg',
                        'file_size' => (int)($gdUpload['size'] ?? $origSize),
                        'width' => $imgDim[0] ?? null,
                        'height' => $imgDim[1] ?? null,
                        'alt_text' => is_string($_POST['alt_text'] ?? null) ? $_POST['alt_text'] : '',
                        'created_by' => $adminUserId,
                    ]);
                    jsonResponse([
                        'success' => true,
                        'message' => 'อัปโหลดรูปขึ้น Google Drive เรียบร้อยแล้ว ขนาด ' . formatBytes((int)($gdUpload['size'] ?? $origSize)) . ' (ไม่ใช้พื้นที่เซิร์ฟเวอร์)',
                        'asset_id' => $assetId,
                        'folder_id' => $folderId,
                        'folder_name' => $folder['name'] ?? '',
                        'path' => $driveUrl,
                        'url' => $driveUrl,
                        'storage' => 'gdrive',
                    ]);
                    break;
                }
            }

            $upload = uploadFile($_FILES['file'], $uploadDirectory, [
                'max_size' => 10 * 1024 * 1024,
                'max_width' => 2200,
                'max_height' => 2200,
                'quality' => 84,
                'allowed_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
                'orient_jpeg' => true,
            ]);
            if (empty($upload['success'])) {
                throw new RuntimeException($upload['message'] ?? 'อัปโหลดไม่สำเร็จ');
            }
            $absolutePath = __DIR__ . '/../' . $upload['path'];
            $size = is_file($absolutePath) ? @getimagesize($absolutePath) : null;
            try {
                $assetId = cmsSaveMediaAsset($db, [
                    'filename' => $upload['filename'] ?? basename($upload['path']),
                    'original_name' => $_FILES['file']['name'] ?? '',
                    'path' => $upload['path'],
                    'folder_id' => $folderId,
                    'mime_type' => $size['mime'] ?? '',
                    'file_size' => $upload['size'] ?? 0,
                    'width' => $size[0] ?? null,
                    'height' => $size[1] ?? null,
                    'alt_text' => is_string($_POST['alt_text'] ?? null) ? $_POST['alt_text'] : '',
                    'created_by' => $adminUserId,
                ]);
            } catch (Throwable) {
                deleteStoredUploadFile($upload['path']);
                error_log('Unable to store uploaded CMS media metadata.');
                throw new RuntimeException('บันทึกรูปเข้าคลังไม่สำเร็จ กรุณาลองอีกครั้ง');
            }
            $storedSize = (int)$upload['size'];
            $originalSize = (int)$upload['original_size'];
            jsonResponse([
                'success' => true,
                'message' => 'อัปโหลดรูปภาพเรียบร้อยแล้ว ขนาด ' . formatBytes($storedSize)
                    . ($storedSize < $originalSize ? ' จากเดิม ' . formatBytes($originalSize) : ''),
                'asset_id' => $assetId,
                'folder_id' => $folderId,
                'folder_name' => $folder['name'] ?? '',
                'path' => $upload['path'],
                'url' => BASE_URL . '/' . ltrim($upload['path'], '/'),
            ]);
            break;

        case 'update_media':
            cmsUpdateMediaAsset($db, (int)($_POST['asset_id'] ?? 0), [
                'original_name' => $_POST['original_name'] ?? '',
                'alt_text' => $_POST['alt_text'] ?? '',
                'folder_id' => $_POST['folder_id'] ?? 0,
                'focal_x' => $_POST['focal_x'] ?? 50,
                'focal_y' => $_POST['focal_y'] ?? 50,
            ]);
            jsonResponse(['success' => true, 'message' => 'บันทึกข้อมูลรูปภาพแล้ว']);
            break;

        case 'delete_media':
            require_once __DIR__ . '/../includes/gdrive_storage.php';
            $assetId = (int)($_POST['asset_id'] ?? 0);
            $asset = $assetId > 0 ? cmsGetMediaAssetById($db, $assetId) : null;
            if (!$asset) {
                throw new RuntimeException('ไม่พบไฟล์รูปภาพที่ต้องการลบ');
            }
            $assetPath = trim((string)($asset['path'] ?? ''));
            $db->prepare('DELETE FROM cms_media_assets WHERE id = ?')->execute([$assetId]);
            $trashedDrive = 0;
            if ($assetPath !== '' && gdriveIsUrl($assetPath)) {
                $trashedDrive = gdriveTrashUrlsIfUnused($db, [$assetPath], false);
            } elseif ($assetPath !== '') {
                deleteStoredUploadFile($assetPath);
            }
            jsonResponse([
                'success' => true,
                'message' => 'ลบรูปภาพออกจากคลังเรียบร้อยแล้ว' . ($trashedDrive > 0 ? ' (ย้ายไฟล์ใน Google Drive ลงถังขยะแล้ว)' : ''),
                'reload' => true,
            ]);
            break;

        case 'create_media_folder':
            $folderId = cmsCreateMediaFolder($db, [
                'name' => $_POST['name'] ?? '',
                'slug' => $_POST['slug'] ?? '',
                'description' => $_POST['description'] ?? '',
                'created_by' => $adminUserId,
            ]);
            jsonResponse([
                'success' => true,
                'message' => 'สร้างโฟลเดอร์รูปภาพเรียบร้อยแล้ว',
                'folder_id' => $folderId,
            ]);
            break;

        case 'sync_media_uploads':
            $stats = cmsSyncUploadedImagesToMediaLibrary($db, $adminUserId);
            jsonResponse([
                'success' => true,
                'message' => 'ดึงรูปเก่าเข้าคลังแล้ว: เพิ่มใหม่ ' . number_format($stats['imported']) . ' ไฟล์, พบของเดิม ' . number_format($stats['existing']) . ' ไฟล์',
                'stats' => $stats,
            ]);
            break;

        default:
            jsonResponse(['success' => false, 'message' => 'ไม่พบ action ที่ต้องการ'], 400);
    }
} catch (Throwable $e) {
    jsonResponse(['success' => false, 'message' => $e->getMessage()], 422);
}
