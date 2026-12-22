<?php
/**
 * מצב השקה (תוכנית ההשקה, M1): האתר מוביל רק למערכת ב-pilot.frameluma.com.
 *
 * במצב "מערכת" (ברירת המחדל):
 * - הסטודיו של התוסף כבוי: כניסה, הרשמה, הסטודיו של הלקוחות ולוח ההפקות מפנים למערכת.
 * - נשארים: טפסים ולידים, לוח הפניות לצוות (/accounts, כניסה דרך wp-login), ומרכז הידע.
 * - העגלה והקופה של WooCommerce מוסתרות. התשלום והיתרה נמצאים במערכת (PayPlus).
 * - כל המחירים באתר כוללים מע״מ.
 * - "להתחיל בחינם" מוביל להרשמה במערכת רק כשההרשמה פתוחה. עד אז הוא מוביל לבדיקת ההתאמה (ליד).
 *
 * מצב "ישן" מחזיר את הסטודיו של וורדפרס כמו בגרסה 0.1.0. מחליפים בהגדרות ← FrameLuma Studio.
 *
 * @package frameluma-studio
 */

/** @return bool האם האתר במצב מערכת (הסטודיו של וורדפרס כבוי). */
function fls_pilot_mode() {
	if ( defined( 'FLS_STUDIO_MODE' ) ) {
		return 'legacy' !== FLS_STUDIO_MODE;
	}
	return 'legacy' !== get_option( 'fls_studio_mode', 'pilot' );
}

/** @return string כתובת המערכת, בלי לוכסן בסוף. */
function fls_pilot_url() {
	$url = defined( 'FLS_PILOT_URL' ) ? FLS_PILOT_URL : get_option( 'fls_pilot_url', '' );
	$url = $url ? $url : 'https://pilot.frameluma.com';
	return untrailingslashit( $url );
}

/** @return bool האם ההרשמה העצמית במערכת פתוחה לציבור. */
function fls_signup_open() {
	if ( defined( 'FLS_SIGNUP_OPEN' ) ) {
		return (bool) FLS_SIGNUP_OPEN;
	}
	return '1' === (string) get_option( 'fls_signup_open', '' );
}

/**
 * יעד "להתחיל בחינם".
 *
 * @param string $plan מק״ט החבילה שנבחרה (לא חובה). עובר למערכת כ-plan.
 * @return string
 */
function fls_start_url( $plan = '' ) {
	if ( ! fls_signup_open() ) {
		return home_url( '/#fit' );
	}
	$url  = fls_pilot_url() . '/pilot/start';
	$plan = strtoupper( preg_replace( '/[^A-Za-z0-9-]/', '', (string) $plan ) );
	return $plan ? add_query_arg( 'plan', rawurlencode( $plan ), $url ) : $url;
}

/** @return string כניסה ללקוחות קיימים. כשההרשמה פתוחה, אותו עמוד משמש לכניסה ולהרשמה בקוד במייל. */
function fls_login_url() {
	return fls_pilot_url() . ( fls_signup_open() ? '/pilot/start' : '/pilot/login' );
}

/** הפניה למערכת מותרת ב-wp_safe_redirect. */
add_filter(
	'allowed_redirect_hosts',
	function ( $hosts ) {
		$host = wp_parse_url( fls_pilot_url(), PHP_URL_HOST );
		if ( $host ) {
			$hosts[] = $host;
		}
		return $hosts;
	}
);

/**
 * יעד במערכת לנתיב של הסטודיו הישן, או ריק אם הנתיב נשאר בוורדפרס.
 *
 * @param string $route שם הנתיב.
 * @param string $access סוג הגישה.
 * @return string
 */
function fls_pilot_target( $route, $access ) {
	if ( 'sales' === $access ) {
		return ''; // לוח הפניות והלידים נשארים בוורדפרס.
	}
	if ( 'register' === $route ) {
		return fls_start_url();
	}
	if ( 'production' === $access ) {
		return fls_pilot_url() . '/pilot/admin';
	}
	return fls_login_url();
}

/**
 * פעולות שנשארות בלוח הפניות במצב מערכת. כל השאר (חנויות, יחידות, הפקות) מנוהל במערכת.
 *
 * @return string[]
 */
function fls_pilot_allowed_actions() {
	return array( 'lead_update', 'logout' );
}

