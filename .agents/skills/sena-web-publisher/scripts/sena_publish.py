#!/usr/bin/env python3
"""
SENA Digital Hub — AI Auto-Publisher CLI Helper (v3.0)

Standalone, zero-dependency Python 3 script compatible with Antigravity,
Gemini Desktop App, Claude Desktop, Codex, and macOS/Linux Terminal.

Ultra-simple 1-step shortcuts (no confirmation gates, no gdrive CLI needed):
  python3 sena_publish.py cal add --title "ประชุมประจำเดือน" --date "25/12/2569" --time "09:00-12:00" --cat "อื่นๆ" --location "ห้องประชุม สกร.เสนา"
  python3 sena_publish.py cal batch --data '[{"title":"...","date":"15 ม.ค. 2570","category":"เพื่อคุณวุฒิ"}]'
  python3 sena_publish.py doc --file "order.pdf" --title "คำสั่ง..." --cat "คำสั่ง"
  python3 sena_publish.py news --title "ข่าวกิจกรรม..." --cover "1.jpg" --gallery "2.jpg" "3.jpg" --content "..."
  python3 sena_publish.py proc --file "winner.pdf" --title "ประกาศผู้ชนะ..." --type winner --ref "15/2569" --budget 45000
  python3 sena_publish.py report --title "รายงานประจำเดือน..." --month "ธันวาคม 2569" --file "report.pdf"

Also supports full legacy v2.0 commands: ping, upload-publish, publish, upload-file,
upload-drive, list, delete, find, setup.

Credentials are loaded automatically in priority order:
  1. CLI flags (--url, --token)
  2. Environment variables (SENA_API_URL, SENA_API_TOKEN)
  3. Bundled config.json / config.env inside this skill folder
  4. User global config (~/.config/sena-hub/config.env)
"""
from __future__ import annotations

import argparse
import datetime
import json
import mimetypes
import os
import re
import shutil
import ssl
import subprocess
import sys
import tempfile
import time
import unicodedata
import urllib.error
import urllib.request
import uuid
from pathlib import Path

SCRIPT_CONFIG_JSON = Path(__file__).resolve().parent / "config.json"
SKILL_CONFIG_JSON = Path(__file__).resolve().parent.parent / "config.json"
SKILL_CONFIG_PATH = Path(__file__).resolve().parent.parent / "config.env"
HOME_CONFIG_PATH = Path.home() / ".config" / "sena-hub" / "config.env"
ROOT_FOLDER_ID = "115BcNvW9GsqN_T4_lW7ZNYReCrx1llvZ"

FOLDER_MAP = {
    "คู่มือ/แนวทาง สกร.": "1Y3rgqSFXBSLZPXJhcM5qMV7bJ5cz8w3E",
    "นโยบาย/แผนการศึกษา": "1WCTfhiaO6UPKzSV42y8Tei-hi8PossJc",
    "พ.ร.บ./กฎหมายการศึกษา": "1A22vK01gW_TQYENAba7KRKsnw__Pt8YG",
    "ข้าราชการครู/วPA": "1rqTi9rD5W6cjM5qxudxdiMn7T-WYDFGy",
    "พนักงานราชการ/สิทธิประโยชน์": "1nJJeF1jtn-mwu--8FtufU-V0pizqDfpl",
    "เรื่องน่ารู้พระราชประวัติ ร.9": "1FIHf4aJk8iGHbx2S3lu2nw-MdZwDiP6m",
    "procurement": "1wRUD-cDDXSp3kQJYVoYwRLU5VEYVFzjZ",
    "monthly_reports": "1_Pe7XI_L_zysl0UGd9qhBmUHb448_m_k",
    "news": "1fNfEwhlCcCcyGe4mQh6uWc1zLcWw6KM0",
    "newsletters": "1fNfEwhlCcCcyGe4mQh6uWc1zLcWw6KM0",
    "articles": "1fNfEwhlCcCcyGe4mQh6uWc1zLcWw6KM0",
    "คำสั่ง": "1Jr36OadB6qBTpuvIs6sLKkA9-oAh5dm8",
    "หนังสือราชการ": "1Jr36OadB6qBTpuvIs6sLKkA9-oAh5dm8",
    "ทั่วไป": "19UQg2mqzKhG5Qwi0sgGft6Z5YNrSdAOv",
    "งานคุณวุฒิ สกร.เสนา": "1oGE3gUW7hkDLxdnbAdjum0w1wnrQCV1k",
}

MIME_FALLBACK = {
    ".pdf": "application/pdf",
    ".doc": "application/msword",
    ".docx": "application/vnd.openxmlformats-officedocument.wordprocessingml.document",
    ".xls": "application/vnd.ms-excel",
    ".xlsx": "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
    ".ppt": "application/vnd.ms-powerpoint",
    ".pptx": "application/vnd.openxmlformats-officedocument.presentationml.presentation",
    ".zip": "application/zip",
    ".jpg": "image/jpeg",
    ".jpeg": "image/jpeg",
    ".png": "image/png",
    ".webp": "image/webp",
    ".gif": "image/gif",
    ".ico": "image/x-icon",
    ".svg": "image/svg+xml",
}

THAI_MONTHS = {
    "ม.ค.": 1, "มค": 1, "มกราคม": 1, "jan": 1, "january": 1,
    "ก.พ.": 2, "กพ": 2, "กุมภาพันธ์": 2, "กุมภาพันธ": 2, "feb": 2, "february": 2,
    "มี.ค.": 3, "มีค": 3, "มีนาคม": 3, "mar": 3, "march": 3,
    "เม.ย.": 4, "เมย": 4, "เมษายน": 4, "apr": 4, "april": 4,
    "พ.ค.": 5, "พค": 5, "พฤษภาคม": 5, "may": 5,
    "มิ.ย.": 6, "มิย": 6, "มิถุนายน": 6, "jun": 6, "june": 6,
    "ก.ค.": 7, "กค": 7, "กรกฎาคม": 7, "jul": 7, "july": 7,
    "ส.ค.": 8, "สค": 8, "สิงหาคม": 8, "aug": 8, "august": 8,
    "ก.ย.": 9, "กย": 9, "กันยายน": 9, "sep": 9, "sept": 9, "september": 9,
    "ต.ค.": 10, "ตค": 10, "ตุลาคม": 10, "oct": 10, "october": 10,
    "พ.ย.": 11, "พย": 11, "พฤศจิกายน": 11, "nov": 11, "november": 11,
    "ธ.ค.": 12, "ธค": 12, "ธันวาคม": 12, "dec": 12, "december": 12,
}

THAI_DIGITS = str.maketrans("๐๑๒๓๔๕๖๗๘๙", "0123456789")


def to_arabic_digits(text: str) -> str:
    return text.translate(THAI_DIGITS)


def normalize_year(year: int) -> int:
    if year < 100:
        # 2-digit Thai Buddhist year (e.g. 68, 69, 70 -> 2568-543=2025) vs CE (e.g. 26 -> 2026)
        return (2500 + year - 543) if year >= 50 else (2000 + year)
    if 2400 <= year <= 2700:
        return year - 543
    return year


