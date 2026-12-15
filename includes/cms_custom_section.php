<?php
/** Render one managed custom section using the classic content, embeds and cards. */
function cmsRenderCustomSection(array $homepageSection, bool $editing = false): void {
    $sectionType = normalizeHomepageSectionType($homepageSection['section_type'] ?? '');
    if ($sectionType === 'preset') {
        return;
    }
    $sectionTitle = trim((string)($homepageSection['title'] ?? ''));
    $sectionSubtitle = trim((string)($homepageSection['subtitle'] ?? ''));
    $sectionIcon = normalizeLucideIconName($homepageSection['icon'] ?? 'layout-template', 'layout-template');
    $sectionAccent = normalizeHexColor($homepageSection['accent_color'] ?? '#0d47a1', '#0d47a1');
    $sectionBg = normalizeHomepageBackgroundStyle($homepageSection['background_style'] ?? 'plain');
    $sectionPadding = normalizeHomepagePaddingSize($homepageSection['padding_size'] ?? 'normal');
    $sectionLayout = normalizeHomepageLayout($homepageSection['layout'] ?? 'default');
    $showSectionHeader = !empty($homepageSection['show_header']);
    ?>
    <section class="homepage-custom-section section-padding homepage-managed-section homepage-padding-<?= e($sectionPadding) ?> homepage-bg-<?= e($sectionBg) ?> homepage-layout-<?= e($sectionLayout) ?>" style="--section-accent:<?= e($sectionAccent) ?>;">
        <div class="container">
            <?php if ($showSectionHeader): ?>
                <div class="section-title fade-in">
                    <h2><i data-lucide="<?= e($sectionIcon) ?>" style="width:24px;height:24px"></i> <?= cmsPartText('title',$sectionTitle,$editing) ?></h2>
                    <?php if ($sectionSubtitle !== ''): ?><p><?= cmsPartText('subtitle',$sectionSubtitle,$editing) ?></p><?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($sectionType === 'content'): ?>
                <div class="homepage-rich-content fade-in">
                    <?= $homepageSection['content'] ?>
                </div>
            <?php elseif ($sectionType === 'embed'): ?>
                <?php $homepageEmbeds = decodeHomepageEmbeds($homepageSection['embeds_json'] ?? '[]', $homepageSection['embed_url'] ?? '', $homepageSection['content'] ?? ''); ?>
                <?php if (!empty($homepageEmbeds)): ?>
                    <?php
                    $embedHasFreeLayout = !empty(array_filter($homepageEmbeds, 'homepageItemHasFreeLayout'));
                    if ($embedHasFreeLayout) {
                        $homepageEmbeds = applyHomepageFreeLayoutFallback($homepageEmbeds, $sectionLayout, 260);
                    }
                    $embedLayoutHeight = getHomepageFreeLayoutHeight($homepageEmbeds, 260);
                    ?>
                    <div class="homepage-embed-grid <?= $embedHasFreeLayout ? 'homepage-free-layout' : '' ?> fade-in" <?= $embedHasFreeLayout ? 'style="min-height:' . (int)$embedLayoutHeight . 'px;"' : '' ?>>
                        <?php foreach ($homepageEmbeds as $embed): ?>
                            <?php $embedWidth = normalizeHomepageItemWidth($embed['width'] ?? 0); ?>
                            <?php $embedX = normalizeHomepageItemPosition($embed['x'] ?? 0); ?>
                            <?php $embedY = normalizeHomepageItemOffset($embed['y'] ?? 0); ?>
                            <?php $embedHeight = normalizeHomepageItemHeight($embed['height'] ?? 0); ?>
                            <?php $embedTitleFontSize = normalizeFontSizeValue($embed['title_font_size'] ?? 16, 16, 12, 34); ?>
                            <article class="homepage-embed-card" style="--embed-title-font-size:<?= (int)$embedTitleFontSize ?>px;<?= $embedWidth > 0 ? '--item-width:' . (int)$embedWidth . '%;' : '' ?><?= $embedHasFreeLayout ? '--item-x:' . $embedX . '%;--item-y:' . $embedY . 'px;' : '' ?><?= $embedHeight > 0 ? '--item-height:' . (int)$embedHeight . 'px;' : '' ?>">
                                <?php if ($embed['title'] !== ''): ?><h3><?= nl2br(e($embed['title'])) ?></h3><?php endif; ?>
                                <div class="homepage-embed-box">
                                    <?php if ($embed['url'] !== ''): ?>
                                        <iframe src="<?= e($embed['url']) ?>" loading="lazy" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                                    <?php else: ?>
                                        <?= $embed['code'] ?>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php elseif ($sectionType === 'cards'): ?>
                <?php $homepageCards = decodeHomepageCards($homepageSection['cards_json'] ?? '[]'); ?>
                <?php if (!empty($homepageCards)): ?>
                    <?php
                    $cardHasFreeLayout = !empty(array_filter($homepageCards, 'homepageItemHasFreeLayout'));
                    if ($cardHasFreeLayout) {
                        $homepageCards = applyHomepageFreeLayoutFallback($homepageCards, $sectionLayout, 220);
                    }
                    $cardLayoutHeight = getHomepageFreeLayoutHeight($homepageCards, 220);
                    ?>
                    <div class="homepage-info-cards <?= $cardHasFreeLayout ? 'homepage-free-layout' : '' ?> fade-in" <?= $cardHasFreeLayout ? 'style="min-height:' . (int)$cardLayoutHeight . 'px;"' : '' ?>>
                        <?php foreach ($homepageCards as $card): ?>
                            <?php $cardWidth = normalizeHomepageItemWidth($card['width'] ?? 0); ?>
                            <?php $cardX = normalizeHomepageItemPosition($card['x'] ?? 0); ?>
                            <?php $cardY = normalizeHomepageItemOffset($card['y'] ?? 0); ?>
                            <?php $cardHeight = normalizeHomepageItemHeight($card['height'] ?? 0); ?>
                            <?php $cardTitleFontSize = normalizeFontSizeValue($card['title_font_size'] ?? 17, 17, 12, 34); ?>
                            <?php $cardTextFontSize = normalizeFontSizeValue($card['text_font_size'] ?? 15, 15, 12, 28); ?>
                            <article class="homepage-info-card" style="--card-accent:<?= e($card['color']) ?>;--card-title-font-size:<?= (int)$cardTitleFontSize ?>px;--card-text-font-size:<?= (int)$cardTextFontSize ?>px;<?= $cardWidth > 0 ? '--item-width:' . (int)$cardWidth . '%;' : '' ?><?= $cardHasFreeLayout ? '--item-x:' . $cardX . '%;--item-y:' . $cardY . 'px;' : '' ?><?= $cardHeight > 0 ? '--item-height:' . (int)$cardHeight . 'px;' : '' ?>">
                                <div class="homepage-info-card-icon"><i data-lucide="<?= e($card['icon']) ?>" style="width:22px;height:22px"></i></div>
                                <h3><?= nl2br(e($card['title'])) ?></h3>
                                <?php if ($card['text'] !== ''): ?><p><?= nl2br(e($card['text'])) ?></p><?php endif; ?>
                                <?php if ($card['link'] !== ''): ?>
                                    <a href="<?= e($card['link']) ?>" class="homepage-info-card-link">
                                        <?= e($card['button'] !== '' ? $card['button'] : 'ดูเพิ่มเติม') ?>
                                        <i data-lucide="arrow-right" style="width:14px;height:14px"></i>
                                    </a>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>
<?php
}
