<?php
/** LOGIN · /studio/login */
$fls_redirect = fls_old( 'redirect_to', sanitize_text_field( wp_unslash( $_GET['redirect_to'] ?? '' ) ) );
?>
<section class="fls-card fls-card--gate">
	<h1>כניסה לסטודיו</h1>
	<?php if ( ! empty( $_GET['reset'] ) ) : ?>
		<div class="fls-notice fls-notice--ok" role="status">הסיסמה נשמרה. אפשר להיכנס.</div>
	<?php endif; ?>
	<?php if ( $fls_redirect && false !== strpos( $fls_redirect, '/studio/work/' ) ) : ?>
		<p class="fls-muted">אחרי הכניסה נחזור לתמונה שפתחת.</p>
	<?php elseif ( $fls_redirect && ( false !== strpos( $fls_redirect, 'checkout' ) || false !== strpos( $fls_redirect, 'cart' ) ) ) : ?>
		<p class="fls-muted">אחרי הכניסה נחזור לקופה עם החבילה שבחרת.</p>
	<?php endif; ?>
	<?php fls_view( 'partials/form-error' ); ?>
	<form method="post" class="fls-form" novalidate data-fls-once>
		<?php wp_nonce_field( 'fls_gate_login' ); ?>
		<input type="hidden" name="fls_action" value="login">
		<input type="hidden" name="redirect_to" value="<?php echo esc_attr( $fls_redirect ); ?>">
		<p class="fls-field"><label for="fls-email">אימייל</label><input id="fls-email" name="email" type="email" autocomplete="username" required value="<?php echo esc_attr( fls_old( 'email' ) ); ?>"></p>
		<p class="fls-field"><label for="fls-pass">סיסמה</label><input id="fls-pass" name="password" type="password" autocomplete="current-password" required></p>
		<p class="fls-check"><label><input type="checkbox" name="remember" value="1"> להישאר מחובר</label></p>
		<p><button type="submit" class="fls-btn">כניסה</button></p>
	</form>
	<p><a href="<?php echo esc_url( home_url( '/forgot/' ) ); ?>">שכחתי סיסמה</a></p>
	<p class="fls-muted">אין עדיין חשבון? <a href="<?php echo esc_url( add_query_arg( 'redirect_to', rawurlencode( $fls_redirect ), home_url( '/register/' ) ) ); ?>">יצירת חשבון</a> · חברי צוות של חנות מצטרפים מקישור ההזמנה.</p>
</section>
