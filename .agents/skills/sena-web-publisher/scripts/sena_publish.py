#!/usr/bin/env python3
"""
SENA Digital Hub — AI Auto-Publisher CLI Helper
Uploads local files directly to the user's sena_hub Google Drive via `gdrive` CLI,
then publishes metadata + Drive IDs to krumost.com/sena_hub/api/ai_publish.php.
"""
import argparse
import json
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
from pathlib import Path

CONFIG_PATH = Path.home() / ".config" / "sena-hub" / "config.env"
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
}


def load_env_file(path: Path) -> dict:
    env = {}
    if not path.exists():
        return env
    for line in path.read_text(encoding="utf-8").splitlines():
        line = line.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        k, v = line.split("=", 1)
        k = k.strip()
        v = v.strip().strip('"').strip("'")
        env[k] = v
    return env


def resolve_credentials(args) -> tuple[str, str]:
    file_env = load_env_file(CONFIG_PATH)
    target = getattr(args, "target", "prod") or "prod"
    if target == "local":
        url = getattr(args, "url", None) or os.environ.get("SENA_LOCAL_API_URL") or file_env.get("SENA_LOCAL_API_URL") or "http://localhost:8888/api/ai_publish.php"
        token = getattr(args, "token", None) or os.environ.get("SENA_LOCAL_API_TOKEN") or file_env.get("SENA_LOCAL_API_TOKEN") or os.environ.get("SENA_API_TOKEN") or file_env.get("SENA_API_TOKEN") or ""
    else:
        url = getattr(args, "url", None) or os.environ.get("SENA_API_URL") or file_env.get("SENA_API_URL") or "https://krumost.com/sena_hub/api/ai_publish.php"
        token = getattr(args, "token", None) or os.environ.get("SENA_API_TOKEN") or file_env.get("SENA_API_TOKEN") or ""
    return url.strip(), token.strip()


def format_bytes(n: int) -> str:
    if n >= 1024 * 1024:
        return f"{n / (1024 * 1024):.1f} MB"
    return f"{max(1, round(n / 1024))} KB"


def call_api(url: str, token: str, payload: dict) -> dict:
    if not token:
        return {
            "ok": False,
            "error": f"ไม่พบ SENA_API_TOKEN — กรุณาตั้งค่าด้วยคำสั่ง setup หรือสร้างไฟล์ {CONFIG_PATH}",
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
            "User-Agent": "SenaWebPublisher/1.0",
        },
    )
    ctx = ssl.create_default_context()
    try:
        with urllib.request.urlopen(req, timeout=60, context=ctx) as resp:
            raw = resp.read().decode("utf-8", errors="replace")
            return json.loads(raw)
    except urllib.error.HTTPError as e:
        raw = e.read().decode("utf-8", errors="replace")
        try:
            return json.loads(raw)
        except Exception:
            return {"ok": False, "http_status": e.code, "error": raw[:300]}
    except Exception as e:
        return {"ok": False, "error": str(e)}


def run_gdrive(cmd_args: list[str], max_retries: int = 8) -> tuple[bool, str]:
    delays = [3, 6, 10, 15, 22, 30, 45, 60]
    for attempt in range(max_retries):
        proc = subprocess.run(["gdrive"] + cmd_args, capture_output=True, text=True, timeout=180)
        out = ((proc.stdout or "") + "\n" + (proc.stderr or "")).strip()
        if proc.returncode == 0:
            return True, out
        transient = any(k in out for k in ["RATE_LIMIT_EXCEEDED", "rateLimitExceeded", "Quota exceeded", "429", "500", "502", "503", "504"])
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


def cmd_upload_drive(args):
    src = Path(args.file).expanduser().resolve()
    if not src.is_file():
        print(json.dumps({"ok": False, "error": f"ไม่พบไฟล์: {src}"}, ensure_ascii=False))
        sys.exit(1)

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
        print(json.dumps({
            "ok": True,
            "drive_file_id": fid,
            "filename": desired_name,
            "folder_id": folder_id,
            "size_bytes": size_bytes,
            "size_text": format_bytes(size_bytes),
            "view_url": f"https://drive.google.com/file/d/{fid}/view?usp=sharing",
            "preview_url": f"https://drive.google.com/file/d/{fid}/preview",
            "image_url": f"https://lh3.googleusercontent.com/d/{fid}=w1600",
        }, ensure_ascii=False, indent=2))
    finally:
        shutil.rmtree(tmp_dir, ignore_errors=True)


