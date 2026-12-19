<?php
/** INVITE · /invite?token= */
$fls_token = fls_old( 'token', sanitize_text_field( wp_unslash( $_GET['token'] ?? '' ) ) );
$fls_inv   = FL_Stores::invite_by_token( $fls_token );
$fls_store = $fls_inv ? FL_Stores::get( $fls_inv->store_id ) : null;
$fls_back  = add_query_arg( 'token', $fls_token, home_url( '/invite/' ) );
$fls_bad   = ! $fls_inv || $fls_inv->revoked_at || ( ! $fls_inv->accepted_at && FL_Clock::ts( $fls_inv->expires_at ) <= FL_Clock::now() );
?>
<section class="fls-card fls-card--gate">
	<h1>קבלת הזמנה</h1>
	<?php fls_view( 'partials/form-error' ); ?>
	<?php if ( $fls_bad ) : ?>
		<p>ההזמנה לא תקפה או שפג תוקפה. בקשו מבעלי החנות לשלוח הזמנה חדשה.</p>
		<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>">לעמוד הבית</a></p>
	<?php else : ?>
		<p>הוזמנת לסטודיו של <strong><?php echo esc_html( $fls_store->name ); ?></strong> בתפקיד <strong><?php echo esc_html( FL_Stores::ROLES[ $fls_inv->role ] ?? $fls_inv->role ); ?></strong>.</p>
		<?php if ( ! is_user_logged_in() ) : ?>
			<p class="fls-muted">ההזמנה מיועדת לכתובת שאליה נשלחה. היכנסו או צרו חשבון עם הכתובת הזו.</p>
			<p class="fls-actions">
				<a class="fls-btn" href="<?php echo esc_url( add_query_arg( 'redirect_to', rawurlencode( $fls_back ), home_url( '/studio/login/' ) ) ); ?>">כניסה</a>
				<a class="fls-btn fls-btn--ghost" href="<?php echo esc_url( add_query_arg( 'redirect_to', rawurlencode( $fls_back ), home_url( '/register/' ) ) ); ?>">יצירת חשבון</a>
			</p>
		<?php else : ?>
			<p class="fls-muted">מחובר כ־<?php echo esc_html( wp_get_current_user()->user_email ); ?>.</p>
			<form method="post" data-fls-once>
				<?php wp_nonce_field( 'fls_gate_invite' ); ?>
				<input type="hidden" name="fls_action" value="invite">
				<input type="hidden" name="token" value="<?php echo esc_attr( $fls_token ); ?>">
				<button type="submit" class="fls-btn">הצטרפות לחנות</button>
			</form>
		<?php endif; ?>
	<?php endif; ?>
</section>
