# BLK-001 real-data QA harness (2026-12-25)

Reproducible tooling used to validate the owner's real customer CSV and
service/price matrices, and to import them through the application's own
`ImportService` into an **isolated QA database** (v0.3.0 artifact untouched).

## Why php-wasm + sqlite

The sandbox network only allows github.com / codeload / npm / pypi. Native
PHP/MySQL binaries are unreachable (GitHub release assets fail TLS; a source
build needs autoconf, which is absent), so the harness runs the shipped PHP
8.2 code via **@php-wasm/node** (npm) against the app's built-in **sqlite
driver** — the driver the codebase itself reserves for its integration
test-suite (`app/core/Database.php`). The MySQL schema was translated to
sqlite dialect mechanically (`translate.py`, verified by executing it in
python sqlite3: 154 tables, 0 errors).

## Files

| File | Purpose |
|---|---|
| `prepare.py` | Validate source CSVs (mirrors `Format::mobile` + `ImportService::validateRows`), quarantine invalid rows, emit app-ready import CSVs (field-name headers, ≤4500 rows/file) |
| `translate.py` | MySQL → SQLite schema/seeds translation + execution test |
| `qa-init.php` | Apply schema+seeds in wasm, create disposable QA admin, seed matrix categories, touch `storage/installed.lock` |
| `qa-import.php` | CLI run of the real `ImportService::{parse,validateRows,commit}` |
| `harness.mjs` | Phase 1: real HTTP pipeline (login → preview → commit) via `PHPRequestHandler`; Phase 2: fresh-DB CLI import |
| `harness2.mjs` | Post-import UI checks (customers list/detail) |

## Rerun sketch

```bash
mkdir pkg && unzip MaryamRoshan-Full-Release-0.3.0.zip -d pkg   # artifact copy, never the repo
# place source CSVs under /tmp/arena-coding-uploads (exact owner files; NEVER commit them)
python3 prepare.py        # -> /tmp/isolated/*-clean*.csv + validation JSON (masked)
python3 translate.py      # -> /tmp/isolated/schema.sqlite.sql
npm i @php-wasm/node @php-wasm/universal
node harness.mjs          # .env (DB_DRIVER=sqlite) + qa-*.php in pkg root required
```

## Privacy rules (unchanged)

- Customer CSVs, the QA database, and clean import files are **never committed**.
- Reports contain aggregates only; phone numbers are masked, card numbers are
  never printed, stored, or imported.
- The QA admin (`QaPass2026!`, mobile `09000000001`) exists only inside the
  disposable isolated DB.
