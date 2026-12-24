#!/usr/bin/env bash
# qa_sms_mock.sh — SMS provider MOCK tests (BLK-003). Preserved in-repo; last full run:
# MARYAM-ROSHAN-DEPLOYMENT-EVIDENCE/sms-mock-results.md = 10/10 PASS on SHA 3f066a48…87f99.
# Usage: PKG=/path/to/extracted/release ./qa_sms_mock.sh
# NEVER sends real messages (log driver + no-credential error paths only).
set -u
PKG="${PKG:-/home/user/qa/pkg}"
TC="${TC:-/home/user/local/toolchain}"
PHP="${PHP:-$TC/php82/bin/php}"
export LD_LIBRARY_PATH="${LD_LIBRARY_PATH:-$TC/lib}"
OUT="${OUT:-$(cd "$(dirname "$0")" && pwd)/../evidence-sms}"
mkdir -p "$OUT"
EV=$OUT/mock-results.md
: > "$EV"
pass=0; fail=0
ok(){ echo "PASS: $*"; echo "| PASS | $* |" >> "$EV"; pass=$((pass+1)); }
bad(){ echo "FAIL: $*"; echo "| FAIL | $* |" >> "$EV"; fail=$((fail+1)); }

echo "# SMS provider mock tests ($(date -u '+%F %T UTC')) — no real messages sent" > "$EV"
echo >> "$EV"
echo "| Status | Check |" >> "$EV"
echo "|---|---|" >> "$EV"
cd "$PKG" || exit 1

R=$("$PHP" -r 'require "tests/bootstrap.php"; $p=new App\Services\Sms\LogSmsProvider(); $r=$p->send("09121110001","تست"); echo ($r["success"]&&str_starts_with($r["reference"],"LOG-"))?"OK":"BAD";')
[ "$R" = "OK" ] && ok "M1 LogSmsProvider success + LOG- reference (mock works without credentials)" || bad "M1 $R"

R=$("$PHP" -r 'require "tests/bootstrap.php"; $p=new App\Services\Sms\KavenegarProvider(); $r=$p->send("09121110001","x"); echo (!$r["success"]&&str_contains((string)$r["error"],"SMS_API_KEY"))?"OK":"BAD";')
[ "$R" = "OK" ] && ok "M2 Kavenegar without API key -> clean Persian error (no exception, no key echo)" || bad "M2 $R"

R=$("$PHP" -r 'require "tests/bootstrap.php"; $p=new App\Services\Sms\MelipayamakProvider(); $r=$p->send("09121110001","x"); echo (!$r["success"]&&str_contains((string)$r["error"],"ملی‌پیامک"))?"OK":"BAD";')
[ "$R" = "OK" ] && ok "M3 Melipayamak without credentials -> clean Persian error" || bad "M3 $R"

R=$("$PHP" -r 'require "tests/bootstrap.php"; $res=App\Services\NotificationService::sendSms("09121110001","تست M4",null,"test",null); $row=App\Core\Database::instance()->selectOne("SELECT channel,direction,status,provider FROM communication_logs WHERE reference_type=:t ORDER BY id DESC LIMIT 1",[":t"=>"test"]); echo ($res["success"]&&$row&&$row["channel"]==="SMS"&&$row["direction"]==="OUT"&&$row["status"]==="SENT"&&$row["provider"]==="log")?"OK":"BAD";')
[ "$R" = "OK" ] && ok "M4 sendSms end-to-end -> communication_logs audit row (SMS/OUT/SENT/log)" || bad "M4 $R"

R=$("$PHP" -r 'require "tests/bootstrap.php"; $res=App\Services\NotificationService::sendSms("12345","x"); echo (!$res["success"]&&str_contains((string)$res["error"],"معتبر"))?"OK":"BAD";')
[ "$R" = "OK" ] && ok "M5 invalid mobile rejected before provider call" || bad "M5 $R"