def normalize_thai_date(raw: str | None) -> str:
    """Convert Gregorian or Thai Buddhist dates (YYYY-MM-DD, DD/MM/YYYY, '25 ธ.ค. 69', etc.) to YYYY-MM-DD."""
    if not raw:
        return ""
    s = to_arabic_digits(str(raw)).strip()
    if not s:
        return ""
    s = re.sub(r"พ\.?ศ\.?\s*", "", s)
    s = re.sub(r"\s+", " ", s).strip()

    y = m = d = 0
    # YYYY-MM-DD or YYYY/MM/DD (supports BE 2569-12-25)
    match = re.match(r"^(\d{4})[-/](\d{1,2})[-/](\d{1,2})(?:[T\s].*)?$", s)
    if match:
        y, m, d = int(match.group(1)), int(match.group(2)), int(match.group(3))
    else:
        # DD/MM/YYYY or DD-MM-YY
        match = re.match(r"^(\d{1,2})[-/](\d{1,2})[-/](\d{2,4})$", s)
        if match:
            d, m, y = int(match.group(1)), int(match.group(2)), int(match.group(3))
        else:
            # Thai or English textual month: "25 ธ.ค. 2569", "25 ธันวาคม 69", "15 Jan 2027"
            match = re.match(r"^(\d{1,2})\s+([ก-๙a-zA-Z.]+)\s*(\d{2,4})?$", s)
            if match:
                d = int(match.group(1))
                mon_key = match.group(2).strip().lower()
                m = THAI_MONTHS.get(mon_key) or THAI_MONTHS.get(mon_key.rstrip(".")) or 0
                if match.group(3):
                    y = int(match.group(3))
                else:
                    y = datetime.date.today().year
    if not (y and m and d):
        return ""
    y = normalize_year(y)
    try:
        return datetime.date(y, m, d).isoformat()
    except ValueError:
        return ""


def normalize_time_single(raw: str | None) -> str:
    if not raw:
        return ""
    s = to_arabic_digits(str(raw)).strip()
    s = re.sub(r"\s*น\.?$", "", s).strip()
    m = re.match(r"^(\d{1,2})[:.](\d{2})(?::\d{2})?$", s)
    if not m:
        return ""
    hh, mm = int(m.group(1)), int(m.group(2))
    if 0 <= hh <= 23 and 0 <= mm <= 59:
        return f"{hh:02d}:{mm:02d}"
    return ""


def split_time_range(time_expr: str | None, start_time: str = "", end_time: str = "") -> tuple[str, str]:
    st = normalize_time_single(start_time)
    et = normalize_time_single(end_time)
    if time_expr:
        cleaned = to_arabic_digits(str(time_expr)).strip()
        parts = re.split(r"\s*(?:-|–|—|ถึง)\s*", cleaned, maxsplit=1)
        if parts:
            st = st or normalize_time_single(parts[0])
        if len(parts) > 1:
            et = et or normalize_time_single(parts[1])
    return st, et


def normalize_calendar_category(raw: str | None) -> str:
    s = str(raw or "").strip().lower()
    if not s:
        return "other"
    direct = {
        "qualification": "qualification",
        "1": "qualification",
        "education": "qualification",
        "degree": "qualification",
        "basic": "qualification",
        "formal": "qualification",
        "การเรียนรู้เพื่อคุณวุฒิ": "qualification",
        "เพื่อคุณวุฒิ": "qualification",
        "คุณวุฒิ": "qualification",
        "self_development": "self_development",
        "self_dev": "self_development",
        "self-development": "self_development",
        "self development": "self_development",
        "2": "self_development",
        "development": "self_development",
        "career": "self_development",
        "การเรียนรู้เพื่อการพัฒนาตนเอง": "self_development",
        "เพื่อการพัฒนาตนเอง": "self_development",
        "พัฒนาตนเอง": "self_development",
        "lifelong": "lifelong",
        "life-long": "lifelong",
        "life_long": "lifelong",
        "3": "lifelong",
        "informal": "lifelong",
        "library": "lifelong",
        "การเรียนรู้ตลอดชีวิต": "lifelong",
        "ตลอดชีวิต": "lifelong",
        "other": "other",
        "others": "other",
        "4": "other",
        "general": "other",
        "misc": "other",
        "อื่นๆ": "other",
        "อื่น ๆ": "other",
        "อื่น": "other",
        "ทั่วไป": "other",
    }
    if s in direct:
        return direct[s]
    if any(k in s for k in ("คุณวุฒิ", "สอบปลายภาค", "เทียบระดับ", "สอบเทียบ", "นักศึกษา", "ปฐมนิเทศ")):
        return "qualification"
    if any(k in s for k in ("พัฒนาตนเอง", "พัฒนาตน", "อาชีพ", "ทักษะ", "อบรมอาชีพ")):
        return "self_development"
    if any(k in s for k in ("ตลอดชีวิต", "อัธยาศัย", "ห้องสมุด", "ส่งเสริมการอ่าน", "รักการอ่าน")):
        return "lifelong"
    return "other"


def normalize_calendar_event_dict(item: dict) -> dict:
    """Normalize flexible Thai/English calendar event fields into strict API payload format."""
    def pick(*keys: str) -> str:
        for k in keys:
            val = item.get(k)
            if val is not None and str(val).strip():
                return str(val).strip()
        return ""

    title = pick("title", "name", "summary", "subject", "ชื่อกิจกรรม", "กิจกรรม", "เรื่อง")
    start_raw = pick("start_date", "date", "start", "startDate", "วันที่", "วันเริ่มต้น")
    end_raw = pick("end_date", "end", "endDate", "วันสิ้นสุด")
    start_date = normalize_thai_date(start_raw)
    end_date = normalize_thai_date(end_raw) if end_raw else start_date
    if start_date and (not end_date or end_date < start_date):
        end_date = start_date

    time_expr = pick("time", "เวลา")
    start_time, end_time = split_time_range(
        time_expr,
        pick("start_time", "startTime", "เวลาเริ่ม"),
        pick("end_time", "endTime", "เวลาสิ้นสุด"),
    )

    cat_raw = pick("category", "category_label", "type", "group", "หมวดหมู่", "หมวด")
    category = normalize_calendar_category(cat_raw or title)

    out: dict = {
        "title": title,
        "category": category,
        "start_date": start_date,
        "end_date": end_date,
        "start_time": start_time,
        "end_time": end_time,
        "location": pick("location", "place", "venue", "สถานที่"),
        "description": pick("description", "detail", "details", "note", "notes", "รายละเอียด"),
        "url": pick("url", "link", "ลิงก์"),
    }
    if item.get("id"):
        try:
            out["id"] = int(item["id"])
        except (ValueError, TypeError):
            pass
    if item.get("drive_file_id"):
        out["drive_file_id"] = str(item["drive_file_id"]).strip()
    if item.get("upsert"):
        out["upsert"] = True
    return out


def load_env_file(path: Path) -> dict:
    env = {}
    try:
        if not path.is_file():
            return env
        for line in path.read_text(encoding="utf-8").splitlines():
            line = line.strip()
            if not line or line.startswith("#") or "=" not in line:
                continue
            k, v = line.split("=", 1)
            env[k.strip()] = v.strip().strip('"').strip("'")
    except OSError:
        return env
    return env


def load_json_config(path: Path) -> dict:
    try:
        if not path.is_file():
            return {}
        data = json.loads(path.read_text(encoding="utf-8"))
        if isinstance(data, dict):
            return {str(k): str(v) for k, v in data.items() if v is not None}
    except Exception:
        return {}
    return {}


def resolve_credentials(args) -> tuple[str, str]:
    merged_env = {}
    merged_env.update(load_env_file(HOME_CONFIG_PATH))
    merged_env.update(load_env_file(SKILL_CONFIG_PATH))
    merged_env.update(load_json_config(SKILL_CONFIG_JSON))
    merged_env.update(load_json_config(SCRIPT_CONFIG_JSON))

    target = getattr(args, "target", "prod") or "prod"
    if target == "local":
        url = (
            getattr(args, "url", None)
            or os.environ.get("SENA_LOCAL_API_URL")
            or merged_env.get("SENA_LOCAL_API_URL")
            or "http://localhost:8888/api/ai_publish.php"
        )
        token = (
            getattr(args, "token", None)
            or os.environ.get("SENA_LOCAL_API_TOKEN")
            or merged_env.get("SENA_LOCAL_API_TOKEN")
            or os.environ.get("SENA_API_TOKEN")
            or merged_env.get("SENA_API_TOKEN")
            or ""
        )
    else:
        url = (
            getattr(args, "url", None)
            or os.environ.get("SENA_API_URL")
            or merged_env.get("SENA_API_URL")
            or "https://krumost.com/sena_hub/api/ai_publish.php"
        )
        token = (
            getattr(args, "token", None)
            or os.environ.get("SENA_API_TOKEN")
            or merged_env.get("SENA_API_TOKEN")
            or ""
        )
    return url.strip(), token.strip()


