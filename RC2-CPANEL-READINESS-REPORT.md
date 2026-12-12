# RC2 CPANEL READINESS REPORT — VIRACRM RC2 (Builder B)

**Date:** 2026-12-12 (UTC) · **Session:** arena/0bb4a5cc-maryam-roshan
**Artifact:** `viracrm-1.0.0-99e3939bfdd6.zip` — sha256 `4d191cf1831b836687c04d5825d2846af81366e7d5f5f9d14490a10e89927a3611` (official, preserved, never renamed or overwritten)

## ⛔ STOP — RELEASE NOT CLOSED

Three critical gates remain **blocked by missing external resources**, not by test failures:

| Critical gate | Blocked on | Can this sandbox unblock it? |
|---|---|---|
| **G-2 — MySQL 8.x verification** | An actual MySQL 8.x instance (schema/FK/migration/seeder/transaction/index/backup-restore/charset testing) | **No** — see §2 for the environment probe |
| **G-3 — infrastructure TLS** | A real staging domain + certificate (dig / openssl s_client / chain / renewal) | **No** — no domain assigned; egress allowlist blocks arbitrary TLS |
| **G-6 — cPanel staging** | cPanel access, URL, credentials, hosting admin | **No** — none ever provided; nothing may be claimed installed |

Per mission rules: no gate is bypassed, no compatibility is claimed without testing, and **no production deployment occurs without explicit management approval**. The remaining work is listed in §7 (hosting dependencies) and §8 (deployment instructions to execute once unblocked).

---

## 1. Final gate scorecard

| Gate | State | Evidence |
|---|---|---|
| G-1 Builder B identity | **PASS** | Official zip sha matches shipped record; denylist verify = 0 leaks; Builder A unused |
| G-2 MySQL 8 + backup chain | **BLOCKED** | Environment probe (§2): no MySQL 8 obtainable. Harness on MariaDB: 14/17 (2 defects, 1 skip) — not a MySQL 8 result |
| G-3 TLS (real domain) | **App-layer PASS · infra BLOCKED** | Evidence matrix §3 |
| G-4 package verification | **PASS** | 66 tables · 27 files · 27/27 hashes · tamper detected · source absent |
| G-5 Composer lifecycle | **PARTIAL — 1 item network-blocked** | §4: all offline commands green; `composer update --lock` provably requires packagist |
| G-6 cPanel staging | **PREPARED · NOT EXECUTED** | §5: 14-item pre-install verification form ready; no access exists |
| Local quality bar | **GREEN** | tests **59/59 · 2,511 assertions** (real intl) · backup-hardening **16/16** · pdf-flow **44/44** · PDF acceptance **16/16** · PDF vectors **14/14 + behavioral ALL PASS** (§6) · extract+boot **25 checks, 0 failed → READY** |

---

## 2. MySQL 8 verification (G-2) — BLOCKED, nothing claimed

**What was tested in this environment (probe evidence):**

| Probe | Result |
|---|---|
| `which docker podman mysqld mysql` | none present |
| `/usr/sbin/mysqld`, `/usr/bin/mysqld` | absent |
| `apt-get update` (with sudo) | **connection failed** to deb.debian.org (egress allowlist) — cannot install `mysql-server-8.0` |
| Only database server available | `mysqld Ver 10.11.20-MariaDB` (staging instance built earlier) |
| MySQL 8 binary sources (mysql.com, Docker registries) | outside the sandbox egress allowlist (github/pypi/npm only) |

**Therefore: MySQL 8 compatibility is NOT claimed.** The MariaDB compatibility validator (`tools/checks/mysql-compatibility.php` refusal path) was **not bypassed or patched** — the product’s refusal to accept a MariaDB dump banner (`MySQL dump` literal check) stands as-is and is reported as Finding 2.

**What ran anyway (MariaDB 10.11 — informative only, NOT a G-2 pass):** harness `17 areas · 14 PASS · 2 FAIL · 1 SKIP` (`/tmp/g2_harness_run1.log`):

