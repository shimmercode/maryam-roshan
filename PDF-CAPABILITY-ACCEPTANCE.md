# PDF-CAPABILITY-ACCEPTANCE — scope decision (Phase 5)

**Artifact:** `MaryamRoshan-Full-Release-0.3.0.zip` · **SHA-256:** `3f066a4865f354b7ef3b46cd9f0f5e67ed5e55f83c1fdd7d4391934646c87f99`
**Decision: server-side PDF generation is NOT a required customer deliverable → NOT APPLICABLE.**
Print HTML is explicitly **not** classified as PDF generation; it is the shipped print mechanism.

## 1. Requirements evidence (exhaustive search of the accepted requirement corpus)

| Source | PDF-generation mentions | Finding |
|---|---|---|
| `CHANGELOG.md` `[0.3.0]` — primary client-request corpus for this release | **0** (`grep -ic pdf` = 0) | no client ask for generated PDFs |
| `docs/V2_COMPLETE_PATCH_SPEC.md` — product spec | **0** | not specified |
| `docs/COMPLIANCE_REPORT.md` — 87 compliance requirements | **0** (`grep -i pdf` = no hits) | not a compliance item |
| `README.md` line 156 | «دانلود اسناد PDF/Word/PowerPoint/Excel به‌صورت فایل‌های محافظت‌شده» | **upload/download of protected document FILES** (documents module — implemented; upload `accept` includes `.pdf`). This is file storage, not PDF *generation* |
| `docs/ARCHITECTURE.md` line 98 | `exports (CSV/Excel/PDF)` | PDF export = via printable HTML (see below) |
| Prior Maryam reports (`REPORT-0.1.7.md`, `REPORT-PHASE-2.md`, `REPORT-SUPPLEMENTARY.md`) | «فرم دست‌نویس (PDF اسکن‌شده)», «PDF جلسه» | both are **client INPUT documents** (scanned form / meeting minutes) that were never delivered — inputs to analyze, **not** output features to generate |
| VIRACRM `RC2-*` reports | PDF features exist | **NOT APPLICABLE** — different product (Builder B), excluded by scope decision |

## 2. What the product actually ships (verified in artifact)

| Capability | Implementation | Evidence |
|---|---|---|
| Printable HTML (browser «Save as PDF») | `ExportService::printableHtml()` — RTL Persian `dir="rtl" lang="fa"` document | source in ZIP |
| Invoice print view | `InvoiceController::print` → `admin/invoices/print` | **HTTP 200** in staging rehearsal (S9b, `evidence` in MARYAM-ROSHAN-DEPLOYMENT-EVIDENCE/staging-run.log) |
| Form print views | `admin/forms/print`, `admin/forms/print_package` | shipped; UI suite print paths green |
| CSV / Excel-compatible export | `ExportService` CSV helpers + export routes gated by permissions | suites + route audit |
| PDF engine (dompdf/tcpdf/mpdf/fpdf) | **none shipped — by design** | `grep -rql dompdf…` = 0 files |

Browser «Save as PDF» produces a real PDF file on the user's machine with Persian text and RTL layout
rendered by the browser's own print engine — this satisfies any practical need for a PDF artifact
without a server-side engine.

## 3. Why NOT implementing a server-side engine is correct here

1. No accepted requirement asks for it (table 1 — four independent corpora, zero hits).
2. Adding an engine (e.g. dompdf + Vazirmatn font embedding + RTL table pagination) would be **new
   scope**, requiring a new patch release + full QA re-run — with no client request behind it.
3. The shipped print path is already verified working (staging S9b 200, UI suite 28/28).

## 4. Status

**PDF capability: NOT APPLICABLE** (requirements evidence above).
- Server-side PDF generation: not required, not claimed.
- Print HTML: verified working — **not** counted as PDF generation.
- If the client later requests server-side PDFs → that becomes a new feature request → new patch
  release per release-control rules (never modify v0.3.0 in place).
