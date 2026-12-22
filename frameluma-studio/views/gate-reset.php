<?php
/** RESET · /reset?key=&login= */
$fls_f     = fls_form();
$fls_key   = sanitize_text_field( wp_unslash( $_REQUEST['key'] ?? '' ) );
$fls_login = sanitize_text_field( wp_unslash( $_REQUEST['login'] ?? '' ) );
$fls_ok    = $fls_key && $fls_login && ! is_wp_error( check_password_reset_key( $fls_key, $fls_login ) );
?>
<section class="fls-card fls-card--gate">
	<h1>קביעת סיסמה חדשה</h1>
	<?php if ( ! empty( $fls_f['expired'] ) || ! $fls_ok ) : ?>
		<p>הקישור כבר נוצל או שפג תוקפו.</p>
		<p><a class="fls-btn" href="<?php echo esc_url( home_url( '/forgot/' ) ); ?>">בקשת קישור חדש</a></p>
	<?php else : ?>
		<?php fls_view( 'partials/form-error' ); ?>
		<form method="post" class="fls-form" novalidate data-fls-once>
			<?php wp_nonce_field( 'fls_gate_reset' ); ?>
			<input type="hidden" name="fls_action" value="reset">
			<input type="hidden" name="key" value="<?php echo esc_attr( $fls_key ); ?>">
			<input type="hidden" name="login" value="<?php echo esc_attr( $fls_login ); ?>">
			<p class="fls-field"><label for="fls-pass">סיסמה חדשה</label><input id="fls-pass" name="password" type="password" autocomplete="new-password" minlength="8" required aria-describedby="fls-pass-hint"><span id="fls-pass-hint" class="fls-hint">לפחות 8 תווים.</span></p>
			<p><button type="submit" class="fls-btn">שמירה</button></p>
		</form>
	<?php endif; ?>
</section>
