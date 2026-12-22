#!/usr/bin/env bash
# בדיקת מצב ההשקה (M1) על וורדפרס מקומי מ-tests/setup-wp.sh.
# שימוש: tests/launch-smoke.sh <תיקיית וורדפרס>
# בודק: הסטודיו כבוי ומפנה למערכת, עגלה וקופה מוסתרות, מחירים כולל מע״מ גם בעמודים ישנים מהמסד,
# מתג ההרשמה, לוח הפניות נשאר לצוות, ומצב "ישן" מחזיר את הסטודיו והעגלה.
set -uo pipefail
DIR=${1:?usage: launch-smoke.sh <wp dir>}
REPO=$(cd "$(dirname "$0")/.." && pwd)
H=http://localhost:8099
W="php $DIR/wp-cli.phar --allow-root --path=$DIR"
T=$(mktemp -d)
FAIL=0
ok()   { echo "ok    $1"; }
bad()  { echo "FAIL  $1"; FAIL=1; }
loc()  { curl -s -o /dev/null -w '%{http_code} %{redirect_url}' "$@"; }
expect_redirect() { # path expected-location-prefix
	local got; got=$(loc "$H$1")
	case "$got" in "302 $2"*|"301 $2"*) ok "$1 -> $2" ;; *) bad "$1: expected -> $2, got $got" ;; esac
}
expect_status() { local got; got=$(loc "$H$1"); [ "${got%% *}" = "$2" ] && ok "$1 = $2" || bad "$1: expected $2, got $got"; }
has()    { grep -q -- "$2" "$1" && ok "$3" || bad "$3"; }
hasnt()  { grep -q -- "$2" "$1" && bad "$3" || ok "$3"; }

# --- נתונים כמו באתר החי: עמודים שנבנו מהדפוסים של 0.4.0 (עם "לפני מע״מ" ו"הוספה לעגלה") ---
OLD=2e34eba
git -C "$REPO" cat-file -e "$OLD" 2>/dev/null || git -C "$REPO" fetch -q origin "$OLD" 2>/dev/null || true
git -C "$REPO" show "$OLD:frameluma/patterns/page-packages.php" | sed '1,/^?>/d' > "$T/packages.html"
git -C "$REPO" show "$OLD:frameluma/patterns/legal-terms.php" | sed '1,/^?>/d' > "$T/terms.html"
$W post create "$T/packages.html" --post_type=page --post_title=חבילות --post_name=packages --post_status=publish --porcelain >/dev/null
$W post create "$T/terms.html" --post_type=page --post_title=תנאים --post_name=terms --post_status=publish --porcelain >/dev/null
$W post create --post_type=fl_guide --post_title=מדריך --post_name=prep --post_status=publish \
	--post_content='<!-- wp:heading --><h2>א</h2><!-- /wp:heading --><!-- wp:heading --><h2>ב</h2><!-- /wp:heading -->' --porcelain >/dev/null
PID=$($W eval '$x=new WC_Product_Simple();$x->set_name("FL-ONCE-20");$x->set_sku("FL-ONCE-20");$x->set_regular_price(590);$x->set_virtual(true);$x->set_status("publish");echo $x->save();')
$W user create nerya n@example.com --role=subscriber --user_pass=pw --porcelain >/dev/null
$W eval 'get_user_by("login","nerya")->add_cap("fl_sales");'
$W option delete fls_studio_mode fls_signup_open >/dev/null 2>&1

(cd "$DIR" && php -S localhost:8099 "$DIR/router.php" >"$T/server.log" 2>&1) & SRV=$!
trap 'kill $SRV 2>/dev/null' EXIT
for _ in $(seq 30); do curl -s -o /dev/null "$H/" && break; sleep 0.5; done

