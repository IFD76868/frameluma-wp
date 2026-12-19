<?php
/**
 * שערים: כניסה, יצירת חשבון, קבלת הזמנה, בקשת איפוס וקביעת סיסמה.
 * שגיאה מציגה את אותו טופס עם השדות הבטוחים לשמירה (בלי סיסמה).
 *
 * @package frameluma-studio
 */

/** @var array מצב הטופס לתצוגה: error, fields, done. */
$GLOBALS['fls_form'] = array();

/** @return array */
function fls_form() {
	return $GLOBALS['fls_form'];
}

/** @param string $error הודעה. */
function fls_form_error( $error, $fields = array() ) {
	$GLOBALS['fls_form'] = array( 'error' => $error, 'fields' => $fields );
}

/** @return string ערך שדה שנשמר אחרי שגיאה. */
function fls_old( $name, $default = '' ) {
	return (string) ( $GLOBALS['fls_form']['fields'][ $name ] ?? $default );
}

/**
 * יעד חזרה פנימי ומאומת בלבד.
 *
 * @param string $raw בקשה.
 * @param string $fallback ברירת מחדל.
 * @return string
 */
function fls_safe_redirect_target( $raw, $fallback ) {
	$raw = $raw ? wp_unslash( $raw ) : '';
	if ( ! $raw ) {
		return $fallback;
	}
	$url  = wp_validate_redirect( $raw, '' );
	$home = wp_parse_url( home_url() );
	$dest = wp_parse_url( $url );
	if ( ! $url || ( isset( $dest['host'] ) && $dest['host'] !== $home['host'] ) || false !== strpos( $url, 'wp-login.php' ) ) {
		return $fallback;
	}
	return $url;
}

/** @return string יעד ברירת מחדל אחרי כניסה לפי תפקיד. */
function fls_default_destination( $user_id ) {
	if ( FL_Stores::for_user( $user_id ) ) {
		return home_url( '/studio/' );
	}
	if ( user_can( $user_id, 'fl_production' ) ) {
		return home_url( '/ops/' );
	}
	if ( user_can( $user_id, 'fl_sales' ) ) {
		return home_url( '/accounts/' );
	}
	return home_url( '/studio/' );
}

/** משתמש מחובר שנכנס לשער כניסה / הרשמה / איפוס: ישר ליעד. */
add_action(
	'fls_before_view',
	function ( $route ) {
		if ( is_user_logged_in() && in_array( $route, array( 'login', 'register', 'forgot' ), true ) ) {
			$uid = get_current_user_id();
			wp_safe_redirect( fls_safe_redirect_target( $_GET['redirect_to'] ?? '', fls_default_destination( $uid ) ) );
			exit;
		}
	}
);

/** כניסה. הודעת כשל כללית בלבד. */
function fls_handle_login() {
	$email = sanitize_text_field( wp_unslash( $_POST['email'] ?? '' ) );
	$pass  = (string) wp_unslash( $_POST['password'] ?? '' );
	$keep  = array( 'email' => $email, 'redirect_to' => sanitize_text_field( wp_unslash( $_POST['redirect_to'] ?? '' ) ) );
	if ( '' === $email || '' === $pass ) {
		fls_form_error( 'צריך אימייל וסיסמה.', $keep );
		return;
	}
	$user = wp_signon(
		array(
			'user_login'    => $email,
			'user_password' => $pass,
			'remember'      => ! empty( $_POST['remember'] ),
		),
		is_ssl()
	);
	if ( is_wp_error( $user ) ) {
		fls_form_error( 'האימייל או הסיסמה שגויים.', $keep );
		return;
	}
	wp_safe_redirect( fls_safe_redirect_target( $_POST['redirect_to'] ?? '', fls_default_destination( $user->ID ) ) );
	exit;
}