1. **FAIL `migrations-from-empty` (errno 150)** — **Finding 1 (product defect):** `project_assignments` (`…000400`) has an FK to `employees`, created only in `…000600`. Blocks fresh full-migration runs on any strict-FK database.
2. **FAIL `app-crud`** — harness snippet lacks the `autoload` require that the product’s own `bootstrap/app.php` provides (test-harness gap, not product).
3. **SKIP `backup-on-mysql`** — **Finding 2:** `vira:backup` requires the literal `MySQL dump` header; MariaDB emits `-- MariaDB dump`. Expected to pass on real MySQL 8 — **untested**. Validator not modified.

**G-2 unblock requirements (exact):** an x86_64 MySQL 8.x environment matching target hosting (or hosting/staging access), with the ability to run, verbatim:

```
DB_CONNECTION=mysql DB_DATABASE=_vira_mysql_probe_<ts> php tools/checks/mysql-compatibility.php   # all 23 checks, zero skips
php artisan vira:backup --path=<outside-docroot> && php artisan vira:backup --verify <file>.vbk1  # 7 gates
php artisan vira:restore --file=<file>.vbk1 --database=<independent-db>                          # row counts reconcile
```

plus the listed schema items: FK creation order, migration execution, seeder execution, transaction behaviour, indexes, backup/restore, character encoding/collation — and the harness’s self-declared uncovered items must be recorded in `docs/PRODUCTION_READINESS.md §3`.

**Formally requesting:** an authorized MySQL 8.x test environment (or hosting access). Until then G-2 stays BLOCKED.

---

## 3. G-3 evidence matrix — application layer vs hosting infrastructure

Source: `docs/ACCEPTANCE_PROCEDURE_G3_TLS.md`, `docs/TLS_PROXY_ACCEPTANCE.md`.

| # | Check | Layer | Status | Where / what is needed |
|---|---|---|---|---|
| 1 | Trusted proxy handling, `Secure` cookies, app-emitted HSTS behaviour, proxy headers | **Application** | ✅ **PASS** (TLS-C executed for real; TLS-F logic) | Done in sandbox |
| 2 | CSP / HSTS / security headers, exact-419 CSRF, login flow, PDF security, `.env` protection, permissions | **Application** | ✅ **PASS** (acceptance record; suite 59/59, pdf-flow 44/44 re-confirmed this session) | Done in sandbox |
| 3 | G-3-1 DNS: A/AAAA/www records, propagation across resolvers | **Infrastructure** | ⛔ BLOCKED | Needs staging domain + `dig` output |
| 4 | G-3-2 TLS handshake: 1.2/1.3 ok, `ssl_verify_result=0`, TLS 1.0/1.1 rejected | **Infrastructure** | ⛔ BLOCKED | Needs live endpoint |
| 5 | G-3-3 Certificate chain: leaf→intermediate→root, verify=0 | **Infrastructure** | ⛔ BLOCKED | Needs real CA cert (self-signed insufficient) |
| 6 | G-3-4 SNI: correct cert per name, safe default | **Infrastructure** | ⛔ BLOCKED | Needs live endpoint |
| 7 | G-3-5 HTTP→HTTPS redirect (301/308, path preserved); HSTS enablement last, small max-age on staging | **Infrastructure** | ⛔ BLOCKED | Needs live endpoint |
| 8 | G-3-6 Cert validity >30 days, renewal method documented, **a real renewal tested**, expiry warning | **Infrastructure** | ⛔ BLOCKED | Needs cert panel + test renewal |

**Rule restated:** application-layer PASS is **not** server security. G-3 passes only when all six infrastructure clauses carry captured command output from a real staging domain.

---

## 4. Composer verification (G-5) — 6 of 7 items green, 1 network-blocked

**Environment (all verified this session):**

| Requirement | Result |
|---|---|
| Real `PHP_BINARY` (native, non-empty) | ✅ `PHP_BINARY=/home/user/local/bin/php` (8.4.28; target line 8.2/8.3 — see note) |
| Verified native PHP executable | ✅ `/home/user/local/bin/php` — intl/ICU 76.1, pdo_mysql, mysqli, sqlite3, pdo_sqlite, zip, phar |
| Composer 2.x | ✅ 2.7.7 |
| Platform requirement checks | ✅ `composer check-platform-reqs` → all `success` |
| Autoload generation | ✅ `composer dump-autoload -o` → **4,396 classes** |
| Composer event execution | ✅ `composer run-script post-autoload-dump` → exit 0 (runs package discovery) |
| Package discovery | ✅ `php artisan package:discover` → exit 0 |
| `composer install` (clean vendor) | ✅ done earlier — 81 packages, `installed.json` merged back (the stripped lock lost it) |
| `post-create-project-cmd` | ✅ exit 0 (pty; inner migrate stops at Finding 1) |
| **Correct `composer.lock`** (`composer update --lock`) | ⛔ **BLOCKED — network** |

