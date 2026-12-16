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

Upload files directly into the user's organized Google Drive (`sena_hub`, Folder ID `115BcNvW9GsqN_T4_lW7ZNYReCrx1llvZ`) and publish them live to **สกร.ระดับอำเภอเสนา (`krumost.com/sena_hub/`)** in one automated flow—zero server disk usage and zero manual admin clicks.

## Prerequisites & Setup

1. Ensure the `gdrive` CLI plugin is signed in (`gdrive --version`).
2. Check connectivity to the live site using the bundled CLI helper [sena_publish.py](./scripts/sena_publish.py):
   ```bash
   python3 <path/to/this/skill>/scripts/sena_publish.py ping
   ```
   (Pass `--target local` to target local MAMP `http://localhost:8888/api/ai_publish.php` instead of production `https://krumost.com/sena_hub/api/ai_publish.php`.)
3. If `ping` reports a missing `SENA_API_TOKEN`, ask the user to copy their **AI API Token** from `https://krumost.com/sena_hub/admin/gdrive_storage.php#ai-publisher` and save it once (chmod `600`, never committed to git):
   ```bash
   python3 <path/to/this/skill>/scripts/sena_publish.py setup \
     --url "https://krumost.com/sena_hub/api/ai_publish.php" \
     --token "<AI_API_TOKEN>"
   ```

## Google Drive Folder Map (`sena_hub`)

Always upload files to the matching category folder before publishing:

| Content Type / Category | Drive Folder Name | Folder ID |
| :--- | :--- | :--- |
| คู่มือ/แนวทาง สกร. | `01_คู่มือและแนวทางการดำเนินงาน_สกร` | `1Y3rgqSFXBSLZPXJhcM5qMV7bJ5cz8w3E` |
| นโยบาย/แผนการศึกษา | `02_นโยบายและแผนการศึกษา` | `1WCTfhiaO6UPKzSV42y8Tei-hi8PossJc` |
| พ.ร.บ./กฎหมายการศึกษา | `03_พรบ_และกฎหมายการศึกษา` | `1A22vK01gW_TQYENAba7KRKsnw__Pt8YG` |
| ข้าราชการครู/วPA | `04_ข้าราชการครูและบุคลากรทางการศึกษา_วPA` | `1rqTi9rD5W6cjM5qxudxdiMn7T-WYDFGy` |
| พนักงานราชการ/สิทธิประโยชน์ | `05_พนักงานราชการและสิทธิประโยชน์` | `1nJJeF1jtn-mwu--8FtufU-V0pizqDfpl` |
| เรื่องน่ารู้พระราชประวัติ ร.9 | `06_เรื่องน่ารู้พระราชประวัติ_ร9` | `1FIHf4aJk8iGHbx2S3lu2nw-MdZwDiP6m` |
| ประกาศจัดซื้อจัดจ้าง (`procurement`) | `07_ประกาศจัดซื้อจัดจ้าง` | `1wRUD-cDDXSp3kQJYVoYwRLU5VEYVFzjZ` |
| รายงานผลประจำเดือน (`monthly_reports`) | `08_รายงานผลประจำเดือน` | `1_Pe7XI_L_zysl0UGd9qhBmUHb448_m_k` |
| ข่าวประชาสัมพันธ์ / จดหมายข่าว / บทความ (`news`) | `09_ข่าวประชาสัมพันธ์_และสื่อ` | `1fNfEwhlCcCcyGe4mQh6uWc1zLcWw6KM0` |
| คำสั่ง / หนังสือราชการ | `10_คำสั่ง_และหนังสือราชการ` | `1Jr36OadB6qBTpuvIs6sLKkA9-oAh5dm8` |
| ทั่วไป / หมวดหมู่ใหม่ | `11_เอกสารทั่วไป_และหมวดหมู่เพิ่มเติม` | `19UQg2mqzKhG5Qwi0sgGft6Z5YNrSdAOv` |

For a brand-new custom document category, check `ping` output's `drive_folders.categories` first or create a subfolder inside `115BcNvW9GsqN_T4_lW7ZNYReCrx1llvZ` via `gdrive mutate mkdir "<CategoryName>" --parent 115BcNvW9GsqN_T4_lW7ZNYReCrx1llvZ`.

## End-to-End Publishing Workflow

