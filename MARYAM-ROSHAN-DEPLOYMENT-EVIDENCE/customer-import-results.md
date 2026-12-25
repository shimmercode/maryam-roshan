# Real customer data import — evidence (BLK-001 closure round, 2026-12-25)

Real owner files received (`google_drive` enabled; files supplied directly —
no Drive search performed). All processing inside the sandbox; **no customer
data was committed, printed in full, or sent to any external service**.
Reports below contain aggregates and masked values only.

## Method

- Artifact: immutable `MaryamRoshan-Full-Release-0.3.0.zip` (SHA-256 `3f066a48…c87f99`) — extracted to a scratch copy; release ZIP/tag untouched.
- Runtime: shipped PHP 8.2 code via `@php-wasm/node` (PHP 8.2.33, mbstring/pdo_sqlite/openssl/zip present) on the app's built-in **sqlite driver** (its designated integration-test driver). Native MySQL/PHP binaries are unreachable from this sandbox (allowlisted network; release-asset TLS blocked; source build blocked by missing autoconf) — production-stack re-run is a deployment-time step (BLK-002).
- Schema: `database/schema.sql` + `modules/*.sql` + `seeds.sql` mechanically translated MySQL→SQLite and execution-verified (python sqlite3: **154 tables, 0 errors**). Dropped during translation (logged): 14 dynamic `PREPARE` blocks in `crm.sql`/`operations.sql`, 2 accounting `UPDATE…JOIN`s — none on the import path.
- Two independent import executions on fresh DBs: **(A)** real HTTP pipeline (login → `/admin/import/preview` → `/admin/import/commit`) via `PHPRequestHandler`; **(B)** CLI `ImportService::{parse,validateRows,commit}`. Identical results.

## Inputs (3 unique files; 2 byte-identical duplicate pairs discarded)

| File | Size | Rows | md5 (prefix) |
|---|---|---|---|
| کل مشتریان و تحلیل رفتار(1).csv | 685,385 B | 8,979 data | `43abad25` |
| ماتریس خدمات و قیمت_لیست کل خدمات.csv (+duplicate) | 33,490 B | 314 | `e444c512` |
| ماتریس خدمات و قیمت_لیست ناخن-چرکنویس.csv (+duplicate) | 14,999 B | 156 (header at row 3) | `9f351473` |

CSV encoding UTF-8+BOM, comma-delimited, no formulas (CSV), phones stored as
text (leading zero preserved), 0 Persian-digit phone numbers.

## Customers — source structure & validation

Columns: `شماره مشتری` (values are **mobile numbers**, 11-digit `09…`),
`شماره کارت`, `نام مشتری`, `اعتبار مشتری`, `L`, `R`, `F`, `M`, `امتیاز` (RFM).

Validation mirrors the app exactly (`Format::mobile` port; first+last name required):

| Outcome | Rows | Detail |
|---|---|---|
| **Imported (unique)** | **8,653** | split name at first space; mobile canonicalised |
| Quarantined — single-token name | 231 | one word only (3–10 chars, no ZWNJ separator): surname missing |
| Quarantined — no name | 88 | name cell empty |
| Quarantined — bad mobile | 6 | 4×10-digit non-`09…`, 1×1-digit, 1×8-digit |
| Quarantined — duplicate mobile | 2 | later row for an already-kept mobile (1 of them with a *different* name — possible shared phone / data error) |
| (1 row carries 2 reasons) | — | BAD_MOBILE + SINGLE_NAME |
| **Total** | **8,979** | 8,653 + 326 = 8,979 ✓ |

Source-only columns **not imported** (no app mapping in customer import; owner decision required):
- `شماره کارت`: 8,978×16-digit values, 8,977 distinct (1 duplicate), Luhn-valid only 24 → internal member-card IDs, not bank cards. **Excluded entirely (sensitive).**
- `اعتبار مشتری`: 8,835 parseable (8,162 zero, 3 negative, min −61,938,000, max 2,732,500), 144 unparseable. App wallets start at 0.00 — balance migration is a separate decision.
- `L/R/F/M/امتیاز` (RFM): L/R/F/M 100% parseable; امتیاز 8,879/8,979. App computes behaviour from appointments — historical RFM not carried over.

