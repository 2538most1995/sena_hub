<?php

const PORTRAIT_MIN_ZOOM = 60;
const PORTRAIT_MAX_ZOOM = 250;
const PERSONNEL_PHOTO_SIZE = '800 × 800 พิกเซล (1:1)';

function normalizePortraitFraming(array $values, string $prefix = 'image_', string $defaultFit = 'cover'): array {
    $x = filter_var($values[$prefix . 'position_x'] ?? 50, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);
    $y = filter_var($values[$prefix . 'position_y'] ?? 50, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);
    $zoom = filter_var($values[$prefix . 'zoom'] ?? 100, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);
    $fit = $values[$prefix . 'fit'] ?? $defaultFit;

    return [
        'position_x' => max(0, min(100, $x ?? 50)),
        'position_y' => max(0, min(100, $y ?? 50)),
        'zoom' => max(PORTRAIT_MIN_ZOOM, min(PORTRAIT_MAX_ZOOM, $zoom ?? 100)),
        'fit' => in_array($fit, ['cover', 'contain'], true) ? $fit : $defaultFit,
    ];
}

function portraitFrameAttributes(array $framing): string {
    return sprintf(
        'data-portrait-fit="%s" style="--portrait-x:%d%%;--portrait-y:%d%%;--portrait-size:%d%%"',
        e($framing['fit']),
        $framing['position_x'],
        $framing['position_y'],
        $framing['zoom']
    );
}

function renderAdminPortraitEditor(string $source, string $id, array $framing, string $prefix): void {
    ?>
    <?php foreach ($framing as $key => $value): ?>
        <input type="hidden" name="<?= e($prefix . $key) ?>" value="<?= e($value) ?>" data-portrait-value="<?= e($key) ?>">
    <?php endforeach; ?>
    <div class="admin-portrait-workspace">
        <div class="admin-portrait-preview">
            <p class="admin-portrait-preview-label" id="<?= e($id) ?>-label">ตัวอย่างบนหน้าเว็บ</p>
            <div class="portrait-frame" id="<?= e($id) ?>" <?= portraitFrameAttributes($framing) ?>
                 data-cms-image-preview data-portrait-preview
                 role="group" aria-labelledby="<?= e($id) ?>-label" aria-describedby="<?= e($id) ?>-move"
                 tabindex="<?= $source !== '' ? '0' : '-1' ?>">
                <img alt="" draggable="false" <?= $source !== '' ? 'src="' . e(normalizeRichContentUrl($source)) . '"' : 'hidden' ?>>
                <span class="admin-portrait-empty" data-portrait-empty <?= $source !== '' ? 'hidden' : '' ?>>
                    <i data-lucide="user" aria-hidden="true"></i>
                    <span>ยังไม่ได้เลือกรูป</span>
                </span>
            </div>
            <p class="admin-portrait-dimensions" data-portrait-dimensions aria-live="polite"></p>
        </div>
        <fieldset class="admin-portrait-controls" data-portrait-controls <?= $source === '' ? 'disabled' : '' ?>>
            <legend>จัดรูปในกรอบ</legend>
            <div class="admin-portrait-zoom">
                <div class="admin-portrait-zoom-heading">
                    <label for="<?= e($id) ?>-zoom">ย่อและขยาย</label>
                    <output for="<?= e($id) ?>-zoom" data-portrait-zoom-value><?= $framing['zoom'] ?>%</output>
                </div>
                <div class="admin-portrait-zoom-row">
                    <button type="button" class="btn btn-outline" data-portrait-step="-10" aria-label="ย่อรูป">−</button>
                    <input id="<?= e($id) ?>-zoom" type="range" min="<?= PORTRAIT_MIN_ZOOM ?>" max="<?= PORTRAIT_MAX_ZOOM ?>" value="<?= $framing['zoom'] ?>" data-portrait-zoom>
                    <button type="button" class="btn btn-outline" data-portrait-step="10" aria-label="ขยายรูป">+</button>
                </div>
            </div>
            <div class="admin-portrait-presets">
                <div class="admin-portrait-fit" role="group" aria-label="การวางรูปในกรอบ">
                    <button type="button" class="btn btn-outline" data-portrait-fit-choice="contain" aria-pressed="<?= $framing['fit'] === 'contain' ? 'true' : 'false' ?>">พอดีรูป</button>
                    <button type="button" class="btn btn-outline" data-portrait-fit-choice="cover" aria-pressed="<?= $framing['fit'] === 'cover' ? 'true' : 'false' ?>">เต็มกรอบ</button>
                </div>
                <button type="button" class="btn btn-outline" data-portrait-center>
                    <i data-lucide="crosshair" aria-hidden="true"></i> ตั้งกลางภาพ
                </button>
            </div>
            <p class="admin-portrait-help" id="<?= e($id) ?>-move">ลากรูปเพื่อเลื่อนตำแหน่ง หรือเลือกวงกลมแล้วกดปุ่มลูกศร</p>
        </fieldset>
    </div>
    <?php
}
