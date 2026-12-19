<?php
/** OPJOB · /ops/work/{id} — שחרור גרסה, טיפול בכשל, חריגים. @var int $id */
$w = FL_Works::get( $id );
if ( ! $w ) {
	fls_not_found();
}
$store = FL_Stores::get( $w->store_id );
$v     = (int) $w->current_version ? FL_Works::version( $w->id, $w->current_version ) : null;
$open  = in_array( $w->status, FL_Works::OPEN_STATUSES, true );
?>
<header class="fls-page-head">
	<p class="fls-crumbs"><a href="<?php echo esc_url( home_url( '/ops/' ) ); ?>">לוח הפקות</a> / <a href="<?php echo esc_url( home_url( '/accounts/' . (int) $store->id . '/' ) ); ?>"><?php echo esc_html( $store->name ); ?></a></p>
	<h1><?php echo esc_html( $w->title ); ?></h1>
	<p class="fls-meta"><?php fls_view( 'partials/badge', array( 'status' => $w->status ) ); ?> <span>גרסה <?php echo (int) $w->current_version; ?></span> <span>תיקונים <?php echo (int) $w->fix_runs; ?>/<?php echo (int) FL_Works::MAX_FIX_RUNS; ?></span> <span>יחידה: <?php echo esc_html( array( 'open' => 'שמורה', 'used' => 'נוצלה', 'released' => 'שוחררה' )[ FL_Units::reservation_state( $w->id ) ] ?? '—' ); ?></span><?php if ( $w->exception_reason ) : ?> <span>סיבה: <?php echo esc_html( $w->exception_reason ); ?></span><?php endif; ?></p>
</header>

