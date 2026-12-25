# FINAL — Import Acceptance (Phase 7)

**Date:** 2026-12-25 · **Rule:** synthetic success ≠ real-file approval. Real-file evidence is
kept strictly separate from fixture evidence. Masked reporting only (no phones/cards/names).

## 1. Two importers in the product

| Importer | Route | Formats | Status |
|---|---|---|---|
| Admin CSV import (`ImportService`) | `/admin/import/*` | CSV (UTF-8), 5,000-row cap/file | Repaired + verified (below) |
| Legacy Excel wizard (`LegacyImportService`) | `/admin/import/legacy` | XLSX/XLSM streaming, CSV w/ separator + Windows-1256 detection, 32 MB cap | Historical 26/26 + suites today |

## 2. DEF-01 repair (v0.3.1) — executed today

**Defect:** `ImportService::parse()`+`validateRows()` required English headers
(`first_name,last_name,mobile,…`) while the UI documented Persian titles; a Persian-header
file imported **0 rows silently** (reproduced live in BLK-001 round).

**Fix:** additive alias map in `ImportService::mapHeaders()` (wired into `validateRows()`):
Persian titles (نام، نام خانوادگی، موبایل/تلفن همراه/شماره موبایل، ایمیل، تاریخ تولد، جنسیت،
یادداشت/توضیحات; services: نام خدمت، دسته، قیمت، مدت; products: کد کالا، قیمت خرید/فروش، موجودی…)
map to the canonical keys; Arabic ي/ك and ZWNJ are normalized; English headers pass through
unchanged. UI alert copy updated to state both forms are accepted.

**Verification (today, final code):**

| File | Result |
|---|---|
| Persian customers (Persian-digit mobile, Jalali birthdate, 1 row missing name) | 2 valid / 1 invalid (correct line + reason); mobile normalized to `09…`; birth converted |
| English customers | 1 valid (backward compatible) |
| Persian services | 1 valid (name/price/duration mapped; category matched) |
| Commit of Persian file | 2 inserted; `import_batches` audit row (entity, file, totals, status=COMPLETED) |
| Rehearsal HTTP preview+commit (Persian headers, real pipeline) | PASS — rows present in DB |

## 3. Real client data (BLK-001 — closed earlier today, evidence retained)

Source: client-provided CSVs (uploaded files; Drive connector was OFF during that round and
remains unused for unrelated files). Masked results:

- **Customers:** 8,979 rows → **8,653 imported, 326 quarantined, 0 failed**.
  Quarantine: single-name 231, no-name 88, bad-mobile 6, duplicate-mobile 2 (1 conflicting).
  Both HTTP and CLI executions produced identical counts; DB reconciliation exact
  (8,653 distinct mobiles = 8,653 loyalty/wallet/notes side rows).
- **Services:** two matrices (314 + 156 rows) → **85 distinct services / 8 categories**,
  imported cleanly. Only 6 carry prices (owner action: price the other 79 before selling);
  5 durations defaulted to 60 min.
- **Excluded by owner decision:** 16-digit card column (sensitive PII, never imported),
  credit balances (parseable but wallets start at 0.00), RFM/loyalty history (recomputed).
- Chunking: files split at 4,500 rows (under the 5,000 cap); preview→commit semantics,
  `SRC-ROW:` provenance notes, and per-file batch audits all verified.

## 4. Controlled-file behaviours (suites + historical)

| Behaviour | Evidence | Result |
|---|---|---|
| Persian digits in mobile | Suite + today live | PASS |
| Jalali dates | Suite + today live (`1370/05/10` → 1991-08-01) | PASS |
| Leading-zero / 09-format mobiles | Format::mobile normalization (BLK-001) | PASS |
| Duplicates (file-level + row-level) | Legacy wizard historical DUPLICATE_FILE | PASS |
| Invalid rows quarantined with reasons | Today (missing name) + BLK-001 | PASS |
| Large file (5,001 rows, checkpointed) | Historical I26 | PASS |
| Interrupted/repeated import | Resume/checkpoint suite checks | PASS |
| Rollback file | `database/rollback_0.3.0_wizards.sql` ships | PASS |

## 5. Real XLSX status

**CONDITIONAL.** The Drive connector is enabled in this session, but no mission-specific
client XLSX file/link was provided for this acceptance round, and standing instructions
for Results prohibit searching unrelated Drive content. XLSX/XLSM streaming is verified on
synthetic fixtures (suite reader + historical live uploads). The first real client XLSX
through the legacy wizard should be rehearsed on staging before production reliance —
added to the BLK-002 deployment checklist.
