<?php
/** SETTINGS · /studio/settings — הגדרות אישיות בנפרד מהגדרות החנות. */
$store = fls_current_store();
$user  = wp_get_current_user();
?>
<header class="fls-page-head"><h1>חשבון וחנות</h1></header>
<section class="fls-card">
	<h2>הפרופיל שלי</h2>
	<form method="post" class="fls-form" data-fls-once>
		<?php wp_nonce_field( 'fls_settings_profile' ); ?>
		<input type="hidden" name="fls_action" value="settings_profile">
		<p class="fls-field"><label for="s-name">שם</label><input id="s-name" name="display_name" value="<?php echo esc_attr( $user->display_name ); ?>" autocomplete="name"></p>
		<p class="fls-field"><label for="s-email">אימייל</label><input id="s-email" name="email" type="email" value="<?php echo esc_attr( $user->user_email ); ?>" autocomplete="email"></p>
		<p class="fls-field"><label for="s-cur">סיסמה נוכחית <span class="fls-hint">(רק לשינוי אימייל)</span></label><input id="s-cur" name="current_password" type="password" autocomplete="current-password"></p>
		<p class="fls-field"><label for="s-phone">טלפון</label><input id="s-phone" name="phone" type="tel" value="<?php echo esc_attr( get_user_meta( $user->ID, 'fls_phone', true ) ); ?>" autocomplete="tel"></p>
		<p><button class="fls-btn" type="submit">שמירת פרופיל</button> <a href="<?php echo esc_url( home_url( '/forgot/' ) ); ?>">החלפת סיסמה</a></p>
	</form>
</section>
<?php if ( $store ) : ?>
	<section class="fls-card">
		<h2>החנות: <?php echo esc_html( $store->name ); ?></h2>
		<?php if ( fls_can( 'store_settings', $store ) ) : ?>
			<form method="post" class="fls-form" data-fls-once>
				<?php wp_nonce_field( 'fls_settings_store' ); ?>
				<input type="hidden" name="fls_action" value="settings_store">
				<p class="fls-field"><label for="s-notify">נמען אישורים</label><input id="s-notify" name="notify_email" type="email" value="<?php echo esc_attr( $store->notify_email ); ?>"><span class="fls-hint">לכאן יישלחו מסירות ותזכורות. ריק: לבעלים ולמאשרים.</span></p>
				<p class="fls-field"><label for="s-site">אתר החנות</label><input id="s-site" name="site_url" type="url" value="<?php echo esc_attr( $store->site_url ); ?>"></p>
				<p><button class="fls-btn" type="submit">שמירת הגדרות חנות</button></p>
			</form>
		<?php else : ?>
			<p>נמען אישורים: <?php echo esc_html( $store->notify_email ? $store->notify_email : 'הבעלים והמאשרים' ); ?>.</p>
			<p class="fls-muted">רק בעלי החנות משנים את הגדרות החנות.</p>
		<?php endif; ?>
	</section>
<?php endif; ?>
<form method="post">
	<?php wp_nonce_field( 'fls_logout' ); ?>
	<input type="hidden" name="fls_action" value="logout">
	<button type="submit" class="fls-btn fls-btn--ghost">יציאה</button>
</form>