/** יצירת חשבון רוכש. אין בעלות על חנות קיימת לפי דומיין המייל. */
function fls_handle_register() {
	$name  = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$pass  = (string) wp_unslash( $_POST['password'] ?? '' );
	$keep  = array( 'name' => $name, 'email' => $email, 'redirect_to' => sanitize_text_field( wp_unslash( $_POST['redirect_to'] ?? '' ) ) );
	if ( '' === $name ) {
		fls_form_error( 'צריך שם.', $keep );
		return;
	}
	if ( ! is_email( $email ) ) {
		fls_form_error( 'כתובת האימייל לא תקינה.', $keep );
		return;
	}
	if ( strlen( $pass ) < 8 ) {
		fls_form_error( 'הסיסמה צריכה לפחות 8 תווים.', $keep );
		return;
	}
	if ( email_exists( $email ) ) {
		$keep['exists'] = '1';
		fls_form_error( 'כבר יש חשבון עם האימייל הזה. אפשר להיכנס, או לבקש קישור לאיפוס סיסמה.', $keep );
		return;
	}
	$role = get_role( 'customer' ) ? 'customer' : 'subscriber';
	$uid  = wp_insert_user(
		array(
			'user_login'   => $email,
			'user_email'   => $email,
			'user_pass'    => $pass,
			'display_name' => $name,
			'first_name'   => $name,
			'role'         => $role,
		)
	);
	if ( is_wp_error( $uid ) ) {
		fls_form_error( 'לא הצלחנו ליצור חשבון. נסו שוב.', $keep );
		return;
	}
	wp_set_current_user( $uid );
	wp_set_auth_cookie( $uid, true, is_ssl() );
	do_action( 'fls_user_registered', $uid );
	$fallback = function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/studio/' );
	wp_safe_redirect( fls_safe_redirect_target( $_POST['redirect_to'] ?? '', $fallback ) );
	exit;
}

/** קבלת הזמנה על ידי המשתמש המחובר. */
function fls_handle_invite() {
	if ( ! is_user_logged_in() ) {
		return;
	}
	$token = sanitize_text_field( wp_unslash( $_POST['token'] ?? '' ) );
	try {
		$store_id = FL_Stores::accept_invite( $token, wp_get_current_user() );
		update_user_meta( get_current_user_id(), 'fls_store', $store_id );
		fls_flash( 'הצטרפת לסטודיו של ' . FL_Stores::get( $store_id )->name . '.' );
		wp_safe_redirect( home_url( '/studio/' ) );
		exit;
	} catch ( FL_Error $e ) {
		fls_form_error( $e->getMessage(), array( 'token' => $token ) );
	}
}

/** בקשת איפוס: תשובה אחידה בלי לחשוף אם יש חשבון. */
function fls_handle_forgot() {
	$email = sanitize_text_field( wp_unslash( $_POST['email'] ?? '' ) );
	if ( '' !== $email ) {
		$key = 'fls_forgot_' . md5( strtolower( $email ) );
		if ( ! get_transient( $key ) ) { // קישור אחד לכל כתובת בכל 10 דקות.
			set_transient( $key, 1, 10 * MINUTE_IN_SECONDS );
			$user = get_user_by( 'email', $email );
			if ( $user ) {
				retrieve_password( $user->user_login );
			}
		}
	}
	$GLOBALS['fls_form'] = array( 'done' => true );
}

/** הקישור במייל האיפוס מוביל ל-/reset של הסטודיו. */
add_filter(
	'retrieve_password_message',
	function ( $message, $key, $user_login ) {
		$url = add_query_arg( array( 'key' => $key, 'login' => rawurlencode( $user_login ) ), home_url( '/reset/' ) );
		return "ביקשת לקבוע סיסמה חדשה לסטודיו של FrameLuma.\r\n\r\nלקביעת סיסמה חדשה (הקישור חד־פעמי):\r\n" . $url . "\r\n\r\nאם לא ביקשת, אפשר להתעלם מההודעה.";
	},
	10,
	3
);
add_filter(
	'retrieve_password_title',
	function () {
		return 'FrameLuma · קביעת סיסמה חדשה';
	}
);

/** קביעת סיסמה חדשה. קישור שפג מפנה לבקשה חדשה. */
function fls_handle_reset() {
	$key   = sanitize_text_field( wp_unslash( $_POST['key'] ?? '' ) );
	$login = sanitize_text_field( wp_unslash( $_POST['login'] ?? '' ) );
	$pass  = (string) wp_unslash( $_POST['password'] ?? '' );
	$user  = check_password_reset_key( $key, $login );
	if ( is_wp_error( $user ) ) {
		$GLOBALS['fls_form'] = array( 'expired' => true );
		return;
	}
	if ( strlen( $pass ) < 8 ) {
		fls_form_error( 'הסיסמה צריכה לפחות 8 תווים.' );
		return;
	}
	reset_password( $user, $pass );
	wp_safe_redirect( add_query_arg( 'reset', '1', home_url( '/studio/login/' ) ) );
	exit;
}
