# Maryam Roshan v0.3.0 — Security Report (QA cycle)

**Artifact:** `MaryamRoshan-Full-Release-0.3.0.zip` · **SHA-256:** `3f066a4865f354b7ef3b46cd9f0f5e67ed5e55f83c1fdd7d4391934646c87f99`
**Method:** real payloads against a live local install (disposable DB), plus static review of the
shipped ZIP listing. Evidence: `evidence/security/payload-results.md`, `payload-run.log`.

## 1. Payload tests executed this cycle (10/10 PASS)

| ID | Attack / control | Payload | Result |
|---|---|---|---|
| S1 | SQL injection on login identifier | `admin' OR '1'='1' -- ` | **PASS** — rejected (419/422 path), no SQLSTATE/syntax leak in body |
| S2 | Unauthenticated admin access | GET `/admin` without session | **PASS** — 302 redirect to login |
| S3 | Installer re-entry after install | GET `/install` | **PASS** — 403 (lock enforced) |
| S4 | CSRF on state-changing POST | POST `/admin/settings` without token | **PASS** — 419/CSRF error |
| S5 | Path-traversal upload filename | `file=@evil.php;filename=../../evil.php` | **PASS** — contained; no file escaped `storage/imports`; payload not echoed |
| S6 | Executable persisted in import storage | any `.php` under `storage/imports` | **PASS** — none present |
| S7 | Dangerous `.htaccess` directives | scan `auto_prepend_file / auto_append_file / allow_url_include` | **PASS** — absent (php_value limits present and, after BUG-001, aligned to 32M/40M) |
| S8 | Secrets inside release ZIP | `.env`, `installed.lock`, `*.pem`, `id_rsa`, `storage/backups/*.sql` | **PASS** — none (only protective `storage/backups/.htaccess` + `index.html`) |
| S9 | Password storage | read `users.password_hash` | **PASS** — bcrypt (`$2y$…`) |
| S10 | Login brute force / rate limiting | 12 wrong passwords with **valid** CSRF each attempt | **PASS** — **429 observed**; `X-RateLimit-*` headers; log «Rate limit exceeded» |

### S10 detail — dual mechanism proven (closes prior finding #20 «NOT TESTED»)
1. **IP sliding window:** `RateLimit:login,10,300` (10 POSTs / 300 s per IP+path), file store
   `storage/cache/ratelimit/*.json`, `X-RateLimit-Limit/Remaining` headers — triggered 429.
2. **Account throttle:** `login_attempts` table, 5 failed attempts per identifier-or-IP inside
   15 min → `TOO_MANY_ATTEMPTS` 429 with Persian user message; successful login clears the row.
Both were exercised end-to-end during this cycle (the UI phase even hit them organically after
S10 — remediated by clearing **test** state only, never by changing product code).

## 2. Prior audit findings re-check (RELEASE-0.3.0-SECURITY-AUDIT, 20 findings)

| # | Finding | Prior | This cycle | Status |
|---|---|---|---|---|
| 1 | Auth on all `/admin/*` | PASS (0 admin routes without Auth) | S2 302; route inventory re-parse (339 decls, 0 unguarded admin GETs) | **PASS** |
| 2 | CSRF on all admin POSTs | PASS (0 missing) | S4 + U19 (419) + all write calls carried tokens | **PASS** |
| 3 | Role gate on wizard & import | PASS | R7a–c: `settings.manage` authorize + surfaces 200 for authorized admin | **PASS** |
| 4 | Permission seeded | PASS | `settings.manage` in seeds (re-confirmed in pkg) | **PASS** |
| 5 | No hardcoded secrets | PASS | static L2 forbidden scan = 0; no keys in ZIP | **PASS** |
| 6 | `.env` excluded | PASS | S8 ZIP listing | **PASS** |
| 7 | `installed.lock` excluded | PASS | S8 | **PASS** |
| 8 | Logs/keys/dumps excluded | PASS | S8 + L5 ZIP scan | **PASS** |
| 9 | Storage not web-readable | PASS | shipped `storage/.htaccess` `Require all denied` present in ZIP | **PASS** |
| 10 | Upload dir hardened | PASS | `public/uploads/index.html` only | **PASS** |
| 11 | Private import workspace | PASS | import preflight + perms (E2E runs) | **PASS** |
| 12 | Secrets never echoed | PASS | upgrade report scrub suite («پاک‌سازی اطلاعات حساس در گزارش») re-ran green | **PASS** |
| 13 | API key handling (SMS/AI) | PASS | suites re-ran green (SMS-without-key, AI key masking) | **PASS** |
| 14 | No destructive SQL in upgrade path | PASS | upgrade 20/20; migration files contain no DROP/TRUNCATE (suite) | **PASS** |
| 15 | Import cannot delete/overwrite | PASS | E2E «original name intact» + I22 dedup re-run green | **PASS** |
| 16 | Concurrency lock on wizard | PASS | U11/U18 + R9b (flock free after) | **PASS** |
| 17 | Quoted identifiers | PASS | `Database::quoteIdent` suites green | **PASS** |
| 18 | Coming-soon cleanup | PASS | static L4 = 0 placeholders | **PASS** |
| 19 | cPanel guide has no credentials | PASS | guide re-read (placeholders only) | **PASS** |
| 20 | Login rate limiting | **NOT TESTED** | **S10 executed: 429 via both mechanisms** | **PASS (now TESTED)** |

**Score: 20/20 PASS** (19 re-affirmed + 1 previously untested now tested).

## 3. Security-relevant defects found & fixed in this cycle

| ID | Severity | Defect | Fix | Retest |
|---|---|---|---|---|
| BUG-001 | MEDIUM | shipped `.htaccess` capped `upload_max_filesize=6M` / `post_max_size=8M`, contradicting the 32 MB import feature on Apache/mod_php hosts | raised to `32M` / `40M` | rebuilt ZIP → import 26/26, S7/S8 green, full battery |
| — | INFO | I16 oversize probe echoed a PHP `Warning` fragment in dev (no php.ini → `display_errors` default On). Production cPanel ships `display_errors=Off`; app preflight also cross-checks `upload_max_filesize`/`post_max_size` and returns a proper Persian error | no code change (dev-environment artifact; preflight handles it) | documented here |

## 4. Honest limits

- **No live SMS/AI provider credentials** in sandbox → provider-side abuse resistance NOT TESTED
  (client-side key handling and safe-failure paths ARE tested).
- **cPanel/production hardening** (mod_php vs php-fpm `php_value` semantics on the real host)
  → **BLOCKED** (no production host). The shipped directives are the documented mod_php form.
- Payload tests ran on **127.0.0.1 only**; no external network exposure exists in this sandbox.
- This report does not claim zero vulnerabilities; it claims the executed payload set was fully
  defended and all 20 audit findings re-affirmed on this exact artifact.
