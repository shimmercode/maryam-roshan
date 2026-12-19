#!/usr/bin/env python3
"""
ساخت بسته تحویلی MaryamRoshan-Full-Release-<version>.zip از SOURCE A.

قواعد حذف (الزامی):
  .env (به‌جز .env.example)، اسرار/کلیدها، dumps، لاگ‌ها، کش،
  installed.lock، داده‌های کاربران (documents/uploads/imports/backups)،
  منابع تکراری (mrp/)، تست‌ها و ابزارهای توسعه.
خروجی: همان ZIP + خلاصه sha256/اندازه روی stdout.
"""
from __future__ import annotations

import hashlib
import json
import re
import shutil
import sys
import zipfile
from pathlib import Path

ROOT = Path("/home/user/maryam-roshan")
SRC = ROOT / "ref/source-v2/salon.izadishop.ir"
STAGE = Path("/home/user/build/release-stage")
OUT_DIR = ROOT

# نام‌های حذفی (در هر سطح)
DROP_DIRS = {
    ".git", "node_modules", "__pycache__", ".mypy_cache", ".idea", ".vscode",
    "mrp", "tests", "tools",  # منابع تکراری + توسعه
}
DROP_DIRS_EXACT = {  # فقط در ریشه
}
# مسیرهای کامل نسبی که حذف می‌شوند (پیشوند)
DROP_PREFIXES = [
    "database/dumps/",
    "storage/logs/",
    "storage/cache/",
    "storage/backups/",
    "storage/documents/",
    "storage/imports/",
    "storage/sessions/",
    "storage/installed.lock",
    "public/uploads/",
]
DROP_FILES = {".env", ".gitignore", ".DS_Store", "Thumbs.db", ".git-credentials", ".netrc"}
DROP_SUFFIXES = (".log", ".key", ".pem", ".p12", ".pfx")
KEEP_ENV_EXAMPLE = ".env.example"


def read_version() -> str:
    txt = (SRC / "config/app.php").read_text(encoding="utf-8")
    m = re.search(r"'version'\s*=>\s*'([^']+)'", txt)
    if not m:
        raise SystemExit("version not found in config/app.php")
    return m.group(1)


def should_drop(rel: str) -> bool:
    rel_posix = rel.replace("\\", "/")
    parts = rel_posix.split("/")
    # فایل‌های ممنوع
    name = parts[-1]
    if name in DROP_FILES and not (len(parts) == 1 and name == KEEP_ENV_EXAMPLE):
        if name == KEEP_ENV_EXAMPLE:
            return False
        return True
    if name.endswith(DROP_SUFFIXES):
        return True
    # پوشه‌های توسعه/تکراری در هر عمق — نام خودِ مسیر آخر هم شمرده می‌شود
    # تا خودِ دایرکتوری (mrp/tests/tools در ریشه) نیز حذف شود و خالی نماند.
    for p in parts:
        if p in DROP_DIRS:
            return True
    # مسیرهای حذفی
    for pref in DROP_PREFIXES:
        if rel_posix == pref.rstrip("/") or rel_posix.startswith(pref):
            return True
    return False


def ensure_storage_skeleton(stage: Path) -> None:
    storage = stage / "storage"
    storage.mkdir(exist_ok=True)
    # storage/.htaccess — دسترسی کامل وب به storage ممنوع
    ht = storage / ".htaccess"
    if not ht.exists():
        ht.write_text("Require all denied\n", encoding="utf-8")
    for sub in ("cache", "logs", "backups", "documents", "uploads", "imports", "sessions"):
        d = storage / sub
        d.mkdir(exist_ok=True)
        idx = d / "index.html"
        if not idx.exists():
            idx.write_text("", encoding="utf-8")
        h = d / ".htaccess"
        if not h.exists():
            h.write_text("Require all denied\n", encoding="utf-8")
    uploads = stage / "public/uploads"
    uploads.mkdir(parents=True, exist_ok=True)
    # uploads باید خوانده شود (تصاویر) — فقط index جلوی لیست را می‌گیرد
    (uploads / "index.html").write_text("", encoding="utf-8")


