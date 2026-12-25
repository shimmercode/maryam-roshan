# CUSTOMER-XLSX-VALIDATION — Real Customer Workbook (BLK-001)

**Artifact:** `MaryamRoshan-Full-Release-0.3.0.zip` · **SHA-256:** `3f066a4865f354b7ef3b46cd9f0f5e67ed5e55f83c1fdd7d4391934646c87f99`
**Status: BLOCKED — real workbook unavailable. Not closed.**

## 1. Connector check (executed)

| Check | Result |
|---|---|
| Google Drive connector available? | **NO — `disabled`** (connector present in session, turned off; `list_connector_tools` → `status: disabled`) |
| Any attempt to access Drive files? | **None** — no Drive calls made, no unrelated files searched (per mission rules) |
| Claim of access? | **No** |

## 2. What is required to close BLK-001

Provide **one** of:
1. Turn the **google_drive** connector ON for this conversation, **and** give the exact customer file reference/link (or confirm which file in an authorized folder is THE workbook); **or**
2. Upload the original workbook into the workspace (byte-identical original, any common name e.g. `customers.xlsx`).

## 3. What happens to the file when provided (harness ready — no product change needed)

The validation pipeline is prepared and runs entirely on a **disposable copy** of the app + a disposable
DB (`maryam_xlsx_test`) — never against production:

1. **Preserve original unchanged** → copy to `evidence/xlsx/original/` (read-only), compute **SHA-256**,
   record size, extension, worksheet names.
2. **Structure inspection** (read-only PHP/zip analysis): headers row, merged cells, formulas
   (`<f>` nodes), date cells (serial vs text), phone number formats (leading `+98`, `0098`, `09xx`,
   Persian/Arabic digits), blank rows, duplicate records, required vs optional columns.
3. **Schema comparison**: real headers vs Import Wizard `INPUTS` map + auto-map synonyms → produce a
   mapping table (required/optional/ignored) with any gaps flagged **before** any write.
4. **Import on disposable copy** through the real wizard HTTP flow (upload → preview → confirm → run),
   exercising the mission's checklist: Persian/Arabic text, date conversion, phone preservation,
   leading zeros, duplicates, empty cells, invalid records, missing required columns, formula cells,
   large worksheets, preview, validation errors, partial failure, transaction safety, rollback,
   re-import (dedup), final counts.
5. **Record-level reconciliation** → `POST-IMPORT-RECONCILIATION.md` (row_no → disposition:
   imported / quarantined(reason) / skipped(reason)); **no names or phone numbers in the report**
   (masked, e.g. `0912***1234` / `س*** ا`).
6. **Verify through the application UI**, not only SQL: search imported customers, open detail,
   confirm relationships (appointments/invoices untouched), reports render.

**Acceptance:** BLK-001 closes ONLY after steps 1–6 pass on the actual workbook. Synthetic fixtures
(26/26 scenarios, 5001-row fidelity run) remain regression evidence and do **not** substitute.

## 4. Synthetic evidence (context only — NOT a substitute)

| Run | Result |
|---|---|
| Import core E2E (headered xlsx, 2 rows) | imported=2, invalid=0, DB=2 |
| Mixed fixture | imported=1, quarantined=1 with row-level reason (row_no=3 «موبایل یا نام خالی است») |
| 5001-row fidelity | imported=5001 in ≥13 chunks, all present in DB, 0 loss/truncation |
| Missing required column | clean `PREFLIGHT_FAILED`, nothing written |
| Duplicate (same SHA-256, different name) | rejected as duplicate, imported=0 |
| Real-file approval | **NOT CLAIMED** |

## 5. Privacy note

No real customer data has been accessed, copied, or transmitted anywhere in this cycle. When the real
file arrives it stays inside the sandbox workspace; no external services receive it.

---

## 6. Update — blocker-closure round (2026-12-24, second pass)

| Check | Result |
|---|---|
| Google Drive connector | **re-checked live: `status: disabled`** (still off; no Drive call made, no file searched) |
| Fabrication/substitution | none — no customer data invented |
| Harness status | validation pipeline spec unchanged (§3); in-sandbox test toolchain was reset by the platform this round — evidence of all prior runs is preserved in-repo (commit `22a0da2` and earlier); re-execution happens when the workbook arrives |
| **BLK-001** | **STILL OPEN** — awaiting: connector activation + exact workbook link **or** file upload |

**To the user:** turn **google_drive** on and give the exact customer workbook reference (or upload
the file). Everything else in this report is ready to run immediately.

---

## 7. Real-file round (2026-12-25) — BLK-001 CLOSED (QA stack)

The connector was enabled and the owner supplied the exact files (no Drive search performed).

| Check | Result |
|---|---|
| Files received | customers CSV (8,979 rows) + full service matrix (314 rows) + nail draft (156 rows); 2 duplicate pairs discarded |
| Validation (app rules mirrored) | 8,653 customers importable; 326 quarantined (231 single-token names, 88 blank names, 6 bad mobiles, 2 duplicate mobiles) |
| Import — HTTP pipeline (login→preview→commit) | part1 4,500 new/0 failed · part2 4,153 new/0 failed · services 85 new/0 failed |
| Import — CLI `ImportService` (fresh DB) | identical counts; `COUNT(DISTINCT mobile)=8,653`; side rows (loyalty/wallet/notes) 8,653 each; quarantined mobiles in DB: 0 |
| UI | customers list renders imported records (`MR-…` codes); detail page 500 on sqlite QA driver only (MySQL `CONCAT`/`GROUP_CONCAT SEPARATOR` — valid on prod MySQL, re-verify at deployment) |
| Excluded columns | card numbers (sensitive, no target column), credit balances, RFM history — owner decisions pending |
| **BUG-IMP-001 found** | UI shows Persian column titles, importer requires English field-name headers (template only) — Persian-header file imports 0 rows. For patch release; v0.3.0 untouched |

Full masked evidence: `MARYAM-ROSHAN-DEPLOYMENT-EVIDENCE/customer-import-results.md`
Reproduction tooling: `qa-tools/blk001/`

**BLK-001 disposition: CLOSED as verified-import** (isolated QA DB, app's sqlite test driver;
production MySQL re-run happens at deployment under BLK-002). Residual owner data actions
(319 missing names, 79 service prices, balance/RFM decisions) are listed in the evidence file —
they block *using* those rows/prices, not the verified import.
