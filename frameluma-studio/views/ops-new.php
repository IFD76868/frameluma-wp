<?php
/** הפקה חדשה לחנות (צוות, פיילוט). שריון יחידה ופתיחת עבודה. */
$stores = FL_Stores::all();
$pre    = (int) ( $_GET['store'] ?? 0 );
?>
<header class="fls-page-head"><h1>הפקה חדשה לחנות</h1></header>
<?php if ( ! $stores ) : ?>
	<p class="fls-empty">אין חנויות. פותחים חנות מתוך <a href="<?php echo esc_url( home_url( '/accounts/' ) ); ?>">פניות וחנויות</a>.</p>
<?php else : ?>
	<form method="post" enctype="multipart/form-data" class="fls-form" data-fls-once>
		<?php wp_nonce_field( 'fls_ops_new' ); ?>
		<input type="hidden" name="fls_action" value="ops_new">
		<input type="hidden" name="form_key" value="<?php echo esc_attr( wp_generate_uuid4() ); ?>">
		<p class="fls-field"><label for="n-store">חנות <span aria-hidden="true">*</span></label><select id="n-store" name="store_id" required><option value="">בחירה</option><?php foreach ( $stores as $s ) : $b = FL_Units::balance( $s->id ); ?><option value="<?php echo (int) $s->id; ?>" <?php selected( $pre, (int) $s->id ); ?>><?php echo esc_html( $s->name . ' · ' . $b['available'] . ' זמינות' ); ?></option><?php endforeach; ?></select></p>
		<p class="fls-field"><label for="n-title">דגם <span aria-hidden="true">*</span></label><input id="n-title" name="title" required></p>
		<p class="fls-field"><label for="n-sku">מק״ט</label><input id="n-sku" name="sku"></p>
		<p class="fls-field"><label for="n-src">תמונת מקור</label><input id="n-src" name="source" type="file" accept="image/jpeg,image/png,image/webp"></p>
		<p><button class="fls-btn" type="submit">פתיחת עבודה ושריון יחידה</button></p>
		<p class="fls-hint">בלי יתרה זמינה לא נפתחת עבודה ולא נשמרת יחידה.</p>
	</form>
<?php endif; ?>
