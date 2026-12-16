<?php

const HOME_NEWS_DEFAULT = 'bento';

function homeNewsTemplates(): array {
    return [
        'grid' => ['label'=>'01 Modern Card Grid', 'description'=>'การ์ดขนาดเท่ากัน สูงสุดสองแถว'],
        'hero-strip' => ['label'=>'02 Hero & News Strip', 'description'=>'ข่าวหลักเต็มแถว พร้อมแถบข่าวรองแนวนอน'],
        'bento' => ['label'=>'03 Bento News Grid', 'description'=>'ข่าวเด่นขนาดใหญ่สลับกับการ์ดขนาดเล็ก'],
        'timeline' => ['label'=>'04 News Timeline', 'description'=>'ไทม์ไลน์ตามวันที่และเวลาเผยแพร่'],
        'compact' => ['label'=>'05 Compact News Feed', 'description'=>'รายการกระชับพร้อมรูปย่อด้านซ้าย'],
        'carousel' => ['label'=>'06 News Carousel', 'description'=>'การ์ดเลื่อนแนวนอนพร้อมตัวบอกตำแหน่ง'],
        'category-columns' => ['label'=>'07 Category Columns', 'description'=>'แยกคอลัมน์ตามหมวดหมู่ข่าวจริง'],
        'editorial' => ['label'=>'08 Editorial Newspaper', 'description'=>'พาดหัวแบบหนังสือพิมพ์และรายการข่าวย่อย'],
        'masonry' => ['label'=>'09 Masonry Gallery', 'description'=>'การ์ดหลายความสูงพร้อมภาพตามสัดส่วนเดิม'],
        'spotlight' => ['label'=>'10 Interactive News Spotlight', 'description'=>'สลับข่าวเด่นจากแถบหัวข้อด้านล่าง'],
        'bulletin' => ['label'=>'11 News & Bulletin Board', 'description'=>'ข่าวกิจกรรมควบคู่กระดานประกาศ'],
        'calendar' => ['label'=>'12 Calendar News', 'description'=>'เลือกวันเผยแพร่จากปฏิทิน'],
        'dual-cover' => ['label'=>'13 Dual Cover Stories', 'description'=>'สองข่าวเด่นขนาดเท่ากันพร้อมแถบข่าวด่วน'],
        'photo-wall' => ['label'=>'14 Visual Photo Wall', 'description'=>'กำแพงภาพพร้อมพาดหัวซ้อนบนภาพ'],
        'accordion' => ['label'=>'15 Expandable News Accordion', 'description'=>'ขยายภาพและเนื้อหาจากหัวข้อข่าว'],
        'classic-featured-list' => ['label'=>'ข่าวเด่นและรายการ', 'description'=>'ภาพข่าวเด่นเต็มแถว ตามด้วยข่าวล่าสุดพร้อมรูปย่อ', 'classic'=>'featured-list'],
        'classic-grid' => ['label'=>'การ์ดเท่ากัน', 'description'=>'เรียงภาพและหัวข่าวเป็นตารางที่อ่านง่าย', 'classic'=>'grid'],
        'classic-magazine' => ['label'=>'แมกกาซีนข่าว', 'description'=>'ภาพอยู่ข้างข่าวหลัก ตามด้วยการ์ดข่าวสองคอลัมน์', 'classic'=>'magazine'],
        'classic-split' => ['label'=>'ภาพสลับข้อความ', 'description'=>'แสดงข่าวเต็มแถว สลับด้านภาพกับข้อความ', 'classic'=>'split'],
        'classic-timeline' => ['label'=>'ไทม์ไลน์กิจกรรม', 'description'=>'เรียงตามวันเผยแพร่ พร้อมเส้นนำสายตา', 'classic'=>'timeline'],
        'classic-headlines' => ['label'=>'พาดหัวกระชับ', 'description'=>'เน้นวันที่ ชื่อข่าว และคำโปรย อ่านได้หลายรายการในพื้นที่น้อย', 'classic'=>'headlines'],
        'classic-photo-wall' => ['label'=>'กำแพงภาพข่าว', 'description'=>'วางพาดหัวบนภาพ เหมาะกับข่าวกิจกรรมที่มีภาพเด่น', 'classic'=>'photo-wall'],
        'classic-bento' => ['label'=>'การ์ดใหญ่สลับเล็ก', 'description'=>'ให้ข่าวล่าสุดมีพื้นที่กว้างขึ้น แล้วตามด้วยการ์ดขนาดปกติ', 'classic'=>'bento'],
        'classic-poster' => ['label'=>'โปสเตอร์เต็มภาพ', 'description'=>'แสดงภาพแนวตั้งครบกรอบ เหมาะกับประกาศและอินโฟกราฟิก', 'classic'=>'poster'],
        'classic-carousel' => ['label'=>'แถบเลื่อนข่าว', 'description'=>'เลื่อนดูการ์ดด้วยปุ่มลูกศรหรือการปัดบนมือถือ', 'classic'=>'carousel'],
    ];
}

