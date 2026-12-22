<?php
/**
 * טופס בדיקת התאמה (fl_fit_form) וטופס יצירת קשר (fl_contact_form).
 * כל שליחה נשמרת פעם אחת לפי submit_key. כשל משמר את השדות. אישור מוצג רק אחרי שמירה.
 * עובד גם בלי JS (admin-post), ועם JS דרך REST.
 *
 * @package frameluma-studio
 */

/**
 * אימות ושמירה.
 *
 * @param string $kind fit|contact.
 * @param array  $in קלט גולמי.
 * @return array{ok:bool, id?:int, errors?:array, message?:string}
 */
function fls_process_lead( $kind, $in ) {
	$in = wp_unslash( $in );
	if ( ! empty( $in['website'] ) ) { // מלכודת לבוטים: מחזירים הצלחה בלי לשמור.
		return array( 'ok' => true, 'id' => 0 );
	}
	$key = (string) ( $in['submit_key'] ?? '' );
	if ( ! preg_match( '/^[a-f0-9-]{36}$/', $key ) ) {
		return array( 'ok' => false, 'errors' => array( '_form' => 'פג תוקף הטופס. רעננו את העמוד ונסו שוב.' ) );
	}
	$ip    = sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '' );
	$rkey  = 'fls_rate_' . md5( $ip );
	$count = (int) get_transient( $rkey );
	if ( $count >= 10 ) {
		return array( 'ok' => false, 'errors' => array( '_form' => 'נשלחו הרבה פניות מהכתובת הזו. נסו שוב בעוד שעה.' ) );
	}
	$errors = array();
	$data   = array();
	if ( 'fit' === $kind ) {
		$url = trim( sanitize_text_field( $in['shop_url'] ?? '' ) );
		if ( $url && ! preg_match( '#^https?://#i', $url ) ) {
			$url = 'https://' . $url;
		}
		if ( ! $url || ! wp_http_validate_url( $url ) || false === strpos( (string) wp_parse_url( $url, PHP_URL_HOST ), '.' ) ) {
			$errors['shop_url'] = 'צריך קישור לחנות, למשל shop.co.il';
		}
		$pref = sanitize_key( $in['contact_pref'] ?? '' );
		if ( ! in_array( $pref, array( 'email', 'phone', 'whatsapp' ), true ) ) {
			$errors['contact_pref'] = 'בחרו איך לחזור אליכם.';
		}
		$contact = trim( sanitize_text_field( $in['contact'] ?? '' ) );
		if ( 'email' === $pref && ! is_email( $contact ) ) {
			$errors['contact'] = 'כתובת אימייל לא תקינה.';
		} elseif ( in_array( $pref, array( 'phone', 'whatsapp' ), true ) && ! preg_match( '/^[0-9+\-\s()]{9,20}$/', $contact ) ) {
			$errors['contact'] = 'מספר טלפון לא תקין.';
		} elseif ( '' === $contact ) {
			$errors['contact'] = 'צריך אימייל או טלפון.';
		}
		$data = array( 'shop_url' => esc_url_raw( $url ), 'contact_pref' => $pref, 'contact' => $contact );
	} else {
		$name    = trim( sanitize_text_field( $in['name'] ?? '' ) );
		$email   = trim( sanitize_email( $in['email'] ?? '' ) );
		$subject = trim( sanitize_text_field( $in['subject'] ?? '' ) );
		$message = trim( sanitize_textarea_field( $in['message'] ?? '' ) );
		if ( '' === $name ) {
			$errors['name'] = 'צריך שם.';
		}
		if ( ! is_email( $email ) ) {
			$errors['email'] = 'כתובת אימייל לא תקינה.';
		}
		if ( '' === $subject ) {
			$errors['subject'] = 'צריך נושא.';
		}
		if ( '' === $message ) {
			$errors['message'] = 'צריך הודעה.';
		}
		$data = array( 'name' => $name, 'contact' => $email, 'contact_pref' => 'email', 'subject' => $subject, 'message' => mb_substr( $message, 0, 5000 ) );
	}
	if ( $errors ) {
		return array( 'ok' => false, 'errors' => $errors );
	}
	$res = FL_Leads::create( $kind, $data, $key );
	if ( $res['created'] ) {
		set_transient( $rkey, $count + 1, HOUR_IN_SECONDS );
		fls_notify_lead( $res['id'], $kind );
	}
	return array( 'ok' => true, 'id' => $res['id'] );
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'frameluma/v1',
			'/lead',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $r ) {
					$kind = 'contact' === $r->get_param( 'kind' ) ? 'contact' : 'fit';
					$out  = fls_process_lead( $kind, wp_slash( $r->get_params() ) );
					return new WP_REST_Response( $out, $out['ok'] ? 200 : 422 );
				},
			)
		);
	}
);

