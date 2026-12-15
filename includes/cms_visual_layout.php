<?php

/**
 * Keep the route's existing single-column geometry when neither sidebar is used.
 * The canvas always exposes both drop surfaces so the editor can populate them.
 */
function cmsVisualLayout(PDO $db, ?array $smart, bool $canvas, callable $renderCenter): void {
    $regions = $smart['document']['regions'] ?? [];
    $visible = static fn(string $side): bool => $canvas || !empty($regions[$side]['children']);
    $left = $visible('left');
    $right = $visible('right');
    if (!$left && !$right) {
        $renderCenter();
        return;
    }
    $renderAside = static function (string $side) use ($db,$smart,$regions,$canvas): void {
        if (!$canvas && empty($regions[$side]['children'])) return;
        $label = $side === 'left' ? 'แถบข้างซ้าย' : 'แถบข้างขวา';
        ?>
        <aside class="smc-managed-aside-<?= e($side) ?>" aria-label="<?= e($label) ?>" <?= $canvas ? 'data-smart-canvas-region="' . e($side) . '"' : '' ?>>
            <?php if (isset($regions[$side])): ?>
                <?= smartRender($db,$smart['page'],$smart['document'],$smart['legacy'],editing:$canvas,frozen:$smart['frozen'] ?? false,region:$side) ?>
            <?php endif; ?>
        </aside>
        <?php
    };
    ?>
    <div class="smc-managed-layout<?= $left ? ' has-left' : '' ?><?= $right ? ' has-right' : '' ?>">
        <?php $renderAside('left'); ?>
        <div class="smc-managed-main"><?php $renderCenter(); ?></div>
        <?php $renderAside('right'); ?>
    </div>
    <?php
}