## Customers — import results (both executions identical)

| File | Parsed | New | Updated | Failed |
|---|---|---|---|---|
| part 1 (≤4,500 rows/file) | 4,500 | 4,500 | 0 | 0 |
| part 2 | 4,153 | 4,153 | 0 | 0 |

Independent DB verification: `customers=8,653`, `COUNT(DISTINCT mobile)=8,653`,
`customer_loyalty=8,653`, `wallet_accounts=8,653`, `customer_notes=8,653`
(each note = `SRC-ROW:<source line>` provenance), `import_batches` = 4500/4500/0 and 4153/4153/0,
quarantined mobiles present in DB: **0**. UI: customers list 200 with imported `MR-…` codes visible.
Detail page returns 500 **on the sqlite QA driver only** — `CustomerRepository::appointments()` uses
MySQL `CONCAT` / `GROUP_CONCAT(… SEPARATOR …)` (valid on production MySQL); re-verify on MySQL at deployment.

## Services matrix — validation & import

The matrices are staff×service matrices (19 staff), weekday schedule cells mostly empty.
Forward-filled main category (merged-cell export style). Nail draft is a pure subset (0 new services).

- **85 distinct services**, **8 categories**: خدمات مو، خدمات ابرو، خدمات اصلاح صورت، خدمات ناخن، مژه، میکاپ، آرایش دایم، وَکس بدن. Multi-category conflicts: 0.
- **Prices: only 6 of 85 services carry any price** (all in `قیمت (نرمال)` as ranges; اکونومی/وی‌آی‌پی/تومان columns 100% empty). Imported at lower bound: مانیکور خیس 8,900,000 *(source range inverted: «از 8900000 الی 1290000» — probable typo, owner to confirm)*, وَکس فول بادی 2,500,000, وَکس بیکینی 900,000, وَکس زیربغل 800,000, وَکس پا 900,000, وَکس دست 900,000 (تومان). Remaining **79 imported at 0.00 — owner must set prices in-app before selling**.
- Durations parsed from Persian text («حدود ۱ ساعت و ۳۰ دقیقه» etc.; «نیم ساعت»→30): 80/85 priced from source; 5 services have no duration anywhere (بافت، براشینگ، دم اسبی، شینیون، کرلی) → app default 60 applied.
- Import: **85 new / 0 updated / 0 failed** (HTTP + CLI). DB `services=96` (85 + 11 seeded), priced>0 = 17 (6 matrix + 11 seeded).
- Categories: seeded 5 + matrix 8 pre-inserted = 13 rows with name duplicates (خدمات مو، میکاپ twice; ناخن/خدمات ناخن and اصلاح و ابرو/خدمات ابرو near-duplicates) → owner cleanup recommended (harmless for import).

## App findings (for a future patch release — v0.3.0 NOT modified)

1. **BUG-IMP-001 (UX, high):** the import UI documents Persian column titles (نام، نام خانوادگی، موبایل…), but `ImportService::parse()` keys rows by raw headers and `validateRows()` requires **English field-name headers** (`first_name,last_name,mobile,…`). Only the downloadable template has the correct headers. A Persian-header file imports **0 rows (all invalid)**. Reproduced live this round. Fix in a patch release (accept labels in `parse()` or correct the UI text).
2. `parse()` caps at **5,000 rows/file** → chunk larger files (this round: 4,500/file). Document in the runbook.
3. Duplicate mobiles *within one file* pass validation then fail one-by-one at commit (DB unique) — pre-deduping at validate time would give a cleaner report.

## Residual owner actions (do not block the verified import; block using the affected data)

1. Supply surnames for 231 single-token + names for 88 blank rows (319 customers) → re-import those rows.
2. Confirm/fix the 1 conflicting duplicate-mobile pair and the مانیکور خیس price range.
3. Set prices for 79 services; durations for 5 services; merge duplicate categories.
4. Decide on credit balances, card IDs, and RFM history migration (excluded above).
5. Approve BUG-IMP-001 fix in a separately-versioned patch release.

Reproduction tooling: `qa-tools/blk001/` (inputs and DBs never leave the sandbox).