function normalizeHomeNewsTemplate(mixed $value, bool $preferClassic = false): string {
    if (!is_string($value)) return '';
    $templates = homeNewsTemplates();
    $classic = 'classic-' . $value;
    if ($preferClassic && isset($templates[$classic])) return $classic;
    if (isset($templates[$value])) return $value;
    return isset($templates[$classic]) ? $classic : '';
}

function homeNewsTemplateUsesOptions(string $template): bool {
    return isset(homeNewsTemplates()[$template]);
}

function publishedHomeNewsTemplate(): string {
    $settings = getSettings();
    if (!isset($settings['home_news_template'])) return HOME_NEWS_DEFAULT;

    // The 15-template release started storing these options whenever a template was published.
    // Older settings that used a shared key still refer to the original design.
    return normalizeHomeNewsTemplate($settings['home_news_template'], !array_key_exists('home_news_layout_options', $settings));
}

function homeNewsDisplayOptions(mixed $raw = []): array {
    $raw = is_array($raw) ? $raw : [];
    $options = [
        'limit'=>max(1,min(12,filter_var($raw['limit'] ?? 8,FILTER_VALIDATE_INT) ?: 8)),
        'columns'=>max(1,min(3,filter_var($raw['columns'] ?? 3,FILTER_VALIDATE_INT) ?: 3)),
        'accent'=>is_string($raw['accent'] ?? null) && preg_match('/^#[a-f0-9]{6}$/iD',$raw['accent']) ? $raw['accent'] : '#6734C6',
    ];
    foreach (homeNewsMetadataLabels() as $key => $label) {
        $options[$key] = in_array($raw[$key] ?? true,[true,1,'1'],true);
    }
    return $options;
}

function homeNewsMetadataLabels(): array {
    return ['date'=>'วันที่เผยแพร่','views'=>'จำนวนผู้เข้าชม','category'=>'หมวดหมู่',
        'facebook'=>'แหล่งที่มา Facebook','pin'=>'ข่าวปักหมุด'];
}

function publishedHomeNewsOptions(): array {
    return homeNewsDisplayOptions(json_decode((string)getSetting('home_news_layout_options'), true));
}

