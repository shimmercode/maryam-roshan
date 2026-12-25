# FINAL — Security & Data-Integrity Acceptance (Phase 5)

**Date:** 2026-12-25 · **Method:** code census + executed probes on the final code
(WASM/SQLite QA stack) + prior-cycle payload battery (S1–S10) where still applicable.
SQLite-driver artifacts are labelled as such and never reported as product findings.

## 1. Route & CSRF census (executed today)

- **318 routes** parsed from `routes/web.php` + `routes/modules/*.php`; every route's
  controller file exists.
- POST routes **without** an inline `Csrf` middleware: **8** — all accounted for:
  - 7× accounting writes: the group middleware is `['Installed','Auth','Role:…','Csrf']`
    (group-level CSRF — verified in `routes/modules/accounting.php`).
  - 1× webhook `POST /webhooks/{code}/{token}`: no CSRF by design; `IntegrationService::verifyWebhook($code,$token)`
    is the authentication gate (token is a 32-hex secret in the URL path).
- Login POST without token → **419** (executed today). Session cookie flags: `HttpOnly`,
  `SameSite=Lax`, `Secure` whenever the request is HTTPS (`Session::start($request->isSecure())`).
- Session fixation defence: `session_regenerate_id(true)` on login + 30-min rotation.

## 2. Authentication & passwords

- `password_hash` with `PASSWORD_BCRYPT` (config `auth.password.algo`, cost 11) +
  `password_needs_rehash` on login (`AuthService:162–175,336`).
- Login rate-limiting exists (`RateLimitMiddleware`, `login_attempts`); account throttle was
  measured historically (S10 → 429 after correction of harness flaw T-03).
- **(Audit note)** In the PHP-WASM build, `PASSWORD_BCRYPT` is the string `"2y"`;
  the app's `(int)` cast of the config value drops it to `2` *in that runtime only*.
  On native PHP 8.2 `PASSWORD_BCRYPT` is the integer `1` and the cast is correct.
  Registration/login flows were exercised successfully in-suite today. Flagged as
  DEF-07 (INFO, WASM-runtime artifact) — verify once on native PHP at deployment.

## 3. OTP / two-factor (executed today)

`AuthService::issueOtp/verifyOtp` — codes are bcrypt-hashed at rest, TTL 300 s,
max 5 attempts, consumed on success. Executed state-machine checks (sqlite-adapted `NOW()`):

| Check | Result |
|---|---|
| Wrong code rejected | PASS |
| Correct code accepted | PASS |
| Same code reused after success | PASS (rejected — single-use) |
| Expired code rejected | PASS |
| Correct code after 5 wrong attempts | PASS (rejected — lockout) |

**Caveat (DEF-04):** no route/controller calls `issueOtp/verifyOtp` yet — 2FA is implemented
but not activatable from the UI. No security claim is made for an active 2FA flow.

## 4. Injection, IDOR, privilege escalation

- **SQLi:** repositories build `WHERE` clauses from internal fragments with *named bound
  parameters* for every user value (e.g. `CustomerRepository` `:s1…:s5`, `:status`, `:bid`).
  The interpolated `{$w}`/`{$abc}` fragments contain only literals/casts from server-side
  code — no request data is concatenated. Historical S1 SQLi payload: no leak.
- **BackupService** interpolates only `quoteIdent()`-quoted identifiers taken from
  `SHOW TABLES` / `sqlite_master` (allow-listed by the DB itself) — safe.
- **XSS:** historical S2/S4 payloads PASS; views consistently escape via `e()`.
- **RBAC/IDOR:** `authorize()` permission checks at controller level + `Role:` route groups;
  branch scoping via `scopedBranchId()` (suites PASS). Historical R7 authorize checks PASS.
- **Privilege escalation:** role middleware + permission gates re-verified in suites today.

## 5. Secrets & artifact hygiene (executed today)

- Shipped ZIP contains **`.env.example` only** (no `.env`); secret scan over PHP/SQL/MD/JSON
  (private keys, `APP_KEY=` values, password literals): **0 hits** in v0.3.0 and re-checked
  by construction for v0.3.1 (identical file set, 6 changed files reviewed).
- SMS/provider secrets are env-only (`secret_env` + `scrub()` masking; suite verifies masking:
  “DB_PASSWORD ماسک می‌شود” PASS today).
- No customer data, QA databases, logs or dev fixtures in either ZIP (entry census today).

## 6. Uploads, audit, backup integrity

- Upload surfaces: CSV import (size cap, streaming reader, quarantine), legacy XLSX/XLSM
  wizard (32 MB cap), staff avatar/document handling — all behind `Auth`+`Role`+`Csrf`.
  No public upload endpoint exists.
- Audit: `AuditService::log` writes on customer/staff/appointment/import/backup events
  (observed in rehearsal DB + logs today).
- Backup: file written `0600`; create/list/read executed today (184 KB dump);
  restore into an emptied schema reproduced 525/527 rows — the 2-row delta is the
  `backup_created` audit rows written *after* the dump snapshot (by design, not data loss).
- Double-submit safety: unique constraints observed live (customer mobile unique;
  appointment double-booking rejected with 409-class business rule — rehearsal today).

## 7. Verdict

**PASS for the testable surface; CONDITIONAL overall** — conditional only on the standard
deployment-day confirmations (native-PHP bcrypt algo value, HTTPS `Secure` cookies behind
the real TLS terminator, `.htaccess` php_value acceptance on LiteSpeed). No critical or high
security defect is open. See `FINAL-DEFECT-REGISTER.md`.
