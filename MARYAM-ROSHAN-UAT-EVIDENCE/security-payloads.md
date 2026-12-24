# Security payload tests — 2026-12-24 12:09:30 UTC
Target: http://127.0.0.1:8642 (local QA install, disposable DB)

PASS — S1 SQLi login rejected, no DB error leakage (HTTP 419)
PASS — S2 /admin unauthenticated -> 302
PASS — S3 /install -> 403 after install
PASS — S4 CSRF enforced on POST /admin/settings (HTTP 419)
PASS — S5 traversal filename contained/rejected (HTTP 419)
PASS — S6 no .php persisted under storage/imports
PASS — S7 public/.htaccess free of auto_prepend/auto_append/allow_url_include
PASS — S8 no .env/lock/backups/keys in ZIP listing
PASS — S9 bcrypt/argon hash stored
PASS — S10 rate limit kicks in (429 seen)
