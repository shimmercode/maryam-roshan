# Maryam Roshan — Security Audit (v0.3.0)

**Identity:** Maryam Roshan / مریم روشن
**Artifact:** `MaryamRoshan-Full-Release-0.3.0.zip` · SHA-256 `3f066a4865f354b7ef3b46cd9f0f5e67ed5e55f83c1fdd7d4391934646c87f99`
**Method:** automated route/permission audit + content/secret scans + E2E abuse checks (dedup, overwrite, lock) on independent test DB

Status legend: PASS / FAIL / BLOCKED / NOT TESTED

---

## Findings

| # | Control | Status | Evidence |
|---|---------|--------|----------|
| 1 | Authentication on all `/admin/*` routes | PASS | route audit: 340 routes, admin-no-Auth = **0** |
| 2 | CSRF on all admin POST routes | PASS | admin-POST-no-Csrf = **0** (token `csrf_token` / `X-CSRF-Token`) |
| 3 | Role gate on wizard & import surfaces | PASS | `Installed + Auth + Role:SUPER_ADMIN,ADMIN` on all13 system routes + import routes; controller `authorize()` = `settings.manage` (8 call sites each) |
| 4 | Permission actually seeded | PASS | `settings.manage` exists in `seeds.sql` (ends `backup.manage`); non-existent `import.manage` deliberately NOT used |
| 5 | No hardcoded secrets in shipped code | PASS | scans over app/config/routes/public/database/tools/cron: no private keys, no `DB_PASSWORD=…`, no `mysql://user:pass@` |
| 6 | `.env` excluded from ZIP | PASS | `.env.example` only (placeholders empty) |
| 7 | `installed.lock` excluded | PASS | verified absent in extracted ZIP |
| 8 | Logs/keys/dumps excluded | PASS | `*.log/*.key/*.pem/*.p12/*.pfx`, `database/dumps/`, `storage/{logs,cache,backups,documents,imports}` absent |
| 9 | Storage not web-readable | PASS | ZIP ships `storage/.htaccess` + per-subdir `.htaccess` = `Require all denied` + `index.html` |
| 10 | Upload dir hardened | PASS | `public/uploads/index.html` only; upload content excluded from ZIP |
| 11 | Private import workspace | PASS | `storage/imports/` created `0700`; uploaded files `0600`; quarantine jsonl `0600` |
| 12 | Secrets never echoed to browser | PASS | `IntegrationService` exposes `has_secret` boolean only; keys read via `Env::get` server-side; upgrade-report scrub masks `://user:pass@`, `password=`, `DB_PASSWORD` (suite-verified) |
| 13 | API key handling (SMS/AI) | PASS | stored as env-var NAME in `secret_env` column, never inline; suites (14+3) PASS |
| 14 | No destructive SQL in upgrade path | PASS | upgrade files: no `DROP TABLE`/`TRUNCATE`; only `CREATE TABLE IF NOT EXISTS` + guarded `INSERT` (suite checks) |
| 15 | Import cannot delete/overwrite existing data | PASS | E2E: same mobile + different name → `duplicate`, original customer row unchanged; file re-upload → `DUPLICATE_FILE`; no delete endpoints in import surface |
| 16 | Concurrency lock on wizard runs | PASS | flock-based orchestrator lock; duplicate-run blocked message; suite covers stop/retry semantics |
| 17 | Quoted identifiers in dynamic SQL | PASS | `Database::quoteIdent` used for dynamic identifiers |
| 18 | Coming-soon/exposure cleanup | PASS | به‌زودی = 0; `/soon/` routes removed |
| 19 | cPanel guide contains no credentials | PASS | guide documents placeholders only |
| 20 | Login rate limiting | NOT TESTED | not exercised in this cycle |

## Known limitations (honest)

- **External integrations** (SMS/telephony/AI/payment) were not penetration-tested — no live credentials exist; they ship `NOT_CONFIGURED`.
- **Login rate limiting** — NOT TESTED this cycle.
- **Production cPanel deployment** — NOT TESTED (no environment; production off-limits by standing rule).
- The ZIP is hosted via branch `raw` link because the sandbox cannot reach `uploads.github.com` for release-asset upload; the release tag page documents file/size/SHA for out-of-band verification.

## Residual risk summary

No FAIL findings remain in the shipped artifact. Two NOT TESTED items (login rate limiting, production deploy) are recorded as such and must not be read as passes.