echo "== מצב מערכת, הרשמה סגורה (ברירת מחדל)"
expect_redirect /studio/login/ https://pilot.frameluma.com/pilot/login
expect_redirect /studio/ https://pilot.frameluma.com/pilot/login
expect_redirect /studio/works/ https://pilot.frameluma.com/pilot/login
expect_redirect /invite/ https://pilot.frameluma.com/pilot/login
expect_redirect /register/ "$H/#fit"
expect_redirect /ops/ https://pilot.frameluma.com/pilot/admin
expect_redirect /accounts/ "$H/wp-login.php"
expect_redirect "/?fl_add=FL-ONCE-20" "$H/#fit"
expect_redirect "/?fl_start=FL-ONCE-20" "$H/#fit"
for p in /cart/ /checkout/ /my-account/ /shop/ /product/fl-once-20/; do expect_redirect "$p" "$H/packages/"; done
curl -s -c "$T/cj" -b "$T/cj" -o /dev/null "$H/?add-to-cart=$PID"
N=$(curl -s -b "$T/cj" "$H/wp-json/wc/store/v1/cart" | php -r 'echo json_decode(stream_get_contents(STDIN))->items_count ?? "x";')
[ "$N" = 0 ] && ok "?add-to-cart= לא מוסיף לעגלה" || bad "?add-to-cart= הוסיף לעגלה ($N)"
curl -s "$H/packages/" > "$T/pk.html"; curl -s "$H/terms/" > "$T/tm.html"; curl -s "$H/" > "$T/home.html"
hasnt "$T/pk.html" "לפני מע" "חבילות (עמוד ישן מהמסד): אין 'לפני מע״מ'"
has   "$T/pk.html" "כולל מע״מ" "חבילות: 'כולל מע״מ'"
hasnt "$T/pk.html" "הוספה לעגלה" "חבילות: אין 'הוספה לעגלה'"
hasnt "$T/pk.html" "fl_add=" "חבילות: אין קישורי עגלה"
has   "$T/pk.html" 'href="http://localhost:8099/#fit">בדיקת התאמה לחנות' "חבילות: הכפתורים לבדיקת ההתאמה"
has   "$T/tm.html" "המחירים כוללים מע״מ" "תנאים: 'המחירים כוללים מע״מ'"
hasnt "$T/home.html" "לפני מע" "בית: אין 'לפני מע״מ'"
hasnt "$T/home.html" "wc-block-mini-cart" "בית: אין אייקון עגלה"
has   "$T/home.html" 'href="https://pilot.frameluma.com/pilot/login"' "כותרת: כניסה מובילה למערכת"
has   "$T/home.html" 'id="fit"' "בית: טופס בדיקת ההתאמה קיים"
R=$($W eval 'echo do_blocks("<!-- wp:woocommerce/mini-cart /-->");')
[ -z "$R" ] && ok "מיני-עגלה בכותרת שנערכה באתר: מוסתרת" || bad "מיני-עגלה מוצגת"
# לוח הפניות לצוות
curl -s -c "$T/sc" -b "$T/sc" -o /dev/null "$H/wp-login.php"
curl -s -c "$T/sc" -b "$T/sc" -o /dev/null -d "log=nerya&pwd=pw&testcookie=1" -b "wordpress_test_cookie=WP+Cookie+check" "$H/wp-login.php"
[ "$(loc -b "$T/sc" "$H/accounts/")" = "200 " ] && ok "/accounts נפתח לצוות מכירות" || bad "/accounts לא נפתח לצוות"
# ליד נשמר
L=$(curl -s -o /dev/null -w '%{http_code}' -X POST "$H/wp-json/frameluma/v1/lead" -d "kind=fit")
[ "$L" = 200 ] || [ "$L" = 422 ] && ok "נקודת הלידים עונה ($L)" || bad "נקודת הלידים: $L"

echo "== מצב מערכת, הרשמה פתוחה"
$W option update fls_signup_open 1 >/dev/null
expect_redirect /studio/login/ https://pilot.frameluma.com/pilot/start
expect_redirect /register/ https://pilot.frameluma.com/pilot/start
expect_redirect "/?fl_add=FL-ONCE-20" "https://pilot.frameluma.com/pilot/start?plan=FL-ONCE-20"
expect_redirect "/?fl_start=FL-MONTHLY-50" "https://pilot.frameluma.com/pilot/start?plan=FL-MONTHLY-50"
curl -s "$H/packages/" > "$T/pk2.html"
has "$T/pk2.html" 'href="https://pilot.frameluma.com/pilot/start?plan=FL-ONCE-20">להתחיל בחינם' "חבילות: 'להתחיל בחינם' להרשמה במערכת"
curl -sL "$H/guides/prep/" > "$T/g.html"
has "$T/g.html" 'href="https://pilot.frameluma.com/pilot/start"' "מדריך: פעולת הסיום מובילה להרשמה"

echo "== מצב ישן"
$W option update fls_studio_mode legacy >/dev/null
$W option delete fls_signup_open >/dev/null
expect_status /studio/login/ 200
expect_status /cart/ 200
curl -s -c "$T/cj2" -b "$T/cj2" -o /dev/null "$H/?fl_add=FL-ONCE-20"
N=$(curl -s -b "$T/cj2" "$H/wp-json/wc/store/v1/cart" | php -r 'echo json_decode(stream_get_contents(STDIN))->items_count ?? "x";')
[ "$N" = 1 ] && ok "מצב ישן: ?fl_add= מוסיף לעגלה" || bad "מצב ישן: עגלה $N"
$W option delete fls_studio_mode >/dev/null

if grep -iE "fatal|parse error|warning" "$T/server.log" | grep -qi frameluma; then bad "שגיאות PHP בלוג"; grep -iE "fatal|warning" "$T/server.log" | grep -i frameluma | head; else ok "אין שגיאות PHP של frameluma בלוג"; fi
[ $FAIL = 0 ] && echo "ALL PASSED" || echo "SOME FAILED"
exit $FAIL