/** בלי JS: admin-post וחזרה לעמוד עם תוצאה. */
function fls_lead_fallback() {
	$kind = 'contact' === ( $_POST['kind'] ?? '' ) ? 'contact' : 'fit';
	$out  = fls_process_lead( $kind, $_POST );
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	$back = remove_query_arg( array( 'fl_lead', 'fl_k' ), $back );
	$key  = sanitize_text_field( wp_unslash( $_POST['submit_key'] ?? '' ) );
	if ( $out['ok'] ) {
		$back = add_query_arg( array( 'fl_lead' => 'ok' ), $back );
	} else {
		set_transient( 'fls_form_' . md5( $key ), array( 'errors' => $out['errors'], 'values' => array_map( 'sanitize_text_field', wp_unslash( $_POST ) ) ), 600 );
		$back = add_query_arg( array( 'fl_lead' => 'err', 'fl_k' => $key ), $back );
	}
	wp_safe_redirect( $back . ( 'fit' === $kind ? '#fit' : '#contact-form' ) );
	exit;
}
add_action( 'admin_post_nopriv_fls_lead', 'fls_lead_fallback' );
add_action( 'admin_post_fls_lead', 'fls_lead_fallback' );

/**
 * מצב טופס אחרי חזרה בלי JS.
 *
 * @return array{errors: array, values: array, key: string, ok: bool}
 */
function fls_lead_state() {
	$ok  = 'ok' === ( $_GET['fl_lead'] ?? '' );
	$key = sanitize_text_field( wp_unslash( $_GET['fl_k'] ?? '' ) );
	$st  = $key ? get_transient( 'fls_form_' . md5( $key ) ) : false;
	return array(
		'ok'     => $ok,
		'errors' => $st['errors'] ?? array(),
		'values' => $st['values'] ?? array(),
		'key'    => $st ? $key : wp_generate_uuid4(),
	);
}

/** שדה עם תווית קבועה ושגיאה צמודה. */
function fls_lead_field( $name, $label, $input, $errors ) {
	$err = $errors[ $name ] ?? '';
	$id  = 'fl-' . $name;
	$out = '<p class="fl-field' . ( $err ? ' has-error' : '' ) . '"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . ' <span aria-hidden="true">*</span></label>' . $input;
	$out .= '<span class="fl-error" id="' . esc_attr( $id ) . '-err" ' . ( $err ? '' : 'hidden' ) . '>' . esc_html( $err ) . '</span></p>';
	return $out;
}

