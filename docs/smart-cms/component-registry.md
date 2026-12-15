# Component Registry

ชุดนี้เป็นสัญญาของ component แต่ละชนิด โดย PHP registry ส่ง schema เดียวกันให้ตัวแก้หน้าและ server validator แต่ละ node มีชนิด, ID, props, children และ responsive overrides สำหรับการแสดง ระยะห่าง และคอลัมน์ Component ที่อ่านข้อมูลรองรับ binding แบบ manual, built-in, custom หรือ API cache ตามชนิดที่กำหนดไว้

| หมวด | ชนิดที่อยู่ในแผน | สัญญาข้อมูลและการแสดงผล |
|---|---|---|
| Layout | section, container, row, grid, column, divider, spacer | ลำดับชั้นของลูก, ความกว้าง, gap, คอลัมน์, พื้นหลัง และ breakpoint |
| Basic Content | heading, paragraph, rich_text, image, button, link, quote, callout, list, table, accordion, statistic | ระดับ heading, HTML ที่ผ่าน sanitizer, alt, ลิงก์ปกติ, รายการหรือข้อมูลตารางแบบมีหัว |
| Banner | hero, banner, campaign, notice, feature | หัวเรื่อง คำอธิบาย ภาพ ปุ่มนำทาง และ alt |
| News & Media | news, facebook_news, newsletters, articles, gallery, video, documents, calendar | แหล่งข้อมูล, จำนวน, category, การเรียง, pagination และ fallback, player แบบ allowlist |
| Government Information | executives, personnel, learning_centers, courses, projects, learning_resources, reports, organization, contacts, map | อ้างข้อมูลเดิมหรือชุด custom, ฟิลด์แหล่งที่มา, ปีงบ, ลิงก์รายละเอียด |
| E-Service | enrollment, services, downloads, service_guide, appointment, service_status | รายการบริการ ลิงก์ ฟอร์มปลายทาง และรายละเอียดขั้นตอน |
| Transparency | procurement, budget, open_data, ita, oit, privacy | รายการที่รองรับปีงบ หมวดหมู่ ลิงก์เอกสาร และข้อมูลเผยแพร่ |
| Public Participation | feedback, survey, consultation, faq, social_links | ลิงก์หรือรายการมีส่วนร่วม Q&A และช่องทางติดต่อ |

Registry ให้ editor สร้างช่องกรอกจาก field type และ default อย่างชัดเจน PHP ใช้ renderer family ที่เหมาะกับโครงข้อมูลของแต่ละชนิด เช่น ตาราง เอกสาร รายการข่าว หรือข้อมูลแบบ manual ตัวแก้หน้าต้องแสดงตัวอย่างจริงและมีช่องค้นหา รายการโปรด และเทมเพลตจากต้นไม้ที่ตรวจสอบได้
