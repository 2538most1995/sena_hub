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


def resolve_existing_file(raw_path: str) -> Path:
    p = Path(raw_path).expanduser().resolve()
    if not p.is_file():
        print(json.dumps({"ok": False, "error": f"ไม่พบไฟล์: {p}"}, ensure_ascii=False))
        sys.exit(1)
    return p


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

    p_uf = sub.add_parser("upload-file", help="Upload 1 local file directly via SENA API into Google Drive (no gdrive CLI needed)")
    p_uf.add_argument("file", help="Path to local file")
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
        help="1-step direct file upload to Google Drive + publish to SENA website (recommended, no gdrive CLI needed)",
    )
    p_upub.add_argument("action", choices=publish_actions)
    p_upub.add_argument("--file", help="Primary file (PDF/DOCX/XLSX for document/procurement/report, or cover image for news)")
    p_upub.add_argument("--cover", help="Cover image file (for news/newsletter/article/monthly_report)")
    p_upub.add_argument("--gallery", nargs="+", help="One or more extra activity photos for news/newsletter/article album grid")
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
        fpath = resolve_existing_file(args.file)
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
        files: list[tuple[str, Path]] = []
        if args.file:
            files.append(("file", resolve_existing_file(args.file)))
        if args.cover:
            cover_field = "image" if args.action in ("publish_news", "publish_newsletter", "publish_article") else "cover"
            files.append((cover_field, resolve_existing_file(args.cover)))
        if args.gallery:
            for g in args.gallery:
                files.append(("gallery[]", resolve_existing_file(g)))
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
