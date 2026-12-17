---
name: sena-web-publisher
description: >-
  Upload documents, procurement notices, non-Facebook PR news (including photo albums),
  newsletters, articles, monthly reports, and calendar events directly to the Sena District
  Learning Center website (krumost.com/sena_hub/) backed by the user's owned Google Drive
  (sena_hub). Use whenever the user attaches or references PDFs, Word/Excel files, or activity
  photos and asks to publish, post, upload, or delete content on the Sena website without
  manually using the web admin panel.
---

# SENA Web Publisher (AI Auto-Upload & Publish)

Upload files directly to **สกร.ระดับอำเภอเสนา (`https://krumost.com/sena_hub/`)** in **1 step**—files are automatically routed by the server into the user's organized Google Drive (`sena_hub`, Folder ID `115BcNvW9GsqN_T4_lW7ZNYReCrx1llvZ`) with zero hosting disk usage, zero manual admin login, and **no `gdrive` CLI required**.

Works cleanly inside **Gemini Desktop App (Skills)**, **Antigravity**, and **Terminal** using the bundled zero-dependency script [sena_publish.py](./scripts/sena_publish.py).

## 1. Quick Connectivity Check & Credentials

1. Run `ping` using [sena_publish.py](./scripts/sena_publish.py):
   ```bash
   python3 <path/to/this/skill>/scripts/sena_publish.py ping
   ```
   - `sena_publish.py` automatically checks credentials in this order:
     1. CLI flags `--url` / `--token`
     2. Environment variables `SENA_API_URL` / `SENA_API_TOKEN`
     3. Bundled `<path/to/this/skill>/config.env` (already pre-configured if imported from the personal Gemini Skill ZIP)
     4. User global config `~/.config/sena-hub/config.env`
   - Pass `--target local` to test against local MAMP (`http://localhost:8888/api/ai_publish.php`).
2. Check the `ping` JSON output:
   - Confirm `"ok": true`, `"supports_multipart": true`, and `"drive_connected": true`.
   - If `"supports_multipart"` is absent, remind the user to run `git pull` on `krumost.com/sena_hub/` so the server has API v2.0.
   - If `SENA_API_TOKEN` is missing, ask the user for their **AI API Token** from `https://krumost.com/sena_hub/admin/gdrive_storage.php#ai-publisher` and save it once (never commit tokens to Git):
     ```bash
     python3 <path/to/this/skill>/scripts/sena_publish.py setup \
       --url "https://krumost.com/sena_hub/api/ai_publish.php" \
       --token "<AI_API_TOKEN>"
     ```

## 2. Publishing Workflow (Default 1-Step Method — Works Everywhere)

### Step A: Extract Metadata Automatically
Before calling the API, inspect attached PDFs, Word/Excel files, or activity photos directly so the user never has to retype details:
- **Documents:** Thai official title, concise summary, and matching `doc_category` (see Category Map below).
- **Procurement:** title, `notice_type`, reference number (`เลขที่`), Buddhist fiscal year (`พ.ศ.`, e.g., `2569`), budget (`วงเงิน`, numeric without commas), and `published_date` (`YYYY-MM-DD`, Gregorian = พ.ศ. − 543).
- **PR News / Newsletter / Article:** headline (`title`), 1–2 line `excerpt`, well-structured Thai official PR paragraphs (`content`), `category_name`, cover photo (`--cover`), and extra album photos (`--gallery`).
- **Monthly Report:** title, `report_month` (e.g., `ธันวาคม 2569`), `media_type` (`pdf` / `video` / `ebook` / `link`), summary.
- **Calendar Event:** title, `category` (`qualification` / `self_development` / `lifelong` / `other`), `start_date` / `end_date` (`YYYY-MM-DD`), optional time & location.
- If the target module or category is ambiguous, ask **one** brief Thai question before publishing.

### Step B: Upload & Publish in 1 Command (`upload-publish`)

