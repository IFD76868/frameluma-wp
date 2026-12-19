<?php
/** ACCOUNT · /accounts/{id} — תיק חנות פנימי. מכירות רואות שלב ושימוש; הפקה רואה גם סגנון ויחידות. @var int $id */
$store = FL_Stores::get( $id );
if ( ! $store ) {
	fls_not_found();
}
$prod  = current_user_can( 'fl_production' );
$ops   = current_user_can( 'fl_ops' );
$bal   = FL_Units::balance( $store->id );
$brief = json_decode( (string) $store->style_brief, true );
$reqs  = FL_Requests::query( $store->id );
?>
<header class="fls-page-head">
	<p class="fls-crumbs"><a href="<?php echo esc_url( home_url( '/accounts/' ) ); ?>">פניות וחנויות</a> / <?php echo esc_html( $store->name ); ?></p>
	<h1><?php echo esc_html( $store->name ); ?></h1>
	<p class="fls-meta"><span><?php echo esc_html( FL_Stores::STEPS[ $store->onboard_step ] ?? '' ); ?></span><?php if ( $store->site_url ) : ?> <a href="<?php echo esc_url( $store->site_url ); ?>" target="_blank" rel="noopener nofollow"><?php echo esc_html( wp_parse_url( $store->site_url, PHP_URL_HOST ) ); ?></a><?php endif; ?></p>
</header>

<div class="fls-stats">
	<div class="fls-stat"><span class="fls-stat__n"><?php echo (int) $bal['available']; ?></span><span>זמינות</span></div>
	<div class="fls-stat"><span class="fls-stat__n"><?php echo (int) $bal['reserved']; ?></span><span>שמורות</span></div>
	<div class="fls-stat"><span class="fls-stat__n"><?php echo (int) $bal['used']; ?></span><span>נוצלו</span></div>
</div>

