# POST-IMPORT-RECONCILIATION — record-level counts & business validation

**Artifact:** `MaryamRoshan-Full-Release-0.3.0.zip` · **SHA-256:** `3f066a4865f354b7ef3b46cd9f0f5e67ed5e55f83c1fdd7d4391934646c87f99`
**Scope of numbers below: SYNTHETIC fixtures only.** Real-workbook reconciliation stays **BLOCKED**
(CUSTOMER-XLSX-VALIDATION.md §2) and will be appended here when the file arrives.
No customer names/phones appear unmasked anywhere in this report.

## 1. Record-level reconciliation (executed runs)

| Run | File rows | Imported | Quarantined/skipped | DB rows (verified) | Expected | Δ | Evidence |
|---|---|---|---|---|---|---|---|
| Core E2E headered XLSX (`customers-valid`) | 2 | 2 | 0 | **2** | 2 | **0** | `e2e/e2e-import.log` |
| Re-upload same file (dedup) | 2 | 0 (DUPLICATE_FILE) | — | 2 (unchanged) | 2 | **0** | same |
| Mixed fixture (valid + invalid) | 2 | 1 | **1** (row_no=3, reason «موبایل یا نام خالی است», seq=2) | 1 new + 1 quarantine record | 1+1 | **0** | same + quarantine `.jsonl` |
| Duplicate content, different filename | 1 | 0 (sha-256 dedup) | — | unchanged | unchanged | **0** | `import-scenarios-extra.log` I22 |
| Missing required column | n/a | 0 (PREFLIGHT_FAILED, nothing written) | — | 0 | 0 | **0** | I17 |
| Corrupt XLSX | n/a | 0 (PREFLIGHT_FAILED clean Persian error) | — | 0 | 0 | **0** | I25 |
| Headerless CSV (documented behavior) | 0 after header-consume | 0 | — | 0 | 0 (row1 = header) | **0** | I24/R5b |
| Quoted CSV (embedded commas) | 1 | 1 | 0 | 1 | 1 | **0** | I23 |
| **5001-row scale run** | 5001 | **5001** | 0 | **5001** | 5001 | **0** (≥13 chunks of 400, no loss/truncation) | I26 |
| Oversize 33 MB | n/a | rejected pre-upload | — | 0 | 0 | **0** | I16 |

**Aggregate synthetic reconciliation: expected = actual across every run; every invalid row carries a
row-level reason in the downloadable quarantine jsonl — nothing silently discarded.**

Sample quarantine record (masked, synthetic): `{"seq":2,"row_no":3,"reason":"invalid","detail":"موبایل یا نام خالی است","data":["بد…","موب…","XX-…","ba…@…"]}`

## 2. Post-import business validation (Phase 5) — via the actual application UI

Executed as the full 15-step UAT on the **staging** install (fresh DB + synthetic import) — a DB
insert alone was never accepted as proof:

| Area | Check | Result |
|---|---|---|
| Customer records | imported customer **searchable by mobile in UI**, detail page renders, create flow increments count (DB-verified) | **PASS** |
| Staff records | staff page renders; staff↔service assignment saved (used for booking) | **PASS** |
| Services | catalog readable (11 services), used by booking/invoice | **PASS** |
| Appointments | book → CHECKED_IN → COMPLETED persisted; list shows booking; invalid booking 422 **with counts untouched** | **PASS** |
| Existing historical data | import never deletes/overwrites (original filename intact; pre-existing rows unchanged across every run) | **PASS** |
| Relationships | invoice links customer+staff; payment links invoice; loyalty links customer | **PASS** (invoice detail shows payment) |
| Duplicate records | file-level SHA-256 + row-level dedup prevent doubles (re-import Δ=0) | **PASS** |
| Financial values | invoice 3500000.00 subtotal + payment rows exact; detail page shows payment | **PASS** |
| Reports | appointments report 200 with computed data | **PASS** |
| Search / filtering | customer search by mobile returns hit; invoices/appointments lists render | **PASS** |
| Permissions | all flows under authenticated admin + `settings.manage`; anon → 302; CSRF → 419; exports require `customers.view` etc. | **PASS** |

Full log: `evidence/staging/s7-uat.log` (**UAT 19/19**) + `evidence/uat.md` (canonical 19/19).

## 3. Real-workbook section (BLOCKED — to be filled when BLK-001 clears)

| Run | File SHA-256 | Rows | Imported | Quarantined(reasons) | DB Δ | UI-verified | Reconciled |
|---|---|---|---|---|---|---|---|
| _pending actual customer workbook_ | — | — | — | — | — | — | **BLOCKED** |

## 4. Status

- **Synthetic post-import validation: QA VERIFIED — SYNTHETIC DATA.**
- **Real customer data reconciliation: CONDITIONAL — EXTERNAL BLOCKERS REMAIN (BLK-001).**

---

## 5. Update — blocker-closure round (2026-12-24, second pass)

- No new import runs this round: real workbook still unavailable (BLK-001) and the sandbox test
  toolchain was reset — **all numbers above remain as recorded**, with in-repo evidence preserved
  (`MARYAM-ROSHAN-UAT-EVIDENCE/`, `MARYAM-ROSHAN-DEPLOYMENT-EVIDENCE/`, commits ≤ `22a0da2`).
- Statuses unchanged: synthetic reconciliation = **QA VERIFIED — SYNTHETIC DATA** (Δ=0 across 10
  runs); real-workbook reconciliation = **CONDITIONAL — EXTERNAL BLOCKERS REMAIN**.
