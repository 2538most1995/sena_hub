# Implementation Roadmap

| ระยะ | ผลลัพธ์ | เงื่อนไขก่อนผ่าน |
|---|---|---|
| 0 ตรวจและเตรียม | ตรวจ source, schema, API, routes, สิทธิ์ และมาตรฐาน เอกสารแผนครบ | มี baseline, แผน rollback และ backup ก่อน DDL |
| 1 Nested Builder | เอกสาร nested, registry, ตัวแปลง, full-page preview, drag และ keyboard, inline edit, responsive, draft, version, undo/redo, autosave | แก้จริงบน MySQL, preview กับ published สอดคล้อง, live legacy ยังอ่านได้ |
| 2 Design และ Data | palette, typography, spacing, header/footer, library, templates, dynamic data, custom types, Facebook และ API cache | แต่ละ binding ตรวจสิทธิ์และ validation, error/empty/fallback แสดงตามข้อมูลจริง |
| 3 Government Modules และ Administration | ข้อมูลหน่วยงาน บริการ โปร่งใส รายงาน RBAC approval schedule audit backup SEO broken links health | trace ตั้งแต่บัญชี ถึง workflow ประวัติ และสถานะบนหน้า public ตรวจตามชนิดโมดูล |
| 4 Cutover | ทดสอบความเข้ากันได้และการย้ายรายเพจ ทบทวน DGA/WCAG ก่อนใช้งานจริง | URL เดิมและข้อมูลครบ, migration/rollback ซ้อมได้, ตรวจ keyboard/screen reader และ performance |

ตรวจผลและบันทึกหลักฐานระหว่างแต่ละระยะ ใช้ต้นทางเดิมเป็น fallback จนกว่าจะเลือกเผยแพร่เลย์เอาต์ใหม่ รายงานผลจริงและสถานะงานค้างในผลส่งมอบ

## ขอบเขตของชุดแรก

- ตัวแก้ Nested Builder ใช้กับหน้าแรก, route CMS, เนื้อหาพื้นฐาน และพื้นที่เสริมบนหน้ารายงานสามงาน พร้อมนำเข้าฉบับร่าง, ส่งตรวจ, เวอร์ชัน, ตั้งเวลา และเลือกย้อนหน้าเดิมรายเพจ ตัวเลือกท้าย/หัวเว็บแสดงเพจ Smart เพิ่มเติมใน shell เดิม
- ระบบข้อมูลมี manual, ตัวอ่านข้อมูลเดิม, ประเภทกำหนดเอง และ API แบบ JSON ที่ผู้ดูแลกำหนด mapping และกดอัปเดต API ภายนอกต้องมี hostname ใน `SMART_CMS_API_HOSTS` ฝั่งเซิร์ฟเวอร์ งานอย่างสมัครเรียน นัดหมาย ติดตามสถานะ และแบบสำรวจใช้การเชื่อมลิงก์บริการจริงของหน่วยงาน
- งานที่ต้องทำต่อ ได้แก่ ประกอบเมนูหลักและ shell ทั้งชุดใน canvas, template/preview catalog ขั้นสูง, ย้าย route เฉพาะงานทั้งหมด, สิทธิ์ราย resource ทั่วระบบเดิม, audit ของทุก subsystem, ระบบจัดการ backup/restore จากหลังบ้าน และการประเมิน DGA/WCAG ของเว็บทั้งหมด