function homeNewsDay(mixed $value): string {
    if (!is_string($value) || !preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D',$value,$m)) return '';
    return (int)$m[1] >= 1970 && checkdate((int)$m[2],(int)$m[3],(int)$m[1]) ? $value : '';
}

function renderHomeNewsTemplate(string $template, array $items, ?array $options = null, int $category = 0): string {
    $info = homeNewsTemplates()[$template] ?? null;
    if ($info === null) return '';
    $options = $options === null ? publishedHomeNewsOptions() : homeNewsDisplayOptions($options);
    if (isset($info['classic'])) return renderClassicHomeNewsTemplate($template, $info['classic'], $items, $options);
    $limit = $template === 'grid' ? min($options['limit'], 2 * $options['columns']) : $options['limit'];
    $day = $template === 'calendar' ? homeNewsDay($_GET['news_day'] ?? '') : '';
    if ($day !== '') $items = getPublishedNewsItems(getDB(), $limit, 0, $category, '', $day);
    $items = array_slice($items, 0, $limit);
    $meta = static function (array $item) use ($options,$template): void {
        $date = publishedNewsDate($item);
        ?>
        <div class="hn-meta">
            <?php if ($options['date'] && $date !== ''): ?>
                <time datetime="<?= e(gmdate(DATE_ATOM,(int)$item['published_at'])) ?>"><?= e($date . ($template === 'timeline' ? ' · '.(new DateTimeImmutable('@'.(int)$item['published_at']))->setTimezone(new DateTimeZone('Asia/Bangkok'))->format('H:i').' น.' : '')) ?></time>
            <?php endif; ?>
            <?php if ($options['facebook'] && !empty($item['facebook_id'])): ?><span>Facebook</span><?php endif; ?>
            <?php if ($options['pin'] && !empty($item['is_pinned'])): ?><strong>ข่าวปักหมุด</strong><?php endif; ?>
            <?php if ($options['views'] && isset($item['views'])): ?><span>อ่าน <?= number_format((int)$item['views']) ?> ครั้ง</span><?php endif; ?>
        </div>
        <?php
    };
    $coverTag = static function (array $item) use ($options): string {
        if (!$options['category'] || empty($item['category_name'])) return '';
        return renderNewsCategoryTag((string)$item['category_name'], true);
    };
    $catTag = static function (array $item) use ($options): void {
        if (!$options['category'] || empty($item['category_name'])) return;
        $tagHtml = renderNewsCategoryTag((string)$item['category_name'], false);
        if ($tagHtml !== '') {
            echo '<div class="hn-tags">' . $tagHtml . '</div>';
        }
    };
    $image = static function (array $item, bool $withBadge = true) use ($coverTag): bool {
        $url = publishedNewsImageUrl($item);
        if ($url === '') return false;
        $badge = $withBadge ? $coverTag($item) : '';
        ?>
        <div class="hn-image"><img src="<?= e($url) ?>" alt="" loading="lazy" decoding="async" <?= publishedNewsUsesFacebookImage($item) ? 'data-facebook-image referrerpolicy="no-referrer"' : '' ?>><?= $badge ?></div>
        <?php
        return true;
    };
    $card = static function (array $item, string $mode = '') use ($meta,$image,$catTag,$coverTag): void {
        $excerpt = truncateText((string)(($item['excerpt'] ?? '') ?: ($item['content'] ?? '')), 155);
        if ($mode === 'accordion') {
            ?>
            <details class="hn-card hn-accordion">
                <summary><?= e($item['title']) ?></summary>
                <div class="hn-copy"><?php $hasImg = $image($item, true); $meta($item); ?>
                    <?php if ($excerpt !== ''): ?><p><?= e($excerpt) ?></p><?php endif; ?>
                    <?php if (!$hasImg) $catTag($item); ?>
                    <a <?= publishedNewsLinkAttributes($item) ?>>อ่านข่าว</a>
                </div>
            </details>
            <?php
            return;
        }
        $isCoverOverlay = ($mode === 'cover');
        ?>
        <article class="hn-card <?= $mode !== '' ? 'hn-'.e($mode) : '' ?>">
            <a <?= publishedNewsLinkAttributes($item) ?>>
                <?php $hasImg = ($mode !== 'text') ? $image($item, !$isCoverOverlay) : false; ?>
                <?php if ($isCoverOverlay): ?><?= $coverTag($item) ?><?php endif; ?>
                <div class="hn-copy"><?php $meta($item); ?>
                    <h3><?= e($item['title']) ?></h3>
                    <?php if ($excerpt !== ''): ?><p><?= e($excerpt) ?></p><?php endif; ?>
                    <?php if (!$hasImg && !$isCoverOverlay) $catTag($item); ?>
                </div>
            </a>
        </article>
        <?php
    };
    $groups = [];
    if ($template === 'category-columns') {
        foreach ($items as $item) $groups[trim((string)($item['category_name'] ?? '')) ?: 'ไม่ระบุหมวดหมู่'][] = $item;
    }
    if ($template === 'bulletin') {
        foreach ($items as $item) {
            $bulletin = preg_match('/ประกาศ|รับสมัคร|จัดซื้อ|สอบราคา|จัดจ้าง|ด่วน/u',($item['category_name'] ?? '').' '.($item['title'] ?? ''));
            $groups[$bulletin ? 'ประกาศ' : 'ข่าวกิจกรรม'][] = $item;
        }
    }
    ob_start();
    ?>
    <div class="home-news-next hn-<?= e($template) ?>" data-home-news-template="<?= e($template) ?>" style="--hn-columns:<?= $options['columns'] ?>;--hn-accent:<?= e($options['accent']) ?>">
        <?php if ($template === 'calendar'): ?>
            <form method="get" class="hn-calendar-controls" action="#news">
                <?php foreach (['template','options','slug','id'] as $keep): ?>
                    <?php if ($keep === 'options' && isset($_GET[$keep]) && is_array($_GET[$keep])): ?>
                        <?php foreach (array_keys($options) as $key): ?><input type="hidden" name="options[<?= e($key) ?>]" value="<?= e((string)(is_bool($options[$key]) ? (int)$options[$key] : $options[$key])) ?>"><?php endforeach; ?>
                    <?php elseif (isset($_GET[$keep]) && is_string($_GET[$keep])): ?>
                        <input type="hidden" name="<?= e($keep) ?>" value="<?= e($_GET[$keep]) ?>">
                    <?php endif; ?>
                <?php endforeach; ?>
                <label>วันที่เผยแพร่ <input type="date" name="news_day" value="<?= e($day) ?>"></label>
                <button type="submit">ดูข่าวตามวันที่</button>
                <?php if ($day !== ''): ?><button type="submit" name="news_day" value="">ดูข่าวล่าสุด</button><?php endif; ?>
            </form>
        <?php endif; ?>
        <?php if (!$items): ?>
            <p class="home-news-empty"><?= $day !== '' ? 'ไม่พบข่าวที่เผยแพร่ในวันที่เลือก' : 'ยังไม่มีข่าวประชาสัมพันธ์' ?></p>
        <?php elseif ($groups): ?>
            <div class="hn-groups">
                <?php foreach ($groups as $name=>$group): ?>
                    <section><h3><?= e($name) ?></h3>
                        <?php foreach ($group as $item) $card($item,$template === 'category-columns' || $name === 'ประกาศ' ? 'text' : ''); ?>
                    </section>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <?php if ($template === 'dual-cover'): ?>
                <?php $breaking = $options['pin'] ? (array_values(array_filter($items,static fn($item)=>!empty($item['is_pinned'])))[0] ?? $items[0]) : $items[0]; ?>
                <div class="hn-breaking"><strong>ข่าวล่าสุด</strong><a <?= publishedNewsLinkAttributes($breaking) ?>><?= e($breaking['title']) ?></a></div>
            <?php endif; ?>
            <?php if ($template === 'carousel' && count($items) > 1): ?>
                <div class="home-news-carousel-controls" data-news-carousel-controls hidden>
                    <button type="button" data-news-carousel-step="-1" aria-label="ข่าวก่อนหน้า">‹</button>
                    <output data-news-carousel-count aria-live="polite">1 / <?= count($items) ?></output>
                    <button type="button" data-news-carousel-step="1" aria-label="ข่าวถัดไป">›</button>
                </div>
            <?php endif; ?>
            <div class="hn-track<?= $template === 'carousel' ? ' home-news-track' : '' ?>" <?= $template === 'carousel' ? 'tabindex="0" role="group" aria-label="แถบข่าวประชาสัมพันธ์"' : '' ?>>
                <?php foreach ($items as $i=>$item) $card($item, match ($template) {
                    'hero-strip','bento' => $i === 0 ? 'cover' : '',
                    'editorial' => $i === 0 ? 'editorial-lead' : 'text',
                    'dual-cover' => $i < 2 ? 'cover' : 'text',
                    'spotlight','photo-wall' => 'cover',
                    'timeline','compact' => 'row',
                    'accordion' => 'accordion',
                    default => '',
                }); ?>
            </div>
            <?php if ($template === 'spotlight' && count($items) > 1): ?>
                <div class="hn-spotlight-tabs" role="group" aria-label="เลือกข่าวเด่น" hidden>
                    <?php foreach ($items as $i=>$item): ?>
                        <button type="button" aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>"><?= e($item['title']) ?></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

function renderClassicHomeNewsTemplate(string $key, string $template, array $items, ?array $options = null): string {
    $options = $options === null ? publishedHomeNewsOptions() : homeNewsDisplayOptions($options);
    $items = array_slice($items, 0, $options['limit']);
    ob_start();
    ?>
    <div class="home-news-layout home-news-layout-<?= e($template) ?>" data-home-news-template="<?= e($key) ?>" style="--news-columns:<?= (int)$options['columns'] ?>;--news-accent:<?= e($options['accent']) ?>">
        <?php if (!$items): ?>
            <p class="home-news-empty">ยังไม่มีข่าวประชาสัมพันธ์</p>
        <?php else: ?>
            <?php if ($template === 'carousel' && count($items) > 1): ?>
                <div class="home-news-carousel-controls" data-news-carousel-controls hidden>
                    <button type="button" data-news-carousel-step="-1" aria-label="ข่าวก่อนหน้า">‹</button>
                    <button type="button" data-news-carousel-step="1" aria-label="ข่าวถัดไป">›</button>
                </div>
            <?php endif; ?>
            <div class="home-news-track" <?= $template === 'carousel' ? 'tabindex="0" role="group" aria-label="แถบข่าวประชาสัมพันธ์"' : '' ?>>
                <?php foreach ($items as $index => $item):
                    $date = publishedNewsDate($item);
                    $image = publishedNewsImageUrl($item);
                    $excerpt = truncateText((string)(($item['excerpt'] ?? '') ?: ($item['content'] ?? '')), 145);
                    $showCat = $options['category'] && !empty($item['category_name']);
                    $isOverlayCard = ($template === 'photo-wall') || ($template === 'featured-list' && $index === 0);
                ?>
                    <article class="home-news-card<?= $index === 0 ? ' is-lead' : '' ?>">
                        <a class="home-news-link" <?= publishedNewsLinkAttributes($item) ?>>
                            <?php if ($template !== 'headlines'): ?>
                                <div class="home-news-image<?= $image === '' ? ' is-fallback' : '' ?>" aria-hidden="true">
                                    <?php if ($image !== ''): ?>
                                        <img src="<?= e($image) ?>" alt="" loading="lazy" decoding="async" <?= publishedNewsUsesFacebookImage($item) ? 'data-facebook-image referrerpolicy="no-referrer"' : '' ?>>
                                    <?php endif; ?>
                                    <div class="news-cover-fallback">
                                        <span>ข่าวประชาสัมพันธ์ สกร.อ.เสนา</span>
                                    </div>
                                    <?php if ($showCat && !$isOverlayCard): ?>
                                        <?= renderNewsCategoryTag((string)$item['category_name'], true) ?>
                                    <?php endif; ?>
                                </div>
                                <?php if ($showCat && $isOverlayCard): ?>
                                    <?= renderNewsCategoryTag((string)$item['category_name'], true) ?>
                                <?php endif; ?>
                            <?php endif; ?>
                            <div class="home-news-copy">
                                <div class="home-news-meta">
                                    <?php if ($options['date'] && $date !== ''): ?><time datetime="<?= e(gmdate(DATE_ATOM, (int)$item['published_at'])) ?>"><?= e($date) ?></time><?php endif; ?>
                                    <?php if ($options['facebook'] && (!empty($item['external_url']) || !empty($item['facebook_id']))): ?><span>Facebook <span aria-hidden="true">↗</span></span><?php endif; ?>
                                    <?php if ($options['pin'] && !empty($item['is_pinned'])): ?><strong>ข่าวปักหมุด</strong><?php endif; ?>
                                    <?php if ($options['views'] && isset($item['views'])): ?><span>อ่าน <?= number_format((int)$item['views']) ?> ครั้ง</span><?php endif; ?>
                                </div>
                                <h3><?= e($item['title']) ?></h3>
                                <?php if ($excerpt !== ''): ?><p><?= e($excerpt) ?></p><?php endif; ?>
                                <?php if ($showCat && $template === 'headlines'): ?>
                                    <div class="home-news-tags"><?= renderNewsCategoryTag((string)$item['category_name'], false) ?></div>
                                <?php endif; ?>
                            </div>
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}
