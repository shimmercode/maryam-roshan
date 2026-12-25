# FINAL — cPanel Installation Guide (Phase 8)

**Target:** ParsPack (or any cPanel) shared/dedicated hosting · **Artifact:**
`MaryamRoshan-Final-Production-v0.3.1.zip`
SHA-256 `25a4dd629fdb3b4bc61d5972a818e259d3fa583bc40e05d0d76bb8551fc9866d`

> No live-cPanel claim is made by this guide. It is written against the shipped
> `INSTALL.md`, `InstallerService` requirements, and `.htaccess` files, and must be
> executed step-by-step on the real host (BLK-002). **Do not test on the live database** —
> rehearse on a staging subdomain first.

## 1. Host requirements (verify in cPanel → MultiPHP / Select PHP Version)

| Requirement | Value | Source |
|---|---|---|
| PHP | **8.2** (8.3 also acceptable; avoid host pin forcing) | `INSTALL.md`, installer checks |
| Extensions (required) | `pdo_mysql`, `mbstring`, `json`, `fileinfo`, `openssl` | `InstallerService::requirements()` |
| Extensions (optional) | `gd` (image processing), `xml`, `zip`, `curl` (import/SMS) | `INSTALL.md`; installer marks gd optional |
| Database | MariaDB 10.6+ or MySQL 8, utf8mb4 | `INSTALL.md` |
| Limits | `upload_max_filesize ≥ 32M`, `post_max_size ≥ 40M`, memory ≥ 256M preferred | `.htaccess` sets 32M/40M (`php_value` — needs mod_php or EA PHP handler; on PHP-FPM these are ignored → set in cPanel PHP options instead) |
| Web server | Apache/LiteSpeed with `.htaccess` | Root `public/.htaccess` rewrites to `index.php` |
| No SSH/Composer/Node needed | — | App is plain PHP; `vendor/` ships inside the ZIP |

## 2. Install — preferred path (web installer)

1. cPanel → **MySQL Databases**: create DB (e.g. `maryamroshan`), user, grant ALL. Note the
   prefixed names cPanel generates (usually `account_dbname`).
2. **File Manager** → upload `MaryamRoshan-Final-Production-v0.3.1.zip` into `public_html`
   (or a staging subdomain root), extract **in place**. The app expects the document root to
   be the `public/` folder:
   - Preferred: point the subdomain/vhost DocumentRoot at `…/public`.
   - If DocumentRoot must stay at the app root, the shipped root `.htaccess` denies direct
     access to non-public paths — verify afterwards that `…/config/`, `…/storage/` and
     `…/.env` return 403.
3. Permissions: `storage/` and `storage/*` writable by the web user (`755` dirs; files `644`).
   `storage/backups`, `cache`, `logs`, `sessions`, `imports`, `uploads`, `documents`,
   `exports` ship with `.htaccess`/`index.html` guards — keep them.
4. Open `https://your-domain/install`:
   requirements check → database form (host usually `localhost`, DB name/user/pass from
   step 1) → app key generation → migrations/seeds → first admin (mobile + password ≥ 8) →
   APP_URL → finish. The installer writes `storage/installed.lock` and disables itself
   (verified today: `/install` → 403 after install).
5. Log in at `/login` with the admin mobile. Change nothing else until §4 checks pass.

## 3. Install — manual path (equivalent SQL, if the wizard cannot run)

```bash
mysql -e "CREATE DATABASE maryam_roshan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
# in cPanel the names carry your account prefix; use those exact values in .env
for f in database/schema.sql database/seeds.sql database/upgrade_*.sql; do
  mysql --default-character-set=utf8mb4 maryam_roshan < "$f"
done
for f in database/modules/*.sql; do
  mysql --default-character-set=utf8mb4 maryam_roshan < "$f"
done
cp .env.example .env   # set DB_*, APP_KEY (base64 32-byte), APP_URL=https://…
```

Then create the first admin via the wizard's later steps or your admin tooling, and write
`storage/installed.lock` (JSON: `installed_at`, `version: "0.3.1"`) — or simply run the
web installer against the pre-built database.

> **Never drop `--default-character-set=utf8mb4`** when importing SQL by hand.

## 4. Post-install verification (deployment-day checklist)

- [ ] `/login` 200, wrong-password rejected, correct login → `/admin` **200** (dashboard —
      the one page that needs MariaDB `GROUP_CONCAT` verification; see Compatibility report)
- [ ] `/admin/customers` lists; open a customer detail (MySQL `CONCAT` path)
- [ ] Create customer → row in DB; create staff; book appointment; **repeat same slot → rejected**
- [ ] Create invoice + record payment (POS method) → invoice shows PAID/loyalty update
- [ ] Import: upload a small CSV **with Persian headers** (نام، نام خانوادگی، موبایل) →
      preview counts + commit + batch row; then the real client file in ≤4,500-row chunks
- [ ] Legacy wizard: first real client XLSX (staging only)
- [ ] Settings → Backup: create + download; restore drill on staging
- [ ] Browser pass at 360/390/768/1024/1280/1440 (screenshots; console clean)
- [ ] HTTPS enforced (Force HTTPS redirect); session cookie shows `Secure` on https
- [ ] `storage/` not web-accessible (403), `.env` not downloadable
- [ ] Cron (cPanel → Cron Jobs, every 5–15 min / daily as appropriate):
      `php /path/to/app/cron/reminders.php`, `php /path/to/app/cron/daily.php`
      (scripts refuse non-CLI execution and exit non-zero on failure)
- [ ] SMS: enter provider keys **only** in `.env` (never in UI-committed config), send one
      authorized test message (BLK-003) — do not bulk-send
- [ ] Off-host backup of the DB + `storage/backups` before go-live

## 5. Upgrade / rollback

- **Upgrade 0.3.0 → 0.3.1:** no migration. Replace files (keep your `.env` and `storage/`),
  version string updates via `config/app.php`; optionally run `/admin/system/upgrade`
  (it verifies integrity/backup and records the new version).
- **Rollback 0.3.1 → 0.3.0:** restore the previous file set; database unchanged
  (v0.3.1 made no schema changes). `database/rollback_0.3.0_wizards.sql` covers the
  0.3.0 wizard tables if a full downgrade is ever required.
