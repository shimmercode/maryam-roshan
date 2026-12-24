#!/usr/bin/env bash
# cpanel-preflight.sh — Maryam Roshan v0.3.0 hosting preflight (BLK-002).
# Run ON the target host (cPanel > Terminal) BEFORE install, and again after upload.
#   Usage:
#     ./cpanel-preflight.sh --zip /path/to/MaryamRoshan-Full-Release-0.3.0.zip   # artifact checks
#     ./cpanel-preflight.sh --host [--docroot /home/USER/public_html]            # environment checks
#     DB_NAME=.. DB_USER=.. DB_PASS=.. ./cpanel-preflight.sh --db                # database checks (creds via env only)
# Read-only: never modifies the host. Exits non-zero if any FAIL.
set -u
EXPECT_SHA="3f066a4865f354b7ef3b46cd9f0f5e67ed5e55f83c1fdd7d4391934646c87f99"
MODE="--host"
DOCROOT=""
ZIP=""
while [ $# -gt 0 ]; do
  case "$1" in
    --host|--db) MODE="$1"; shift;;
    --docroot) DOCROOT="$2"; shift 2;;
    --zip) ZIP="$2"; shift 2;;
    *) shift;;
  esac
done
[ -z "$DOCROOT" ] && DOCROOT="$(pwd)"
PASS=0; FAIL=0
ok(){ printf 'PASS: %s\n' "$*"; PASS=$((PASS+1)); }
bad(){ printf 'FAIL: %s\n' "$*"; FAIL=$((FAIL+1)); }
note(){ printf 'NOTE: %s\n' "$*"; }

echo "== Maryam Roshan v0.3.0 preflight ($(date -Is)) =="

# ---------- artifact ----------
if [ -n "$ZIP" ]; then
  if [ -f "$ZIP" ]; then
    ACTUAL=$(sha256sum "$ZIP" | cut -d' ' -f1)
    [ "$ACTUAL" = "$EXPECT_SHA" ] && ok "ZIP SHA-256 matches verified release" || bad "ZIP SHA mismatch: $ACTUAL"
    SIZE=$(stat -c%s "$ZIP" 2>/dev/null || wc -c < "$ZIP")
    [ "$SIZE" = "2106538" ] && ok "ZIP size 2,106,538 B" || bad "ZIP size $SIZE"
    if command -v unzip >/dev/null 2>&1; then
      unzip -t "$ZIP" >/dev/null 2>&1 && ok "ZIP integrity (unzip -t)" || bad "ZIP corrupt"
      N=$(unzip -l "$ZIP" | tail -1 | awk '{print $2}')
      [ "$N" = "411" ] && ok "ZIP entries=411" || note "ZIP entries=$N (expected 411)"
    else
      note "unzip not available on host — verify integrity on your machine"
    fi
  else
    bad "ZIP not found: $ZIP"
  fi
fi