/** @return string פתיחת טופס משותפת. */
function fls_lead_open( $kind, $state ) {
	wp_enqueue_script( 'fls-forms', FLS_URL . 'assets/forms.js', array(), FLS_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_localize_script( 'fls-forms', 'flsForms', array( 'endpoint' => esc_url_raw( rest_url( 'frameluma/v1/lead' ) ) ) );
	$out  = '<form class="fl-lead-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" novalidate data-kind="' . esc_attr( $kind ) . '">';
	$out .= '<input type="hidden" name="action" value="fls_lead"><input type="hidden" name="kind" value="' . esc_attr( $kind ) . '">';
	$out .= '<input type="hidden" name="submit_key" value="' . esc_attr( $state['key'] ) . '">';
	$out .= '<p class="fl-hp" aria-hidden="true"><label>אתר<input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>';
	$out .= '<div class="fl-form-error" role="alert" ' . ( empty( $state['errors']['_form'] ) ? 'hidden' : '' ) . '>' . esc_html( $state['errors']['_form'] ?? '' ) . '</div>';
	return $out;
}

add_shortcode(
	'fl_fit_form',
	function () {
		$st = fls_lead_state();
		if ( $st['ok'] ) {
			return '<div class="fl-lead-ok" role="status" tabindex="-1">קיבלנו. נחזור אליכם עם הצעה לשני דגמים שלכם, בדרך שבחרתם.</div>';
		}
		$v    = $st['values'];
		$e    = $st['errors'];
		$pref = $v['contact_pref'] ?? 'email';
		$out  = fls_lead_open( 'fit', $st );
		$out .= fls_lead_field( 'shop_url', 'קישור לחנות', '<input id="fl-shop_url" name="shop_url" type="url" inputmode="url" autocomplete="url" required value="' . esc_attr( $v['shop_url'] ?? '' ) . '" aria-describedby="fl-shop_url-err">', $e );
		$radios = '';
		foreach ( array( 'email' => 'אימייל', 'phone' => 'טלפון', 'whatsapp' => 'וואטסאפ' ) as $k => $l ) {
			$radios .= '<label class="fl-radio"><input type="radio" name="contact_pref" value="' . esc_attr( $k ) . '" ' . checked( $pref, $k, false ) . '> ' . esc_html( $l ) . '</label>';
		}
		$err  = $e['contact_pref'] ?? '';
		$out .= '<fieldset class="fl-field' . ( $err ? ' has-error' : '' ) . '"><legend>איך לחזור אליכם? <span aria-hidden="true">*</span></legend>' . $radios . '<span class="fl-error" id="fl-contact_pref-err" ' . ( $err ? '' : 'hidden' ) . '>' . esc_html( $err ) . '</span></fieldset>';
		$is_mail = 'email' === $pref;
		$out    .= fls_lead_field( 'contact', $is_mail ? 'אימייל' : 'טלפון', '<input id="fl-contact" name="contact" type="' . ( $is_mail ? 'email' : 'tel' ) . '" autocomplete="' . ( $is_mail ? 'email' : 'tel' ) . '" required value="' . esc_attr( $v['contact'] ?? '' ) . '" aria-describedby="fl-contact-err">', $e );
		$out    .= '<p><button type="submit" data-fl-cta="HOME-03">שליחה לבדיקת התאמה</button></p>';
		$out    .= '<p class="fl-privacy">נשתמש בפרטים רק כדי לחזור אליכם. <a href="/privacy/">פרטיות</a></p></form>';
		return $out;
	}
);

add_shortcode(
	'fl_contact_form',
	function () {
		$st = fls_lead_state();
		if ( $st['ok'] ) {
			return '<div class="fl-lead-ok" role="status" tabindex="-1">ההודעה נשמרה. נחזור אליכם במייל.</div>';
		}
		$v    = $st['values'];
		$e    = $st['errors'];
		$out  = '<div id="contact-form"></div>' . fls_lead_open( 'contact', $st );
		$out .= fls_lead_field( 'name', 'שם', '<input id="fl-name" name="name" autocomplete="name" required value="' . esc_attr( $v['name'] ?? '' ) . '" aria-describedby="fl-name-err">', $e );
		$out .= fls_lead_field( 'email', 'אימייל', '<input id="fl-email" name="email" type="email" autocomplete="email" required value="' . esc_attr( $v['email'] ?? '' ) . '" aria-describedby="fl-email-err">', $e );
		$out .= fls_lead_field( 'subject', 'נושא', '<input id="fl-subject" name="subject" required value="' . esc_attr( $v['subject'] ?? '' ) . '" aria-describedby="fl-subject-err">', $e );
		$out .= fls_lead_field( 'message', 'הודעה', '<textarea id="fl-message" name="message" rows="5" required aria-describedby="fl-message-err">' . esc_textarea( $v['message'] ?? '' ) . '</textarea>', $e );
		$out .= '<p><button type="submit" data-fl-cta="CONTACT-01">שליחה</button></p></form>';
		return $out;
	}
);
