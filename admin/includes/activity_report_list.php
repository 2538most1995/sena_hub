<section class="activity-report-overview" aria-labelledby="activity-report-heading">
    <div>
        <h2 id="activity-report-heading"><?= $teacherWorkspace ? 'กิจกรรมที่ฉันรับผิดชอบ' : 'รายงานตามงานและกิจกรรม' ?></h2>
        <p><?= $teacherWorkspace ? 'เลือกกิจกรรมเพื่อกรอกผล หรือเพิ่มกิจกรรมในงานที่รับผิดชอบ' : 'ติดตามกลุ่มเป้าหมาย ผลการดำเนินงาน และงบที่ใช้ในแต่ละงาน' ?></p>
    </div>
    <div class="activity-report-actions">
        <?php if ($canManageTeachers): ?>
            <a class="btn btn-outline" href="<?= e(buildAppUrl('admin/report_teachers.php')) ?>">
                <i data-lucide="users" aria-hidden="true"></i> บัญชีครู
            </a>
        <?php endif; ?>
        <a class="btn btn-primary" href="<?= e($urlFor($filterType, $filterYear, ['action' => 'add'])) ?>">
            <i data-lucide="plus" aria-hidden="true"></i> เพิ่มรายงานกิจกรรม
        </a>
    </div>
</section>

<nav class="report-admin-tabs" aria-label="เลือกงานที่รายงาน">
    <a href="<?= e($urlFor('', $filterYear)) ?>" class="report-tab <?= $filterType === '' ? 'active' : '' ?>" <?= $filterType === '' ? 'aria-current="page"' : '' ?>>
        <i data-lucide="layers" aria-hidden="true"></i> ทุกงาน
        <span class="tab-count"><?= number_format(array_sum($byType)) ?></span>
    </a>
    <?php foreach ($reportTypes as $type => $definition): ?>
        <a href="<?= e($urlFor($type, $filterYear)) ?>" class="report-tab <?= $filterType === $type ? 'active' : '' ?>" <?= $filterType === $type ? 'aria-current="page"' : '' ?>>
            <i data-lucide="<?= e($definition['icon']) ?>" aria-hidden="true"></i>
            <?= e($definition['label']) ?>
            <span class="tab-count"><?= number_format($byType[$type] ?? 0) ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<dl class="activity-report-metrics" aria-label="สรุปตามงานและปีที่เลือก">
    <div><dt>กิจกรรม / โครงการ</dt><dd><?= number_format($totals['reports']) ?> <small>รายการ</small></dd></div>
    <div><dt>จำนวนเป้าหมายรวม</dt><dd><?= $totals['target'] === null ? '—' : number_format($totals['target']) ?> <small>คน</small></dd></div>
    <div><dt>ผู้เข้าร่วมหรือผู้ผ่านรวม</dt><dd><?= $totals['result'] === null ? '—' : number_format($totals['result']) ?> <small>คน</small></dd></div>
    <div><dt>งบประมาณที่ใช้รวม</dt><dd><?= activityReportBudget($totals['budget']) ?> <small>บาท</small></dd></div>
</dl>

