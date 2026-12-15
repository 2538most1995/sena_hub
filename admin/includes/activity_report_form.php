<section class="card activity-report-editor">
    <div class="card-header">
        <h2><?= $action === 'edit' ? 'แก้ไขรายงานกิจกรรม' : 'เพิ่มรายงานกิจกรรม' ?></h2>
        <a class="btn btn-outline btn-sm" href="<?= e($urlFor($filterType, $filterYear)) ?>"><i data-lucide="arrow-left" aria-hidden="true"></i> กลับไปรายงาน</a>
    </div>
    <div class="card-body">
        <?php if ($errors): ?>
            <div class="alert alert-danger" role="alert" data-persistent-alert>
                <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e($urlFor($filterType, $filterYear)) ?>" enctype="multipart/form-data" data-no-font-size-controls>
            <input type="hidden" name="form_action" value="<?= e($action) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
            <?php if ($item): ?><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><?php endif; ?>

            <div class="form-group">
                <label for="activity-title">ชื่อกิจกรรม / โครงการ</label>
                <input type="text" id="activity-title" name="title" class="form-control" maxlength="500" value="<?= e($form['title'] ?? '') ?>" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="activity-type">งานที่รายงาน</label>
                    <select id="activity-type" name="report_type" class="form-control" required>
                        <?php foreach ($reportTypes as $type => $definition): ?>
                            <option value="<?= e($type) ?>" <?= $form['report_type'] === $type ? 'selected' : '' ?>><?= e($definition['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="activity-fiscal-year">ปีงบประมาณ / ปีการศึกษา</label>
                    <input type="text" id="activity-fiscal-year" name="fiscal_year" class="form-control" maxlength="20" value="<?= e($form['fiscal_year'] ?? '') ?>" placeholder="เช่น 2570">
                </div>
            </div>

            <?php if (!$teacherWorkspace): ?>
                <div class="form-group">
                    <label for="activity-responsible">ครูผู้รับผิดชอบ</label>
                    <select id="activity-responsible" name="responsible_user_id" class="form-control" aria-describedby="activity-responsible-hint">
                        <option value="">ยังไม่มอบหมาย</option>
                        <?php foreach ($teachers as $teacherId => $teacherName): ?>
                            <option value="<?= (int)$teacherId ?>" <?= (int)($form['responsible_user_id'] ?? 0) === (int)$teacherId ? 'selected' : '' ?>><?= e($teacherName) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="activity-report-help" id="activity-responsible-hint">
                        กิจกรรมที่มอบหมายจะปรากฏในบัญชีของครูที่เลือก
                        <?php if ($canManageTeachers): ?><a href="<?= e(buildAppUrl('admin/report_teachers.php')) ?>">จัดการบัญชีครู</a><?php endif; ?>
                    </small>
                </div>
            <?php endif; ?>

            <fieldset class="activity-report-fields">
                <legend>เป้าหมาย ผล และงบประมาณ</legend>
                <div class="form-row">
                    <div class="form-group">
                        <label for="activity-target-group">กลุ่มเป้าหมาย</label>
                        <input type="text" class="form-control" id="activity-target-group" name="target_group" maxlength="255" placeholder="เช่น ประชาชนในตำบลบ้านโพธิ์" value="<?= e($form['target_group'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="activity-target-count">จำนวนเป้าหมาย (คน)</label>
                        <input type="number" class="form-control" id="activity-target-count" name="target_count" min="0" max="999999999" step="1" inputmode="numeric" value="<?= e($form['target_count'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="activity-result">ผลการดำเนินงาน</label>
                    <textarea class="form-control" id="activity-result" name="result_summary" rows="4" maxlength="5000" placeholder="สรุปสิ่งที่ดำเนินการและผลที่เกิดกับกลุ่มเป้าหมาย"><?= e($form['result_summary'] ?? '') ?></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="activity-result-count">ผู้เข้าร่วมหรือผู้ผ่าน (คน)</label>
                        <input type="number" class="form-control" id="activity-result-count" name="result_count" min="0" max="999999999" step="1" inputmode="numeric" value="<?= e($form['result_count'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="activity-budget">งบประมาณที่ใช้ (บาท)</label>
                        <input type="text" class="form-control" id="activity-budget" name="budget_used" inputmode="decimal" maxlength="16" placeholder="เช่น 12,440.00" value="<?= e($form['budget_used'] ?? '') ?>" aria-describedby="activity-budget-hint">
                        <small class="activity-report-help" id="activity-budget-hint">กรอก 0 เมื่อกิจกรรมไม่มีค่าใช้จ่าย</small>
                    </div>
                </div>
            </fieldset>

            <?php if (!$teacherWorkspace): ?>
                <?php
                $showAdditional = $errors || !empty($form['content']) || !empty($form['excerpt'])
                    || !empty($form['image']) || !empty($form['sort_order']);
                ?>
                <details class="activity-report-additional" <?= $showAdditional ? 'open' : '' ?>>
                    <summary>รายละเอียดประกอบและรูปปก</summary>
                    <div class="activity-report-additional-body">
                        <div class="form-row">
                            <?php renderAdminMediaImageField([
                                'label' => 'รูปปกรายงาน',
                                'value' => $form['image'] ?? '',
                                'note' => 'เลือกภาพจากคลังสื่อหรืออัปโหลดรูปประกอบ',
                            ]); ?>
                            <div class="form-group">
                                <label for="activity-sort">ลำดับการแสดง</label>
                                <input id="activity-sort" name="sort_order" type="number" class="form-control" min="0" value="<?= e($form['sort_order'] ?? 0) ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="activity-excerpt">คำอธิบายสั้น</label>
                            <input id="activity-excerpt" name="excerpt" type="text" class="form-control" maxlength="500" value="<?= e($form['excerpt'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="activity-content">เนื้อหาเพิ่มเติม</label>
                            <textarea id="activity-content" name="content" class="form-control rich-editor" rows="5"><?= e($form['content'] ?? '') ?></textarea>
                        </div>
                    </div>
                </details>
            <?php endif; ?>

            <label class="activity-report-publish">
                <input type="checkbox" name="is_active" value="1" <?= !empty($form['is_active']) ? 'checked' : '' ?> aria-describedby="activity-publish-hint">
                <span>
                    <strong>เผยแพร่บนหน้าเว็บไซต์</strong>
                    <small class="activity-report-help" id="activity-publish-hint">เมื่อกรอกกลุ่มเป้าหมาย ผล และงบที่ใช้ครบ สามารถเปิดให้ผู้เข้าชมเห็นรายงานได้</small>
                </span>
            </label>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i data-lucide="save" aria-hidden="true"></i> บันทึกรายงาน</button>
                <a class="btn btn-outline" href="<?= e($urlFor($filterType, $filterYear)) ?>">ยกเลิก</a>
            </div>
        </form>
    </div>
</section>