### Step 1: Analyze Input Files & Metadata
- Read attached PDFs or inspect attached images directly so the user does not have to retype details.
- Extract Thai official title, concise summary/excerpt, category, reference number (`เลขที่`), Buddhist fiscal year (`พ.ศ.`), budget (`วงเงิน`), or event dates (`YYYY-MM-DD`, converting พ.ศ. to ค.ศ. by subtracting 543).
- If the user's intent is ambiguous (e.g., unclear whether a file is a procurement notice or general official order), ask one brief clarifying question before publishing.

### Step 2: Upload File(s) to Google Drive (`sena_hub`)
Use `sena_publish.py upload-drive` (automatically uses clean filenames + retry backoff on Drive rate limits):
```bash
python3 <path/to/this/skill>/scripts/sena_publish.py upload-drive "/path/to/file.pdf" \
  --category "procurement" \
  --name "ประกาศผู้ชนะ_จ้างเหมาบริการ_2569.pdf"
```
Capture the returned `drive_file_id` and `size_text`.

### Step 3: Publish to Website via `sena_publish.py publish`
Pass ONLY clean `drive_file_id` / `drive_image_id` / `gallery_drive_ids` (never raw `/exec` URLs) so Plesk ModSecurity never blocks requests:

- **Document / Manual / Official Order (`publish_document`)**:
  ```bash
  python3 <path/to/this/skill>/scripts/sena_publish.py publish publish_document --data '{
    "title": "คำสั่งแต่งตั้งคณะกรรมการ...",
    "description": "คำสั่ง สกร.ระดับอำเภอเสนา ประจำปี 2569",
    "doc_category": "คำสั่ง",
    "drive_file_id": "<DRIVE_FILE_ID>",
    "file_type": "PDF",
    "file_size": "1.4 MB"
  }'
  ```
- **Procurement Notice (`publish_procurement`)**:
  - Standard `notice_type`: `invitation` (ประกาศเชิญชวน), `winner` (ผู้ชนะการเสนอราคา), `plan` (แผนจัดซื้อจัดจ้าง), `median` (ประกาศราคากลาง), `summary` (สรุปผล สขร.1), or set `new_notice_type_label` to create a custom type.
  ```bash
  python3 <path/to/this/skill>/scripts/sena_publish.py publish publish_procurement --data '{
    "title": "ประกาศผู้ชนะการเสนอราคา จ้างเหมา...",
    "notice_type": "winner",
    "reference_no": "15/2569",
    "fiscal_year": "2569",
    "budget_amount": "45000",
    "published_date": "2026-12-16",
    "drive_file_id": "<DRIVE_FILE_ID>"
  }'
  ```
- **PR News / Newsletter / Article (`publish_news` / `publish_newsletter` / `publish_article`)**:
  - Upload cover image first → `drive_image_id`.
  - If the user attaches multiple activity photos, upload the extra photos to folder `09` and pass their IDs in `gallery_drive_ids` (automatically rendered as a responsive 2×2 / 3×3 / 4×4 photo grid!).
  ```bash
  python3 <path/to/this/skill>/scripts/sena_publish.py publish publish_news --data '{
    "title": "สกร.ระดับอำเภอเสนา จัดโครงการส่งเสริมการอ่าน...",
    "excerpt": "สรุปสาระสำคัญ 1–2 บรรทัด",
    "content": "ย่อหน้าเนื้อหาข่าวประชาสัมพันธ์...",
    "category_name": "ข่าวกิจกรรม",
    "drive_image_id": "<COVER_DRIVE_ID>",
    "gallery_drive_ids": ["<IMG2_ID>", "<IMG3_ID>"],
    "is_pinned": false
  }'
  ```
- **Monthly Report (`publish_monthly_report`)**:
  - `media_type`: `pdf`, `video`, `ebook`, or `link`. Pass `drive_file_id` (or `media_url` for YouTube/FlipHTML5) and optional `drive_cover_id`.
- **Calendar Event (`publish_calendar`)**:
  - `category`: `qualification`, `self_development`, `lifelong`, or `other`; `start_date` / `end_date` in `YYYY-MM-DD` (Gregorian).

### Step 4: Verify & Report
- Confirm `"ok": true` in the API response.
- Report the live `web_url` and `drive_url` clearly to the user in Thai.
- To list recent items or undo/delete a mistaken post (which also moves unused Drive files safely to Trash):
  ```bash
  python3 <path/to/this/skill>/scripts/sena_publish.py list procurement --limit 5
  python3 <path/to/this/skill>/scripts/sena_publish.py delete procurement <ID>
  ```