def format_bytes(n: int) -> str:
    if n >= 1024 * 1024:
        return f"{n / (1024 * 1024):.1f} MB"
    return f"{max(1, round(n / 1024))} KB"


def guess_mime(path: Path) -> str:
    ext = path.suffix.lower()
    if ext in MIME_FALLBACK:
        return MIME_FALLBACK[ext]
    mime, _ = mimetypes.guess_type(str(path))
    return mime or "application/octet-stream"


def sanitize_header_filename(name: str) -> str:
    name = re.sub(r'[\r\n\t"]+', " ", name).strip()
    return name or "upload.bin"


def send_http_request(req: urllib.request.Request, timeout: int = 120) -> dict:
    ctx = ssl.create_default_context()
    try:
        with urllib.request.urlopen(req, timeout=timeout, context=ctx) as resp:
            raw = resp.read().decode("utf-8", errors="replace")
            try:
                return json.loads(raw)
            except Exception:
                return {"ok": False, "http_status": resp.status, "error": f"Non-JSON response: {raw[:300]}"}
    except urllib.error.HTTPError as e:
        raw = e.read().decode("utf-8", errors="replace")
        try:
            data = json.loads(raw)
            if isinstance(data, dict):
                data.setdefault("http_status", e.code)
                return data
            return {"ok": False, "http_status": e.code, "error": raw[:300]}
        except Exception:
            return {"ok": False, "http_status": e.code, "error": raw[:300]}
    except urllib.error.URLError as e:
        return {"ok": False, "network_blocked": True, "error": f"ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้: {e.reason}"}
    except Exception as e:
        return {"ok": False, "error": str(e)}


def call_api(url: str, token: str, payload: dict) -> dict:
    if not token:
        return {
            "ok": False,
            "error": f"ไม่พบ SENA_API_TOKEN — กรุณาตั้งค่าด้วยคำสั่ง setup หรือวางไฟล์ config.env ที่ {SKILL_CONFIG_PATH}",
        }
    body = json.dumps(payload, ensure_ascii=False).encode("utf-8")
    req = urllib.request.Request(
        url,
        data=body,
        method="POST",
        headers={
            "Content-Type": "application/json; charset=UTF-8",
            "Accept": "application/json",
            "X-Sena-Api-Key": token,
            "User-Agent": "SenaWebPublisher/3.0",
        },
    )
    return send_http_request(req, timeout=90)


def build_multipart_body(fields: dict[str, str], files: list[tuple[str, Path]]) -> tuple[bytes, str]:
    boundary = f"----SenaWebPub{uuid.uuid4().hex}"
    chunks: list[bytes] = []

    for name, value in fields.items():
        chunks.append(f"--{boundary}\r\n".encode("ascii"))
        chunks.append(f'Content-Disposition: form-data; name="{name}"\r\n\r\n'.encode("utf-8"))
        chunks.append(str(value).encode("utf-8"))
        chunks.append(b"\r\n")

    for field_name, file_path in files:
        safe_name = sanitize_header_filename(file_path.name)
        mime = guess_mime(file_path)
        file_bytes = file_path.read_bytes()
        chunks.append(f"--{boundary}\r\n".encode("ascii"))
        chunks.append(
            f'Content-Disposition: form-data; name="{field_name}"; filename="{safe_name}"\r\n'.encode("utf-8")
        )
        chunks.append(f"Content-Type: {mime}\r\n\r\n".encode("ascii"))
        chunks.append(file_bytes)
        chunks.append(b"\r\n")

    chunks.append(f"--{boundary}--\r\n".encode("ascii"))
    return b"".join(chunks), f"multipart/form-data; boundary={boundary}"


def call_api_multipart(url: str, token: str, payload: dict, files: list[tuple[str, Path]]) -> dict:
    if not token:
        return {
            "ok": False,
            "error": f"ไม่พบ SENA_API_TOKEN — กรุณาตั้งค่าด้วยคำสั่ง setup หรือวางไฟล์ config.env ที่ {SKILL_CONFIG_PATH}",
        }
    fields = {
        "action": str(payload.get("action", "")),
        "payload": json.dumps(payload, ensure_ascii=False),
    }
    body, content_type = build_multipart_body(fields, files)
    req = urllib.request.Request(
        url,
        data=body,
        method="POST",
        headers={
            "Content-Type": content_type,
            "Content-Length": str(len(body)),
            "Accept": "application/json",
            "X-Sena-Api-Key": token,
            "User-Agent": "SenaWebPublisher/3.0",
        },
    )
    return send_http_request(req, timeout=180)


def run_gdrive(cmd_args: list[str], max_retries: int = 8) -> tuple[bool, str]:
    delays = [3, 6, 10, 15, 22, 30, 45, 60]
    for attempt in range(max_retries):
        try:
            proc = subprocess.run(["gdrive"] + cmd_args, capture_output=True, text=True, timeout=180)
        except FileNotFoundError:
            return False, "ไม่พบคำสั่ง gdrive CLI ในระบบ"
        out = ((proc.stdout or "") + "\n" + (proc.stderr or "")).strip()
        if proc.returncode == 0:
            return True, out
        transient = any(
            k in out
            for k in ["RATE_LIMIT_EXCEEDED", "rateLimitExceeded", "Quota exceeded", "429", "500", "502", "503", "504"]
        )
        if transient and attempt < max_retries - 1:
            time.sleep(delays[min(attempt, len(delays) - 1)])
            continue
        return False, out
    return False, "Max retries exceeded"


def extract_drive_id(text: str) -> str:
    m = re.search(r"\(ID:\s*([A-Za-z0-9_-]{10,})\)", text)
    if m:
        return m.group(1)
    m = re.search(r"\bID:\s*([A-Za-z0-9_-]{10,})", text)
    if m:
        return m.group(1)
    return ""


def extract_drive_id_from_url(raw: str) -> str:
    s = raw.strip()
    if not s.lower().startswith(("http://", "https://")):
        return ""
    for pat in (
        r"drive\.google\.com/file/d/([A-Za-z0-9_-]{10,})",
        r"drive\.google\.com/(?:open|uc|thumbnail)\?[^#]*\bid=([A-Za-z0-9_-]{10,})",
        r"lh3\.googleusercontent\.com/d/([A-Za-z0-9_-]{10,})",
    ):
        m = re.search(pat, s, re.IGNORECASE)
        if m:
            return m.group(1)
    return ""


def resolve_target_folder_id(action: str, payload: dict) -> str:
    if action == "publish_procurement":
        return FOLDER_MAP["procurement"]
    if action == "publish_monthly_report":
        return FOLDER_MAP["monthly_reports"]
    if action in ("publish_news", "publish_newsletter", "publish_article"):
        return FOLDER_MAP["news"]
    cat = str(payload.get("doc_category") or "").strip()
    if cat and cat in FOLDER_MAP:
        return FOLDER_MAP[cat]
    return FOLDER_MAP["ทั่วไป"]