**Block proof (no manual lock alteration, lock untouched):**

- `curl https://repo.packagist.org/packages.json` → `curl: (35) SSL_ERROR_SYSCALL` (egress allowlist)
- `COMPOSER_DISABLE_NETWORK=1 composer update --lock` → `Network disabled, request canceled: https://repo.packagist.org/packages.json`
- `git status composer.lock` after both attempts → **clean** (no partial write, no hand edit)

**Exact residual defect:** `composer validate --strict` exits 2 with (a) content-hash mismatch (`84d94cf70615fb88488180e98d89b2cc`) and (b) 7 `require-dev` packages absent from the lock (faker, pail, pint, sail, mockery, collision, phpunit — the committed RC2 lock has 81 prod / 0 dev packages). Fix = run `composer update --lock` (or the sanctioned equivalent) **in a network-enabled environment**, then re-run `validate --strict` → install → acceptance. **Composer.lock was not manually altered and no script execution was faked.**

**Formally requesting:** an authorized network-enabled environment (packagist reachability) to close the last G-5 item.

*Note:* PHP 8.4.28 is the sandbox runtime; hosting targets 8.2/8.3 — platform-reqs green here must be re-confirmed on the hosting PHP (§5).

---

## 5. cPanel environment verification (G-6) — prepared, pending access

**Status: NOT INSTALLED. No cPanel, URL, or domain was available; nothing below is claimed executed.** The 14-point pre-install verification form (from `docs/cpanel-production-checklist.md`) is ready to be filled on first access:

| # | Pre-install fact to capture | Status |
|---|---|---|
| 1 | cPanel version | ⏳ PENDING access |
| 2 | PHP **web** version (8.2/8.3) | ⏳ PENDING |
| 3 | PHP **CLI** version + absolute path (for cron) | ⏳ PENDING |
| 4 | Native `ext-intl` (EasyApache) — **missing → STOP, request install, never stub** | ⏳ PENDING |
| 5 | All Composer platform requirements on that PHP | ⏳ PENDING |
| 6 | Database server **and exact version** (MySQL 8.x expected) | ⏳ PENDING |
| 7 | SSH/Terminal availability | ⏳ PENDING |
| 8 | Composer availability (or uploaded `composer.phar`) | ⏳ PENDING |
| 9 | Domain document root resolves to `…/vira-crm/public` | ⏳ PENDING |
| 10 | SSL status (real CA cert, not self-signed) | ⏳ PENDING |
| 11 | Cron Jobs availability (native PHP CLI absolute paths) | ⏳ PENDING |
| 12 | Storage permissions (no 777; `.env` 600 outside public) | ⏳ PENDING |
| 13 | Account resource limits (memory/entries/CPU) | ⏳ PENDING |
| 14 | `/.env` answers **404/403** after install | ⏳ PENDING (post-install check) |

**Architecture rules already encoded in `docs/CPANEL_INSTALLATION_GUIDE.md` (will be enforced):** private app directory outside the document root; **never** `.env`, `vendor`, `storage`, `database`, or backups under a publicly served directory; separate **staging database with a least-privilege user and no production privileges**; `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` generated once; no `chmod 777`; no `composer update` on the host (lock preserved); cron with absolute native PHP CLI paths; **no testing against production, ever**.

---

## 6. PDF verification (final) — preserved + extended, ALL PASS

**Preserved prior results:** pdf-flow **44/44**, verify-pdf-acceptance **16/16**, fixtures generated by the product’s own `PdfEngine::renderProtected()`.

**New this session (independent Python re-derivation + behavioral checks):**

