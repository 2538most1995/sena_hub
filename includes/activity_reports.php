<?php

function activityReportText(array $input, string $key): string {
    return is_string($input[$key] ?? null) ? trim($input[$key]) : '';
}

function validateActivityReportFields(array $input): array {
    $fields = [];
    foreach (['target_group', 'target_count', 'result_summary', 'result_count', 'budget_used'] as $key) {
        $fields[$key] = activityReportText($input, $key);
    }

    $errors = [];
    if (mb_strlen($fields['target_group']) > 255) {
        $errors[] = 'กลุ่มเป้าหมายต้องไม่เกิน 255 ตัวอักษร';
    }
    if (mb_strlen($fields['result_summary']) > 5000) {
        $errors[] = 'ผลการดำเนินงานต้องไม่เกิน 5,000 ตัวอักษร';
    }
    foreach (['target_count' => 'จำนวนเป้าหมาย', 'result_count' => 'จำนวนผู้เข้าร่วมหรือผู้ผ่าน'] as $key => $label) {
        if ($fields[$key] !== '' && !preg_match('/\A[0-9]{1,9}\z/', $fields[$key])) {
            $errors[] = $label . 'ต้องเป็นจำนวนเต็มตั้งแต่ 0 ถึง 999,999,999 คน';
        }
    }

    $budget = $fields['budget_used'];
    if ($budget !== '' && (
        !preg_match('/\A(?:[0-9]+|[0-9]{1,3}(?:,[0-9]{3})+)(?:\.[0-9]{1,2})?\z/', $budget)
        || !preg_match('/\A[0-9]{1,10}(?:\.[0-9]{1,2})?\z/', str_replace(',', '', $budget))
    )) {
        $errors[] = 'กรอกงบประมาณที่ใช้เป็นจำนวนเงินตั้งแต่ 0 บาทและใช้ทศนิยมได้ไม่เกินสองหลัก';
    }
    if (!$errors) {
        $fields['budget_used'] = str_replace(',', '', $budget);
    }
    return [$fields, $errors];
}

function activityReportHasResults(array $report): bool {
    return trim((string)($report['target_group'] ?? '')) !== ''
        && trim((string)($report['result_summary'] ?? '')) !== ''
        && (string)($report['budget_used'] ?? '') !== '';
}

function activityReportHasFields(array $report): bool {
    foreach (['target_group', 'target_count', 'result_summary', 'result_count', 'budget_used', 'responsible_user_id'] as $key) {
        if ((string)($report[$key] ?? '') !== '') {
            return true;
        }
    }
    return false;
}

function activityReportBudget($amount): string {
    return $amount === null || $amount === '' ? '—' : number_format((float)$amount, 2);
}