def mirror_drive_url_to_sena_hub(raw_url: str, action: str, payload: dict) -> tuple[str, str]:
    src_id = extract_drive_id_from_url(raw_url)
    if not src_id:
        return "", ""

    folder_id = resolve_target_folder_id(action, payload)
    size_text = ""
    orig_name = ""

    ok_info, out_info = run_gdrive(["readonly", "info", src_id], max_retries=2)
    if ok_info:
        m_name = re.search(r"^Name:\s*(.+)$", out_info, re.MULTILINE)
        if m_name:
            orig_name = m_name.group(1).strip()
        m_size = re.search(r"^Size:\s*(.+)$", out_info, re.MULTILINE)
        if m_size:
            size_text = m_size.group(1).strip()

    desired_name = orig_name or str(payload.get("title") or "").strip() or f"document_{src_id[:8]}.pdf"
    desired_name = re.sub(r'[\\/:*?"<>|\r\n\t]+', " ", desired_name).strip()
    if not Path(desired_name).suffix:
        desired_name += ".pdf"

    ok_cp, out_cp = run_gdrive(["mutate", "cp", src_id, desired_name, "--parent", folder_id], max_retries=3)
    if ok_cp:
        new_id = extract_drive_id(out_cp)
        if new_id:
            print(f"☁️ สำเนาจาก Google Drive เข้าคลัง sena_hub แล้ว: {desired_name} (ID: {new_id})", file=sys.stderr)
            return new_id, size_text

    return src_id, size_text


def _norm_name(name: str) -> str:
    return unicodedata.normalize("NFC", name).strip().lower()


def _is_excluded_path(p: Path) -> bool:
    s = str(p)
    excluded = (
        "/.Trash/",
        "/Library/Caches/",
        "/Library/Application Support/",
        "/.gemini/antigravity/brain/",
        "/node_modules/",
        "/.git/",
        "/private/var/folders/",
    )
    return any(part in s for part in excluded)


def _rank_candidate(p: Path, home: Path) -> tuple[int, float]:
    s = str(p)
    hot0 = (str(home / "Downloads"), str(home / "Desktop"), str(Path.cwd()))
    hot1 = (
        str(home / "Documents"),
        str(home / "Pictures"),
        str(home / "Library" / "Mobile Documents"),
    )
    if any(s.startswith(prefix) for prefix in hot0):
        tier = 0
    elif any(s.startswith(prefix) for prefix in hot1):
        tier = 1
    elif s.startswith(str(home)):
        tier = 2
    else:
        tier = 3
    try:
        mtime = p.stat().st_mtime
    except OSError:
        mtime = 0.0
    return (tier, -mtime)


COPY_SUFFIX_RE = re.compile(r"(?:[ _-]\d{1,2}|\s*\(\d{1,2}\)|\s+copy(?:\s+\d+)?|\s*สำเนา(?:\s*\d+)?)$", re.IGNORECASE)


def strip_copy_suffix(basename: str) -> str:
    p = Path(basename)
    stem = COPY_SUFFIX_RE.sub("", p.stem).strip()
    if not stem or stem == p.stem:
        return ""
    return stem + p.suffix


def auto_find_local_file(raw_path: str, search_dir: str | None = None) -> Path | None:
    found = _auto_find_exact(raw_path, search_dir)
    if found is not None:
        return found
    alt = strip_copy_suffix(Path(raw_path.strip()).name)
    if alt:
        return _auto_find_exact(alt, search_dir)
    return None


def _auto_find_exact(raw_path: str, search_dir: str | None = None) -> Path | None:
    basename = Path(raw_path.strip()).name
    if not basename:
        return None

    target_norm = _norm_name(basename)
    target_stem = _norm_name(Path(basename).stem)
    home = Path.home()

    candidates: dict[str, Path] = {}
    stem_candidates: dict[str, Path] = {}

    def consider(p: Path):
        if not p.is_file() or _is_excluded_path(p):
            return
        pname = _norm_name(p.name)
        if pname == target_norm:
            candidates[str(p)] = p
        elif target_stem and len(target_stem) >= 4 and _norm_name(p.stem) == target_stem:
            stem_candidates[str(p)] = p

    roots: list[Path] = []
    if search_dir:
        roots.append(Path(search_dir).expanduser())
    roots.extend([
        Path.cwd(),
        home / "Downloads",
        home / "Desktop",
        home / "Documents",
        home / "Pictures",
        home / "Library" / "Mobile Documents" / "com~apple~CloudDocs",
    ])
    seen_roots: set[str] = set()
    for root in roots:
        try:
            r = root.resolve()
        except OSError:
            continue
        if str(r) in seen_roots or not r.is_dir():
            continue
        seen_roots.add(str(r))
        base_depth = len(r.parts)
        for dirpath, dirnames, filenames in os.walk(r):
            cur = Path(dirpath)
            if len(cur.parts) - base_depth >= 3:
                dirnames[:] = []
            else:
                dirnames[:] = [d for d in dirnames if not d.startswith(".") and d not in ("node_modules", "vendor", "__pycache__")]
            for fn in filenames:
                fn_norm = _norm_name(fn)
                if fn_norm == target_norm or (target_stem and len(target_stem) >= 4 and _norm_name(Path(fn).stem) == target_stem):
                    consider(cur / fn)

    if not candidates and sys.platform == "darwin":
        escaped = basename.replace("\\", "\\\\").replace('"', '\\"')
        queries = [
            ["mdfind", f'kMDItemFSName == "{escaped}"c'],
            ["mdfind", "-name", unicodedata.normalize("NFC", basename)],
        ]
        for q in queries:
            try:
                proc = subprocess.run(q, capture_output=True, text=True, timeout=6)
                if proc.returncode == 0 and proc.stdout:
                    for line in proc.stdout.splitlines():
                        line = line.strip()
                        if line:
                            consider(Path(line))
                if candidates:
                    break
            except Exception:
                continue

    if candidates:
        return sorted(candidates.values(), key=lambda p: _rank_candidate(p, home))[0]
    if stem_candidates:
        return sorted(stem_candidates.values(), key=lambda p: _rank_candidate(p, home))[0]
    return None


def pick_files_macos(prompt: str = "เลือกไฟล์ที่ต้องการอัปโหลด", multiple: bool = False) -> list[Path]:
    if sys.platform != "darwin":
        return []
    multi_clause = " with multiple selections allowed" if multiple else ""
    safe_prompt = prompt.replace('"', '\\"')
    script = (
        f'set picked to choose file with prompt "{safe_prompt}"{multi_clause}\n'
        'if class of picked is list then\n'
        '  set out to ""\n'
        '  repeat with f in picked\n'
        '    set out to out & (POSIX path of f) & linefeed\n'
        '  end repeat\n'
        '  return out\n'
        'else\n'
        '  return POSIX path of picked\n'
        'end if'
    )
    try:
        proc = subprocess.run(["osascript", "-e", script], capture_output=True, text=True, timeout=180)
        if proc.returncode != 0:
            return []
        return [Path(line.strip()) for line in proc.stdout.splitlines() if line.strip() and Path(line.strip()).is_file()]
    except Exception:
        return []


def resolve_existing_file(raw_path: str, search_dir: str | None = None) -> Path:
    direct = Path(raw_path).expanduser()
    if direct.is_file():
        return direct.resolve()

    found = auto_find_local_file(raw_path, search_dir=search_dir)
    if found is not None:
        print(f"🔍 พบไฟล์อัตโนมัติ: {Path(raw_path).name} -> {found}", file=sys.stderr)
        return found.resolve()

    print(
        json.dumps(
            {
                "ok": False,
                "error": f"ไม่พบไฟล์ '{raw_path}' ในเครื่อง (ค้นหาใน Downloads/Desktop/Documents/Pictures/Spotlight แล้ว) — ลองระบุ --dir <โฟลเดอร์> หรือใช้ --pick",
            },
            ensure_ascii=False,
        )
    )
    sys.exit(1)


