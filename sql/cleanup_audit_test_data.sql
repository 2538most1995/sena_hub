-- ============================================================================
-- SENA Digital Hub — Live Production DB Cleanup (Audit Finding FE-006)
-- ----------------------------------------------------------------------------
-- รันไฟล์นี้ใน phpMyAdmin (เลือกฐานข้อมูล sena_web ของเว็บไซต์จริง)
-- เพื่อซ่อนข้อมูลทดสอบที่ติดค้างในฐานข้อมูล และล้างรหัส (COURSE_...) ออกจากชื่อเอกสาร
-- เป็นคำสั่งปลอดภัยแบบ UPDATE (ไม่ลบข้อมูลถาวร สามารถย้อนกลับได้ตลอด)
-- ============================================================================

-- 1. ซ่อนหน้าทดสอบ /page.php?slug=ad-1 ไม่ให้แสดงในเว็บไซต์และ sitemap
UPDATE custom_pages
SET is_active = 0
WHERE slug = 'ad-1';

-- 2. ซ่อนรายงานผลการดำเนินงานทดสอบ (title = "ทดสอบ" / เนื้อหา "ดหดกหด")
UPDATE operation_reports
SET is_active = 0
WHERE TRIM(title) = 'ทดสอบ'
   OR content LIKE '%ดหดกหด%'
   OR result_summary LIKE '%ดหดกหด%';

-- 3. ซ่อนวิดีโอที่ไม่เกี่ยวข้องกับภารกิจหน่วยงานในรายงานผลประจำเดือน
--    (หากต้องการใช้วิดีโออื่นแทน ให้แก้ลิงก์ YouTube ในหน้า /admin/monthly_reports.php)
UPDATE monthly_reports
SET is_active = 0
WHERE media_url LIKE '%q6EoRBvdVPQ%'
   OR media_url LIKE '%oHg5SJYRHA0%'
   OR (title LIKE '%วิดีโอรายงานผลการดำเนินงาน%' AND id = 2);

-- 4. ล้างรหัสระบบ (COURSE_...) ท้ายชื่อเอกสารในคลังดาวน์โหลด
UPDATE downloads
SET title = TRIM(REGEXP_REPLACE(title, '\\s*\\(COURSE_[0-9]+_[0-9]+\\)\\s*', ' '))
WHERE title LIKE '%(COURSE_%';
