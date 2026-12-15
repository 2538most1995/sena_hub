# Architecture Plan

## ผลตรวจระบบเดิม

- PHP 8.3 บน MAMP ใช้ PDO, MySQL 8.0.40 (InnoDB) และหน้า PHP แบบ server-rendered ส่วนหน้าเว็บใช้ JavaScript แบบเดิมและ CSS โดยตรง ตรวจพบว่าเดิมยังไม่มี package manifest, TypeScript pipeline หรือ Tailwind pipeline
- สำรวจ route สาธารณะ, หน้าหลังบ้าน, schema bootstrap ใน config/database.php, database.sql, admin/api_cms.php และ API จัดลำดับ สถานะ อัปโหลด favicon และ Telegram รวมถึง contact_submit.php และ Facebook refresh
- CMS เดิมเก็บเพจ หมวด Section และ Block แยกตาราง มี revisions และ publish logs แต่ตัวอย่างใน Builder จำกัดเฉพาะ Section ที่เลือก ณ จุดตรวจพบ CMS 10 เพจที่เผยแพร่ และ Section ประเภท hero, card_grid, rich_text, announcement, video และ gallery นับจากข้อมูลจริง ไม่ใช้ค่า table_rows เป็นยอดยืนยัน
- หน้าแรกใช้ CMS home และอ่านบาง Section ผ่านข้อมูล homepage_sections เดิม หน้า CMS ทั่วไปใช้ cms_page.php?slug=… ส่วน basic_page.php และหน้ารายงานสามงานมีการ render และการจัดการข้อมูลของตัวเอง ข่าว/หมวดหมู่ ข้อมูลบุคลากร รายงานครู เมนู และเอกสารยังเป็นเจ้าของข้อมูลทางธุรกิจ
- Facebook มีตัวเชื่อมเดิม ตาราง feed/cache/override และหน้าตรวจสถานะ ข่าวรวมมี query สำหรับข่าวเว็บและโพสต์ Facebook ที่ cache ไว้ ตัวแก้รายงานมีขอบเขตเฉพาะเจ้าของและบัญชีครูอยู่แล้ว
- ขอบเขตที่ต้องทบทวนเพิ่ม ได้แก่ การกำหนดสิทธิ์แยกตาม resource ใน API เดิม การเปลี่ยนข้อมูลผ่าน GET ในหน้าเก่า script งานดูแลฐานข้อมูลที่อยู่ใต้ document root การ sanitize HTML/iframe การเชื่อม URL ภายนอก การหมดอายุเซสชัน และการจัดการค่าเชื่อมต่อฐานข้อมูล

## สถาปัตยกรรม

1. ใช้ page ID และ URL ของ CMS เดิมเป็นจุดอ้างอิง เปิด Nested Builder แยก route แต่เข้าถึงได้จากรายการเพจและ Builder เดิม ใช้ TypeScript สำหรับ state/UI และ Tailwind build แบบแยก asset โดยไม่ import Preflight มาทับเว็บเดิม
2. ให้ PHP registry กำหนดชนิด ส่วนประกอบลูก ค่าตั้งต้น ฟิลด์ การตรวจชนิด การแสดงผล และ data binding แต่ละชนิด เอกสารรูปต้นไม้ใช้ ID ที่ไม่ซ้ำ พร้อม schemaVersion และค่าเฉพาะ Desktop, Tablet, Mobile รองรับ keyboard reorder ควบคู่กับการลาก
3. ให้ renderer PHP เดียวกันสร้างเนื้อหาใน iframe ของ Builder, Preview และหน้าเว็บ หน้า preview สามารถเห็น draft หลังตรวจสิทธิ์ หน้า public เลือกฉบับเผยแพร่ที่ถึงเวลา ใช้ route และหน้าเดิมระหว่างรอเปิดใช้รายเพจ หน้า basic และหน้ารายงานใช้ layout เดิมร่วมกับพื้นที่ Smart ที่เผยแพร่เพื่อให้รายการรายงานและข้อมูลเฉพาะงานยังเข้าถึงได้
4. บันทึกฉบับร่างด้วย optimistic revision เพื่อป้องกันทับงานข้ามแท็บ บันทึก checkpoint ส่งตรวจ เผยแพร่ และคืนรุ่นแยกจาก undo/redo ในหน่วยความจำ ผู้ดูแลเผยแพร่และตั้งเวลาได้ เจ้าหน้าที่ Editor ทำร่างและส่งตรวจ บัญชีครูคงขอบเขตงานรายงาน
5. Theme รวมใช้ tokens ที่อนุญาตและ page override แบบกำหนดชนิด สองฟอนต์ไทยตามโจทย์ ลำดับถัดไปเพิ่ม shared header/footer slots พร้อมสถานะเผยแพร่ของตัวเองและตรวจการเข้าถึง เมนู ลิงก์ข้ามเนื้อหา และ breadcrumb
6. Source adapters อ่านเฉพาะข้อมูลเผยแพร่ หลีกเลี่ยง SQL และ HTML จากผู้ใช้ Facebook ใช้บริการเดิมและใช้ cache ที่มีอยู่ API ภายนอกให้รีเฟรชแบบ server-side ด้วยต้นทางที่กำหนดไว้และ mapping ฟิลด์ จำกัดขนาด/เวลาและเก็บผลล่าสุดที่ผ่านการตรวจ Custom content ใช้นิยามฟิลด์และ validation แยกจากแถวข้อมูล
7. DGA 3.0 ใช้เป็น checklist ด้านข้อมูลหน่วยงาน ข้อมูลเปิด บริการ มีส่วนร่วม ความปลอดภัย และนโยบาย เป้าหมาย accessibility คือ WCAG 2.2 AA ต้องตรวจเนื้อหาและบริการที่เผยแพร่จริงก่อนสรุปผลประเมิน

[มาตรฐาน DGA มสพร. 11-2566](https://standard.dga.or.th/standard/dga-std/8091/) · [WCAG 2.2](https://www.w3.org/TR/WCAG22/) · [Tailwind CLI](https://tailwindcss.com/docs/installation/tailwind-cli)