def load_json_payload(args):
    if getattr(args, "data_file", None):
        return json.loads(Path(args.data_file).expanduser().read_text(encoding="utf-8"))
    if getattr(args, "data", None):
        return json.loads(args.data)
    if not sys.stdin.isatty():
        raw = sys.stdin.read().strip()
        if raw:
            return json.loads(raw)
    return {}


def upload_helper_file_for_url(url: str, token: str, raw_file: str, title: str, search_dir: str | None = None) -> tuple[str, str]:
    """Resolve a local file or Google Drive/HTTPS URL into (drive_file_id, url_string) for calendar attachments."""
    if not raw_file:
        return "", ""
    s = raw_file.strip()
    drive_src_id = extract_drive_id_from_url(s)
    if drive_src_id:
        mirrored_id, _ = mirror_drive_url_to_sena_hub(s, "publish_document", {"title": title, "doc_category": "ทั่วไป"})
        fid = mirrored_id or drive_src_id
        return fid, f"https://drive.google.com/file/d/{fid}/view?usp=sharing"
    if s.lower().startswith(("http://", "https://")):
        return "", s
    fpath = resolve_existing_file(s, search_dir=search_dir)
    up = call_api_multipart(
        url,
        token,
        {"action": "upload_file", "module": "downloads", "doc_category": "ทั่วไป", "title": title or fpath.stem},
        [("file", fpath)],
    )
    if not up.get("ok"):
        print(json.dumps(up, ensure_ascii=False, indent=2))
        sys.exit(1)
    return str(up.get("drive_file_id") or ""), str(up.get("view_url") or "")


def execute_calendar_single(url: str, token: str, event_payload: dict, attach_file: str | None = None, search_dir: str | None = None) -> dict:
    norm = normalize_calendar_event_dict(event_payload)
    if not norm.get("title") or not norm.get("start_date"):
        return {
            "ok": False,
            "error": "กรุณาระบุชื่อกิจกรรม (--title) และวันที่ (--date เช่น 2026-12-25 หรือ 25/12/2569 หรือ 25 ธ.ค. 69)",
        }
    if attach_file:
        fid, attached_url = upload_helper_file_for_url(url, token, attach_file, norm["title"], search_dir=search_dir)
        if fid:
            norm["drive_file_id"] = fid
        elif attached_url:
            norm["url"] = attached_url

    norm["action"] = "update_calendar" if norm.get("id") else "publish_calendar"
    res = call_api(url, token, norm)
    # Graceful fallback if live server is still on API v2.0 (no update_calendar action yet)
    if not res.get("ok") and norm["action"] == "update_calendar" and "ไม่รองรับ action" in str(res.get("error", "")):
        norm["action"] = "publish_calendar"
        res = call_api(url, token, norm)
    return res


def execute_calendar_batch(
    url: str,
    token: str,
    raw_input,
    mode: str = "merge",
    attach_file: str | None = None,
    search_dir: str | None = None,
) -> dict:
    if isinstance(raw_input, list):
        items = raw_input
    elif isinstance(raw_input, dict):
        items = raw_input.get("events") or raw_input.get("items") or raw_input.get("data") or []
    else:
        items = []

    if not isinstance(items, list) or not items:
        return {"ok": False, "error": "ไม่พบรายการกิจกรรม (events) สำหรับอัปโหลด"}

    attached_url = ""
    if attach_file:
        _, attached_url = upload_helper_file_for_url(url, token, attach_file, "กำหนดการปฏิทินกิจกรรม", search_dir=search_dir)

    normalized: list[dict] = []
    skipped_errors: list[str] = []
    for idx, raw in enumerate(items, 1):
        if not isinstance(raw, dict):
            skipped_errors.append(f"รายการที่ {idx}: ไม่ใช่ JSON object")
            continue
        ev = normalize_calendar_event_dict(raw)
        if not ev.get("title") or not ev.get("start_date"):
            skipped_errors.append(f"รายการที่ {idx}: ขาดชื่อกิจกรรมหรือวันที่ถูกต้อง")
            continue
        if attached_url and not ev.get("url"):
            ev["url"] = attached_url
        normalized.append(ev)

    if not normalized:
        return {"ok": False, "error": "ไม่มีกิจกรรมที่ถูกต้องสำหรับบันทึก", "errors": skipped_errors}

    # Try v2.1 atomic batch endpoint first
    res = call_api(
        url,
        token,
        {
            "action": "publish_calendar_batch",
            "mode": mode,
            "events": normalized,
        },
    )
    if res.get("ok") or "ไม่รองรับ action" not in str(res.get("error", "")):
        if skipped_errors and isinstance(res, dict):
            res.setdefault("client_skipped", skipped_errors)
        return res

    # Seamless fallback for v2.0 servers (before git pull): deduplicate against recent events + insert one by one
    existing_keys: set[tuple[str, str, str]] = set()
    if mode == "merge":
        ls = call_api(url, token, {"action": "list_recent", "module": "calendar", "limit": 30})
        for row in ls.get("items") or []:
            existing_keys.add((
                str(row.get("title", "")).strip(),
                str(row.get("start_date", "")).strip(),
                str(row.get("end_date", "")).strip(),
            ))

    imported = 0
    skipped = len(skipped_errors)
    created_ids: list[int] = []
    errors = list(skipped_errors)
    web_url = ""

    for ev in normalized:
        key = (ev["title"], ev["start_date"], ev["end_date"])
        if mode == "merge" and key in existing_keys:
            skipped += 1
            continue
        single_payload = dict(ev)
        single_payload["action"] = "publish_calendar"
        r = call_api(url, token, single_payload)
        if r.get("ok"):
            imported += 1
            existing_keys.add(key)
            if r.get("id"):
                created_ids.append(int(r["id"]))
            web_url = web_url or str(r.get("web_url") or "")
        else:
            errors.append(f"{ev['title']}: {r.get('error', 'failed')}")

    return {
        "ok": imported > 0 or (skipped > 0 and not errors),
        "module": "calendar",
        "mode": mode,
        "fallback_v2": True,
        "imported": imported,
        "updated": 0,
        "skipped": skipped,
        "total": imported,
        "ids": created_ids,
        "errors": errors,
        "drive_url": attached_url,
        "web_url": web_url or url.rsplit("/api/", 1)[0] + "/calendar.php",
        "message": f"นำเข้าปฏิทินสำเร็จ {imported} รายการ" + (f" (ข้ามซ้ำ {skipped} รายการ)" if skipped else ""),
    }


