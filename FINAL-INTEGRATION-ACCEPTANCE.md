# FINAL — Integration Acceptance (Phase 9)

**Date:** 2026-12-25 · **Rule:** mock results and real-provider results are reported
separately and never merged.

## 1. SMS providers (Kavenegar / Melipayamak)

| Aspect | Mock / offline | Real provider |
|---|---|---|
| Configuration handling | Keys read from env only (`secret_env`); missing key → safe no-send outcome. Suite section “پیامک بدون کلید سرویس” (+ masking checks) **PASS today** | **BLOCKED (BLK-003)** — no credentials and no send authorization in this sandbox |
| Historical mock battery | `qa_sms_mock.sh` **10/10** (prior cycle) | — |
| Error mapping / timeouts | Offline client returns structured failure, never fake-success | NOT TESTED live |
| Audit trail | Sends/failures are auditable events in the integrations registry (`uq_integration_code`) | NOT TESTED live |
| OTP delivery over SMS | Code *issuance/verification* logic verified today (hashed, 300 s TTL, 5 attempts, single-use) — but the 2FA flow has no UI activation (DEF-04) | NOT TESTED live |

**No real SMS was sent in this mission.** To close BLK-003: provide Kavenegar or Melipayamak
credentials via server `.env` on staging + explicit authorization for one test number, then
verify: single low-cost send, correct sender/pattern, failure mapping with an intentionally
bad key, and the audit row. Never print or commit the keys.

## 2. Webhooks

- Entry: `POST /webhooks/{code}/{token}` → `Api\WebhookController@handle` →
  `IntegrationService::verifyWebhook($code, $token)` (32-hex token in path; no CSRF by design).
- Registry integrity (`integrations.code` unique constraint, legacy retirement) verified in
  the prior regression battery (R6) and present in today's schema census.
- Live provider callbacks: NOT TESTED (no external system available).

## 3. AI services

- All AI calls go through the backend client (`AiClient`); no keys in JS/DB/Git (suite +
  secret scan). Offline rule-based fallback verified in suites today (offers/caps/thresholds/
  anomaly/campaigns). External AI endpoints: NOT TESTED live (no key/authorization) — the
  system is designed to operate fully offline in rule-based mode.

## 4. PDF

**NOT APPLICABLE** (standing scope decision, reaffirmed): the product produces browser-print
HTML (`/admin/invoices/{id}/print`); there is no server-side PDF generation and none is
claimed. Print rendering itself was covered historically; no print test was re-run today
(no browser — see `FINAL-UI-UX-ACCEPTANCE.md`).

## 5. Verdict

| Integration | Verdict |
|---|---|
| SMS mock / safe-failure | PASS |
| SMS real delivery | **BLOCKED (BLK-003)** |
| Webhook entry (code) | PASS (code+schema tier) |
| AI offline mode | PASS |
| AI live endpoints | NOT TESTED (no key) |
| PDF generation | NOT APPLICABLE |
