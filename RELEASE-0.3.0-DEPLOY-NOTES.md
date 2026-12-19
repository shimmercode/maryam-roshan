# Maryam Roshan — Deploy & Operations Notes (v0.3.0)

**Identity:** Maryam Roshan / مریم روشن
**Artifact:** `MaryamRoshan-Full-Release-0.3.0.zip`
**SHA-256:** `9f64379dbf1b23fb196065dbf2e2d8d46e46acb488295882d537606d69199706` (2,106,528 bytes)
**Download:** https://github.com/shimmercode/maryam-roshan/raw/arena/0bb4a5cc-maryam-roshan/MaryamRoshan-Full-Release-0.3.0.zip
**Full step-by-step guide:** `MaryamRoshan-cPanel-Deployment-Guide.md` (in repository)

Status legend: PASS / FAIL / BLOCKED / NOT TESTED — deployment on a real cPanel host: **NOT TESTED** in this cycle (no environment available).

---

## 1. Verify what you downloaded (before anything else)

```bash
sha256sum MaryamRoshan-Full-Release-0.3.0.zip
# must print:
# 9f64379dbf1b23fb196065dbf2e2d8d46e46acb488295882d537606d69199706
```

## 2. cPanel no-SSH deployment (summary)

1. **Requirements:** PHP ≥ 8.2 with `pdo_mysql`, `mbstring`, `json`, `fileinfo`, `openssl`, `zip`, `xml`, `xmlreader`, `libxml`. **GD is NOT required.**
2. Upload the ZIP via **File Manager** → Extract into `public_html` (or a subdomain root).
3. Ensure `storage/` and its subfolders are writable (`755`/`775`); the ZIP ships protective `.htaccess` (`Require all denied`) in every storage subfolder — **do not delete them**.
4. Create a database + user in **MySQL Databases**, grant ALL on the database.
5. Browse to the site → the **Install Wizard** runs: requirements → database (writes `.env`) → admin account → finish (`installed.lock` created).
6. Login → dashboard. Done.

## 3. Upgrade Wizard (existing installs)

- URL: `/admin/system/upgrade` (role: SUPER_ADMIN/ADMIN, permission `settings.manage`).
- 14 stages: version checks → PHP/ext/disk → DB → lock → **backup** → backup validation → migration plan → migrations → integrity (all tables + checksums) → record version → report.
- Run it once after every release upload. Re-running on an equal version is safe (recheck/repair mode).
- On failure: fix the reported stage, press **retry** (only the failed stage resets).
- The wizard **creates a DB backup first** (`storage/backups/backup-*.sql`, mode 0600) and refuses to record the version unless backup + migrations + integrity passed.

## 4. Legacy Excel/CSV import

- URL: `/admin/import/legacy`.
- Accepts `.xlsx`, `.xlsm`, `.csv` (streaming; default cap 32 MB, `LEGACY_IMPORT_MAX_MB`).
- Flow: upload → preview + auto-mapping → **explicit confirm** → run (chunked, checkpointed, resumable).
- Two-level dedup: file SHA256 (re-upload of a completed file is rejected) + logical keys (existing customers matched by mobile are marked `duplicate` — **never overwritten**).
- Invalid rows go to quarantine (`storage/imports/quarantine/*.jsonl`); nothing is deleted.

## 5. Rollback

1. Upload previous release ZIP over the files (File Manager → overwrite), **keeping** `.env`, `installed.lock`, `storage/`, `database/` untouched.
2. Restore DB from the pre-upgrade backup the wizard made (`storage/backups/backup-*.sql`) via phpMyAdmin if schema rollback is needed.
3. Optional SQL rollbacks: `database/rollback_*.sql` (review before running).

## 6. Post-deploy checklist

- [ ] `sha256sum` matches the value above
- [ ] `/install/*` returns 403 (already installed)
- [ ] Login works; `/admin` renders
- [ ] `/admin/system/upgrade` → run → **COMPLETED 14/14**
- [ ] `/admin/import/legacy` opens
- [ ] `storage/` not browsable from the web (`.htaccess` deny)
- [ ] No `.env` downloadable from URL

## 7. What ships / what does not

**Ships:** application code, schema + upgrade SQL, seeds, public assets, `.env.example`, CHANGELOG/README/INSTALL, storage skeleton with deny-all rules.
**Excluded:** `.env`, `installed.lock`, credentials, dumps, logs, cache, uploads content, `tests/`, `tools/`, `mrp/` duplicates, `.git/`.

## 8. Support identity

All artifacts and reports of this release are issued under **Maryam Roshan / مریم روشن**.