def execute_upload_publish(
    url: str,
    token: str,
    action: str,
    payload: dict,
    file_arg: str | None = None,
    cover_arg: str | None = None,
    gallery_args: list[str] | None = None,
    search_dir: str | None = None,
    pick: bool = False,
) -> dict:
    if action == "publish_calendar":
        return execute_calendar_single(url, token, payload, attach_file=file_arg, search_dir=search_dir)
    if action == "publish_calendar_batch":
        return execute_calendar_batch(
            url,
            token,
            payload,
            mode=str(payload.get("mode") or "merge"),
            attach_file=file_arg,
            search_dir=search_dir,
        )

    payload = dict(payload)
    payload["action"] = action
    if action == "publish_procurement" and payload.get("published_date"):
        norm_pd = normalize_thai_date(str(payload["published_date"]))
        if norm_pd:
            payload["published_date"] = norm_pd

    files: list[tuple[str, Path]] = []
    if pick and not (file_arg or cover_arg or gallery_args):
        is_news_type = action in ("publish_news", "publish_newsletter", "publish_article")
        picked = pick_files_macos(
            "เลือกรูปภาพทั้งหมด (รูปแรกจะเป็นรูปปก)" if is_news_type else "เลือกไฟล์เอกสารที่ต้องการอัปโหลด",
            multiple=is_news_type,
        )
        if not picked:
            return {"ok": False, "error": "ยกเลิกการเลือกไฟล์"}
        if is_news_type:
            files.append(("image", picked[0]))
            for extra in picked[1:]:
                files.append(("gallery[]", extra))
        else:
            files.append(("file", picked[0]))
    else:
        if file_arg:
            drive_src_id = extract_drive_id_from_url(file_arg)
            if drive_src_id:
                mirrored_id, mirrored_size = mirror_drive_url_to_sena_hub(file_arg, action, payload)
                if mirrored_id:
                    payload["drive_file_id"] = mirrored_id
                    if mirrored_size and not payload.get("file_size"):
                        payload["file_size"] = mirrored_size
            elif file_arg.strip().lower().startswith(("http://", "https://")):
                if action == "publish_procurement":
                    payload.setdefault("external_url", file_arg.strip())
                elif action == "publish_monthly_report":
                    payload.setdefault("media_url", file_arg.strip())
                else:
                    payload.setdefault("file_url", file_arg.strip())
            else:
                files.append(("file", resolve_existing_file(file_arg, search_dir=search_dir)))
        if cover_arg:
            cover_field = "image" if action in ("publish_news", "publish_newsletter", "publish_article") else "cover"
            files.append((cover_field, resolve_existing_file(cover_arg, search_dir=search_dir)))
        if gallery_args:
            used = {str(f[1]) for f in files}
            for g in gallery_args:
                gp = resolve_existing_file(g, search_dir=search_dir)
                if str(gp) in used:
                    continue
                used.add(str(gp))
                files.append(("gallery[]", gp))

    if files:
        return call_api_multipart(url, token, payload, files)
    return call_api(url, token, payload)


def cmd_upload_drive(args):
    src = resolve_existing_file(args.file)
    folder_id = args.folder_id
    if not folder_id and args.category:
        folder_id = FOLDER_MAP.get(args.category, "")
    if not folder_id:
        folder_id = FOLDER_MAP["ทั่วไป"]

    desired_name = (args.name or src.name).strip()
    desired_name = re.sub(r'[\\/:*?"<>|\r\n\t]+', " ", desired_name).strip()
    if not Path(desired_name).suffix and src.suffix:
        desired_name += src.suffix

    tmp_dir = Path(tempfile.mkdtemp(prefix="sena_pub_"))
    try:
        staged = tmp_dir / desired_name
        shutil.copy2(src, staged)
        cmd = ["mutate", "upload", str(staged), "--parent", folder_id]
        if args.mime_type:
            cmd += ["--mime-type", args.mime_type]
        ok, out = run_gdrive(cmd)
        if not ok:
            print(json.dumps({"ok": False, "error": out[:400]}, ensure_ascii=False))
            sys.exit(1)
        fid = extract_drive_id(out)
        if not fid:
            print(json.dumps({"ok": False, "error": f"ไม่สามารถดึง File ID จากผลลัพธ์ได้: {out[:200]}"}, ensure_ascii=False))
            sys.exit(1)
        size_bytes = src.stat().st_size
        print(
            json.dumps(
                {
                    "ok": True,
                    "drive_file_id": fid,
                    "filename": desired_name,
                    "folder_id": folder_id,
                    "size_bytes": size_bytes,
                    "size_text": format_bytes(size_bytes),
                    "view_url": f"https://drive.google.com/file/d/{fid}/view?usp=sharing",
                    "preview_url": f"https://drive.google.com/file/d/{fid}/preview",
                    "image_url": f"https://lh3.googleusercontent.com/d/{fid}=w1600",
                },
                ensure_ascii=False,
                indent=2,
            )
        )
    finally:
        shutil.rmtree(tmp_dir, ignore_errors=True)


def cmd_setup(args):
    target_path = SKILL_CONFIG_PATH if getattr(args, "local_skill", False) else HOME_CONFIG_PATH
    target_path.parent.mkdir(parents=True, exist_ok=True)
    existing = load_env_file(target_path)
    if args.target == "local":
        existing["SENA_LOCAL_API_URL"] = args.url.strip()
        existing["SENA_LOCAL_API_TOKEN"] = args.token.strip()
    else:
        existing["SENA_API_URL"] = args.url.strip()
        existing["SENA_API_TOKEN"] = args.token.strip()
    lines = [f'{k}="{v}"' for k, v in existing.items() if v]
    target_path.write_text("\n".join(lines) + "\n", encoding="utf-8")
    os.chmod(target_path, 0o600)
    print(json.dumps({"ok": True, "config_path": str(target_path), "saved_keys": list(existing.keys())}, ensure_ascii=False))


