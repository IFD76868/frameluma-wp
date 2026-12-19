<?php
/** FORGOT · /forgot */
$fls_f = fls_form();
?>
<section class="fls-card fls-card--gate">
	<h1>שכחתי סיסמה</h1>
	<?php if ( ! empty( $fls_f['done'] ) ) : ?>
		<div class="fls-notice fls-notice--ok" role="status" tabindex="-1" data-fls-focus>אם יש חשבון עם הכתובת הזו, שלחנו אליה קישור לקביעת סיסמה חדשה. הקישור חד־פעמי.</div>
		<p><a href="<?php echo esc_url( home_url( '/studio/login/' ) ); ?>">חזרה לכניסה</a></p>
	<?php else : ?>
		<p class="fls-muted">נשלח קישור לקביעת סיסמה חדשה.</p>
		<form method="post" class="fls-form" novalidate data-fls-once>
			<?php wp_nonce_field( 'fls_gate_forgot' ); ?>
			<input type="hidden" name="fls_action" value="forgot">
			<p class="fls-field"><label for="fls-email">אימייל</label><input id="fls-email" name="email" type="email" autocomplete="email" required></p>
			<p><button type="submit" class="fls-btn">שליחת קישור</button></p>
		</form>
	<?php endif; ?>
</section>
