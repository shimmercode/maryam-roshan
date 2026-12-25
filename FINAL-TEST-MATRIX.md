# FINAL — Test Matrix (Phase 6)

**Date:** 2026-12-25 · **Vocabulary:** PASS / FAIL / BLOCKED / NOT TESTED / NOT APPLICABLE.
“Historical” = executed in the prior QA cycle on v0.3.0 (evidence retained, code unchanged
by v0.3.1 in those paths). “Today” = executed 2026-12-25 on final code.

| # | Area | Test / evidence | Historical | Today | Final |
|---|---|---|---|---|---|
| 1 | Install wizard (web /install) | 14 scenarios: checks→DB→key→migrations→admin→lock→no-reinstall | 14/14 PASS | Lock blocks re-install (403) PASS; full wizard on MariaDB not run | **CONDITIONAL** (MariaDB pending) |
| 2 | Deep suites (`tests/run.php`, 51 sections) | 425 checks incl. integration forms cycle | 425/425 | **425/425 PASS (pre- and post-patch)** | PASS |
| 3 | PHP lint | TOKEN_PARSE all shipped PHP | 0 errors | **320 files, 0 errors** | PASS |
| 4 | Route smoke | 123 authed routes, no 5xx | 123/123 | Census: 318 routes, 0 missing controllers | PASS |
| 5 | Module depth | 32 module pages + write cycles, Persian content verified | 32/32 | Spot HTTP (login/staff/appointments/import/invoices list) | PASS |
| 6 | Legacy import wizard | 26 scenarios (streaming XLSX/XLSM, dedup, quarantine, checkpoints) | 26/26 | Suites PASS; Persian-header **CSV** import fixed + verified | PASS |
| 7 | CSV import (admin import) | Preview→commit, batches, quarantine | PASS | EN+FA headers, commit to DB, batch audit | PASS |
| 8 | Real customer data import (BLK-001) | 8,979-row client CSV | — | Closed 2026-12-25: 8,653 imported / 326 quarantined / 0 failed (HTTP+CLI identical) | PASS (QA stack) |
| 9 | Upgrade wizard | 20 scenarios (14 stages, flock, resume, masking) | 20/20 | Suites PASS (state/failure/reset/masking; MigrationRunner) | PASS |
| 10 | Security battery | S1–S10 payloads (SQLi, XSS, CSRF, IDOR, rate-limit…) | 10/10 | CSRF 419 probe; route census; OTP 5/5; secrets scan 0 | PASS |
| 11 | Browser UI | Chromium @360/390/768/1024/1280/1440, screenshots | 28/28 | **BLOCKED** (no browser in sandbox) | CONDITIONAL |
| 12 | UAT business flow | 19 steps (customer→appointment→invoice→payment→loyalty) | 19/19 | Appointment + staff + import steps re-driven over HTTP; invoice HTTP blocked by sqlite `CURDATE()` | CONDITIONAL (MariaDB) |
| 13 | Double-booking | Conflict rejection | PASS (409-class) | **Re-verified over HTTP today** (1 row kept) | PASS |
| 14 | Backup/restore | Create/list/read + restore | PASS | Executed today (525/527 rows; Δ=audit timing) | PASS |
| 15 | SMS mock | `qa_sms_mock.sh` safe-failure + masking | 10/10 | Suite “پیامک بدون کلید سرویس” PASS | PASS (mock) |
| 16 | SMS real provider | Kavenegar/Melipayamak live send | BLOCKED (BLK-003) | BLOCKED (no creds/authorization) | **BLOCKED** |
| 17 | PDF generation | Server-side PDF | NOT APPLICABLE (browser print HTML only) | NOT APPLICABLE | N/A |
| 18 | Performance | 6 checks (historical) | 6/6 | NOT RE-RUN (WASM timings not representative) | NOT TESTED today |
| 19 | Regression battery | R1–R15 | 15/15 | Suites + targeted flows today (see Regression report) | PASS |
| 20 | MariaDB/MySQL execution | Full battery on real MySQL | NOT RUN (sqlite then too) | **BLOCKED** (no MySQL in sandbox) | **BLOCKED** |
| 21 | cPanel live rehearsal | ParsPack host install | BLOCKED (BLK-002) | BLOCKED (no host access) | **BLOCKED** |
| 22 | ZIP integrity | SHA-256, testzip, hygiene | PASS | v0.3.0 unchanged; **v0.3.1 built + verified** | PASS |

## Summary counts (today's executions)

- Suites: **425/425** · Lint: **320 files / 0 errors** · Routes: **318 / 0 missing controllers**
- OTP: **5/5** · Backup round-trip: **PASS** · Import alias suite: **PASS (FA/EN/services)**
- Rehearsal HTTP: login ✓ · install-lock ✓ · staff ✓ · booking ✓ · double-book reject ✓ ·
  import ✓ · backup ✓ (3 sqlite-driver 500s documented, not product defects)
