# SMS provider mock tests (2026-12-24 13:23:54 UTC) — no real messages sent

| Status | Check |
|---|---|
| PASS | M1 LogSmsProvider returns success + LOG- reference (mock driver works without credentials) |
| PASS | M2 Kavenegar without API key → clean Persian error (no exception, no key echo) |
| PASS | M3 Melipayamak without credentials → clean Persian error |
| PASS | M4 sendSms end-to-end → communication_logs audit row (SMS/OUT/SENT/provider=log) |
| PASS | M5 invalid mobile → rejected client-side, provider never called |
| PASS | M6 SMS_ENABLED=false + kavenegar driver → safe fallback to log driver (no outbound call) |
| PASS | M7 kavenegar unreachable (no creds/network in sandbox) → FAILED row with provider=kavenegar + clean error (timeout/error mapping path) |
| PASS | M8 secret masking: API key absent from communication_logs and storage/logs (0 hits) |
| PASS | M9 OTP: bcrypt-hashed at rest, TTL≈300s, wrong-code reject, single-use consume (5-attempt cap in code) |
| PASS | M10 message template (SMS) renders and dispatches through provider chain |
SMS MOCK: PASS=10 FAIL=0