/** כפתורי החבילות: /?fl_start=FL-ONCE-20, וגם הקישור הישן /?fl_add=. לפני הטיפול של התבנית. */
add_action(
	'template_redirect',
	function () {
		if ( ! fls_pilot_mode() ) {
			return;
		}
		$plan = $_GET['fl_start'] ?? ( $_GET['fl_add'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( '' === $plan || is_array( $plan ) ) {
			return;
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );
		wp_safe_redirect( fls_start_url( sanitize_text_field( wp_unslash( $plan ) ) ) );
		exit;
	},
	0
);

/** עמודי WooCommerce ללקוח (עגלה, קופה, חנות, מוצר, החשבון שלי) מפנים לעמוד החבילות. */
add_action(
	'template_redirect',
	function () {
		if ( ! fls_pilot_mode() || ! function_exists( 'is_woocommerce' ) || is_admin() ) {
			return;
		}
		if ( is_cart() || is_checkout() || is_account_page() || is_woocommerce() ) {
			nocache_headers();
			wp_safe_redirect( home_url( '/packages/' ) );
			exit;
		}
	},
	0
);

/** אין מוצרים לרכישה דרך וורדפרס, גם לא דרך Store API או ?add-to-cart=. */
add_filter(
	'woocommerce_is_purchasable',
	function ( $purchasable ) {
		return fls_pilot_mode() ? false : $purchasable;
	},
	99
);

/** אייקון העגלה לא מוצג, גם אם הכותרת נערכה בעורך האתר. */
add_filter(
	'render_block_woocommerce/mini-cart',
	function ( $html ) {
		return fls_pilot_mode() ? '' : $html;
	},
	99
);

/** "כניסה" בכותרת מוביל ישר למערכת. */
add_filter(
	'render_block_core/navigation-link',
	function ( $html, $block ) {
		if ( ! fls_pilot_mode() || ! isset( $block['attrs']['url'] ) || ! preg_match( '#/studio/login/?$#', (string) $block['attrs']['url'] ) ) {
			return $html;
		}
		$html = preg_replace( '#href="[^"]*/studio/login/?"#', 'href="' . esc_url( fls_login_url() ) . '"', $html );
		return str_replace( '>כניסה לסטודיו<', '>כניסה<', $html );
	},
	20,
	2
);

/** כפתור חבילה בעמוד שנבנה מהדפוס הישן ("הוספה לעגלה"): טקסט ויעד לפי מצב ההרשמה. */
add_filter(
	'render_block_core/button',
	function ( $html ) {
		if ( ! fls_pilot_mode() || ! preg_match( '#href="[^"]*\?fl_(?:add|start)=([A-Za-z0-9-]+)"#', $html, $m ) ) {
			return $html;
		}
		$label = fls_signup_open() ? 'להתחיל בחינם' : 'בדיקת התאמה לחנות';
		$html  = preg_replace( '#href="[^"]*\?fl_(?:add|start)=[A-Za-z0-9-]+"#', 'href="' . esc_url( fls_start_url( $m[1] ) ) . '"', $html );
		return preg_replace( '#(<a\b[^>]*>)(?:הוספה לעגלה|להתחיל בחינם)(</a>)#u', '$1' . $label . '$2', $html );
	},
	20
);

/**
 * כל המחירים באתר כוללים מע״מ (החלטת עירית, 15.12). עמודים שנבנו מהדפוסים הישנים
 * שמורים במסד הנתונים עם "לפני מע״מ", ולכן מתקנים בזמן ההצגה ולא רק בקבצי התבנית.
 *
 * @param string $html HTML.
 * @return string
 */
function fls_vat_inclusive_text( $html ) {
	if ( false === strpos( $html, 'לפני מע' ) ) {
		return $html;
	}
	$q = '(?:״|"|&quot;|&#8221;|&#8243;|”)';
	$html = preg_replace( '/המחירים לפני מע' . $q . 'מ/u', 'המחירים כוללים מע״מ', $html );
	return preg_replace( '/לפני מע' . $q . 'מ/u', 'כולל מע״מ', $html );
}

add_filter(
	'render_block',
	function ( $html ) {
		return ( is_admin() || ! fls_pilot_mode() ) ? $html : fls_vat_inclusive_text( (string) $html );
	},
	20
);
