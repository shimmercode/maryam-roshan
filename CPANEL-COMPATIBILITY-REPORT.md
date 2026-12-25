# CPANEL — Compatibility Report (Phase 8)

**Date:** 2026-12-25 · **Host target:** ParsPack cPanel (planned purchase; not yet available)

## Verdict: CONDITIONAL — statically compatible, not yet proven on a live host

No live cPanel/MariaDB test was possible in this sandbox (**BLK-002**). Everything below
separates *verified from the shipped artifacts* from *must-confirm-on-host*.

## 1. Verified from shipped artifacts

| Item | Evidence |
|---|---|
| PHP version floor | Installer + `INSTALL.md`: PHP 8.2+; no host-specific pin (the old `ea-php83` pin was removed, CR-14) |
| Required extensions enumerated | `InstallerService`: `pdo_mysql`, `mbstring`, `json`, `fileinfo`, `openssl` required; `gd` optional; wizard blocks install if a required one is missing |
| DB engine assumptions | MariaDB 10.6+/MySQL 8, utf8mb4; shipped SQL executes cleanly (154 tables via translation; MySQL dialect throughout) |
| `.htaccess` limits | `public/.htaccess` sets `upload_max_filesize 32M` / `post_max_size 40M` (BUG-001 fix) — effective under mod_php/EA PHP; under PHP-FPM must be mirrored in cPanel PHP options |
| Document-root contract | Only `public/` is web-exposed; `storage/*` ships deny guards (`.htaccess` + `index.html`); uploads never executed (`RewriteCond` block, `public/.htaccess:31-35`) |
| Installer flow | Checks → DB config → APP_KEY → migrations → admin → URL → `installed.lock` → self-disable (403 re-visit verified today) |
| No build step | No Composer/Node/SSH required; `vendor/` included in ZIP |
| Cron entry points | `cron/reminders.php`, `cron/daily.php` (CLI-only guard, non-zero exit on failure) |
| Session hardening | HttpOnly + SameSite=Lax always; Secure flag follows HTTPS |

## 2. Must-confirm on the real ParsPack host (BLK-002 checklist)

1. **MariaDB execution of the dashboard/customer-detail/invoice flows** — these use valid
   MySQL-only SQL (`GROUP_CONCAT … SEPARATOR`, `CONCAT`, `NOW()`, `CURDATE()`,
   `DATE_FORMAT`) that returns 500 under the SQLite QA driver used here. Expected to pass
   on MariaDB; must be clicked through on a staging subdomain before go-live.
2. **`php_value` acceptance** — if the host runs PHP-FPM, `.htaccess` php_value lines are
   ignored: set 32M/40M (and memory/time) in cPanel's PHP selector instead, then confirm
   via the import preflight readout.
3. **LiteSpeed vs Apache quirks** — rewrite rules use standard mod_rewrite equivalents;
   confirm `/admin/...` deep links and the `/install` route behave after install.
4. **Actual table count & integrity stage** — the upgrade wizard expects the full schema;
   confirm `legacy_import_batches` etc. exist after the chosen install path (§3 of the
   Installation Guide), including the `upgrade_*.sql` files in the manual path.
5. **File permissions ownership** — `storage/` writable by the PHP handler user; backup
   files written `0600`.
6. **Cron availability** on the purchased plan; otherwise reminders/daily jobs silently
   stop (app degrades gracefully, but appointment reminders would not send).
7. **Native-PHP bcrypt sanity** — `config/auth.php` uses `PASSWORD_BCRYPT` (int 1 on
   native PHP; the WASM runtime's string form is a sandbox artifact, DEF-07).
8. **HTTPS termination** — confirm the `Secure` cookie flag and `APP_URL` https scheme;
   session behaviour behind the host's TLS terminator.

## 3. Rehearsal evidence available today (development tier)

From the exact delivered ZIP (SHA-256 `25a4dd62…`): clean extract → schema build (154
tables) → admin + install-lock via app code → login/CSRF/session → staff create →
appointment create + double-booking rejection → Persian-header import commit → backup.
All PASS except the three sqlite-driver artifacts in §2.1. Full log in `FINAL-QA-REPORT.md` §5.

## 4. Bottom line

Nothing in the shipped artifact is cPanel-incompatible by inspection. The release is
**ready to install on ParsPack**; production sign-off requires the §2 checklist executed
on the real host (staging first). Until then: **CONDITIONAL (BLK-002)**.
