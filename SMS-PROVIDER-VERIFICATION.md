# SMS-PROVIDER-VERIFICATION (BLK-003)

**Artifact:** `MaryamRoshan-Full-Release-0.3.0.zip` · **SHA-256:** `3f066a4865f354b7ef3b46cd9f0f5e67ed5e55f83c1fdd7d4391934646c87f99`
**Mock tests:** `/home/user/qa/evidence/sms/mock-results.md` — **10/10 PASS** (zero real messages sent).
**Live provider delivery: BLOCKED — no provider credentials in sandbox. Not closed.**

## 1. Architecture (inspected in shipped code)

| Aspect | Implementation | Status |
|---|---|---|
| Providers | `KavenegarProvider`, `MelipayamakProvider`, `LogSmsProvider` (mock) behind `SmsProviderInterface`; selected by `SMS_DRIVER` env (`log` default) | **VERIFIED** |
| Provider configuration | `config/services.php`: `SMS_ENABLED`, `SMS_DRIVER`, `SMS_SENDER`, `SMS_API_KEY`, `SMS_USERNAME`, `SMS_PASSWORD`, timeout=10s — all from **environment**, never hardcoded | **VERIFIED** |
| Credentials handling | keys read via `Env::get` at call time; missing key → clean Persian error («SMS_API_KEY تنظیم نشده است.»), no exception | **VERIFIED** (mock M2/M3) |
| Authentication | Kavenegar: API key in URL path (`/v1/{key}/sms/send.json`); Melipayamak: username/password in JSON body — both HTTPS with `CURLOPT_SSL_VERIFYPEER=true` | **VERIFIED** (code) |
| API endpoint | `https://api.kavenegar.com/v1/...` / `https://rest.payamak-panel.com/api/SendSMS/SendSMS` (production vendor endpoints) | **VERIFIED** (code; not called live) |
| Request structure | Kavenegar: form-encoded `receptor/message/sender`; Melipayamak: JSON `username/password/to/from/text/isflash` | **VERIFIED** |
| Response handling | Kavenegar: `return.status==200` + `entries[0].messageid`; Melipayamak: `RetStatus==1` + `Value` reference; both stored as `provider_ref` | **VERIFIED** |
| Error mapping | HTTP failure → cURL/stream error string; vendor non-200 → vendor message; all returned as Persian `error` + `FAILED` row | **VERIFIED** (mock M7) |
| Timeout | `HttpClient::post(..., timeout=10)` configurable via `services.sms.timeout` | **VERIFIED** |
| Retry behavior | **no automatic retry** (by design: each send is one-shot; failures visible as `FAILED` rows for manual/automated follow-up) | **VERIFIED** (documented behavior) |
| Rate limiting | no provider-level throttle in app (vendor-side limits apply); login/OTP abuse is gated by login rate limits (S10 429) | **VERIFIED** (documented) |
| OTP expiration | `two_factor_auth.expires_at = now + auth.two_factor.otp_ttl (300s)`, code stored **bcrypt-hashed**, single-use consume, 5-attempt cap | **VERIFIED** (mock M9) |
| Resend cooldown | **no explicit cooldown found** — `issueOtp` is currently **not wired to any login/2FA flow** (architecture-ready only); when enabling 2FA, add a resend cooldown (recommendation, not a shipping defect) | **NOTE** |
| Logging | every send → `communication_logs` (channel/direction/recipient/body/status/provider/provider_ref/error) + `Logger` line for log-driver | **VERIFIED** (mock M4) |
| Secret masking | API key **never** written to `communication_logs` or `storage/logs` (0 hits in leak scan); no `****`-style masking needed because keys are never logged at all | **VERIFIED** (mock M8) |
| Safe fallback | `SMS_ENABLED=false` + real driver → automatic fallback to log driver (no outbound call) | **VERIFIED** (mock M6) |
| Invalid input | invalid mobile rejected **before** any provider call | **VERIFIED** (mock M5) |
| Templates | `message_templates` (channel=SMS, ACTIVE) render + dispatch through provider chain | **VERIFIED** (mock M10) |
| Audit | `data_imported`-style `AuditService` rows + `communication_logs` per send | **VERIFIED** |

## 2. Mock test battery executed (10/10 — evidence `evidence/sms/mock-results.md`)

M1 log-driver success · M2 Kavenegar no-key clean error · M3 Melipayamak no-creds clean error ·
M4 end-to-end `sendSms` → `communication_logs` row · M5 invalid mobile pre-check ·
M6 disabled→log fallback · M7 unreachable vendor → `FAILED` row + clean error (error-mapping path) ·
M8 secret-masking leak scan (DB+files = 0) · M9 OTP semantics (bcrypt/TTL/single-use/attempts) ·
M10 template dispatch.

## 3. What is required to close BLK-003 (live delivery)

Provide **sandbox/production credentials for ONE provider** + authorization to send a test message:

| Provider | Required configuration |
|---|---|
| **Kavenegar** (recommended default) | `SMS_ENABLED=true`, `SMS_DRIVER=kavenegar`, `SMS_API_KEY=<key>`, `SMS_SENDER=<line number>`, (sandbox key or authorized real key + explicit approval for one test SMS to a number you control) |
| **Melipayamak** | `SMS_ENABLED=true`, `SMS_DRIVER=melipayamak`, `SMS_USERNAME`, `SMS_PASSWORD`, `SMS_SENDER` |

Then the live test is: one `sendSms` to an authorized number → verify vendor reference in
`communication_logs` (`status=SENT`, `provider_ref` present) → verify handset receipt. **No real
messages will be sent without that explicit authorization.**

## 4. Status

- **Mock/provider integration: QA VERIFIED — SYNTHETIC DATA** (10/10, zero outbound messages).
- **Real SMS delivery: CONDITIONAL — EXTERNAL BLOCKERS REMAIN** (BLK-003: credentials + send
  authorization unavailable).

---

## 5. Update — blocker-closure round (2026-12-24, second pass)

- **Static re-review executed against SOURCE A in this round** (`ref/source-v2/…/app/services/sms/`):
  endpoints `api.kavenegar.com` + `rest.payamak-panel.com` present; `HttpClient` timeout=10 s,
  `CURLOPT_SSL_VERIFYPEER=true`; credentials 100 % `Env::get` (no hardcoding); OTP still
  architecture-ready (no live caller); provider files unchanged (5 files).
- **Mock tests preserved in-repo:** `qa-tools/qa_sms_mock.sh` (10 checks M1–M10, parameterized
  `PKG=` for any extracted release tree, never sends real messages). Last execution evidence:
  `MARYAM-ROSHAN-DEPLOYMENT-EVIDENCE/sms-mock-results.md` = **10/10 PASS** on this SHA.
  (Current sandbox has no PHP toolchain — re-run lands with the next env/host execution.)
- **BLK-003 still OPEN:** no credentials + no send authorization → no live delivery claimed.
  Statuses unchanged: mock = **QA VERIFIED — SYNTHETIC DATA**; real SMS = **CONDITIONAL —
  EXTERNAL BLOCKERS REMAIN**.
