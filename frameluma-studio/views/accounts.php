<?php
/** SALES · /accounts — פניות (נריה מטפל, עירית רואה) וחנויות. */
$status_f = sanitize_key( $_GET['status'] ?? '' );
$kind_f   = sanitize_key( $_GET['kind'] ?? '' );
$open_id  = (int) ( $_GET['lead'] ?? 0 );
$leads    = FL_Leads::query( isset( FL_Leads::STATUSES[ $status_f ] ) ? $status_f : '', in_array( $kind_f, array( 'fit', 'contact' ), true ) ? $kind_f : '' );
$counts   = FL_Leads::counts();
$staff    = get_users( array( 'role__in' => array( 'fl_sales', 'fl_ops', 'administrator' ), 'fields' => array( 'ID', 'display_name' ) ) );
?>
<header class="fls-page-head"><h1>פניות וחנויות</h1></header>
<nav class="fls-tabs" aria-label="סינון לפי מצב">
	<a href="<?php echo esc_url( remove_query_arg( array( 'status', 'lead' ) ) ); ?>" <?php echo $status_f ? '' : 'aria-current="page"'; ?>>הכול</a>
	<?php foreach ( FL_Leads::STATUSES as $k => $l ) : ?>
		<a href="<?php echo esc_url( add_query_arg( 'status', $k, remove_query_arg( 'lead' ) ) ); ?>" <?php echo $status_f === $k ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $l ); ?> <span class="fls-count"><?php echo (int) $counts[ $k ]; ?></span></a>
	<?php endforeach; ?>
</nav>
<p><a href="<?php echo esc_url( add_query_arg( 'kind', 'fit' ) ); ?>">בדיקות התאמה</a> · <a href="<?php echo esc_url( add_query_arg( 'kind', 'contact' ) ); ?>">פניות כלליות</a> · <a href="<?php echo esc_url( remove_query_arg( 'kind' ) ); ?>">שני הסוגים</a></p>

<?php if ( ! $leads ) : ?>
	<p class="fls-empty">אין פניות.</p>