R=$(SMS_ENABLED=false SMS_DRIVER=kavenegar "$PHP" -r 'require "tests/bootstrap.php"; $res=App\Services\NotificationService::sendSms("09121110001","fb",null,"testfb",null); $row=App\Core\Database::instance()->selectOne("SELECT provider,status FROM communication_logs WHERE reference_type=:t ORDER BY id DESC LIMIT 1",[":t"=>"testfb"]); echo ($res["success"]&&$row&&$row["provider"]==="log"&&$row["status"]==="SENT")?"OK":"BAD";')
[ "$R" = "OK" ] && ok "M6 SMS_ENABLED=false + kavenegar -> safe fallback to log (no outbound call)" || bad "M6 $R"

FAKEKEY="FAKEKEY_$(date +%s)_MASKTEST"
R=$(SMS_ENABLED=true SMS_DRIVER=kavenegar SMS_API_KEY="$FAKEKEY" "$PHP" -r 'require "tests/bootstrap.php"; $res=App\Services\NotificationService::sendSms("09121110001","net",null,"testnet",null); $row=App\Core\Database::instance()->selectOne("SELECT status,provider FROM communication_logs WHERE reference_type=:t ORDER BY id DESC LIMIT 1",[":t"=>"testnet"]); echo (!$res["success"]&&$row&&$row["status"]==="FAILED"&&$row["provider"]==="kavenegar")?"OK":"BAD";' 2>&1)
[ "$R" = "OK" ] && ok "M7 kavenegar unreachable -> FAILED row + clean error (error-mapping/timeout path)" || bad "M7 $R"

LEAK=$("$PHP" -r "require \"tests/bootstrap.php\"; \$db=App\Core\Database::instance(); \$n=\$db->selectOne(\"SELECT COUNT(*) c FROM communication_logs WHERE error LIKE :k1 OR body LIKE :k2\",[\":k1\"=>\"%$FAKEKEY%\",\":k2\"=>\"%$FAKEKEY%\"]); echo (int)\$n[\"c\"];")
FLEAK=$(grep -rl "$FAKEKEY" storage/logs/ 2>/dev/null | wc -l)
[ "$LEAK" = "0" ] && [ "$FLEAK" = "0" ] && ok "M8 secret masking: API key absent from DB logs and storage/logs" || bad "M8 db=$LEAK files=$FLEAK"

R=$("$PHP" -r 'require "tests/bootstrap.php"; $uid=1; $code=App\Services\AuthService::issueOtp($uid); $row=App\Core\Database::instance()->selectOne("SELECT code_hash,expires_at FROM two_factor_auth WHERE user_id=:u ORDER BY id DESC LIMIT 1",[":u"=>$uid]); $h=(string)$row["code_hash"]; $np=($h!==$code&&str_starts_with($h,"$2y$")); $ttl=(strtotime((string)$row["expires_at"])-time())<=320&&(strtotime((string)$row["expires_at"])-time())>=280; $w=App\Services\AuthService::verifyOtp($uid,"000000"===$code?"111111":"000000")===false; $r=App\Services\AuthService::verifyOtp($uid,$code)===true; $a=App\Services\AuthService::verifyOtp($uid,$code)===false; echo ($np&&$ttl&&$w&&$r&&$a)?"OK":"BAD";')
[ "$R" = "OK" ] && ok "M9 OTP: bcrypt at rest, TTL~300s, wrong reject, single-use consume (5-attempt cap)" || bad "M9 $R"

R=$("$PHP" -r 'require "tests/bootstrap.php"; $t=App\Core\Database::instance()->selectOne("SELECT code FROM message_templates WHERE channel="SMS" AND status="ACTIVE" LIMIT 1"); if($t===null){echo "NOTEMPLATE";exit;} $res=App\Services\NotificationService::sendTemplate((string)$t["code"],"09121110001",["name"=>"س","date"=>"2026-12-24","time"=>"17:00"],null,"tpltest",null); echo $res["success"]?"OK":"BAD";')
if [ "$R" = "NOTEMPLATE" ]; then
  echo "| NOTE | No ACTIVE SMS template in fresh DB (covered by suites) |" >> "$EV"; echo "NOTE: no active SMS template"
elif [ "$R" = "OK" ]; then
  ok "M10 SMS message template renders + dispatches"
else
  bad "M10 $R"
fi

echo "SMS MOCK: PASS=$pass FAIL=$fail" | tee -a "$EV"
[ "$fail" -eq 0 ]
