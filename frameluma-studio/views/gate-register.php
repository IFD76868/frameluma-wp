<?php
/** SIGNUP · /register */
$fls_redirect = fls_old( 'redirect_to', sanitize_text_field( wp_unslash( $_GET['redirect_to'] ?? '' ) ) );
?>
<section class="fls-card fls-card--gate">
	<h1>יצירת חשבון</h1>
	<p class="fls-muted">לרכישת חבילה ולכניסה לסטודיו. אחרי היצירה נמשיך לקופה.</p>
	<?php fls_view( 'partials/form-error' ); ?>
	<?php if ( fls_old( 'exists' ) ) : ?>
		<p><a class="fls-btn fls-btn--ghost" href="<?php echo esc_url( add_query_arg( 'redirect_to', rawurlencode( $fls_redirect ), home_url( '/studio/login/' ) ) ); ?>">כניסה עם החשבון הקיים</a> <a href="<?php echo esc_url( home_url( '/forgot/' ) ); ?>">שכחתי סיסמה</a></p>
	<?php endif; ?>
	<form method="post" class="fls-form" novalidate data-fls-once>
		<?php wp_nonce_field( 'fls_gate_register' ); ?>
		<input type="hidden" name="fls_action" value="register">
		<input type="hidden" name="redirect_to" value="<?php echo esc_attr( $fls_redirect ); ?>">
		<p class="fls-field"><label for="fls-name">שם</label><input id="fls-name" name="name" autocomplete="name" required value="<?php echo esc_attr( fls_old( 'name' ) ); ?>"></p>
		<p class="fls-field"><label for="fls-email">אימייל</label><input id="fls-email" name="email" type="email" autocomplete="email" required value="<?php echo esc_attr( fls_old( 'email' ) ); ?>"></p>
		<p class="fls-field"><label for="fls-pass">סיסמה</label><input id="fls-pass" name="password" type="password" autocomplete="new-password" minlength="8" required aria-describedby="fls-pass-hint"><span id="fls-pass-hint" class="fls-hint">לפחות 8 תווים.</span></p>
		<p><button type="submit" class="fls-btn">יצירת חשבון</button></p>
	</form>
	<p class="fls-muted">כבר יש חשבון? <a href="<?php echo esc_url( add_query_arg( 'redirect_to', rawurlencode( $fls_redirect ), home_url( '/studio/login/' ) ) ); ?>">כניסה</a></p>
</section>