def cmd_setup(args):
    CONFIG_PATH.parent.mkdir(parents=True, exist_ok=True)
    existing = load_env_file(CONFIG_PATH)
    if args.target == "local":
        existing["SENA_LOCAL_API_URL"] = args.url.strip()
        existing["SENA_LOCAL_API_TOKEN"] = args.token.strip()
    else:
        existing["SENA_API_URL"] = args.url.strip()
        existing["SENA_API_TOKEN"] = args.token.strip()
    lines = [f'{k}="{v}"' for k, v in existing.items() if v]
    CONFIG_PATH.write_text("\n".join(lines) + "\n", encoding="utf-8")
    os.chmod(CONFIG_PATH, 0o600)
    print(json.dumps({"ok": True, "config_path": str(CONFIG_PATH), "saved_keys": list(existing.keys())}, ensure_ascii=False))


def main():
    p = argparse.ArgumentParser(description="SENA Digital Hub AI Auto-Publisher CLI")
    p.add_argument("--target", choices=["prod", "local"], default="prod", help="Target site: prod (krumost.com) or local (MAMP)")
    p.add_argument("--url", help="Override API endpoint URL")
    p.add_argument("--token", help="Override API token")
    sub = p.add_subparsers(dest="command", required=True)

    sub.add_parser("ping", help="Verify API connectivity and list categories/folders")

    p_up = sub.add_parser("upload-drive", help="Upload a local file to sena_hub Google Drive")
    p_up.add_argument("file", help="Path to local file")
    p_up.add_argument("--folder-id", help="Exact Google Drive folder ID")
    p_up.add_argument("--category", help="Category or module key (e.g. procurement, news, คู่มือ/แนวทาง สกร.)")
    p_up.add_argument("--name", help="Desired filename on Google Drive")
    p_up.add_argument("--mime-type", help="Optional explicit MIME type")

    p_pub = sub.add_parser("publish", help="Publish an item to SENA website via AI Publisher API")
    p_pub.add_argument("action", choices=[
        "publish_document",
        "publish_procurement",
        "publish_news",
        "publish_newsletter",
        "publish_article",
        "publish_monthly_report",
        "publish_calendar",
    ])
    p_pub.add_argument("--data", help="JSON string payload")
    p_pub.add_argument("--data-file", help="Path to JSON payload file")

    p_ls = sub.add_parser("list", help="List recent items for a module")
    p_ls.add_argument("module", choices=["downloads", "procurement", "news", "newsletters", "articles", "monthly_reports", "calendar"])
    p_ls.add_argument("--limit", type=int, default=10)

    p_del = sub.add_parser("delete", help="Delete an item by module and ID (also trashes unused Drive files)")
    p_del.add_argument("module", choices=["downloads", "procurement", "news", "newsletters", "articles", "monthly_reports", "calendar"])
    p_del.add_argument("id", type=int)

    p_set = sub.add_parser("setup", help="Save endpoint URL and API token to ~/.config/sena-hub/config.env")
    p_set.add_argument("--url", required=True)
    p_set.add_argument("--token", required=True)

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
    elif args.command == "publish":
        if args.data_file:
            payload = json.loads(Path(args.data_file).read_text(encoding="utf-8"))
        elif args.data:
            payload = json.loads(args.data)
        else:
            payload = json.loads(sys.stdin.read())
        payload["action"] = args.action
        res = call_api(url, token, payload)
    else:
        res = {"ok": False, "error": "Unknown command"}

    print(json.dumps(res, ensure_ascii=False, indent=2))
    if not res.get("ok"):
        sys.exit(1)


if __name__ == "__main__":
    main()
