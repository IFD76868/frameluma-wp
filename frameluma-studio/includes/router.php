<?php
/**
 * נתיבים: /studio/*, /ops/*, /accounts/*, ושערי הכניסה.
 *
 * @package frameluma-studio
 */

/**
 * מפת נתיבים: route => [regex, גישה, כותרת].
 * גישה: gate (כולם), member (מחובר), ops, production, sales.
 *
 * @return array
 */
function fls_routes() {
	return array(
		'login'      => array( '^studio/login/?$', 'gate', 'כניסה לסטודיו' ),
		'register'   => array( '^register/?$', 'gate', 'יצירת חשבון' ),
		'invite'     => array( '^invite/?$', 'gate', 'קבלת הזמנה' ),
		'forgot'     => array( '^forgot/?$', 'gate', 'שכחתי סיסמה' ),
		'reset'      => array( '^reset/?$', 'gate', 'קביעת סיסמה חדשה' ),
		'dash'       => array( '^studio/?$', 'member', 'הסטודיו שלי' ),
		'works'      => array( '^studio/works/?$', 'member', 'היסטוריה' ),
		'work'       => array( '^studio/work/([0-9]+)/?$', 'member', 'בדיקת תמונה' ),
		'new'        => array( '^studio/new/?$', 'member', 'הפקה חדשה' ),
		'style'      => array( '^studio/style/?$', 'member', 'קליטה וסגנון' ),
		'team'       => array( '^studio/team/?$', 'member', 'ניהול צוות' ),
		'package'    => array( '^studio/package/?$', 'member', 'החבילה שלי' ),
		'orders'     => array( '^studio/orders/?$', 'member', 'הזמנות' ),
		'order'      => array( '^studio/orders/([0-9]+)/?$', 'member', 'פרטי הזמנה' ),
		'settings'   => array( '^studio/settings/?$', 'member', 'חשבון וחנות' ),
		'file'       => array( '^studio/file/([0-9]+)/([0-9]+)/(src|res)/?$', 'member', '' ),
		'ops'        => array( '^ops/?$', 'production', 'לוח הפקות וחריגים' ),
		'opjob'      => array( '^ops/work/([0-9]+)/?$', 'production', 'ניהול הפקה' ),
		'ops_new'    => array( '^ops/new/?$', 'production', 'הפקה חדשה לחנות' ),
		'accounts'   => array( '^accounts/?$', 'sales', 'פניות וחנויות' ),
		'account'    => array( '^accounts/([0-9]+)/?$', 'sales', 'תיק חנות' ),
	);
}

/** רישום הנתיבים. */
function fls_register_routes() {
	foreach ( fls_routes() as $name => $r ) {
		$q = 'index.php?fls_route=' . $name;
		if ( 'file' === $name ) {
			$q .= '&fls_id=$matches[1]&fls_v=$matches[2]&fls_side=$matches[3]';
		} elseif ( false !== strpos( $r[0], '([0-9]+)' ) ) {
			$q .= '&fls_id=$matches[1]';
		}
		add_rewrite_rule( $r[0], $q, 'top' );
	}
}
add_action( 'init', 'fls_register_routes' );

add_filter(
	'query_vars',
	function ( $v ) {
		return array_merge( $v, array( 'fls_route', 'fls_id', 'fls_v', 'fls_side' ) );
	}
);

/** @return string הנתיב הנוכחי, או ריק. */
function fls_route() {
	return (string) get_query_var( 'fls_route' );
}

/** בדיקת גישה לפני כל דבר אחר. */
add_action(
	'template_redirect',
	function () {
		$route = fls_route();
		if ( ! $route ) {
			return;
		}
		$routes = fls_routes();
		if ( ! isset( $routes[ $route ] ) ) {
			fls_not_found();
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );
		$access = $routes[ $route ][1];

		// מצב מערכת: הסטודיו של וורדפרס כבוי, והלקוחות והצוות עובדים במערכת. לוח הפניות נשאר.
		if ( fls_pilot_mode() ) {
			$target = fls_pilot_target( $route, $access );
			if ( $target ) {
				wp_safe_redirect( $target );
				exit;
			}
			if ( ! is_user_logged_in() ) {
				wp_safe_redirect( wp_login_url( home_url( add_query_arg( array() ) ) ) );
				exit;
			}
		}

		if ( 'gate' !== $access && ! is_user_logged_in() ) {
			// קישור ישיר חוזר ליעד אחרי זיהוי ובדיקת הרשאות.
			$back = home_url( add_query_arg( array() ) );
			wp_safe_redirect( add_query_arg( 'redirect_to', rawurlencode( $back ), home_url( '/studio/login/' ) ) );
			exit;
		}
		// צוות בלי הרשאה מתאימה: 404, בלי לחשוף שהעמוד קיים.
		if ( 'production' === $access && ! current_user_can( 'fl_production' ) ) {
			fls_not_found();
		}
		if ( 'sales' === $access && ! current_user_can( 'fl_sales' ) && ! current_user_can( 'fl_ops' ) ) {
			fls_not_found();
		}
		if ( 'file' === $route ) {
			fls_serve_file( (int) get_query_var( 'fls_id' ), (int) get_query_var( 'fls_v' ), get_query_var( 'fls_side' ) );
		}
		if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
			fls_handle_post( $route );
		}
		do_action( 'fls_before_view', $route );
	},
	1
);

add_filter(
	'template_include',
	function ( $tpl ) {
		return fls_route() ? FLS_DIR . 'views/shell.php' : $tpl;
	},
	99
);

add_filter(
	'document_title_parts',
	function ( $parts ) {
		$r = fls_routes()[ fls_route() ] ?? null;
		if ( $r && $r[2] ) {
			$parts['title'] = $r[2];
		}
		return $parts;
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( fls_route() ) {
			wp_enqueue_style( 'fls-studio', FLS_URL . 'assets/studio.css', array(), FLS_VERSION );
			wp_enqueue_script( 'fls-studio', FLS_URL . 'assets/studio.js', array(), FLS_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		}
	}
);

/**
 * הצגת תצוגה מתיקיית views עם משתנים.
 *
 * @param string $view שם.
 * @param array  $vars משתנים.
 */
function fls_view( $view, $vars = array() ) {
	extract( $vars, EXTR_SKIP ); // phpcs:ignore
	include FLS_DIR . 'views/' . $view . '.php';
}

/** ניווט הסטודיו לפי תפקיד. */
function fls_studio_nav() {
	$store = fls_current_store();
	$items = array( array( 'dash', '/studio/', 'הסטודיו שלי', 'view' ), array( 'works', '/studio/works/', 'היסטוריה', 'view' ) );
	if ( $store && fls_can( 'produce' ) ) {
		$items[] = array( 'new', '/studio/new/', 'הפקה חדשה', 'produce' );
	}
	$items[] = array( 'style', '/studio/style/', 'סגנון', 'style' );
	$items[] = array( 'package', '/studio/package/', 'החבילה שלי', 'balance' );
	$items[] = array( 'orders', '/studio/orders/', 'הזמנות', 'orders' );
	$items[] = array( 'team', '/studio/team/', 'צוות', 'team' );
	$items[] = array( 'settings', '/studio/settings/', 'הגדרות', 'view' );
	$out = array();
	foreach ( $items as $i ) {
		if ( $store && fls_can( $i[3] ) ) {
			$out[] = $i;
		}
	}
	if ( ! $store ) {
		$out[] = array( 'settings', '/studio/settings/', 'הגדרות', 'view' );
	}
	return $out;
}
