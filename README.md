# SENA Government CMS

ระบบเว็บไซต์ศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา ใช้ PHP 8.3, MySQL 8, PDO และหน้า PHP แบบ server-rendered บน MAMP ตัวแก้ไข Smart Builder ใช้ TypeScript 5.9 และ Tailwind CSS 4 โดยใช้ไฟล์ assets ที่คอมไพล์แล้วในระบบปกติ

## เปิดระบบและดูแลโค้ด

- เว็บไซต์ภายในเครื่อง [เว็บไซต์ สกร.](http://localhost:8888/) และ [หลังบ้าน](http://localhost:8888/admin/login.php)
- ให้ MAMP ใช้ document root ที่ตรงกับตำแหน่งเว็บไซต์และกำหนดค่า MySQL ผ่าน `SENA_DB_HOST`, `SENA_DB_PORT`, `SENA_DB_NAME`, `SENA_DB_USER`, `SENA_DB_PASS` ในสภาพแวดล้อมของเซิร์ฟเวอร์ ค่าเดิมรักษาการใช้งานของ MAMP ป้องกันไม่ให้ดาวน์โหลดโฟลเดอร์ config, sql, builder และไฟล์ dump จากเว็บ โดยเฉพาะไฟล์ database.sql ของระบบเดิม ให้สิทธิ์ PHP เขียนเฉพาะโฟลเดอร์ที่จำเป็น เช่น uploads และ cache
- เมื่อต้องแก้ Builder ให้รัน `npm ci` และ `npm run build` ในโฟลเดอร์ builder ผลลัพธ์คือ JavaScript, CSS และไฟล์ฟอนต์ในโฟลเดอร์เว็บไซต์
- ก่อนอัปเกรด ให้สำรอง MySQL และไฟล์แยกจาก document root จากนั้นติดตั้ง SQL ใน docs/admin-guide.md ตามลำดับและทดสอบกับสำเนาฐานข้อมูล

[คู่มือผู้ดูแล](docs/admin-guide.md) · [แผนและรายการตรวจพบ](IMPLEMENTATION_PLAN.md) · [ประวัติการเปลี่ยนแปลง](CHANGELOG.md) · [ผลการทดสอบ](docs/verification-2026-11-30.md)