<?php else : ?>
	<div class="fls-leads">
		<?php foreach ( $leads as $l ) : ?>
			<details class="fls-lead" <?php echo $open_id === (int) $l->id ? 'open' : ''; ?> id="lead-<?php echo (int) $l->id; ?>">
				<summary>
					<span class="fls-lead__kind"><?php echo 'fit' === $l->kind ? 'בדיקת התאמה' : 'פנייה כללית'; ?></span>
					<strong><?php echo esc_html( 'fit' === $l->kind ? wp_parse_url( $l->shop_url, PHP_URL_HOST ) : $l->name . ' · ' . $l->subject ); ?></strong>
					<span class="fls-badge"><?php echo esc_html( FL_Leads::STATUSES[ $l->status ] ?? $l->status ); ?></span>
					<span class="fls-muted"><?php echo esc_html( fls_date( $l->created_at, true ) ); ?> · <?php echo esc_html( $l->owner_id ? fls_user_name( $l->owner_id ) : 'בלי אחראי' ); ?></span>
				</summary>
				<div class="fls-lead__body">
					<?php if ( 'fit' === $l->kind ) : ?>
						<p>חנות: <a href="<?php echo esc_url( $l->shop_url ); ?>" target="_blank" rel="noopener nofollow"><?php echo esc_html( $l->shop_url ); ?></a></p>
						<p>דרך חזרה: <?php echo esc_html( array( 'email' => 'אימייל', 'phone' => 'טלפון', 'whatsapp' => 'וואטסאפ' )[ $l->contact_pref ] ?? $l->contact_pref ); ?> · <?php echo esc_html( $l->contact ); ?></p>
					<?php else : ?>
						<p><?php echo esc_html( $l->name ); ?> · <?php echo esc_html( $l->contact ); ?></p>
						<p><?php echo nl2br( esc_html( $l->message ) ); ?></p>
					<?php endif; ?>
					<form method="post" class="fls-form fls-form--row" data-fls-once>
						<?php wp_nonce_field( 'fls_lead_update' ); ?>
						<input type="hidden" name="fls_action" value="lead_update">
						<input type="hidden" name="lead_id" value="<?php echo (int) $l->id; ?>">
						<p class="fls-field"><label for="ls-<?php echo (int) $l->id; ?>">סטטוס</label><select id="ls-<?php echo (int) $l->id; ?>" name="status"><?php foreach ( FL_Leads::STATUSES as $k => $lab ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $l->status, $k ); ?>><?php echo esc_html( $lab ); ?></option><?php endforeach; ?></select></p>
						<p class="fls-field"><label for="lo-<?php echo (int) $l->id; ?>">אחראי</label><select id="lo-<?php echo (int) $l->id; ?>" name="owner_id"><option value="0">—</option><?php foreach ( $staff as $u ) : ?><option value="<?php echo (int) $u->ID; ?>" <?php selected( (int) $l->owner_id, (int) $u->ID ); ?>><?php echo esc_html( $u->display_name ); ?></option><?php endforeach; ?></select></p>
						<p class="fls-field fls-field--wide"><label for="ln-<?php echo (int) $l->id; ?>">הערת מעקב</label><textarea id="ln-<?php echo (int) $l->id; ?>" name="follow_note" rows="2"><?php echo esc_textarea( $l->follow_note ); ?></textarea></p>
						<p><button class="fls-btn fls-btn--small" type="submit">עדכון</button></p>
					</form>
					<?php if ( ! $l->store_id && 'fit' === $l->kind ) : ?>
						<details><summary>פתיחת חנות מהפנייה</summary>
							<form method="post" class="fls-form fls-form--row" data-fls-once>
								<?php wp_nonce_field( 'fls_ops_store_create' ); ?>
								<input type="hidden" name="fls_action" value="ops_store_create">
								<input type="hidden" name="lead_id" value="<?php echo (int) $l->id; ?>">
								<input type="hidden" name="site_url" value="<?php echo esc_attr( $l->shop_url ); ?>">
								<p class="fls-field"><label for="sn-<?php echo (int) $l->id; ?>">שם החנות</label><input id="sn-<?php echo (int) $l->id; ?>" name="name" required></p>
								<p class="fls-field"><label for="se-<?php echo (int) $l->id; ?>">אימייל בעלים להזמנה</label><input id="se-<?php echo (int) $l->id; ?>" name="owner_email" type="email" value="<?php echo is_email( $l->contact ) ? esc_attr( $l->contact ) : ''; ?>"></p>
								<p><button class="fls-btn fls-btn--small" type="submit">פתיחה</button></p>
							</form>
						</details>
					<?php elseif ( $l->store_id ) : ?>
						<p><a href="<?php echo esc_url( home_url( '/accounts/' . (int) $l->store_id . '/' ) ); ?>">לתיק החנות</a></p>
					<?php endif; ?>
				</div>
			</details>
		<?php endforeach; ?>
	</div>
<?php endif; ?>

<h2>חנויות</h2>
<table class="fls-table fls-table--compact">
	<thead><tr><th scope="col">חנות</th><th scope="col">שלב קליטה</th><th scope="col">זמינות</th><th scope="col">ממתינות</th></tr></thead>
	<tbody>
	<?php foreach ( FL_Stores::all() as $s ) : $b = FL_Units::balance( $s->id ); $p = FL_Works::query( array( 'store_id' => $s->id, 'status' => array( 'ready' ), 'limit' => 1 ) ); ?>
		<tr><td><a href="<?php echo esc_url( home_url( '/accounts/' . (int) $s->id . '/' ) ); ?>"><?php echo esc_html( $s->name ); ?></a></td><td><?php echo esc_html( FL_Stores::STEPS[ $s->onboard_step ] ?? '' ); ?></td><td><?php echo (int) $b['available']; ?></td><td><?php echo (int) $p['total']; ?></td></tr>
	<?php endforeach; ?>
	</tbody>
</table>
<details><summary>פתיחת חנות בלי פנייה</summary>
	<form method="post" class="fls-form fls-form--row" data-fls-once>
		<?php wp_nonce_field( 'fls_ops_store_create' ); ?>
		<input type="hidden" name="fls_action" value="ops_store_create">
		<p class="fls-field"><label for="ns-name">שם החנות</label><input id="ns-name" name="name" required></p>
		<p class="fls-field"><label for="ns-site">אתר</label><input id="ns-site" name="site_url" type="url"></p>
		<p class="fls-field"><label for="ns-owner">אימייל בעלים להזמנה</label><input id="ns-owner" name="owner_email" type="email"></p>
		<p><button class="fls-btn fls-btn--small" type="submit">פתיחה</button></p>
	</form>
</details>