def forbidden_scan(stage: Path) -> list[str]:
    bad = []
    for p in stage.rglob("*"):
        if not p.is_file():
            continue
        rel = p.relative_to(stage).as_posix()
        name = p.name
        if name == ".env" or name.startswith(".env."):
            if name != KEEP_ENV_EXAMPLE:
                bad.append(rel)
        if name in ("installed.lock", ".git-credentials", ".netrc") or name.endswith((".log", ".key", ".pem")):
            bad.append(rel)
        if rel.startswith(("storage/logs/", "storage/cache/", "storage/backups/", "storage/documents/",
                           "storage/imports/", "database/dumps/", "public/uploads/")):
            # استثنا: skeleton محافظ که خِیلِ build می‌سازد (دسترسی وب ممنوع)
            if name in ("index.html", ".htaccess") and p.stat().st_size < 4096:
                continue
            bad.append(rel)
        if name.endswith(".sql") and rel.startswith("storage/"):
            bad.append(rel)
    # اسکن محتوایی ساده برای الگوهای secret
    secret_pat = re.compile(rb"(BEGIN (RSA|OPENSSH|EC) PRIVATE KEY|DB_PASSWORD\s*=\s*[^$\s]|mysql://[^:\s]+:[^@\s]+@)")
    for p in stage.rglob("*"):
        if p.is_file() and p.suffix in (".php", ".md", ".json", ".txt", ".example", ".sql", "") and p.stat().st_size < 2_000_000:
            try:
                data = p.read_bytes()
            except OSError:
                continue
            if secret_pat.search(data):
                # اجازه برای فایل‌های نمونه/توضیحی که الگو را فقط توضیح می‌دهند
                if p.name == KEEP_ENV_EXAMPLE:
                    continue
                if b"DB_PASSWORD" in data and b"YOUR_" not in data and b"example" not in data[:2000].lower():
                    bad.append(p.relative_to(stage).as_posix() + " (secret-pattern)")
    return sorted(set(bad))


def main() -> int:
    version = read_version()
    out_zip = OUT_DIR / f"MaryamRoshan-Full-Release-{version}.zip"
    print(f"version={version}")
    if STAGE.exists():
        shutil.rmtree(STAGE)
    STAGE.mkdir(parents=True)

    # کپی با حذف
    kept = dropped = 0
    for src in SRC.rglob("*"):
        rel = src.relative_to(SRC).as_posix()
        if should_drop(rel):
            dropped += 1
            continue
        dst = STAGE / rel
        if src.is_dir():
            dst.mkdir(parents=True, exist_ok=True)
        else:
            dst.parent.mkdir(parents=True, exist_ok=True)
            shutil.copy2(src, dst)
            kept += 1
    print(f"copied={kept} dropped={dropped}")

    ensure_storage_skeleton(STAGE)

    bad = forbidden_scan(STAGE)
    if bad:
        print("FORBIDDEN CONTENT FOUND:")
        for b in bad[:40]:
            print("  -", b)
        return 2
    print("forbidden_scan=CLEAN")

    if out_zip.exists():
        out_zip.unlink()
    with zipfile.ZipFile(out_zip, "w", zipfile.ZIP_DEFLATED, compresslevel=9) as zf:
        for p in sorted(STAGE.rglob("*")):
            if p.is_file():
                zf.write(p, p.relative_to(STAGE).as_posix())
            elif p.is_dir() and not any(p.iterdir()):
                # پوشه خالی (نادر) — برای حفظ ساختار
                zf.writestr(zipfile.ZipInfo(p.relative_to(STAGE).as_posix() + "/"), "")

    size = out_zip.stat().st_size
    h = hashlib.sha256()
    with open(out_zip, "rb") as f:
        for chunk in iter(lambda: f.read(1 << 20), b""):
            h.update(chunk)
    sha = h.hexdigest()

    # راستی‌آزمایی داخلی: باز کردن و شمارش
    with zipfile.ZipFile(out_zip) as zf:
        names = zf.namelist()
        corrupt = zf.testzip()
    print(json.dumps({
        "file": out_zip.name,
        "size": size,
        "sha256": sha,
        "entries": len(names),
        "testzip": corrupt or "OK",
        "path": str(out_zip),
    }, ensure_ascii=False, indent=1))
    return 0


if __name__ == "__main__":
    sys.exit(main())