1. **Same algorithm, deterministic vectors — 14/14 identical.** Python implements the documented formula from `docs/PDF_SECURITY_POLICY.md §3.2` alone (`base32(HMAC-SHA256(key, "pdf:v1:<type>:<id>"))[0:20]`, 4-char groups); PHP emits via `PdfPassword`. Two synthetic fixture keys × seven (type, id) pairs — all raw and grouped values match, including the cross-session known vector `contract/4242 → 3COY-B5ZV-P5ID-KUTN-FAGP`. **Keys used are public test fixtures (`str_repeat('K')`/`sha256('rc2-vector-test')`) — no real user password appears anywhere.**
2. **Correct password opens the document** ✅ (pypdf decrypt ≠ 0).
3. **Wrong password is rejected** ✅ (decrypt returns 0 / `PasswordError`).
4. **No recoverable sensitive plaintext:** without the password, extraction raises `FileNotDecryptedError` (zero text); raw bytes contain neither the Latin marker nor the Persian heading; `/Encrypt` present; control scan finds the marker in the plain PDF (technique validated).
5. **Persian RTL content correct:** after decryption the heading `سند محرمانهٔ آزمون` extracts intact — comparison passes under NFKC + hamza/teh-marbuta normalization (mPDF outputs shaped presentation forms + composed `ۀ` U+06C0; content is identical). The confidential marker is readable **only after** decryption.

Evidence scripts: `/tmp/rc2_pdf_vectors.php`, `/tmp/rc2_pdf_verify.py` (rerun: `PATH=/home/user/local/bin:$PATH python3 /tmp/rc2_pdf_verify.py`).

---

## 7. Security status

- Suite **59/59 · 2,511 assertions** with **real ext-intl** (no stubs); backup/restore hardening **16/16** (AES-256-GCM at rest, 7.99 bits/byte, tamper/wrong-key refused **and audited**, 65 tables reconciled on restore, shared fixture untouched).
- Builder B denylist: **0 leaks** (no `.env` anywhere incl. vendor fixtures, no tests/, no private audits, no OPEN_DECISIONS, no root phpunit.xml, no credentials/backups/dumps).
- Production isolation: staging probes only; `frdsgais_maryam` access **denied** from every probe; no production writes, no DNS changes, no refunds, no config edits on any host.
- No passwords/keys requested or written into logs or reports; keys generated in place, never printed. Outbound notifications remain suppressed (non-delivery log provider).
- Product findings remain **open, unpatched** (deliberately): Finding 1 (migration FK order), Finding 2 (MariaDB dump banner). Validators were not tampered with.
- Post-RC2 changes: **tooling only**, in denylisted paths (`docs/tools/php-cli.mjs` native switch, `tools/checks/verify-pdf-acceptance.py` spec sync) — committed as `5be93ed` on the VIRACRM session branch. **No shipped source changed → no new version required; official RC2 artifact preserved byte-for-byte.**

## 8. Remaining hosting dependencies & final deployment instructions

**Dependencies (in order):**
1. **Network-enabled environment** → run `composer update --lock`, `composer validate --strict` (must exit 0), clean `composer install`, re-run suite → close G-5.
2. **MySQL 8.x test environment** → full §2 command set → close G-2 (Findings 1–2 dispositioned by management first: migration fix = new artifact + full re-acceptance; banner policy = MySQL-8-only vs product fix).
3. **cPanel staging access + domain** → fill §5 form (items 1–13), then install per `docs/CPANEL_INSTALLATION_GUIDE.md`: upload official zip → extract outside docroot → `.env` (600, production flags, APP_KEY once) → least-privilege staging DB → `composer install --no-dev` (lock untouched) → `php artisan migrate --seed`-equivalent per guide → `php artisan vira:install-check` (must be READY) → cron with absolute CLI paths → verify item 14 (`/.env` 404/403) → run the 14-item checklist with evidence cells.
4. **G-3 on that URL** → execute the six clauses of `docs/ACCEPTANCE_PROCEDURE_G3_TLS.md`, capturing command output (real CA cert; test one real renewal; keep staging HSTS `max-age` small until all clauses pass).
5. Two rollback procedures rehearsed: code (previous zip/`public` tree + `migrate:rollback` for the failed release only) and DB (`vira:restore` from a verified `.vbk1` into an independent DB first — a real restore rehearsal is mandatory before any production reliance).

**Deployment rule:** staging passes everything → report results → **explicit management approval** → only then production. This report claims **no installation**; the actual staging URL has never been tested because it does not yet exist.

**STOP:** G-2, G-3 (infra), and G-6 remain blocked pending the resources in §8.1–8.3. Release stays **open**; RC2 artifact stays **preserved**; production stays **untouched**.
