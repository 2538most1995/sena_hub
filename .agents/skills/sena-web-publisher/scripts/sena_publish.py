#!/usr/bin/env python3
"""
SENA Digital Hub — AI Auto-Publisher CLI Helper (v2.0)

Standalone, zero-dependency Python 3 script compatible with Gemini Desktop App Skills,
Antigravity, and macOS/Linux Terminal.

Preferred 1-step workflow (no `gdrive` CLI required):
  python3 sena_publish.py upload-publish publish_document --file /path/doc.pdf --data '{"title":"...","doc_category":"คำสั่ง"}'
  python3 sena_publish.py upload-publish publish_news --cover /path/1.jpg --gallery /path/2.jpg /path/3.jpg --data '{"title":"..."}'

Credentials are loaded in priority order:
  1. CLI flags (--url, --token)
  2. Environment variables (SENA_API_URL, SENA_API_TOKEN)
  3. Bundled skill config.env (next to SKILL.md)
  4. User global config (~/.config/sena-hub/config.env)
"""
from __future__ import annotations

import argparse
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
}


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
            k = k.strip()
            v = v.strip().strip('"').strip("'")
            env[k] = v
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
            "User-Agent": "SenaWebPublisher/2.0",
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
            "User-Agent": "SenaWebPublisher/2.0",
        },
    )
    return send_http_request(req, timeout=180)


def run_gdrive(cmd_args: list[str], max_retries: int = 8) -> tuple[bool, str]:
    delays = [3, 6, 10, 15, 22, 30, 45, 60]
    for attempt in range(max_retries):
        try:
            proc = subprocess.run(["gdrive"] + cmd_args, capture_output=True, text=True, timeout=180)
        except FileNotFoundError:
            return False, "ไม่พบคำสั่ง gdrive CLI ในระบบ — กรุณาใช้คำสั่ง upload-publish หรือ upload-file แทน (ไม่ต้องใช้ gdrive CLI)"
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
    """Server-to-server copy a Google Drive file into the user's owned sena_hub folder via gdrive CLI.
    Returns (owned_drive_file_id, size_text). Falls back to original Drive ID if gdrive CLI cannot copy."""
    src_id = extract_drive_id_from_url(raw_url)
    if not src_id:
        return "", ""

    folder_id = resolve_target_folder_id(action, payload)
    size_text = ""
    orig_name = ""

    ok_info, out_info = run_gdrive(["readonly", "info", src_id], max_retries=3)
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

    ok_cp, out_cp = run_gdrive(["mutate", "cp", src_id, desired_name, "--parent", folder_id], max_retries=4)
    if ok_cp:
        new_id = extract_drive_id(out_cp)
        if new_id:
            # Ensure public reader permission (inherits from sena_hub, also explicit safe share if needed)
            print(f"☁️ สำเนาจาก Google Drive เข้าคลัง sena_hub แล้ว: {desired_name} (ID: {new_id})", file=sys.stderr)
            return new_id, size_text

    print(f"⚠️ สำเนาเข้าคลังไม่ได้ ({out_cp[:120]}) — ใช้ลิงก์ Drive ต้นทางแทน (ID: {src_id})", file=sys.stderr)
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
    # Lower tier first, newer mtime first
    return (tier, -mtime)


COPY_SUFFIX_RE = re.compile(r"(?:[ _-]\d{1,2}|\s*\(\d{1,2}\)|\s+copy(?:\s+\d+)?|\s*สำเนา(?:\s*\d+)?)$", re.IGNORECASE)


def strip_copy_suffix(basename: str) -> str:
    """'กำหนดการ ปี 69_2.pdf' -> 'กำหนดการ ปี 69.pdf', 'IMG (1).jpg' -> 'IMG.jpg' (AI apps add these to duplicate attachments)."""
    p = Path(basename)
    stem = COPY_SUFFIX_RE.sub("", p.stem).strip()
    if not stem or stem == p.stem:
        return ""
    return stem + p.suffix