<section class="fls-card">
	<h2>קליטה<?php echo $prod ? ' וסגנון' : ''; ?></h2>
	<form method="post" class="fls-form fls-form--row" data-fls-once>
		<?php wp_nonce_field( 'fls_ops_store_step' ); ?>
		<input type="hidden" name="fls_action" value="ops_store_step">
		<input type="hidden" name="store_id" value="<?php echo (int) $store->id; ?>">
		<p class="fls-field"><label for="a-step">שלב</label><select id="a-step" name="onboard_step"><?php foreach ( FL_Stores::STEPS as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $store->onboard_step, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></p>
		<?php if ( $prod ) : ?>
			<p class="fls-field"><label for="a-style">שם הסגנון</label><input id="a-style" name="style_name" value="<?php echo esc_attr( $store->style_name ); ?>"></p>
			<p class="fls-field"><label for="a-ss">מצב סגנון</label><select id="a-ss" name="style_status"><?php foreach ( array( 'none' => 'לא התחיל', 'submitted' => 'רפרנס התקבל', 'proposed' => 'הוצע לחנות', 'approved' => 'אושר' ) as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $store->style_status, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></p>
		<?php endif; ?>
		<p class="fls-field fls-field--wide"><label for="a-note">הערה</label><textarea id="a-note" name="note" rows="2"></textarea></p>
		<p><button class="fls-btn fls-btn--small" type="submit">עדכון תיק</button></p>
	</form>
	<?php if ( $prod && $brief ) : ?>
		<h3>בריף מהחנות</h3>
		<?php if ( ! empty( $brief['guide'] ) ) : ?><p><strong>הנחיות:</strong> <?php echo esc_html( $brief['guide'] ); ?></p><?php endif; ?>
		<?php if ( ! empty( $brief['keep'] ) ) : ?><p><strong>לשימור:</strong> <?php echo esc_html( $brief['keep'] ); ?></p><?php endif; ?>
		<p class="fls-muted"><?php echo count( $brief['refs'] ?? array() ); ?> תמונות רפרנס בתיקייה הפרטית.</p>
	<?php endif; ?>
</section>

<?php if ( $ops && $reqs ) : ?>
	<section class="fls-card">
		<h2>בקשות</h2>
		<?php foreach ( $reqs as $r ) : ?>
			<div class="fls-request">
				<p><strong><?php echo esc_html( FL_Requests::TYPES[ $r->type ] ?? $r->type ); ?></strong> · <?php echo esc_html( FL_Requests::STATUSES[ $r->status ] ?? $r->status ); ?> · <?php echo esc_html( fls_date( $r->created_at ) ); ?> · <?php echo esc_html( fls_user_name( $r->user_id ) ); ?>
				<?php echo 'refund' === $r->type ? ' · ' . (int) $r->qty . ' יחידות · ' . esc_html( fls_money( (int) $r->amount ) ) . ' לפני מע״מ' : ' · ' . esc_html( FL_Units::PLANS[ $r->target_plan ]['label'] ?? '' ); ?></p>
				<?php if ( 'open' === $r->status ) : ?>
					<form method="post" class="fls-form fls-form--row" data-fls-once>
						<?php wp_nonce_field( 'fls_ops_request' ); ?>
						<input type="hidden" name="fls_action" value="ops_request">
						<input type="hidden" name="request_id" value="<?php echo (int) $r->id; ?>">
						<p class="fls-field"><label for="rn-<?php echo (int) $r->id; ?>">הערה</label><input id="rn-<?php echo (int) $r->id; ?>" name="note"></p>
						<p><button class="fls-btn fls-btn--small" name="decision" value="approve" type="submit"><?php echo 'refund' === $r->type ? 'אישור ורישום ההחזר' : 'בוצע'; ?></button> <button class="fls-btn fls-btn--small fls-btn--ghost" name="decision" value="reject" type="submit">דחייה</button></p>
					</form>
					<?php if ( 'refund' === $r->type ) : ?><p class="fls-hint">האישור רושם את ההחזר ביתרה. ההחזר הכספי בסולק או ב-WooCommerce מתבצע בנפרד.</p><?php endif; ?>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</section>
<?php endif; ?>

<?php if ( $ops ) : ?>
	<section class="fls-card">
		<h2>הוספת יחידות ידנית</h2>
		<p class="fls-muted">לדוגמאות בפיילוט, לחידוש מנוי כשאין חיבור מנויים ב-WooCommerce, או לתיקון.</p>
		<form method="post" class="fls-form fls-form--row" data-fls-once>
			<?php wp_nonce_field( 'fls_ops_grant' ); ?>
			<input type="hidden" name="fls_action" value="ops_grant">
			<input type="hidden" name="store_id" value="<?php echo (int) $store->id; ?>">
			<input type="hidden" name="form_key" value="<?php echo esc_attr( wp_generate_uuid4() ); ?>">
			<p class="fls-field"><label for="g-kind">סוג</label><select id="g-kind" name="kind"><option value="trial">דוגמאות</option><option value="once">חד־פעמי</option><option value="monthly">מחזור מנוי</option><option value="credit">זיכוי</option></select></p>
			<p class="fls-field"><label for="g-units">יחידות</label><input id="g-units" name="units" type="number" min="1" required></p>
			<p class="fls-field"><label for="g-price">מחיר ליחידה (₪ נטו)</label><input id="g-price" name="unit_price" type="number" min="0" step="0.01" value="0"></p>
			<p class="fls-field"><label for="g-note">הערה</label><input id="g-note" name="note"></p>
			<p><button class="fls-btn fls-btn--small" type="submit">הוספה</button></p>
		</form>
	</section>
<?php endif; ?>

<section>
	<h2>צוות החנות</h2>
	<ul class="fls-list">
		<?php foreach ( FL_Stores::members( $store->id ) as $mem ) : $u = get_userdata( $mem->user_id ); if ( ! $u ) { continue; } ?>
			<li><?php echo esc_html( $u->display_name ); ?> · <?php echo esc_html( FL_Stores::ROLES[ $mem->role ] ?? $mem->role ); ?></li>
		<?php endforeach; ?>
		<?php foreach ( FL_Stores::open_invites( $store->id ) as $inv ) : ?>
			<li class="fls-muted">הוזמן: <?php echo esc_html( FL_Stores::ROLES[ $inv->role ] ?? $inv->role ); ?> · עד <?php echo esc_html( fls_date( $inv->expires_at ) ); ?></li>
		<?php endforeach; ?>
	</ul>
</section>

<?php if ( $prod ) : $works = FL_Works::query( array( 'store_id' => $store->id, 'limit' => 20 ) ); ?>
	<section>
		<h2>עבודות אחרונות</h2>
		<p><a class="fls-btn fls-btn--small" href="<?php echo esc_url( add_query_arg( 'store', $store->id, home_url( '/ops/new/' ) ) ); ?>">הפקה חדשה לחנות</a></p>
		<ul class="fls-works"><?php foreach ( $works['rows'] as $w ) { fls_view( 'partials/work-row', array( 'w' => $w, 'base' => '/ops/work/' ) ); } ?></ul>
	</section>
<?php endif; ?>

<section>
	<h2>יומן שינויים</h2>
	<ol class="fls-timeline">
		<?php foreach ( FL_Audit::for_object( 'store', $store->id, 30 ) as $a ) : ?>
			<li><strong><?php echo esc_html( $a->action ); ?></strong> · <?php echo esc_html( fls_user_name( $a->actor_id ) ); ?> · <?php echo esc_html( fls_date( $a->created_at, true ) ); ?></li>
		<?php endforeach; ?>
	</ol>
</section>
