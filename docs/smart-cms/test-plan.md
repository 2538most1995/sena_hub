# Test Plan

| พื้นที่ | กรณีผ่าน |
|---|---|
| Data migration | สำรองและ restore ใน schema แยก เปรียบเทียบเพจ/Section/รูป/ลิงก์ จำนวนแถวเดิมและความสัมพันธ์ ทดลองปิด Smart แล้วหน้าเดิมกลับมา |
| Builder actions | เพิ่ม node ทุกระดับ จัดลำดับ/ย้ายด้วย keyboard และ drag ลบ undo/redo แก้ข้อความจาก canvas เปิดจากสองแท็บเพื่อทดสอบ revision conflict |
| Workflow | บันทึกร่าง ส่งตรวจ คืนรุ่น เผยแพร่ เช็กเวลาท้องถิ่นกับ UTC เริ่ม/หมดอายุ หน้า public เห็นเฉพาะ release ที่มีผล |
| Role และ API | ทดสอบ admin/editor/teacher/guest, สิทธิ์อ่านและเขียนแต่ละ action, CSRF, schema ที่ผิดรูป, input HTML, ขนาด/ความลึก tree, file และ URL validation |
| Rendering | เปรียบเทียบ PHP output ของ preview และ public ที่ใช้เอกสารเดียวกัน ตรวจ 1440/768/390 px รวม headings, alt, links, focus และ screen reader |
| Dynamic data | Manual และ DB ไม่มีข้อมูล/หลายหน้า, API timeout/cache เดิม/fallback, เปลี่ยน category/ปี, Facebook link/cache/sync status และตรวจว่า token ไม่ปรากฏใน HTML หรือ JSON |
| Compatibility | หน้าแรก, หน้า CMS/ข้อมูลพื้นฐาน, ข่าวรวม/หน้าข่าว, Facebook, รายงานทั้งสาม, ผู้บริหาร, คลังสื่อ, เมนู และดาวน์โหลด |
| Performance | วัด TTFB แยกจากเวลารอ CDN, จำนวน query, query plan สำหรับรายการใหญ่, asset build size และภาพ defer/lazy ใช้ผล baseline เปรียบเทียบ |
| DGA/WCAG | checklist แยกตามข้อที่ใช้ ตรวจ semantic HTML, navigation ที่ไม่ใช้เมาส์, ภาษา, contrast, form errors, reflow, privacy และข้อมูลหน่วยงาน |

ใช้ PHP และ TypeScript lint, automated integration กับ MAMP และ browser tests ตรวจด้วยคนสำหรับสิ่งที่เครื่องมือยังวัดไม่ครบ บันทึก release ที่ทดสอบและข้อที่ยังไม่ผ่านก่อนอ้างความสอดคล้อง

## หลักฐานชุดแรก

- กู้สำเนาจริงลง schema ทดสอบที่แยกชื่อ ตรวจ SHA-256 ก่อนกู้ แล้วรัน migration สองรอบ
- ทดสอบเข้าใช้งาน admin/editor/teacher/guest, CSRF, schema ผิดรูป, revision conflict, แยก draft/public, ส่งตรวจ, ตั้งเวลา, เผยแพร่, คืนรุ่น, กลับหน้าเดิม, ผลจากตัวกรองประเภทเนื้อหากำหนดเอง และตัวตรวจลิงก์ภายใน
- Chrome ทดสอบ inline edit, autosave, undo/redo, drag, ปุ่มเรียงด้วยคีย์บอร์ด, ตัวอย่างองค์ประกอบ, iframe 768/390 px และ Builder จอ 390 px
- ทดสอบเผยแพร่บน URL เดิมของข้อมูลบุคลากรและคุณวุฒิตามระดับใน schema ทดสอบ พร้อมตรวจรายการรายงานครูและเนื้อหาเดิม และซ้อม restore-check ด้วยบัญชี MySQL ที่เข้าถึงเฉพาะ schema ทดสอบ
- การตรวจ screen reader จริง, การแมป DGA ทุกข้อ, load test, และ external API ที่ใช้ข้อมูลหน่วยงานจริงต้องทำก่อนประเมินใช้งานวงกว้าง