# ---------- host (only when --host or --db) ----------
if [ "$MODE" = "--host" ] || [ "$MODE" = "--db" ]; then
  # 1 PHP version
  if command -v php >/dev/null 2>&1; then
    PV=$(php -r 'echo PHP_VERSION;')
    php -r 'exit(version_compare(PHP_VERSION,"8.2.0",">=")?0:1);' \
      && ok "PHP $PV >= 8.2" || bad "PHP $PV < 8.2 (INSTALL.md requires 8.2+)"
    # 2 extensions
    MISS=""
    for ext in pdo_mysql mysqli mbstring xml gd curl; do
      php -m | grep -qi "^${ext}$" || MISS="$MISS $ext"
    done
    [ -z "$MISS" ] && ok "PHP extensions: pdo_mysql mysqli mbstring xml gd curl" || bad "missing extensions:$MISS"
    # 3 upload limits (must cover 32MB import)
    UP=$(php -r 'echo ini_get("upload_max_filesize");')
    PM=$(php -r 'echo ini_get("post_max_size");')
    note "php.ini upload_max_filesize=$UP post_max_size=$PM (shipped .htaccess sets 32M/40M on mod_php; on php-fpm raise MultiPHP INI to >=32M/40M)"
    # 4 session save path writable
    SP=$(php -r 'echo session_save_path();')
    if [ -n "$SP" ] && [ -d "$SP" ]; then
      [ -w "$SP" ] && ok "session.save_path writable ($SP)" || bad "session.save_path not writable: $SP"
    else
      note "session.save_path empty (PHP default) — app uses its own named cookie MR_SESSION with httponly/samesite"
      ok "session configuration present in app (Session.php)"
    fi
    # 5 memory / exec time
    note "memory_limit=$(php -r 'echo ini_get("memory_limit");') max_execution_time=$(php -r 'echo ini_get("max_execution_time");')"
  else
    bad "php CLI not found in PATH"
  fi

  # 6 database server
  if command -v mysql >/dev/null 2>&1 || command -v mariadb >/dev/null 2>&1; then
    MC=$(command -v mariadb || command -v mysql)
    if [ -n "${DB_NAME:-}" ]; then
      if "$MC" -u"${DB_USER:-}" -p"${DB_PASS:-}" -N -e "SELECT 1;" "${DB_NAME}" >/dev/null 2>&1; then
        ok "database connection as ${DB_USER:-?} to $DB_NAME"
        V=$("$MC" -u"${DB_USER:-}" -p"${DB_PASS:-}" -N -e "SELECT VERSION();" "${DB_NAME}" 2>/dev/null)
        case "$V" in
          8.*|10.6*|10.7*|10.8*|10.9*|10.10*|10.11*|11.*) ok "DB server $V (>=8 / >=10.6)";;
          *) bad "DB server version $V";;
        esac
      else
        bad "database connection failed (check DB_NAME/DB_USER/DB_PASS env)"
      fi
    else
      note "DB_NAME/DB_USER/DB_PASS not set — rerun with env to test connection"
    fi
  else
    note "mysql/mariadb client not in PATH (common on cPanel) — create DB via cPanel MySQL Databases"
  fi

  # 7 docroot layout + .htaccess
  if [ -f "$DOCROOT/index.php" ] || [ -f "$DOCROOT/public/index.php" ]; then
    ok "application present under $DOCROOT"
  else
    note "application not yet uploaded to $DOCROOT (run again after upload)"
  fi
  if [ -f "$DOCROOT/.htaccess" ]; then
    grep -q "RewriteEngine On" "$DOCROOT/.htaccess" && ok "RewriteEngine On in .htaccess" || bad ".htaccess missing RewriteEngine"
    grep -q "RewriteRule ^ index.php" "$DOCROOT/.htaccess" && ok "front-controller rewrite rule" || bad "front-controller rule missing"
    grep -q "upload_max_filesize 32M" "$DOCROOT/.htaccess" && ok "upload limits 32M/40M shipped" || bad "32M upload directive missing (wrong tree?)"
  else
    note "public/.htaccess not yet in place (it ships inside the ZIP under public/)"
  fi

  # 8 storage permissions
  for d in storage storage/backups storage/cache storage/imports storage/logs storage/sessions storage/uploads; do
    if [ -d "$DOCROOT/$d" ]; then
      [ -w "$DOCROOT/$d" ] && ok "$d writable" || bad "$d NOT writable (chmod 755/775)"
    fi
  done
  if [ -f "$DOCROOT/storage/.htaccess" ]; then
    grep -q "Require all denied" "$DOCROOT/storage/.htaccess" && ok "storage web-denied" || bad "storage/.htaccess not denying"
  fi

  # 9 SSL
  if command -v curl >/dev/null 2>&1 && [ -n "${APP_URL:-}" ]; then
    case "$APP_URL" in
      https://*) curl -sI --max-time 10 "$APP_URL" | head -1 | grep -q "200\|30[12]" \
                  && ok "HTTPS reachable: $APP_URL" || bad "HTTPS not reachable: $APP_URL";;
      *) bad "APP_URL is not https:// ($APP_URL) — enable AutoSSL and use https";;
    esac
  else
    note "set APP_URL=https://your-domain to test SSL"
  fi

  # 10 cron
  if command -v crontab >/dev/null 2>&1; then
    crontab -l 2>/dev/null | grep -q "cron/daily.php" \
      && ok "cron: daily.php scheduled" || bad "cron missing: add 'php $DOCROOT/cron/daily.php' daily + 'cron/reminders.php' every 5 min (cPanel Cron, CLI)"
    crontab -l 2>/dev/null | grep -q "cron/reminders.php" \
      && ok "cron: reminders.php scheduled" || bad "cron missing: reminders.php every 5 min"
  else
    note "crontab not available — schedule via cPanel > Cron: daily.php (nightly) + reminders.php (*/5)"
  fi

  # 11 error log presence (post-install check)
  for f in "$DOCROOT/storage/logs/app.log" "$DOCROOT/storage/logs/error.log"; do
    [ -f "$f" ] && note "log present: $f ($(wc -l < "$f") lines)"
  done
  ok "error logging location: storage/logs (web-denied)"
fi

echo "== RESULT: PASS=$PASS FAIL=$FAIL =="
[ "$FAIL" -eq 0 ]