The server automatically uploads attached files straight into the matching Google Drive subfolder in `sena_hub` and inserts the live website record.
> **Auto-Find on Mac & Google Drive URL Mirroring:**
> - **Local files on Mac:** Pass bare filenames (e.g., `--cover "IMG_7177.JPG"`) — `sena_publish.py` automatically locates matching files across `Downloads`, `Desktop`, `Documents`, `Pictures`, iCloud, and macOS Spotlight (supports Thai NFC/NFD and AI-renamed suffixes like `_2` / `(1)`). Pass `--pick` to choose via Finder.
> - **Google Drive links:** If the user shares a Google Drive link (e.g., `https://drive.google.com/file/d/.../view`), pass that **exact Drive URL** in `--file "https://drive.google.com/file/d/.../view"` (never replace it with just a filename!). `sena_publish.py` automatically copies it server-to-server into the user's owned `sena_hub` Google Drive folder (even > 25 MB!) and publishes it in 1 step.

1. **Document / Manual / Official Order (`publish_document`)**:
   ```bash
   python3 <path/to/this/skill>/scripts/sena_publish.py upload-publish publish_document \
     --file "order.pdf" \
     --data '{
       "title": "คำสั่งแต่งตั้งคณะกรรมการ...",
       "description": "คำสั่ง สกร.ระดับอำเภอเสนา ประจำปี 2569",
       "doc_category": "คำสั่ง"
     }'
   ```
   Supported built-in & custom `doc_category` values (auto-mapped to Google Drive folders; any new category name is auto-created):
   - `คู่มือ/แนวทาง สกร.` (`01_คู่มือและแนวทางการดำเนินงาน_สกร`)
   - `นโยบาย/แผนการศึกษา` (`02_นโยบายและแผนการศึกษา`)
   - `พ.ร.บ./กฎหมายการศึกษา` (`03_พรบ_และกฎหมายการศึกษา`)
   - `ข้าราชการครู/วPA` (`04_ข้าราชการครูและบุคลากรทางการศึกษา_วPA`)
   - `พนักงานราชการ/สิทธิประโยชน์` (`05_พนักงานราชการและสิทธิประโยชน์`)
   - `เรื่องน่ารู้พระราชประวัติ ร.9` (`06_เรื่องน่ารู้พระราชประวัติ_ร9`)
   - `คำสั่ง` / `หนังสือราชการ` (`10_คำสั่ง_และหนังสือราชการ`)
   - `งานคุณวุฒิ สกร.เสนา` (Custom Drive folder `1oGE3gUW7hkDLxdnbAdjum0w1wnrQCV1k`)
   - `ทั่วไป` (`11_เอกสารทั่วไป_และหมวดหมู่เพิ่มเติม`)

2. **Procurement Notice (`publish_procurement`)**:
   - Standard `notice_type`: `invitation` (ประกาศเชิญชวน), `winner` (ผู้ชนะการเสนอราคา), `plan` (แผนจัดซื้อจัดจ้าง), `median` (ประกาศราคากลาง), `summary` (สรุปผล สขร.1), or set `new_notice_type_label` to create a new type.
   ```bash
   python3 <path/to/this/skill>/scripts/sena_publish.py upload-publish publish_procurement \
     --file "/path/to/winner.pdf" \
     --data '{
       "title": "ประกาศผู้ชนะการเสนอราคา จ้างเหมา...",
       "notice_type": "winner",
       "reference_no": "15/2569",
       "fiscal_year": "2569",
       "budget_amount": "45000",
       "published_date": "2026-12-16"
     }'
   ```

