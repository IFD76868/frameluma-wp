<?php
/** NEW · /studio/new — מפיק מורשה. בפיילוט לצוות בלבד, עד שהחנות עוברת לשירות עצמי. */
$store = fls_current_store();
echo '<header class="fls-page-head"><h1>הפקה חדשה</h1></header>';
if ( ! $store ) {
	fls_view( 'partials/no-store' );
	return;
}
if ( ! fls_can( 'produce', $store ) ) {
	echo '<p class="fls-empty">רק בעלים ומפיקים מורשים פותחים הפקות.</p>';
	return;
}
if ( ! fls_self_service_open( $store ) ) {
	echo '<div class="fls-empty"><p>בפיילוט הצוות מפיק עבורכם. שלחו לנו תמונות מקור, ונפתח את ההפקות כאן בסטודיו.</p><p>השירות העצמי נפתח אחרי אישור שלושה דגמים מייצגים בסגנון שלכם.</p><p><a class="fls-btn fls-btn--ghost" href="' . esc_url( home_url( '/studio/style/' ) ) . '">מצב הסגנון</a></p></div>';
	return;
}
$bal = FL_Units::balance( $store->id );
?>
<p>עלות: יחידה אחת לתמונה. היחידה נשמרת עכשיו ומנוצלת רק באישור. זמין: <strong><?php echo (int) $bal['available']; ?></strong>.</p>
<?php if ( $bal['available'] < 1 ) : ?>
	<div class="fls-empty">אין יתרה זמינה, ולכן אי אפשר להתחיל הפקה. <a href="<?php echo esc_url( home_url( '/packages/' ) ); ?>">לרכישת חבילה</a></div>
<?php else : ?>
	<form method="post" enctype="multipart/form-data" class="fls-form" data-fls-once>
		<?php wp_nonce_field( 'fls_new_work' ); ?>
		<input type="hidden" name="fls_action" value="new_work">
		<input type="hidden" name="form_key" value="<?php echo esc_attr( wp_generate_uuid4() ); ?>">
		<p class="fls-field"><label for="fls-title">דגם <span aria-hidden="true">*</span></label><input id="fls-title" name="title" required></p>
		<p class="fls-field"><label for="fls-sku">מק״ט</label><input id="fls-sku" name="sku"></p>
		<p class="fls-field"><label for="fls-src">תמונת מקור <span aria-hidden="true">*</span></label><input id="fls-src" name="source" type="file" accept="image/jpeg,image/png,image/webp" required data-fls-preview="fls-src-preview"><span class="fls-hint">JPEG, PNG או WebP עד 25MB. מוצר שלם, בלי ידיים. <a href="<?php echo esc_url( home_url( '/guides/preparing-source-photos/' ) ); ?>">איך מכינים מקור</a></span></p>
		<img id="fls-src-preview" class="fls-preview" alt="תצוגה מקדימה של המקור" hidden>
		<p class="fls-field"><span class="fls-label">סגנון</span><?php echo esc_html( $store->style_name ? $store->style_name : 'הסגנון המאושר של החנות' ); ?></p>
		<p><button type="submit" class="fls-btn">התחלת הפקה (יחידה אחת)</button></p>
	</form>
<?php endif; ?>
