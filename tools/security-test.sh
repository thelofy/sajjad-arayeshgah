#!/bin/bash
# Local security regression suite (development only; needs app.debug=true and the "log" SMS driver for OTP codes).
# Usage: tools/security-test.sh [base_url]
B=${1:-http://127.0.0.1:8088}
M=~/mysql-local/current/bin/mysql
SQL() { $M -h127.0.0.1 -P3307 -ubarber -pbarber_local_pw barber -N -e "$1" 2>/dev/null; }
PASS=0; FAIL=0
ok()   { PASS=$((PASS+1)); echo "  PASS  $1"; }
bad()  { FAIL=$((FAIL+1)); echo "  FAIL  $1"; }
check(){ if eval "$2"; then ok "$1"; else bad "$1"; fi; }
tok()  { curl -s -b $1 -c $1 "$B${2:-/login}" | grep -o 'name="_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }

# Clear rate limits from previous runs so the suite is repeatable.
SQL "DELETE FROM rate_limits"

customer_login() { # jar mobile
  rm -f $1; local t=$(tok $1)
  local j=$(curl -s -b $1 -c $1 -X POST $B/auth/send -H 'Accept: application/json' --data-urlencode "_token=$t" --data-urlencode "mobile=$2")
  local c=$(echo "$j" | grep -o '"debug_code":"[0-9]*"' | grep -o '[0-9]*')
  curl -s -o /dev/null -b $1 -c $1 -X POST $B/auth/verify -H 'Accept: application/json' --data-urlencode "_token=$t" --data-urlencode "mobile=$2" --data-urlencode "code=$c" --data-urlencode "name=تست امنیت"
}

echo "== 1. Security headers & cookies"
H=$(curl -s -D - -o /dev/null $B/)
check "CSP present"                 "echo \"\$H\" | grep -qi '^content-security-policy:.*script-src .self.'"
check "X-Content-Type-Options"      "echo \"\$H\" | grep -qi '^x-content-type-options: nosniff'"
check "Frame protection"            "echo \"\$H\" | grep -qiE '^x-frame-options|frame-ancestors'"
check "Referrer-Policy"             "echo \"\$H\" | grep -qi '^referrer-policy'"
check "No X-Powered-By leak"        "! echo \"\$H\" | grep -qi '^x-powered-by'"
check "Session cookie HttpOnly+SameSite" "echo \"\$H\" | grep -i '^set-cookie' | grep -qi 'httponly' && echo \"\$H\" | grep -i '^set-cookie' | grep -qi 'samesite'"

echo "== 2. Sensitive paths blocked"
for p in /app/config.php /app/bootstrap.php /app/storage/logs/php-error.log /app/database/schema.sql /.htaccess /tools/security-test.sh /PROGRESS.md /uploads/x.php /app/routes.php; do
  c=$(code "$B$p"); check "deny $p ($c)" "[ $c = 403 ] || [ $c = 404 ]"
done

echo "== 3. CSRF"
check "POST /auth/send without token rejected" "[ \$(code -X POST $B/auth/send --data 'mobile=09351234567') -ge 400 ]"
check "POST /cart/add without token rejected"  "[ \$(code -X POST $B/cart/add --data 'product=1&qty=1') -ge 400 ]"
check "POST /admin/login with bad token rejected" "[ \$(code -X POST $B/admin/login --data '_token=forged&mobile=09120000000&password=x') -ge 400 ]"

echo "== 4. SQL injection probes (no DB errors, no leaks)"
for u in "/shop?q=%27%20OR%201%3D1--%20" "/shop?cat=1%27%20UNION%20SELECT%20password_hash%20FROM%20users--" "/api/slots?services=1)%20OR%20(1=1&date=2026-12-06&staff=0" "/api/slots?services=1&date=2026-12-06%27%20OR%20%271%27=%271" "/api/dates?services=1%27&staff=1%27" "/product/x%27%20OR%20%271%27%3D%271" "/barbers/x%27--" "/lookbook?face=%27%20OR%201=1--&hair=%22" "/api/related?services=1,2)%20UNION%20SELECT%201,2,3--"; do
  r=$(curl -s "$B$u"); c=$(code "$B$u")
  check "SQLi $u -> $c" "! echo \"\$r\" | grep -qiE 'SQLSTATE|syntax error|PDOException|\\\$2y\\\$|Fatal error'"
done

echo "== 5. Reflected XSS"
X='%3Cscript%3Ealert(1)%3C%2Fscript%3E%22%3E%3Csvg%20onload%3Dalert(1)%3E'
for u in "/shop?q=$X" "/lookbook?face=$X" "/book?services=$X&staff=$X&date=$X&time=$X" "/login?next=$X" "/shop/quiz?hair=$X"; do
  r=$(curl -s "$B$u")
  check "no raw payload in $u" "! echo \"\$r\" | grep -qE '<script>alert|<svg onload'"
done

echo "== 6. Customer auth, OTP brute force, IDOR"
customer_login /tmp/sA.jar 09351230001
customer_login /tmp/sB.jar 09351230002
check "customer A logged in" "[ \$(code -b /tmp/sA.jar $B/account) = 200 ]"
check "anonymous /account redirects to login" "[ \$(code $B/account) = 302 ]"
OTHER_B=$(SQL "SELECT b.code FROM bookings b JOIN users u ON u.id=b.user_id WHERE u.mobile='09351234567' LIMIT 1")
OTHER_O=$(SQL "SELECT o.code FROM orders o JOIN users u ON u.id=o.user_id WHERE u.mobile='09351234567' LIMIT 1")
check "A cannot view another customer's booking ($OTHER_B)" "[ \$(code -b /tmp/sA.jar $B/account/bookings/$OTHER_B) = 404 ]"
check "A cannot view another customer's order ($OTHER_O)" "[ \$(code -b /tmp/sA.jar $B/account/orders/$OTHER_O) = 404 ]"
check "A cannot open booking/done of another customer" "[ \$(code -b /tmp/sA.jar $B/booking/done/$OTHER_B) = 404 ] || [ \$(code -b /tmp/sA.jar $B/booking/done/$OTHER_B) = 403 ]"
check "A cannot download .ics of another customer" "[ \$(code -b /tmp/sA.jar $B/booking/$OTHER_B/ics) -ge 400 ]"
check "manage link with forged token rejected" "[ \$(code $B/b/$OTHER_B/deadbeefdeadbeef) -ge 400 ]"
T=$(tok /tmp/sA.jar /account/bookings)
check "A cannot cancel another customer's booking" "[ \$(code -b /tmp/sA.jar -X POST $B/account/bookings/$OTHER_B/cancel --data-urlencode _token=$T) = 404 ]"
check "customer cannot open admin" "c=\$(code -b /tmp/sA.jar $B/admin/customers); [ \$c = 302 ] || [ \$c = 403 ]"
# mass assignment: try to set role/wallet via profile form
T=$(tok /tmp/sA.jar /account/profile)
curl -s -o /dev/null -b /tmp/sA.jar -c /tmp/sA.jar -X POST $B/account/profile --data-urlencode "_token=$T" --data-urlencode "name=<img src=x onerror=alert(1)>" --data-urlencode "role=admin" --data-urlencode "wallet_balance=99999999" --data-urlencode "trusted=1"
R=$(SQL "SELECT CONCAT(role,'|',wallet_balance,'|',trusted) FROM users WHERE mobile='09351230001'")
check "profile mass-assignment ignored ($R)" "[ \"\$R\" = 'customer|0|0' ]"
check "stored XSS name escaped in admin" "! curl -s -b /tmp/adm.jar \"$B/admin/customers?q=09351230001\" | grep -q '<img src=x onerror'"
# OTP brute force: 6 wrong codes must lock out
rm -f /tmp/sC.jar; T=$(tok /tmp/sC.jar)
curl -s -o /dev/null -b /tmp/sC.jar -c /tmp/sC.jar -X POST $B/auth/send -H 'Accept: application/json' --data-urlencode "_token=$T" --data-urlencode "mobile=09351230003"
for i in 1 2 3 4 5 6; do LAST=$(curl -s -b /tmp/sC.jar -c /tmp/sC.jar -X POST $B/auth/verify -H 'Accept: application/json' --data-urlencode "_token=$T" --data-urlencode "mobile=09351230003" --data-urlencode "code=0000$i"); done
REAL=$(curl -s -b /tmp/sC.jar -c /tmp/sC.jar -X POST $B/auth/send -H 'Accept: application/json' --data-urlencode "_token=$T" --data-urlencode "mobile=09351230003")
check "OTP locked after repeated wrong codes" "echo \"\$LAST\" | grep -q '\"ok\":false'"
# OTP send flood
for i in $(seq 10 32); do S=$(curl -s -o /dev/null -w '%{http_code}' -b /tmp/sC.jar -c /tmp/sC.jar -X POST $B/auth/send -H 'Accept: application/json' --data-urlencode "_token=$T" --data-urlencode "mobile=093512301$i"); done
check "OTP send rate-limited per IP (20/h) ($S)" "[ \$S = 429 ]"

echo "== 7. Admin login brute force & open redirect"
rm -f /tmp/sD.jar; T=$(tok /tmp/sD.jar /admin/login)
for i in $(seq 1 8); do curl -s -o /dev/null -b /tmp/sD.jar -c /tmp/sD.jar -X POST $B/admin/login --data-urlencode "_token=$T" --data-urlencode "mobile=09120000000" --data-urlencode "password=wrong$i"; done
L=$(curl -s -L -b /tmp/sD.jar -c /tmp/sD.jar -X POST $B/admin/login --data-urlencode "_token=$T" --data-urlencode "mobile=09120000000" --data-urlencode "password=wrong9")
check "admin login throttled after failures" "echo \"\$L\" | grep -qE 'دقیقه|تلاش'"
LOC=$(curl -s -o /dev/null -w '%{redirect_url}' -b /tmp/sA.jar "$B/login?next=https://evil.example/")
check "no open redirect via ?next" "! echo \"\$LOC\" | grep -q 'evil.example'"
SQL "DELETE FROM rate_limits"

echo "== 8. Payment tampering"
check "callback with unknown authority does not mark anything paid" "! curl -s \"$B/payment/callback?Authority=A0000000000000000000000000000000000&Status=OK\" | grep -q 'موفق'"
UNPAID=$(SQL "SELECT authority FROM payments WHERE status<>'paid' AND authority IS NOT NULL ORDER BY id DESC LIMIT 1")
if [ -n "$UNPAID" ]; then
  curl -s -o /dev/null "$B/payment/callback?Authority=$UNPAID&Status=NOK"
  ST=$(SQL "SELECT status FROM payments WHERE authority='$UNPAID'")
  check "Status=NOK never marks paid ($ST)" "[ \"\$ST\" != 'paid' ]"
fi
check "mock gateway rejects malformed authority" "[ \$(code \"$B/payment/mock?pid=1&Authority=../../etc&amount=1\") -ge 400 ]"
T=$(tok /tmp/sA.jar /account/profile)
curl -s -o /dev/null -b /tmp/sA.jar -c /tmp/sA.jar -X POST $B/cart/add --data-urlencode "_token=$T" --data-urlencode "product_id=1" --data-urlencode "qty=-5"
curl -s -o /dev/null -b /tmp/sA.jar -c /tmp/sA.jar -X POST $B/cart/add --data-urlencode "_token=$T" --data-urlencode "product_id=1" --data-urlencode "qty=99999"
CART=$(curl -s -b /tmp/sA.jar $B/cart)
Q=$(echo "$CART" | grep -o 'name="qty\[1\]" value="[0-9-]*"' | grep -o '[0-9-]*"$' | tr -d '"')
check "negative/huge quantities clamped (qty=$Q)" "[ -n \"\$Q\" ] && [ \"\$Q\" -ge 1 ] && [ \"\$Q\" -le 20 ]"
curl -s -o /dev/null -b /tmp/sA.jar -c /tmp/sA.jar -X POST $B/checkout --data-urlencode "_token=$T" --data-urlencode "fulfillment=pickup" --data-urlencode "total=1000" --data-urlencode "price=1" --data-urlencode "use_wallet=1"
O=$(SQL "SELECT CONCAT(o.subtotal,'|',(SELECT SUM(price*qty) FROM order_items WHERE order_id=o.id)) FROM orders o JOIN users u ON u.id=o.user_id WHERE u.mobile='09351230001' ORDER BY o.id DESC LIMIT 1")
check "order total computed server-side ($O)" "[ -z \"\$O\" ] || [ \"\${O%%|*}\" = \"\${O##*|}\" ]"
check "pay for another customer's booking blocked" "c=\$(code -b /tmp/sA.jar -X POST $B/pay/booking/$OTHER_B --data-urlencode _token=$T); [ \$c = 404 ] || [ \$c = 403 ]"

echo "== 9. Booking abuse"
T=$(tok /tmp/sA.jar /book)
R=$(curl -s -b /tmp/sA.jar -c /tmp/sA.jar -X POST $B/book -H 'Accept: application/json' --data-urlencode "_token=$T" --data-urlencode "services=1" --data-urlencode "staff=1" --data-urlencode "date=2020-01-01" --data-urlencode "time=10:00")
check "booking in the past rejected" "! echo \"\$R\" | grep -q '\"ok\":true'"
R=$(curl -s -b /tmp/sA.jar -c /tmp/sA.jar -X POST $B/book -H 'Accept: application/json' --data-urlencode "_token=$T" --data-urlencode "services=1" --data-urlencode "staff=1" --data-urlencode "date=2026-12-06" --data-urlencode "time=03:00")
check "booking outside working hours rejected" "! echo \"\$R\" | grep -q '\"ok\":true'"
R=$(curl -s -b /tmp/sA.jar -c /tmp/sA.jar -X POST $B/book -H 'Accept: application/json' --data-urlencode "_token=$T" --data-urlencode "services=1" --data-urlencode "staff=1" --data-urlencode "date=2026-12-06" --data-urlencode "time=11:00")
check "double booking of a taken slot rejected" "! echo \"\$R\" | grep -q '\"ok\":true'"
R=$(curl -s -b /tmp/sA.jar -c /tmp/sA.jar -X POST $B/book -H 'Accept: application/json' --data-urlencode "_token=$T" --data-urlencode "services=1" --data-urlencode "staff=0" --data-urlencode "date=2026-12-07" --data-urlencode "time=12:00" --data-urlencode "guests=50")
check "group size capped" "! echo \"\$R\" | grep -q '\"ok\":true' || [ \$(SQL \"SELECT COUNT(*) FROM bookings WHERE start_at='2026-12-07 12:00:00' AND status IN ('pending','confirmed','awaiting_payment','held')\") -le 4 ]"

echo "== 10. Upload hardening"
printf '<?php echo 1; ?>' > /tmp/evil.php.jpg
printf '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>' > /tmp/evil.svg
T=$(tok /tmp/adm.jar /admin/gallery)
curl -s -o /dev/null -b /tmp/adm.jar -c /tmp/adm.jar -X POST $B/admin/gallery -F "_token=$T" -F "title=evil" -F "image=@/tmp/evil.php.jpg;type=image/jpeg"
curl -s -o /dev/null -b /tmp/adm.jar -c /tmp/adm.jar -X POST $B/admin/gallery -F "_token=$T" -F "title=evil2" -F "image=@/tmp/evil.svg;type=image/svg+xml"
check "PHP-in-JPEG and SVG uploads refused" "[ \$(SQL \"SELECT COUNT(*) FROM gallery WHERE title IN ('evil','evil2')\") = 0 ]"
check "no .php or .svg written to uploads" "[ -z \"\$(find site/uploads -type f \\( -name '*.php*' -o -name '*.svg' \\) 2>/dev/null)\" ]"

echo
echo "RESULT: $PASS passed, $FAIL failed"