3. **Non-Facebook PR News / Newsletter / Article (`publish_news` / `publish_newsletter` / `publish_article`)**:
   - Pass the main cover photo via `--cover` and all additional activity photos via `--gallery` (automatically rendered as a clean responsive 2×2 / 3×3 / 4×4 `.image-album-grid`). Just pass the exact filenames; `sena_publish.py` locates them on Mac automatically.
   ```bash
   python3 <path/to/this/skill>/scripts/sena_publish.py upload-publish publish_news \
     --cover "IMG_7177.JPG" \
     --gallery "photo2.jpg" "photo3.jpg" "photo4.jpg" \
     --data '{
       "title": "สกร.ระดับอำเภอเสนา จัดโครงการส่งเสริมการอ่าน...",
       "excerpt": "สรุปสาระสำคัญ 1–2 บรรทัด",
       "content": "ย่อหน้าเนื้อหาข่าวประชาสัมพันธ์...",
       "category_name": "ข่าวกิจกรรม",
       "is_pinned": false
     }'
   ```

4. **Monthly Report (`publish_monthly_report`)**:
   - For PDF reports, pass `--file "/path/report.pdf"` and optional `--cover "/path/cover.jpg"`.
   - For YouTube videos, FlipHTML5 e-books, or external links, pass `media_url` in `--data` (no `--file` needed).
   ```bash
   python3 <path/to/this/skill>/scripts/sena_publish.py upload-publish publish_monthly_report \
     --file "/path/to/report_dec2569.pdf" \
     --cover "/path/to/cover.jpg" \
     --data '{
       "title": "รายงานผลการดำเนินงาน ประจำเดือนธันวาคม 2569",
       "report_month": "ธันวาคม 2569",
       "media_type": "pdf",
       "summary": "สรุปผลการจัดการศึกษาขั้นพื้นฐาน การศึกษาต่อเนื่อง และการศึกษาตามอัธยาศัย"
     }'
   ```

5. **Calendar Event (`publish_calendar`)**:
   - `category`: `qualification` (การเรียนรู้เพื่อคุณวุฒิ), `self_development` (การเรียนรู้เพื่อการพัฒนาตนเอง), `lifelong` (การเรียนรู้ตลอดชีวิต), or `other` (อื่นๆ).
   ```bash
   python3 <path/to/this/skill>/scripts/sena_publish.py publish publish_calendar --data '{
     "title": "ประชุมชี้แจงการจัดสอบปลายภาค 2/2569",
     "category": "qualification",
     "start_date": "2027-01-15",
     "end_date": "2027-01-15",
     "start_time": "09:00",
     "end_time": "16:00",
     "location": "ห้องประชุม สกร.ระดับอำเภอเสนา",
     "description": "ประชุมเตรียมความพร้อมสนามสอบระดับอำเภอ"
   }'
   ```

### Step C: Verify & Report (and Undo if Needed)
- Confirm `"ok": true` and check `"storage": "gdrive"` in the JSON response.
- Report the published `web_url` and `drive_url` clearly in Thai.
- List recent posts or safely delete a mistaken post (unused Google Drive files are automatically moved to Trash):
  ```bash
  python3 <path/to/this/skill>/scripts/sena_publish.py list procurement --limit 5
  python3 <path/to/this/skill>/scripts/sena_publish.py delete procurement <ID>
  ```

## 3. Large Files (> 25 MB) & Fallback Modes

- **Very large files (> 25 MB)** when `gdrive` CLI is available: upload first via `sena_publish.py upload-drive "/path/big.pdf" --category "procurement"` to get `drive_file_id`, then call `sena_publish.py publish ... --data '{"drive_file_id":"...", ...}'`.
- **No Python / Shell or Network-Blocked Sandbox Fallback:** If the current AI runtime cannot reach `https://krumost.com` directly (`"network_blocked": true` or no shell tool), immediately output a clean, ready-to-run macOS Terminal `curl` command (reading the token from `config.env` rather than hardcoding secrets in public chats) so the user can paste and publish in 1 second:
  ```bash
  source ~/.config/sena-hub/config.env && curl -sS -X POST "$SENA_API_URL" \
    -H "X-Sena-Api-Key: $SENA_API_TOKEN" \
    -F "action=publish_document" \
    -F "file=@/path/to/file.pdf" \
    -F 'payload={"title":"...","doc_category":"คำสั่ง"}'
  ```