<div class="fls-review">
	<section class="fls-review__compare">
		<?php if ( $v ) : ?>
			<?php fls_view( 'partials/compare', array( 'w' => $w, 'v' => $v ) ); ?>
		<?php elseif ( $w->source_file ) : ?>
			<p>מקור:</p><img class="fls-preview" src="<?php echo esc_url( fls_file_url( $w->id, 0, 'src' ) ); ?>" alt="תמונת המקור">
		<?php else : ?>
			<p class="fls-empty">אין עדיין מקור או גרסה.</p>
		<?php endif; ?>
		<?php $last_fix = null; foreach ( FL_Works::decisions( $w->id ) as $d ) { if ( 'fix' === $d->decision ) { $last_fix = $d; break; } } ?>
		<?php if ( $last_fix && in_array( $w->status, array( 'fixing', 'exception' ), true ) ) : ?>
			<p class="fls-note"><strong>בקשת התיקון האחרונה (<?php echo 'defect' === $last_fix->fix_type ? 'פגם' : 'העדפה'; ?>):</strong> <?php echo esc_html( $last_fix->note ); ?></p>
		<?php endif; ?>
	</section>

	<section class="fls-review__decide">
		<?php if ( in_array( $w->status, array( 'queued', 'fixing', 'exception' ), true ) ) : ?>
			<h2>שחרור גרסה <?php echo (int) $w->current_version + 1; ?></h2>
			<form method="post" enctype="multipart/form-data" class="fls-form" data-fls-once>
				<?php wp_nonce_field( 'fls_ops_release' ); ?>
				<input type="hidden" name="fls_action" value="ops_release">
				<input type="hidden" name="work_id" value="<?php echo (int) $w->id; ?>">
				<input type="hidden" name="expected_version" value="<?php echo (int) $w->current_version; ?>">
				<p class="fls-field"><label for="o-res">תוצאה <span aria-hidden="true">*</span></label><input id="o-res" name="result" type="file" accept="image/jpeg,image/png,image/webp" required></p>
				<p class="fls-field"><label for="o-src">מקור (אם השתנה)</label><input id="o-src" name="source" type="file" accept="image/jpeg,image/png,image/webp"></p>
				<p class="fls-field"><label for="o-note">הערה לחנות</label><textarea id="o-note" name="note" rows="2"></textarea></p>
				<p><button class="fls-btn" type="submit">שחרור ומסירה לחנות</button></p>
				<p class="fls-hint">המסירה מתחילה את ספירת התזכורות (יום 3, יום 10, סגירה ביום 14). שליחה כפולה לא שולחת שוב.</p>
			</form>
		<?php endif; ?>

		<?php if ( 'ready' === $w->status && ! (int) $w->delivery_confirmed ) : ?>
			<div class="fls-notice fls-notice--error">המייל לחנות לא נמסר. בלי אישור מסירה העבודה לא תיסגר ביום 14.</div>
			<form method="post" data-fls-once data-fls-confirm="לסמן שהמסירה אושרה בערוץ אחר (טלפון, וואטסאפ)?">
				<?php wp_nonce_field( 'fls_ops_confirm' ); ?>
				<input type="hidden" name="fls_action" value="ops_confirm">
				<input type="hidden" name="work_id" value="<?php echo (int) $w->id; ?>">
				<button class="fls-btn fls-btn--ghost" type="submit">המסירה אושרה</button>
			</form>
		<?php endif; ?>

		<?php if ( 'exception' === $w->status ) : ?>
			<h2>חריג</h2>
			<form method="post" class="fls-form" data-fls-once>
				<?php wp_nonce_field( 'fls_ops_resolve' ); ?>
				<input type="hidden" name="fls_action" value="ops_resolve">
				<input type="hidden" name="work_id" value="<?php echo (int) $w->id; ?>">
				<p class="fls-field"><label for="o-rnote">הערת טיפול</label><textarea id="o-rnote" name="note" rows="2"></textarea></p>
				<p><button class="fls-btn fls-btn--ghost" type="submit">החזרה להרצה (בלי לספור תיקון)</button></p>
			</form>
		<?php endif; ?>

		<?php if ( $open ) : ?>
			<details class="fls-fix"><summary>כשל סופי</summary>
				<form method="post" class="fls-form" data-fls-once data-fls-confirm="לסגור את העבודה ככשל סופי? השריון ישתחרר.">
					<?php wp_nonce_field( 'fls_ops_fail' ); ?>
					<input type="hidden" name="fls_action" value="ops_fail">
					<input type="hidden" name="work_id" value="<?php echo (int) $w->id; ?>">
					<fieldset class="fls-field"><legend>באחריות מי?</legend>
						<label><input type="radio" name="cause" value="frameluma" required> FrameLuma (שחרור + יחידת זיכוי)</label>
						<label><input type="radio" name="cause" value="source"> מקור לא מתאים (שחרור בלבד)</label>
						<label><input type="radio" name="cause" value="other"> אחר (שחרור בלבד)</label>
					</fieldset>
					<p class="fls-field"><label for="o-fnote">הערת טיפול <span aria-hidden="true">*</span></label><textarea id="o-fnote" name="note" rows="2" required></textarea></p>
					<p><button class="fls-btn fls-btn--danger" type="submit">סגירה ככשל</button></p>
					<p class="fls-hint">עיכוב לבדו אינו כשל: היחידה נשארת שמורה.</p>
				</form>
			</details>
		<?php endif; ?>
	</section>
</div>

<section class="fls-history">
	<h2>היסטוריה</h2>
	<ol class="fls-timeline">
		<?php foreach ( FL_Audit::for_object( 'work', $w->id ) as $a ) : ?>
			<li><strong><?php echo esc_html( $a->action ); ?></strong> · <?php echo esc_html( fls_user_name( $a->actor_id ) ); ?> · <?php echo esc_html( fls_date( $a->created_at, true ) ); ?><?php echo $a->data ? ' · <code>' . esc_html( $a->data ) . '</code>' : ''; ?></li>
		<?php endforeach; ?>
	</ol>
</section>
