<?php
$settings = $settings ?? getSettings();
$siteName = $siteName ?? ($settings['site_name'] ?? 'สกร.อำเภอเสนา');
$footerMenus = getMenus('footer');
$systemLinks = array_slice(getQuickLinks(), 0, 5);
$phoneNumber = preg_replace('/[^0-9+]/', '', (string)($settings['phone'] ?? '035-201-234'));
$emailAddress = $settings['email'] ?? 'sena.dole@gmail.com';
$visitorStats = getVisitorStats();
$popupEnabled = empty($smartEditingPreview)
    && (($currentPage ?? '') === 'index')
    && ((string)($settings['popup_enabled'] ?? '0')) === '1';
$popupImage = trim((string)($settings['popup_image'] ?? ''));
$popupWidthDesktop = max(320, min(1400, (int)($settings['popup_width_desktop'] ?? ($settings['popup_width'] ?? 560))));
$popupHeightDesktop = max(240, min(1400, (int)($settings['popup_height_desktop'] ?? ($settings['popup_height'] ?? 700))));
$popupWidthTablet = max(320, min(1200, (int)($settings['popup_width_tablet'] ?? 520)));
$popupHeightTablet = max(240, min(1200, (int)($settings['popup_height_tablet'] ?? 660)));
$popupWidthMobile = max(240, min(900, (int)($settings['popup_width_mobile'] ?? 360)));
$popupHeightMobile = max(220, min(1000, (int)($settings['popup_height_mobile'] ?? 500)));
$popupMobileMode = trim((string)($settings['popup_mobile_mode'] ?? 'fullscreen'));
if (!in_array($popupMobileMode, ['fit', 'fullscreen'], true)) {
    $popupMobileMode = 'fullscreen';
}
$contactWidgetEnabled = empty($smartEditingPreview) && ((string)($settings['contact_widget_enabled'] ?? '1')) === '1';
$contactWidgetTitle = trim((string)($settings['contact_widget_title'] ?? 'ติดต่อผู้ดูแล / แจ้งปัญหา / สอบถาม'));
$contactWidgetSubtitle = trim((string)($settings['contact_widget_subtitle'] ?? 'ส่งรายละเอียดถึงทีมงานได้ทันที พร้อมแจ้งเตือนไปยัง Telegram ของผู้ดูแล'));
$contactTypeOptions = getContactTypeOptions();
$popupImageRel = ltrim($popupImage, '/');
if ($popupImageRel !== '' && preg_match('/\.(png|jpe?g)$/i', $popupImageRel)) {
    $popupWebpRel = preg_replace('/\.(png|jpe?g)$/i', '.webp', $popupImageRel);
    if ($popupWebpRel && is_file(__DIR__ . '/../' . $popupWebpRel)) {
        $popupImageRel = $popupWebpRel;
    }
}
$popupImageUrl = $popupImageRel !== '' ? BASE_URL . '/' . $popupImageRel : '';
$popupImgWidth = 0;
$popupImgHeight = 0;
if ($popupEnabled && $popupImageRel !== '') {
    $popupLocalFile = __DIR__ . '/../' . $popupImageRel;
    if (is_file($popupLocalFile)) {
        $popupDim = @getimagesize($popupLocalFile);
        if (is_array($popupDim) && !empty($popupDim[0]) && !empty($popupDim[1])) {
            $popupImgWidth = (int)$popupDim[0];
            $popupImgHeight = (int)$popupDim[1];
        }
    }
}
$popupSignature = md5($popupImage . '|' . $popupWidthDesktop . '|' . $popupHeightDesktop . '|' . $popupWidthTablet . '|' . $popupHeightTablet . '|' . $popupWidthMobile . '|' . $popupHeightMobile . '|' . $popupMobileMode);
$satSummary = ['total' => 0, 'average' => 0.0];
try {
    $satRow = getDB()->query('SELECT COUNT(*) AS total, AVG(rating) AS avg_rating FROM site_satisfaction_votes')->fetch();
    if (is_array($satRow) && (int)($satRow['total'] ?? 0) > 0) {
        $satSummary = ['total' => (int)$satRow['total'], 'average' => round((float)$satRow['avg_rating'], 2)];
    }
} catch (Throwable $e) {
    // Table is created automatically on first satisfaction vote.
}
?>
    <?php if (empty($smartEditingPreview)): ?>
    <!-- E-Satisfaction Survey Band -->
    <section class="sena-satisfaction-band" aria-label="แบบประเมินความพึงพอใจเว็บไซต์">
        <div class="container">
            <div class="sena-satisfaction-card" id="senaSatisfaction" data-endpoint="<?= e(BASE_URL . '/satisfaction_submit.php') ?>" data-csrf="<?= e(getCsrfToken()) ?>">
                <div class="sena-satisfaction-copy">
                    <h2>แบบประเมินความพึงพอใจเว็บไซต์หน่วยงาน</h2>
                    <p data-sat-summary>
                        <?php if ($satSummary['total'] > 0): ?>
                            คะแนนเฉลี่ย <?= number_format($satSummary['average'], 2) ?> / 5.00 (<?= number_format($satSummary['total']) ?> ผู้ประเมิน)
                        <?php else: ?>
                            ร่วมให้คะแนนการใช้งานเว็บไซต์เพื่อนำไปพัฒนาบริการของ สกร.ระดับอำเภอเสนา
                        <?php endif; ?>
                    </p>
                </div>
                <div class="sena-satisfaction-actions" role="group" aria-label="เลือกคะแนนความพึงพอใจ">
                    <button type="button" class="sena-sat-btn" data-sat-rating="5">5 · มากที่สุด</button>
                    <button type="button" class="sena-sat-btn" data-sat-rating="4">4 · มาก</button>
                    <button type="button" class="sena-sat-btn" data-sat-rating="3">3 · ปานกลาง</button>
                    <button type="button" class="sena-sat-btn" data-sat-rating="2">2 · น้อย</button>
                    <button type="button" class="sena-sat-btn" data-sat-rating="1">1 · ควรปรับปรุง</button>
                </div>
                <div class="sena-sat-feedback" data-sat-feedback role="status" aria-live="polite" hidden></div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <?php if (!empty($smartFooter)): ?><div class="smart-footer-zone"><?= $smartFooter ?></div><?php endif; ?>
            <div class="footer-grid">
                <div class="footer-col">
                    <h3><?= e($settings['site_name'] ?? 'สกร.อำเภอเสนา') ?></h3>
                    <p><?= e($settings['site_description'] ?? 'ศูนย์ส่งเสริมการเรียนรู้อำเภอเสนา จังหวัดพระนครศรีอยุธยา') ?></p>
                    <div class="footer-social">
                        <?php if (!empty($settings['facebook'])): ?>
                        <a href="<?= e($settings['facebook']) ?>" target="_blank" rel="noopener noreferrer" title="Facebook" aria-label="Facebook"><?= renderSocialIcon('facebook', 18) ?></a>
                        <?php endif; ?>
                        <?php if (!empty($settings['youtube'])): ?>
                        <a href="<?= e($settings['youtube']) ?>" target="_blank" rel="noopener noreferrer" title="YouTube" aria-label="YouTube"><?= renderSocialIcon('youtube', 18) ?></a>
                        <?php endif; ?>
                        <?php if (!empty($settings['tiktok'])): ?>
                        <a href="<?= e($settings['tiktok']) ?>" target="_blank" rel="noopener noreferrer" title="TikTok" aria-label="TikTok"><?= renderSocialIcon('tiktok', 18) ?></a>
                        <?php endif; ?>
                        <?php if (!empty($settings['line_url'])): ?>
                        <a href="<?= e($settings['line_url']) ?>" target="_blank" rel="noopener noreferrer" title="Line" aria-label="Line"><i data-lucide="message-circle" style="width:18px;height:18px" aria-hidden="true"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="footer-col">
                    <h3>เมนูพื้นฐาน</h3>
                    <div class="footer-links">
                        <?php foreach ($footerMenus as $fMenu): ?>
                            <a href="<?= e(resolveUrl($fMenu['url'])) ?>" target="<?= e($fMenu['target']) ?>"><?= e($fMenu['title']) ?></a>
                            <?php if ($fMenu['type'] === 'dropdown' && !empty($fMenu['children'])): ?>
                                <?php foreach ($fMenu['children'] as $fChild): ?>
                                    <a href="<?= e(resolveUrl($fChild['url'])) ?>" target="<?= e($fChild['target']) ?>"><?= e($fChild['title']) ?></a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="footer-col">
                    <h3>ระบบสารสนเทศและหน่วยงานต้นสังกัด</h3>
                    <div class="footer-links">
                        <a href="<?= BASE_URL ?>/hub/"><strong>ศูนย์รวมบริการดิจิทัลครู (Digital Hub)</strong></a>
                        <a href="https://dole.go.th/" target="_blank" rel="noopener noreferrer">กรมส่งเสริมการเรียนรู้ (สกร.)</a>
                        <a href="https://www.moe.go.th/" target="_blank" rel="noopener noreferrer">กระทรวงศึกษาธิการ</a>
                        <?php if (!empty($systemLinks)): ?>
                            <?php foreach (array_slice($systemLinks, 0, 3) as $systemLink): ?>
                                <a href="<?= e(resolveUrl($systemLink['url'])) ?>" target="_blank" rel="noopener noreferrer"><?= e($systemLink['title']) ?></a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="footer-col">
                    <h3>ติดต่อเรา</h3>
                    <div class="contact-item">
                        <span class="icon"><i data-lucide="map-pin" style="width:16px;height:16px"></i></span>
                        <span><a href="<?= BASE_URL ?>/contact.php"><?= e($settings['address'] ?? '115 หมู่ 6 ต.เสนา อ.เสนา จ.พระนครศรีอยุธยา 13110') ?></a></span>
                    </div>
                    <div class="contact-item">
                        <span class="icon"><i data-lucide="phone" style="width:16px;height:16px"></i></span>
                        <span>โทร. <a href="tel:<?= e($phoneNumber) ?>"><?= e($settings['phone'] ?? '035-201-234') ?></a></span>
                    </div>
                    <div class="contact-item">
                        <span class="icon"><i data-lucide="mail" style="width:16px;height:16px"></i></span>
                        <span><a href="mailto:<?= e($emailAddress) ?>"><?= e($emailAddress) ?></a></span>
                    </div>
                    <div class="contact-item">
                        <span class="icon"><i data-lucide="clock" style="width:16px;height:16px"></i></span>
                        <span><?= e($settings['working_hours'] ?? 'จันทร์-ศุกร์ 08:30-16:30') ?></span>
                    </div>
                </div>
            </div>
            <nav class="footer-policy-bar" aria-label="นโยบายและข้อมูลภาครัฐ">
                <a href="<?= BASE_URL ?>/ita.php">ศูนย์ข้อมูล ITA / OIT</a>
                <a href="<?= BASE_URL ?>/services.php">ศูนย์บริการประชาชน</a>
                <a href="<?= BASE_URL ?>/services.php?type=complaint#service-submit">แจ้งเรื่องร้องเรียน/ทุจริต</a>
                <a href="<?= BASE_URL ?>/subdistricts.php">ทำเนียบ ศกร.ตำบล (17 ตำบล)</a>
                <a href="<?= BASE_URL ?>/policy.php#pdpa">นโยบายคุ้มครองข้อมูลส่วนบุคคล (PDPA)</a>
                <a href="<?= BASE_URL ?>/policy.php#website">นโยบายเว็บไซต์และความปลอดภัย</a>
                <a href="<?= BASE_URL ?>/site_map.php">แผนผังเว็บไซต์</a>
            </nav>
        </div>
        <div class="footer-bottom">
            <div class="container footer-bottom-inner">
                <div class="footer-copy">
                    &copy; <?= date('Y') + 543 ?> <?= e($settings['site_name'] ?? 'สกร.อำเภอเสนา') ?> | สงวนลิขสิทธิ์
                </div>
                <div class="footer-visitor" aria-label="ยอดผู้ชมทั้งหมด">
                    <span class="footer-visitor-icon"><i data-lucide="users" style="width:14px;height:14px"></i></span>
                    <span class="footer-visitor-text">ยอดผู้ชมทั้งหมด</span>
                    <strong class="footer-visitor-count"><?= number_format((int)($visitorStats['total'] ?? 0)) ?></strong>
                </div>
            </div>
        </div>
    </footer>

    <?php if ($contactWidgetEnabled): ?>
    <div
        class="support-widget"
        id="supportWidget"
        data-endpoint="<?= e(BASE_URL . '/contact_submit.php') ?>"
        data-tracking-url="<?= e(buildAppUrl('services.php#request-status')) ?>"
    >
        <button
            type="button"
            class="support-widget-trigger"
            id="supportWidgetTrigger"
            title="ติดต่อเรา · สอบถาม / แจ้งปัญหา"
            aria-label="เปิดแบบฟอร์มติดต่อผู้ดูแล"
            aria-haspopup="dialog"
            aria-controls="supportWidgetPanel"
            aria-expanded="false"
        >
            <span class="support-widget-trigger-ring"></span>
            <span class="support-widget-trigger-icon">
                <i data-lucide="messages-square" style="width:22px;height:22px"></i>
            </span>
            <span class="support-widget-trigger-text">
                <strong>ติดต่อเรา</strong>
                <small>สอบถาม / แจ้งปัญหา</small>
            </span>
        </button>

        <div class="support-widget-panel" id="supportWidgetPanel" aria-hidden="true">
            <div class="support-widget-backdrop" data-support-close="true"></div>
            <div class="support-widget-dialog" role="dialog" aria-modal="true" aria-labelledby="supportWidgetHeading">
                <button type="button" class="support-widget-close" id="supportWidgetClose" aria-label="ปิดฟอร์มติดต่อ">
                    <i data-lucide="x" style="width:18px;height:18px"></i>
                </button>

                <div class="support-widget-hero">
                    <span class="support-widget-kicker">Support Desk</span>
                    <h3 id="supportWidgetHeading"><?= e($contactWidgetTitle) ?></h3>
                    <div class="support-widget-quickchips">
                        <?php if ($phoneNumber !== ''): ?>
                        <a href="tel:<?= e($phoneNumber) ?>"><i data-lucide="phone-call" style="width:13px;height:13px"></i> <?= e($settings['phone'] ?? $phoneNumber) ?></a>
                        <?php endif; ?>
                        <?php if (!empty($settings['line_id'])): ?>
                        <span><i data-lucide="message-circle" style="width:13px;height:13px"></i> LINE: <?= e($settings['line_id']) ?></span>
                        <?php endif; ?>
                        <?php if ($emailAddress !== ''): ?>
                        <a href="mailto:<?= e($emailAddress) ?>"><i data-lucide="mail" style="width:13px;height:13px"></i> <?= e($emailAddress) ?></a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="support-widget-layout">
                    <div class="support-widget-aside">
                        <div class="support-widget-aside-card">
                            <h4>ช่องทางด่วน</h4>
                            <ul class="support-widget-contact-list">
                                <?php if ($phoneNumber !== ''): ?>
                                <li>
                                    <i data-lucide="phone-call" style="width:16px;height:16px"></i>
                                    <a href="tel:<?= e($phoneNumber) ?>"><?= e($settings['phone'] ?? $phoneNumber) ?></a>
                                </li>
                                <?php endif; ?>
                                <?php if ($emailAddress !== ''): ?>
                                <li>
                                    <i data-lucide="mail" style="width:16px;height:16px"></i>
                                    <a href="mailto:<?= e($emailAddress) ?>"><?= e($emailAddress) ?></a>
                                </li>
                                <?php endif; ?>
                                <?php if (!empty($settings['line_id'])): ?>
                                <li>
                                    <i data-lucide="message-circle-more" style="width:16px;height:16px"></i>
                                    <span>LINE ID: <?= e($settings['line_id']) ?></span>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </div>
                        <div class="support-widget-aside-card accent">
                            <h4>สิ่งที่ช่วยให้ตอบกลับได้เร็ว</h4>
                            <ul class="support-widget-tip-list">
                                <li>ระบุหัวข้อหรือหน้าที่พบปัญหา</li>
                                <li>ทิ้งเบอร์โทรหรืออีเมลสำหรับติดต่อกลับ</li>
                                <li>อธิบายอาการที่พบให้ละเอียดสั้น ๆ</li>
                            </ul>
                        </div>
                    </div>

                    <form class="support-widget-form" id="supportWidgetForm" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                        <input type="hidden" name="page_url" value="<?= e(getCurrentAbsoluteUrl()) ?>">
                        <input type="text" name="website" class="support-widget-honeypot" tabindex="-1" autocomplete="off" aria-hidden="true">

                        <div class="support-widget-types" role="radiogroup" aria-label="ประเภทข้อความ">
                            <?php foreach ($contactTypeOptions as $typeValue => $typeLabel): ?>
                            <label class="support-widget-type">
                                <input type="radio" name="contact_type" value="<?= e($typeValue) ?>" <?= $typeValue === 'admin' ? 'checked' : '' ?>>
                                <span>
                                    <strong><?= e($typeLabel) ?></strong>
                                    <small>
                                        <?= e(match ($typeValue) {
                                            'issue' => 'ใช้เมื่อเว็บมีปัญหาหรือใช้งานไม่ปกติ',
                                            'admin' => 'ใช้เมื่ออยากคุยกับผู้ดูแลโดยตรง',
                                            'complaint' => 'ร้องเรียนบริการหรือแจ้งเบาะแสทุจริต (เก็บความลับ)',
                                            default => 'ใช้สำหรับคำถามหรือขอข้อมูลเพิ่มเติม',
                                        }) ?>
                                    </small>
                                </span>
                            </label>
                            <?php endforeach; ?>
                        </div>

                        <div class="support-widget-grid">
                            <label class="support-widget-field">
                                <span>ชื่อผู้ติดต่อ</span>
                                <input type="text" name="name" maxlength="150" placeholder="เช่น สมชาย ใจดี" required>
                            </label>
                            <label class="support-widget-field">
                                <span>เบอร์โทร</span>
                                <input type="text" name="phone" maxlength="50" placeholder="08x-xxx-xxxx">
                            </label>
                        </div>

                        <div class="support-widget-grid">
                            <label class="support-widget-field">
                                <span>อีเมล</span>
                                <input type="email" name="email" maxlength="190" placeholder="name@example.com">
                            </label>
                            <label class="support-widget-field">
                                <span>หัวข้อ</span>
                                <input type="text" name="subject" maxlength="255" placeholder="ระบุเรื่องที่ต้องการติดต่อ" required>
                            </label>
                        </div>

                        <label class="support-widget-field">
                            <span>รายละเอียด</span>
                            <textarea name="message" rows="3" placeholder="อธิบายคำถามหรือปัญหาที่พบสั้นๆ" required></textarea>
                        </label>

                        <div class="support-widget-feedback" id="supportWidgetFeedback" hidden></div>

                        <div class="support-widget-actions">
                            <button type="submit" class="support-widget-submit" id="supportWidgetSubmit">
                                <i data-lucide="send" style="width:16px;height:16px"></i>
                                <span>ส่งข้อความถึงทีมงาน</span>
                            </button>
                            <a href="<?= BASE_URL ?>/contact.php" class="support-widget-link">ดูข้อมูลติดต่อทั้งหมด</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <button
        type="button"
        class="support-widget-mobile-fab"
        id="supportWidgetMobileFab"
        aria-label="เปิดแบบฟอร์มติดต่อผู้ดูแล"
        aria-haspopup="dialog"
        aria-controls="supportWidgetPanel"
        aria-expanded="false"
    >
        <i data-lucide="messages-square" style="width:20px;height:20px" aria-hidden="true"></i>
    </button>

    <script>
    (function () {
        var fab = document.getElementById('supportWidgetMobileFab');
        var widget = document.getElementById('supportWidget');
        var panel = document.getElementById('supportWidgetPanel');
        var trigger = document.getElementById('supportWidgetTrigger');
        var form = document.getElementById('supportWidgetForm');
        if (!fab || !widget || !panel) return;

        if (fab.parentElement !== document.body) {
            document.body.appendChild(fab);
        }

        function getViewportMetrics() {
            var viewport = window.visualViewport;
            var width = 0;
            var height = 0;
            var left = 0;
            var top = 0;

            if (viewport && viewport.width && viewport.height) {
                width = viewport.width;
                height = viewport.height;
                left = viewport.offsetLeft || 0;
                top = viewport.offsetTop || 0;
            } else {
                width = document.documentElement && document.documentElement.clientWidth
                    ? document.documentElement.clientWidth
                    : (window.innerWidth || 0);
                height = window.innerHeight || (document.documentElement ? document.documentElement.clientHeight : 0) || 0;
            }

            return {
                width: Math.max(0, Math.round(width)),
                height: Math.max(0, Math.round(height)),
                left: Math.max(0, Math.round(left)),
                top: Math.max(0, Math.round(top))
            };
        }

        function syncFab() {
            var metrics = getViewportMetrics();
            var isMobile = metrics.width > 0 && metrics.width <= 768;
            var size = 46;
            var gap = 14;
            var fabLeft = Math.max(gap, metrics.left + metrics.width - size - gap);
            var fabTop = Math.max(gap, metrics.top + metrics.height - size - gap);

            fab.style.display = isMobile ? 'inline-flex' : 'none';
            fab.style.left = fabLeft + 'px';
            fab.style.top = fabTop + 'px';
            fab.style.right = 'auto';
            fab.style.bottom = 'auto';
            fab.style.visibility = isMobile ? 'visible' : 'hidden';
            fab.style.opacity = isMobile ? '1' : '0';
            fab.style.pointerEvents = isMobile ? 'auto' : 'none';
            fab.style.transform = 'translate3d(0,0,0)';
            if (trigger) {
                trigger.setAttribute('aria-expanded', panel.classList.contains('open') ? 'true' : 'false');
            }
        }

        function openPanel(event) {
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }
            panel.classList.add('open');
            panel.setAttribute('aria-hidden', 'false');
            document.body.classList.add('support-widget-open');
            fab.setAttribute('aria-expanded', 'true');
            if (trigger) {
                trigger.setAttribute('aria-expanded', 'true');
            }
            if (form) {
                setTimeout(function () {
                    var input = form.querySelector('input[name="name"]');
                    if (input) input.focus();
                }, 120);
            }
        }

        if (!fab.dataset.bound) {
            fab.addEventListener('click', openPanel);
            fab.addEventListener('touchend', openPanel, { passive: false });
            fab.dataset.bound = '1';
        }

        syncFab();
        window.addEventListener('load', syncFab);
        window.addEventListener('resize', syncFab);
        window.addEventListener('orientationchange', syncFab);
        window.addEventListener('pageshow', syncFab);
        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', syncFab);
        }
    })();
    </script>
    <?php endif; ?>

    <!-- Back to top -->
    <button class="back-to-top" id="backToTop" aria-label="กลับขึ้นด้านบน">
        <i data-lucide="chevron-up" style="width:20px;height:20px"></i>
    </button>

    <?php if (empty($smartEditingPreview)): ?>
    <!-- PDPA Cookie Consent Banner -->
    <div class="sena-cookie-banner" id="senaCookieBanner" role="region" aria-label="แจ้งเตือนการใช้คุกกี้ตาม พ.ร.บ. คุ้มครองข้อมูลส่วนบุคคล" hidden>
        <div class="sena-cookie-copy">
            <strong>ประกาศการใช้คุกกี้ (PDPA)</strong> · เว็บไซต์นี้ใช้คุกกี้ที่จำเป็นและค่าการปรับแต่งเพื่อการเข้าถึง (เช่น ขนาดตัวอักษร โหมดสี และรายการโปรด) เพื่อพัฒนาประสบการณ์การใช้งานของท่าน ศึกษาเพิ่มเติมได้ที่ <a href="<?= BASE_URL ?>/policy.php#pdpa">นโยบายคุ้มครองข้อมูลส่วนบุคคล</a>
        </div>
        <div class="sena-cookie-actions">
            <button type="button" class="sena-cookie-btn is-ghost" data-cookie-choice="necessary">เฉพาะคุกกี้จำเป็น</button>
            <button type="button" class="sena-cookie-btn is-primary" data-cookie-choice="all">ยอมรับทั้งหมด</button>
        </div>
    </div>
    <?php endif; ?>

    <!-- Media Preview Modal (Monthly Reports Video / E-Book / PDF & Procurement PDF) -->
    <div class="sena-media-modal" id="senaMediaModal" aria-hidden="true" hidden>
        <div class="sena-media-backdrop" data-media-close="true"></div>
        <div class="sena-media-dialog" role="dialog" aria-modal="true" aria-labelledby="senaMediaTitle">
            <div class="sena-media-head">
                <div class="sena-media-head-copy">
                    <span class="sena-media-kicker" id="senaMediaLabel">ตัวอย่างสื่อ</span>
                    <h3 id="senaMediaTitle"></h3>
                </div>
                <div class="sena-media-head-actions">
                    <button type="button" id="senaMediaReadDocBtn" class="sena-media-ext is-doc-switch" hidden>
                        <i data-lucide="book-open" style="width:15px;height:15px" aria-hidden="true"></i>
                        <span>อ่านเต็มเล่ม</span>
                    </button>
                    <a href="#" id="senaMediaOpenLink" target="_blank" rel="noopener noreferrer" class="sena-media-ext">
                        <i data-lucide="external-link" style="width:15px;height:15px" aria-hidden="true"></i>
                        <span>เปิดหน้าเต็ม</span>
                    </a>
                    <button type="button" class="sena-media-close" id="senaMediaClose" aria-label="ปิดหน้าต่างแสดงสื่อ">
                        <i data-lucide="x" style="width:20px;height:20px" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            <div class="sena-media-stage" id="senaMediaStage">
                <iframe id="senaMediaFrame" title="แสดงตัวอย่างสื่อ" src="about:blank" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                <div class="sena-media-cover-wrap" id="senaMediaCoverWrap" hidden>
                    <img id="senaMediaCoverImg" alt="" decoding="async">
                </div>
            </div>
        </div>
    </div>

    <!-- Image Lightbox -->
    <div class="image-lightbox" id="imageLightbox" aria-hidden="true">
        <div class="image-lightbox-backdrop" data-lightbox-close="true"></div>
        <div class="image-lightbox-dialog" role="dialog" aria-modal="true" aria-label="ดูรูปภาพขนาดใหญ่">
            <button type="button" class="image-lightbox-close" id="imageLightboxClose" aria-label="ปิดรูปภาพ">
                <i data-lucide="x" style="width:22px;height:22px"></i>
            </button>
            <div class="image-lightbox-stage">
                <img alt="" id="imageLightboxImg">
            </div>
            <div class="image-lightbox-caption" id="imageLightboxCaption"></div>
        </div>
    </div>

    <?php if ($popupEnabled && $popupImageUrl !== ''): ?>
    <div class="first-visit-popup" id="firstVisitPopup" aria-hidden="true" data-popup-key="<?= e($popupSignature) ?>">
        <div class="first-visit-popup-backdrop" data-popup-close="true"></div>
        <div class="first-visit-popup-dialog <?= $popupMobileMode === 'fullscreen' ? 'mobile-fullscreen' : '' ?>" role="dialog" aria-modal="true" aria-label="ประกาศจากหน่วยงาน" style="--popup-width-desktop: <?= (int)$popupWidthDesktop ?>px; --popup-height-desktop: <?= (int)$popupHeightDesktop ?>px; --popup-width-tablet: <?= (int)$popupWidthTablet ?>px; --popup-height-tablet: <?= (int)$popupHeightTablet ?>px; --popup-width-mobile: <?= (int)$popupWidthMobile ?>px; --popup-height-mobile: <?= (int)$popupHeightMobile ?>px;">
            <button type="button" class="first-visit-popup-close" id="firstVisitPopupClose" aria-label="ปิดป๊อปอัป">
                <i data-lucide="x" style="width:18px;height:18px"></i>
            </button>
            <img data-popup-src="<?= e($popupImageUrl) ?>"<?= ($popupImgWidth > 0 && $popupImgHeight > 0) ? ' width="' . $popupImgWidth . '" height="' . $popupImgHeight . '"' : '' ?> alt="ประกาศสำคัญ" class="first-visit-popup-image" decoding="async">
        </div>
    </div>
    <?php endif; ?>

    <!-- Scripts -->
    <script defer src="<?= e(assetUrl('js/main.js')) ?>"></script>
    <?php if (!empty($GLOBALS['senaHasCalendarWidget']) || ($currentPage ?? '') === 'calendar'): ?>
    <script defer src="<?= e(assetUrl('js/sena-calendar.js')) ?>"></script>
    <?php endif; ?>
</body>
</html>
