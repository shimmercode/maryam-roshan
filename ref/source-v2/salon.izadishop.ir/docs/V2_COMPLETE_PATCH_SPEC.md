# V2 Complete Patch Specification

## Requested fixes
- Persian/Jalali calendar across appointment/date workflows.
- Checkout validation error fixed end-to-end.
- Invoice creation errors normalized and surfaced with field-level messages.
- API key test uses authenticated provider request and classifies 401/403/429/5xx/model errors.
- Accounting remains a separate top-level workspace.
- Every accounting section has contextual education.
- Three primary portal access levels:
  - ADMIN
  - SUPERVISOR
  - CUSTOMER
- Backward-compatible granular permissions for legacy roles.
- AI layer remains backend-only and auditable.
- 30 dedicated modules remain traceable to requirements.

## Checkout contract
Frontend must send:
customer_id
branch_id
specialist_id (when applicable)
items: [{service_id|product_id, quantity, unit_price}]
discount_code (optional)
discount_amount (optional)
tax configuration
payment_method
notes (optional)

Backend must normalize legacy item.id to service_id/product_id when possible, validate ownership/availability, recalculate totals server-side, and reject client-calculated totals as authoritative.

## Invoice state machine
draft -> issued -> partially_paid -> paid
draft/issued -> voided only with permission and audit.
No hard delete of issued invoices.

## Jalali calendar
Store canonical dates/times in UTC/Gregorian-compatible DB timestamps.
Render and input dates in Persian/Jalali in UI.
Persist an unambiguous canonical value and derive Jalali display values.
Avoid storing localized Persian date strings as the sole database timestamp.

## Education layer
Each accounting route has:
- intro card
- glossary tooltips
- step-by-step guide
- examples
- warning for irreversible actions
- link to related modules