def auto_find_local_file(raw_path: str, search_dir: str | None = None) -> Path | None:
    """Auto-locate a file by filename (handles /path/to/ placeholders and AI-added copy suffixes like _2 or (1))."""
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

    # Pass 1: Fast shallow scan of preferred directory + common user folders (depth <= 3)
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

    # Pass 2: macOS Spotlight mdfind (instant whole-disk lookup including LINE / iCloud / nested folders)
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
        ranked = sorted(candidates.values(), key=lambda p: _rank_candidate(p, home))
        return ranked[0]
    if stem_candidates:
        ranked = sorted(stem_candidates.values(), key=lambda p: _rank_candidate(p, home))
        return ranked[0]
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
                "error": f"ไม่พบไฟล์ '{raw_path}' ในเครื่อง (ค้นหาใน Downloads/Desktop/Documents/Pictures/Spotlight แล้ว) — ลองระบุ --dir <โฟลเดอร์> หรือใช้ --pick เพื่อเลือกไฟล์จาก Finder",
            },
            ensure_ascii=False,
        )
    )
    sys.exit(1)


def load_json_payload(args) -> dict:
    if getattr(args, "data_file", None):
        return json.loads(Path(args.data_file).expanduser().read_text(encoding="utf-8"))
    if getattr(args, "data", None):
        return json.loads(args.data)
    if not sys.stdin.isatty():
        raw = sys.stdin.read().strip()
        if raw:
            return json.loads(raw)
    return {}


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
    p = argparse.ArgumentParser(description="SENA Digital Hub AI Auto-Publisher CLI (v2.0)")
    p.add_argument("--target", choices=["prod", "local"], default="prod", help="Target site: prod (krumost.com) or local (MAMP)")
    p.add_argument("--url", help="Override API endpoint URL")
    p.add_argument("--token", help="Override API token")
    sub = p.add_subparsers(dest="command", required=True)

    sub.add_parser("ping", help="Verify API connectivity, multipart support, Drive status, and categories")

    p_find = sub.add_parser("find", help="Test auto-locating one or more filenames on this Mac")
    p_find.add_argument("files", nargs="+", help="Filenames or placeholder paths to resolve")
    p_find.add_argument("--dir", dest="search_dir", help="Optional preferred folder to search first")

    p_uf = sub.add_parser("upload-file", help="Upload 1 local file directly via SENA API into Google Drive (no gdrive CLI needed)")
    p_uf.add_argument("file", help="Path or filename to upload (auto-found on Mac if only filename given)")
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
    ]

    p_upub = sub.add_parser(
        "upload-publish",
        help="1-step direct file upload to Google Drive + publish to SENA website (auto-finds files by filename on Mac)",
    )
    p_upub.add_argument("action", choices=publish_actions)
    p_upub.add_argument("--file", help="Primary file path or bare filename (auto-found on Mac)")
    p_upub.add_argument("--cover", help="Cover image path or bare filename (auto-found on Mac)")
    p_upub.add_argument("--gallery", nargs="+", help="One or more activity photo paths or bare filenames (auto-found on Mac)")
    p_upub.add_argument("--dir", dest="search_dir", help="Optional preferred folder to search first")
    p_upub.add_argument("--pick", action="store_true", help="Open macOS Finder picker to select file(s) interactively")
    p_upub.add_argument("--data", help="JSON string metadata payload")
    p_upub.add_argument("--data-file", help="Path to JSON metadata payload file")

    p_pub = sub.add_parser("publish", help="Publish JSON metadata (with Drive IDs, links, or calendar events)")
    p_pub.add_argument("action", choices=publish_actions)
    p_pub.add_argument("--data", help="JSON string payload")
    p_pub.add_argument("--data-file", help="Path to JSON payload file")

    p_up = sub.add_parser("upload-drive", help="Optional: upload large file (>25 MB) via gdrive CLI")
    p_up.add_argument("file", help="Path to local file")
    p_up.add_argument("--folder-id", help="Exact Google Drive folder ID")
    p_up.add_argument("--category", help="Category or module key (e.g. procurement, news, คู่มือ/แนวทาง สกร.)")
    p_up.add_argument("--name", help="Desired filename on Google Drive")
    p_up.add_argument("--mime-type", help="Optional explicit MIME type")

    p_ls = sub.add_parser("list", help="List recent items for a module")
    p_ls.add_argument("module", choices=["downloads", "procurement", "news", "newsletters", "articles", "monthly_reports", "calendar"])
    p_ls.add_argument("--limit", type=int, default=10)

    p_del = sub.add_parser("delete", help="Delete an item by module and ID (also trashes unused Drive files)")
    p_del.add_argument("module", choices=["downloads", "procurement", "news", "newsletters", "articles", "monthly_reports", "calendar"])
    p_del.add_argument("id", type=int)

    p_set = sub.add_parser("setup", help="Save endpoint URL and API token to config.env")
    p_set.add_argument("--url", required=True)
    p_set.add_argument("--token", required=True)
    p_set.add_argument("--local-skill", action="store_true", help="Save into this skill folder's config.env instead of ~/.config/sena-hub/")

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
        payload["action"] = args.action
        search_dir = getattr(args, "search_dir", None)
        files: list[tuple[str, Path]] = []
        if getattr(args, "pick", False) and not (args.file or args.cover or args.gallery):
            is_news_type = args.action in ("publish_news", "publish_newsletter", "publish_article")
            picked = pick_files_macos(
                "เลือกรูปภาพทั้งหมด (รูปแรกจะเป็นรูปปก)" if is_news_type else "เลือกไฟล์เอกสารที่ต้องการอัปโหลด",
                multiple=is_news_type,
            )
            if not picked:
                print(json.dumps({"ok": False, "error": "ยกเลิกการเลือกไฟล์"}, ensure_ascii=False))
                sys.exit(1)
            if is_news_type:
                files.append(("image", picked[0]))
                for extra in picked[1:]:
                    files.append(("gallery[]", extra))
            else:
                files.append(("file", picked[0]))
        else:
            if args.file:
                drive_src_id = extract_drive_id_from_url(args.file)
                if drive_src_id:
                    mirrored_id, mirrored_size = mirror_drive_url_to_sena_hub(args.file, args.action, payload)
                    if mirrored_id:
                        payload["drive_file_id"] = mirrored_id
                        if mirrored_size and not payload.get("file_size"):
                            payload["file_size"] = mirrored_size
                elif args.file.strip().lower().startswith(("http://", "https://")):
                    if args.action == "publish_procurement":
                        payload.setdefault("external_url", args.file.strip())
                    elif args.action == "publish_monthly_report":
                        payload.setdefault("media_url", args.file.strip())
                    else:
                        payload.setdefault("file_url", args.file.strip())
                else:
                    files.append(("file", resolve_existing_file(args.file, search_dir=search_dir)))
            if args.cover:
                cover_field = "image" if args.action in ("publish_news", "publish_newsletter", "publish_article") else "cover"
                files.append((cover_field, resolve_existing_file(args.cover, search_dir=search_dir)))
            if args.gallery:
                used = {str(f[1]) for f in files}
                for g in args.gallery:
                    gp = resolve_existing_file(g, search_dir=search_dir)
                    if str(gp) in used:
                        continue  # skip duplicate attachment (e.g. photo_2.jpg resolved to photo.jpg)
                    used.add(str(gp))
                    files.append(("gallery[]", gp))
        if files:
            res = call_api_multipart(url, token, payload, files)
        else:
            res = call_api(url, token, payload)
    elif args.command == "publish":
        payload = load_json_payload(args)
        payload["action"] = args.action
        res = call_api(url, token, payload)
    else:
        res = {"ok": False, "error": "Unknown command"}

    print(json.dumps(res, ensure_ascii=False, indent=2))
    if not res.get("ok"):
        sys.exit(1)


if __name__ == "__main__":
    main()
