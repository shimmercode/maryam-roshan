# FINAL — Regression Report (Phase 6)

**Date:** 2026-12-25 · **Scope:** prove v0.3.1 did not regress v0.3.0 behaviour, and that the
two historical fixes (BUG-001, BUG-002) remain intact in the shipped tree.

## 1. Method

1. Byte-diff v0.3.1 ZIP tree vs v0.3.0 ZIP tree (md5 per file): exactly **6 files** differ
   (listed in `FINAL-QA-REPORT.md` §2) — the regression surface is therefore those 6 files.
2. Re-ran the full shipped-source suite battery on the patched code: **425/425**.
3. Re-ran lint: **320 files, 0 errors**.
4. Re-executed the flows touching the changed files (import headers EN+FA, commit, backup).

## 2. Historical fixes still present (verified in tree today)

| Fix | Evidence in v0.3.1 |
|---|---|
| BUG-001 — `.htaccess` 32M/40M matching 32 MB import cap | `public/.htaccess:63-64` `upload_max_filesize 32M`, `post_max_size 40M` |
| BUG-002 — 360 px top-bar overflow | `public/assets/css/mockup.css:93` `.sb { … min-width: 0; }` |

## 3. Behaviour regression checks

| Area | Check | Result |
|---|---|---|
| Import (English headers) | Canonical `first_name,last_name,mobile` file | PASS (unchanged path — aliases are additive) |
| Import (Persian headers) | New alias path (DEF-01) | PASS (new capability, previously 0 rows) |
| Import (unknown extra columns) | Headers pass through untouched | PASS by construction + suite |
| Upgrade wizard | Orchestrator/MigrationRunner suites | PASS (in 425) |
| Booking rules / double-booking | Suites + today's HTTP rehearsal | PASS |
| Finance (invoice/payment/loyalty logic) | Suites | PASS (HTTP-on-sqlite abort is a driver artifact — `CURDATE()`; see QA report) |
| Auth/CSRF/session | Suites + today's login probes (419 w/o token) | PASS |
| Backup create/list/read/restore | Executed today | PASS |
| Version reporting | `config/app.php = 0.3.1`; `installed.lock` written via `InstallerService::lock()` | PASS |

## 4. Data-compatibility notes

- No schema changes in v0.3.1 → existing 0.3.0 databases need **no migration**;
  `database/rollback_0.3.0_wizards.sql` semantics untouched.
- Import alias mapping is backward-compatible: files that worked in 0.3.0 (English headers)
  produce identical results; files that silently produced 0 rows (Persian headers) now import.

## 5. Verdict

**PASS.** No regression detected in the changed surface; full suite green before and after
the patch. Residual risk is confined to the un-executed-on-MariaDB surfaces (dashboard,
customer detail, invoice HTTP cycle), which are unchanged code paths whose SQL is valid
MySQL — deployment-day verification items under BLK-002, not regressions.
