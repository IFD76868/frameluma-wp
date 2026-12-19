<?php
/** TEAM · /studio/team — בעלים. */
$store = fls_current_store();
echo '<header class="fls-page-head"><h1>ניהול צוות</h1></header>';
if ( ! $store || ! fls_can( 'team', $store ) ) {
	echo '<p class="fls-empty">רק בעלי החנות מנהלים צוות.</p>';
	return;
}
$me = get_current_user_id();
?>
<table class="fls-table">
	<caption class="screen-reader-text">חברי הצוות</caption>
	<thead><tr><th scope="col">שם</th><th scope="col">אימייל</th><th scope="col">תפקיד</th><th scope="col"><span class="screen-reader-text">פעולות</span></th></tr></thead>
	<tbody>
	<?php foreach ( FL_Stores::members( $store->id ) as $mem ) : $u = get_userdata( $mem->user_id ); if ( ! $u ) { continue; } ?>
		<tr>
			<td><?php echo esc_html( $u->display_name ); ?><?php echo $mem->user_id == $me ? ' <span class="fls-muted">(את/ה)</span>' : ''; ?></td>
			<td><?php echo esc_html( $u->user_email ); ?></td>
			<td>
				<form method="post" class="fls-inline" data-fls-once>
					<?php wp_nonce_field( 'fls_team_role' ); ?>
					<input type="hidden" name="fls_action" value="team_role">
					<input type="hidden" name="user_id" value="<?php echo (int) $mem->user_id; ?>">
					<label class="screen-reader-text" for="role-<?php echo (int) $mem->id; ?>">תפקיד</label>
					<select id="role-<?php echo (int) $mem->id; ?>" name="role"><?php foreach ( FL_Stores::ROLES as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $mem->role, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
					<button type="submit" class="fls-btn fls-btn--small">שמירה</button>
				</form>
			</td>
			<td>
				<form method="post" data-fls-once data-fls-confirm="לבטל את הגישה של <?php echo esc_attr( $u->display_name ); ?>? הגישה תיחסם מיד.">
					<?php wp_nonce_field( 'fls_team_revoke' ); ?>
					<input type="hidden" name="fls_action" value="team_revoke">
					<input type="hidden" name="user_id" value="<?php echo (int) $mem->user_id; ?>">
					<button type="submit" class="fls-link">ביטול גישה</button>
				</form>
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>

<?php $invites = FL_Stores::open_invites( $store->id ); if ( $invites ) : ?>
	<h2>הזמנות פתוחות</h2>
	<ul class="fls-list">
		<?php foreach ( $invites as $inv ) : ?>
			<li><?php echo esc_html( $inv->email ); ?> · <?php echo esc_html( FL_Stores::ROLES[ $inv->role ] ?? $inv->role ); ?> · בתוקף עד <?php echo esc_html( fls_date( $inv->expires_at ) ); ?>
				<form method="post" class="fls-inline"><?php wp_nonce_field( 'fls_invite_revoke' ); ?><input type="hidden" name="fls_action" value="invite_revoke"><input type="hidden" name="invite_id" value="<?php echo (int) $inv->id; ?>"><button class="fls-link" type="submit">ביטול</button></form>
			</li>
		<?php endforeach; ?>
	</ul>
<?php endif; ?>

<h2>הזמנה לצוות</h2>
<form method="post" class="fls-form fls-form--row" novalidate data-fls-once>
	<?php wp_nonce_field( 'fls_team_invite' ); ?>
	<input type="hidden" name="fls_action" value="team_invite">
	<p class="fls-field"><label for="inv-email">אימייל <span aria-hidden="true">*</span></label><input id="inv-email" name="email" type="email" required></p>
	<p class="fls-field"><label for="inv-role">תפקיד <span aria-hidden="true">*</span></label><select id="inv-role" name="role" required><option value="">בחירה</option><?php foreach ( FL_Stores::ROLES as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></p>
	<p><button type="submit" class="fls-btn">שליחת הזמנה</button></p>
</form>
<dl class="fls-roles">
	<dt>בעלים</dt><dd>הכול, כולל צוות, חבילה, הזמנות והחזרים.</dd>
	<dt>מאשר</dt><dd>מאשר תמונות, מבקש תיקון ומוריד.</dd>
	<dt>מפיק מורשה</dt><dd>פותח הפקות בשירות עצמי ורואה יתרה.</dd>
	<dt>צפייה</dt><dd>רואה עבודות ומצב.</dd>
</dl>