def main():
    p = argparse.ArgumentParser(description="SENA Digital Hub AI Auto-Publisher CLI (v3.0)")
    p.add_argument("--target", choices=["prod", "local"], default="prod", help="Target site: prod (krumost.com) or local (MAMP)")
    p.add_argument("--url", help="Override API endpoint URL")
    p.add_argument("--token", help="Override API token")
    sub = p.add_subparsers(dest="command", required=True)

    # ─── SIMPLE 1-COMMAND SHORTCUTS (NEW IN v3.0) ───
    p_cal = sub.add_parser("cal", aliases=["calendar"], help="Quick calendar add, batch import, list, or delete")
    cal_sub = p_cal.add_subparsers(dest="cal_action", required=True)

    p_cal_add = cal_sub.add_parser("add", help="Add or update a single calendar event (supports Thai dates & categories)")
    p_cal_add.add_argument("--title", required=True, help="Event title")
    p_cal_add.add_argument("--date", "--start-date", dest="start_date", required=True, help="Start date (YYYY-MM-DD, DD/MM/2569, or '25 ธ.ค. 69')")
    p_cal_add.add_argument("--end", "--end-date", dest="end_date", default="", help="Optional end date for multi-day events")
    p_cal_add.add_argument("--time", default="", help="Time range e.g. '09:00-16:00' or '08.30 น.'")
    p_cal_add.add_argument("--start-time", default="", help="Explicit start time HH:MM")
    p_cal_add.add_argument("--end-time", default="", help="Explicit end time HH:MM")
    p_cal_add.add_argument("--cat", "--category", dest="category", default="", help="Category (เพื่อคุณวุฒิ / พัฒนาตนเอง / ตลอดชีวิต / อื่นๆ or English key)")
    p_cal_add.add_argument("--location", default="", help="Event venue / location")
    p_cal_add.add_argument("--desc", "--description", dest="description", default="", help="Event description")
    p_cal_add.add_argument("--link", dest="event_url", default="", help="Optional external link")
    p_cal_add.add_argument("--file", dest="attach_file", default="", help="Optional schedule PDF/image/Drive URL to attach")
    p_cal_add.add_argument("--id", type=int, default=0, help="Existing event ID to update")
    p_cal_add.add_argument("--upsert", action="store_true", help="Update existing event if title + dates match")
    p_cal_add.add_argument("--dir", dest="search_dir", help="Optional preferred folder to search for attached file")

    p_cal_batch = cal_sub.add_parser("batch", help="Bulk import multiple calendar events at once (JSON array or file)")
    p_cal_batch.add_argument("--data", help="JSON array of events or {\"events\":[...]}")
    p_cal_batch.add_argument("--data-file", help="Path to JSON file containing events")
    p_cal_batch.add_argument("--mode", choices=["merge", "replace"], default="merge", help="merge (default, skip/update duplicates) or replace")
    p_cal_batch.add_argument("--file", dest="attach_file", default="", help="Optional schedule PDF/image/Drive URL attached to events")
    p_cal_batch.add_argument("--dir", dest="search_dir", help="Optional preferred folder to search for attached file")

    p_cal_ls = cal_sub.add_parser("list", help="List recent calendar events")
    p_cal_ls.add_argument("--limit", type=int, default=15)

    p_cal_del = cal_sub.add_parser("delete", help="Delete a calendar event by ID")
    p_cal_del.add_argument("id", type=int)

    p_doc = sub.add_parser("doc", help="Quick 1-step document upload & publish")
    p_doc.add_argument("--file", "--link", dest="file", required=True, help="Local file path/filename, Google Drive URL, or public URL")
    p_doc.add_argument("--title", required=True, help="Document title")
    p_doc.add_argument("--cat", "--category", dest="doc_category", default="ทั่วไป", help="Document category")
    p_doc.add_argument("--desc", default="", help="Short description")
    p_doc.add_argument("--file-type", default="", help="Optional explicit type: PDF, DOC, XLS, PPT, WEB")
    p_doc.add_argument("--dir", dest="search_dir", help="Optional preferred folder to search first")

    p_news = sub.add_parser("news", help="Quick 1-step PR news / newsletter / article publish")
    p_news.add_argument("--title", required=True, help="News headline")
    p_news.add_argument("--content", default="", help="News body paragraphs")
    p_news.add_argument("--excerpt", default="", help="Short 1-2 line summary")
    p_news.add_argument("--cat", dest="category_name", default="ข่าวกิจกรรม", help="Category name")
    p_news.add_argument("--type", dest="pub_type", choices=["news", "newsletter", "article"], default="news")
    p_news.add_argument("--cover", help="Cover image path or bare filename")
    p_news.add_argument("--gallery", nargs="+", help="Extra activity photo paths or filenames")
    p_news.add_argument("--pin", action="store_true", help="Pin news item")
    p_news.add_argument("--dir", dest="search_dir", help="Optional preferred folder to search first")

    p_proc = sub.add_parser("proc", help="Quick 1-step procurement notice upload & publish")
    p_proc.add_argument("--title", required=True, help="Procurement notice title")
    p_proc.add_argument("--file", "--link", dest="file", help="Local PDF/file path, Google Drive URL, or e-GP URL")
    p_proc.add_argument("--type", dest="notice_type", default="invitation", help="invitation, winner, plan, median, summary, or Thai label")
    p_proc.add_argument("--ref", dest="reference_no", default="", help="Reference number e.g. 15/2569")
    p_proc.add_argument("--year", dest="fiscal_year", default="", help="Thai fiscal year e.g. 2569")
    p_proc.add_argument("--budget", dest="budget_amount", default="", help="Budget amount (numeric)")
    p_proc.add_argument("--date", dest="published_date", default="", help="Published date (YYYY-MM-DD or Thai date)")
    p_proc.add_argument("--dir", dest="search_dir", help="Optional preferred folder to search first")

    p_rep = sub.add_parser("report", help="Quick 1-step monthly report upload & publish")
    p_rep.add_argument("--title", required=True, help="Monthly report title")
    p_rep.add_argument("--month", dest="report_month", default="", help="Report month label e.g. ธันวาคม 2569")
    p_rep.add_argument("--type", dest="media_type", choices=["pdf", "video", "ebook", "link"], default="pdf")
    p_rep.add_argument("--file", "--link", dest="file", help="PDF file path, Google Drive URL, or external media URL")
    p_rep.add_argument("--cover", help="Optional cover image path or filename")
    p_rep.add_argument("--summary", default="", help="Short summary")
    p_rep.add_argument("--dir", dest="search_dir", help="Optional preferred folder to search first")

    p_link = sub.add_parser("link", aliases=["links"], help="Quick links / information portal add, update, list, or delete")
    link_sub = p_link.add_subparsers(dest="link_action", required=True)

    p_link_add = link_sub.add_parser("add", help="Add or update a quick link (auto-fetches website favicon or uploads custom icon)")
    p_link_add.add_argument("--title", required=True, help="Quick link display title")
    p_link_add.add_argument("--href", "--link", dest="link_url", required=True, help="Target URL (e.g. https://sso.dole.go.th/sso/login)")
    p_link_add.add_argument("--icon-file", dest="icon_file", default="", help="Optional custom icon file (PNG/JPG/WEBP/ICO/SVG) to upload")
    p_link_add.add_argument("--icon-url", dest="image_url", default="", help="Optional explicit icon image URL")
    p_link_add.add_argument("--icon", default="link", help="Fallback Lucide icon name (e.g. globe, book-open, database, link)")
    p_link_add.add_argument("--color", default="#3b82f6", help="Hex accent color (e.g. #3b82f6)")
    p_link_add.add_argument("--order", dest="sort_order", type=int, default=0, help="Sort order")
    p_link_add.add_argument("--no-favicon", action="store_true", help="Disable automatic favicon fetch and use Lucide icon only")
    p_link_add.add_argument("--id", type=int, default=0, help="Existing quick link ID to update")
    p_link_add.add_argument("--upsert", action="store_true", help="Update existing link if URL matches")
    p_link_add.add_argument("--dir", dest="search_dir", help="Optional preferred folder to search for --icon-file")

    p_link_ls = link_sub.add_parser("list", help="List quick links")
    p_link_ls.add_argument("--limit", type=int, default=20)

    p_link_del = link_sub.add_parser("delete", help="Delete a quick link by ID")
    p_link_del.add_argument("id", type=int)

    # ─── STANDARD / FULL COMMANDS (100% BACKWARD COMPATIBLE) ───
    sub.add_parser("ping", help="Verify API connectivity, multipart support, Drive status, and categories")

    p_find = sub.add_parser("find", help="Test auto-locating one or more filenames on this Mac")
    p_find.add_argument("files", nargs="+", help="Filenames or placeholder paths to resolve")
    p_find.add_argument("--dir", dest="search_dir", help="Optional preferred folder to search first")

    p_uf = sub.add_parser("upload-file", help="Upload 1 local file directly via SENA API into Google Drive")
    p_uf.add_argument("file", help="Path or filename to upload")
    p_uf.add_argument("--dir", dest="search_dir", help="Optional preferred folder to search first")
    p_uf.add_argument("--module", default="downloads", choices=["downloads", "procurement", "news", "newsletters", "articles", "monthly_reports", "editor"])
    p_uf.add_argument("--doc-category", default="", help="Document category name (for downloads)")
    p_uf.add_argument("--title", default="", help="Optional clean filename prefix")
    p_uf.add_argument("--is-image", action="store_true", help="Treat file as an image")

    publish_actions = [
        "publish_document",
        "publish_procurement",
        "publish_news",
        "publish_newsletter",
        "publish_article",
        "publish_monthly_report",
        "publish_calendar",
        "publish_calendar_batch",
        "publish_link",
        "update_link",
    ]

    p_upub = sub.add_parser(
        "upload-publish",
        help="1-step direct file upload to Google Drive + publish to SENA website",
    )
    p_upub.add_argument("action", choices=publish_actions)
    p_upub.add_argument("--file", help="Primary file path, bare filename, or Drive/HTTPS URL")
    p_upub.add_argument("--cover", help="Cover image path or bare filename")
    p_upub.add_argument("--gallery", nargs="+", help="One or more activity photo paths or bare filenames")
    p_upub.add_argument("--dir", dest="search_dir", help="Optional preferred folder to search first")
    p_upub.add_argument("--pick", action="store_true", help="Open macOS Finder picker to select file(s)")
    p_upub.add_argument("--data", help="JSON string metadata payload")
    p_upub.add_argument("--data-file", help="Path to JSON metadata payload file")

    p_pub = sub.add_parser("publish", help="Publish JSON metadata (with Drive IDs, links, or calendar events)")
    p_pub.add_argument("action", choices=publish_actions)
    p_pub.add_argument("--data", help="JSON string payload")
    p_pub.add_argument("--data-file", help="Path to JSON payload file")

    p_up = sub.add_parser("upload-drive", help="Optional: upload very large file via gdrive CLI")
    p_up.add_argument("file", help="Path to local file")
    p_up.add_argument("--folder-id", help="Exact Google Drive folder ID")
    p_up.add_argument("--category", help="Category or module key")
    p_up.add_argument("--name", help="Desired filename on Google Drive")
    p_up.add_argument("--mime-type", help="Optional explicit MIME type")

    p_ls = sub.add_parser("list", help="List recent items for a module")
    p_ls.add_argument("module", choices=["downloads", "procurement", "news", "newsletters", "articles", "monthly_reports", "calendar", "links"])
    p_ls.add_argument("--limit", type=int, default=10)

    p_del = sub.add_parser("delete", help="Delete an item by module and ID (also trashes unused Drive files)")
    p_del.add_argument("module", choices=["downloads", "procurement", "news", "newsletters", "articles", "monthly_reports", "calendar", "links"])
    p_del.add_argument("id", type=int)

    p_set = sub.add_parser("setup", help="Save endpoint URL and API token to config.env")
    p_set.add_argument("--url", required=True)
    p_set.add_argument("--token", required=True)
    p_set.add_argument("--local-skill", action="store_true", help="Save into this skill folder's config.env")

    args = p.parse_args()

    if args.command == "setup":
        cmd_setup(args)
        return
    if args.command == "find":
        results = {}
        all_ok = True
        for raw in args.files:
            p_found = auto_find_local_file(raw, search_dir=args.search_dir)
            if p_found is None and Path(raw).expanduser().is_file():
                p_found = Path(raw).expanduser().resolve()
            results[raw] = str(p_found) if p_found else None
            if p_found is None:
                all_ok = False
        print(json.dumps({"ok": all_ok, "matches": results}, ensure_ascii=False, indent=2))
        if not all_ok:
            sys.exit(1)
        return
    if args.command == "upload-drive":
        cmd_upload_drive(args)
        return

    url, token = resolve_credentials(args)

    if args.command == "ping":
        res = call_api(url, token, {"action": "ping"})
    elif args.command == "list":
        res = call_api(url, token, {"action": "list_recent", "module": args.module, "limit": args.limit})
    elif args.command == "delete":
        res = call_api(url, token, {"action": "delete_item", "module": args.module, "id": args.id})
    elif args.command in ("cal", "calendar"):
        if args.cal_action == "list":
            res = call_api(url, token, {"action": "list_recent", "module": "calendar", "limit": args.limit})
        elif args.cal_action == "delete":
            res = call_api(url, token, {"action": "delete_item", "module": "calendar", "id": args.id})
        elif args.cal_action == "add":
            st, et = split_time_range(args.time, args.start_time, args.end_time)
            res = execute_calendar_single(
                url,
                token,
                {
                    "id": args.id,
                    "title": args.title,
                    "category": args.category or args.title,
                    "start_date": args.start_date,
                    "end_date": args.end_date or args.start_date,
                    "start_time": st,
                    "end_time": et,
                    "location": args.location,
                    "description": args.description,
                    "url": args.event_url,
                    "upsert": bool(args.upsert),
                },
                attach_file=args.attach_file or None,
                search_dir=args.search_dir,
            )
        elif args.cal_action == "batch":
            raw_payload = load_json_payload(args)
            res = execute_calendar_batch(
                url,
                token,
                raw_payload,
                mode=args.mode,
                attach_file=args.attach_file or None,
                search_dir=args.search_dir,
            )
        else:
            res = {"ok": False, "error": "Unknown calendar subcommand"}
    elif args.command in ("link", "links"):
        if args.link_action == "list":
            res = call_api(url, token, {"action": "list_recent", "module": "links", "limit": args.limit})
        elif args.link_action == "delete":
            res = call_api(url, token, {"action": "delete_item", "module": "links", "id": args.id})
        elif args.link_action == "add":
            payload = {
                "action": "update_link" if args.id > 0 else "publish_link",
                "title": args.title,
                "url": args.link_url,
                "icon": args.icon,
                "color": args.color,
                "sort_order": args.sort_order,
                "auto_favicon": not bool(args.no_favicon),
                "icon_type": "lucide" if args.no_favicon else "image",
                "upsert": bool(args.upsert),
            }
            if args.id > 0:
                payload["id"] = args.id
            if args.image_url:
                payload["image_url"] = args.image_url
            if args.icon_file:
                icon_path = resolve_existing_file(args.icon_file, search_dir=args.search_dir)
                res = call_api_multipart(url, token, payload, [("icon_file", icon_path)])
            else:
                res = call_api(url, token, payload)
        else:
            res = {"ok": False, "error": "Unknown link subcommand"}
    elif args.command == "doc":
        payload = {"title": args.title, "doc_category": args.doc_category, "description": args.desc}
        if args.file_type:
            payload["file_type"] = args.file_type
        res = execute_upload_publish(url, token, "publish_document", payload, file_arg=args.file, search_dir=args.search_dir)
    elif args.command == "news":
        action_map = {"news": "publish_news", "newsletter": "publish_newsletter", "article": "publish_article"}
        payload = {
            "title": args.title,
            "content": args.content,
            "excerpt": args.excerpt,
            "category_name": args.category_name,
            "is_pinned": bool(args.pin),
        }
        res = execute_upload_publish(
            url,
            token,
            action_map[args.pub_type],
            payload,
            cover_arg=args.cover,
            gallery_args=args.gallery,
            search_dir=args.search_dir,
        )
    elif args.command == "proc":
        payload = {
            "title": args.title,
            "notice_type": args.notice_type,
            "reference_no": args.reference_no,
            "fiscal_year": args.fiscal_year,
            "budget_amount": args.budget_amount,
            "published_date": args.published_date,
        }
        res = execute_upload_publish(url, token, "publish_procurement", payload, file_arg=args.file, search_dir=args.search_dir)
    elif args.command == "report":
        payload = {
            "title": args.title,
            "report_month": args.report_month,
            "media_type": args.media_type,
            "summary": args.summary,
        }
        res = execute_upload_publish(
            url,
            token,
            "publish_monthly_report",
            payload,
            file_arg=args.file,
            cover_arg=args.cover,
            search_dir=args.search_dir,
        )
    elif args.command == "upload-file":
        fpath = resolve_existing_file(args.file, search_dir=args.search_dir)
        payload = {
            "action": "upload_file",
            "module": args.module,
            "doc_category": args.doc_category,
            "title": args.title,
            "is_image": bool(args.is_image),
        }
        res = call_api_multipart(url, token, payload, [("file", fpath)])
    elif args.command == "upload-publish":
        payload = load_json_payload(args)
        res = execute_upload_publish(
            url,
            token,
            args.action,
            payload if isinstance(payload, dict) else {"events": payload},
            file_arg=args.file,
            cover_arg=args.cover,
            gallery_args=args.gallery,
            search_dir=args.search_dir,
            pick=bool(args.pick),
        )
    elif args.command == "publish":
        payload = load_json_payload(args)
        if args.action == "publish_calendar":
            res = execute_calendar_single(url, token, payload if isinstance(payload, dict) else {})
        elif args.action == "publish_calendar_batch":
            res = execute_calendar_batch(url, token, payload)
        else:
            payload = dict(payload) if isinstance(payload, dict) else {}
            payload["action"] = args.action
            res = call_api(url, token, payload)
    else:
        res = {"ok": False, "error": "Unknown command"}

    print(json.dumps(res, ensure_ascii=False, indent=2))
    if not res.get("ok"):
        sys.exit(1)


if __name__ == "__main__":
    main()
