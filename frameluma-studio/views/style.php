<?php
/** ONBOARD · /studio/style — בעלים (וצוות דרך תיק החנות). */
$store = fls_current_store();
echo '<header class="fls-page-head"><h1>קליטה וסגנון</h1></header>';
if ( ! $store ) {
	fls_view( 'partials/no-store' );
	return;
}
$brief  = json_decode( (string) $store->style_brief, true );
$steps  = array_keys( FL_Stores::STEPS );
$cur    = array_search( $store->onboard_step, $steps, true );
$labels = array( 'none' => 'עוד לא התחלנו', 'submitted' => 'הרפרנס התקבל, מכינים הצעה', 'proposed' => 'הצעת סגנון מחכה לאישורכם', 'approved' => 'הסגנון אושר' );
?>
<ol class="fls-steps">
	<?php foreach ( FL_Stores::STEPS as $k => $l ) : $i = array_search( $k, $steps, true ); ?>
		<li class="<?php echo $i < $cur ? 'is-done' : ( $i === $cur ? 'is-current' : '' ); ?>" <?php echo $i === $cur ? 'aria-current="step"' : ''; ?>><?php echo esc_html( $l ); ?></li>
	<?php endforeach; ?>
</ol>
<p>סגנון: <strong><?php echo esc_html( $store->style_name ? $store->style_name : '—' ); ?></strong> · <?php echo esc_html( $labels[ $store->style_status ] ?? $store->style_status ); ?></p>
<p class="fls-muted">שירות עצמי נפתח אחרי אישור שלושה דגמים מייצגים, והפקה רביעית שמפיק מורשה משלים לבד מהעלאה ועד אישור והורדה. שינוי מהותי בסגנון נבדק בנפרד.</p>

<?php if ( 'proposed' === $store->style_status && fls_can( 'style', $store ) ) : ?>
	<form method="post" data-fls-once data-fls-confirm="לאשר את הסגנון? ההפקות הבאות ייעשו בו.">
		<?php wp_nonce_field( 'fls_style_approve' ); ?>
		<input type="hidden" name="fls_action" value="style_approve">
		<button class="fls-btn" type="submit">אישור הסגנון</button>
	</form>
<?php endif; ?>

<?php if ( fls_can( 'style', $store ) ) : ?>
	<h2>הוספת רפרנס</h2>
	<form method="post" enctype="multipart/form-data" class="fls-form" data-fls-once>
		<?php wp_nonce_field( 'fls_style_submit' ); ?>
		<input type="hidden" name="fls_action" value="style_submit">
		<p class="fls-field"><label for="fls-ref">תמונת רפרנס<?php echo empty( $brief['refs'] ) ? ' <span aria-hidden="true">*</span>' : ' (נשמרו ' . count( $brief['refs'] ) . ')'; ?></label><input id="fls-ref" name="reference" type="file" accept="image/jpeg,image/png,image/webp" <?php echo empty( $brief['refs'] ) ? 'required' : ''; ?>><span class="fls-hint">תמונה מהקטלוג שמייצגת את הסגנון: זווית, רקע, אור וצל.</span></p>
		<p class="fls-field"><label for="fls-guide">הנחיות</label><textarea id="fls-guide" name="guide" rows="3"><?php echo esc_textarea( $brief['guide'] ?? '' ); ?></textarea></p>
		<p class="fls-field"><label for="fls-keep">פרטים לשימור</label><textarea id="fls-keep" name="keep" rows="3" placeholder="למשל: חריטה על הלהב, גוון הידית"><?php echo esc_textarea( $brief['keep'] ?? '' ); ?></textarea></p>
		<p><button class="fls-btn" type="submit">שמירת רפרנס</button></p>
	</form>
<?php else : ?>
	<p class="fls-muted">רק בעלי החנות מעדכנים את הסגנון.</p>
<?php endif; ?>