<section class="card activity-report-table-card" aria-labelledby="activity-report-table-title">
    <div class="card-header activity-report-table-header">
        <h2 id="activity-report-table-title"><?= e($reportTypes[$filterType]['label'] ?? 'กิจกรรมทุกงาน') ?></h2>
        <div class="activity-report-actions">
            <?php if (!$teacherWorkspace): ?>
                <?php
                require_once __DIR__.'/cms_visual_links.php';
                $visualUrl = $filterType !== '' ? (cmsLegacyBuilderUrls($db)['report:'.$filterType] ?? null) : null;
                ?>
                <?php if ($visualUrl): ?>
                    <a href="<?= e($visualUrl) ?>" class="btn btn-outline btn-sm">Visual Builder</a>
                <?php endif; ?>
                <a href="<?= e(buildAppUrl('admin/page_content.php').($filterType !== '' ? '?type='.rawurlencode($filterType) : '')) ?>" class="btn btn-outline btn-sm">ตั้งค่าหน้ารายงาน</a>
            <?php endif; ?>
            <form method="get" action="<?= e($reportsUrl) ?>" class="activity-report-year-filter">
                <?php if ($filterType !== ''): ?><input type="hidden" name="type" value="<?= e($filterType) ?>"><?php endif; ?>
                <label for="activity-year" class="activity-report-help">ปีที่รายงาน</label>
                <select name="year" id="activity-year" class="form-control">
                    <option value="">ทุกปี</option>
                    <?php foreach ($yearOptions as $year): ?>
                        <option value="<?= e($year) ?>" <?= $filterYear === $year ? 'selected' : '' ?>><?= e($year) ?></option>
                    <?php endforeach; ?>
                    <?php if ($filterYear !== '' && !in_array($filterYear, $yearOptions, true)): ?>
                        <option value="<?= e($filterYear) ?>" selected><?= e($filterYear) ?></option>
                    <?php endif; ?>
                </select>
                <button type="submit" class="btn btn-outline btn-sm">กรอง</button>
            </form>
        </div>
    </div>

    <?php if (!$items): ?>
        <div class="card-body activity-report-empty">
            <i data-lucide="clipboard-list" aria-hidden="true"></i>
            <p><?= $teacherWorkspace ? 'ยังไม่มีกิจกรรมที่คุณรับผิดชอบในช่วงที่เลือก' : 'ยังไม่มีรายงานในงานและปีที่เลือก' ?></p>
            <a href="<?= e($urlFor($filterType, $filterYear, ['action' => 'add'])) ?>" class="btn btn-outline">เพิ่มรายงานกิจกรรม</a>
        </div>
    <?php else: ?>
        <div class="table-scroll">
            <table class="data-table activity-report-table">
                <thead>
                    <tr>
                        <?php if ($canSort): ?><th scope="col">ลำดับ</th><?php endif; ?>
                        <th scope="col">กิจกรรม / โครงการ</th>
                        <th scope="col">กลุ่มเป้าหมาย</th>
                        <th scope="col">ผลการดำเนินงาน</th>
                        <th scope="col">งบที่ใช้ (บาท)</th>
                        <th scope="col">ผู้รับผิดชอบ</th>
                        <th scope="col">เผยแพร่</th>
                        <th scope="col">จัดการ</th>
                    </tr>
                </thead>
                <tbody <?= $canSort ? 'data-sortable-list data-sortable-entity="operation_reports" data-sortable-mode="grouped"' : '' ?>>
                    <?php foreach ($items as $index => $report): ?>
                        <tr <?= $canSort ? 'data-sortable-id="' . (int)$report['id'] . '" data-sort-group="' . e($report['report_type']) . '"' : '' ?>>
                            <?php if ($canSort): ?>
                                <td data-sequence-cell><span class="drag-handle" title="ลากเพื่อจัดลำดับ"><i data-lucide="grip-vertical" aria-hidden="true"></i><?= $index + 1 ?></span></td>
                            <?php endif; ?>
                            <td class="activity-report-name">
                                <div>
                                    <a href="<?= e($urlFor($filterType, $filterYear, ['action' => 'edit', 'id' => (int)$report['id']])) ?>"><?= e($report['title']) ?></a>
                                    <small><?= e($reportTypes[$report['report_type']]['label'] ?? '') ?><?= $report['fiscal_year'] ? ' · ' . e($report['fiscal_year']) : '' ?></small>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <?= e($report['target_group'] ?: '—') ?>
                                    <?php if ($report['target_count'] !== null): ?><small><?= number_format($report['target_count']) ?> คน</small><?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <?= e($report['result_summary'] !== null ? truncateText($report['result_summary'], 140) : '—') ?>
                                    <?php if ($report['result_count'] !== null): ?><small><?= number_format($report['result_count']) ?> คน</small><?php endif; ?>
                                </div>
                            </td>
                            <td class="activity-report-number"><?= activityReportBudget($report['budget_used']) ?></td>
                            <td><?= e($report['responsible_name'] ?: 'ยังไม่ระบุ') ?></td>
                            <td>
                                <?php if ($teacherWorkspace): ?>
                                    <span class="badge <?= $report['is_active'] ? 'badge-success' : 'badge-slate' ?>"><?= $report['is_active'] ? 'เผยแพร่แล้ว' : 'บันทึกภายใน' ?></span>
                                <?php else: ?>
                                    <label class="toggle-switch ajax-status-toggle">
                                        <input type="checkbox" data-table="operation_reports" data-id="<?= (int)$report['id'] ?>" <?= $report['is_active'] ? 'checked' : '' ?> aria-label="<?= e('เผยแพร่ ' . $report['title']) ?>">
                                        <span class="toggle-slider"></span>
                                    </label>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="activity-report-actions">
                                    <a class="btn btn-outline btn-sm" href="<?= e($urlFor($filterType, $filterYear, ['action' => 'edit', 'id' => (int)$report['id']])) ?>">แก้ไข</a>
                                    <?php if (!$teacherWorkspace): ?>
                                        <form method="post" action="<?= e($urlFor($filterType, $filterYear)) ?>" data-confirm-form="ลบรายงานกิจกรรมนี้หรือไม่">
                                            <input type="hidden" name="form_action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int)$report['id'] ?>">
                                            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                                            <button class="btn btn-outline btn-sm" type="submit" aria-label="<?= e('ลบ ' . $report['title']) ?>"><i data-lucide="trash-2" aria-hidden="true"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
