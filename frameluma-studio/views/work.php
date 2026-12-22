<?php
/**
 * REVIEW · /studio/work/{id}
 * השוואה, אישור (ניצול יחידה), בקשת תיקון (סוג + הערה, עד שתי הרצות), ויתור, הורדה.
 *
 * @var int $id
 */
$w = FL_Works::get( $id );
$m = $w ? FL_Stores::membership( $w->store_id, get_current_user_id() ) : null;
if ( ! $w || ! $m ) {
	fls_not_found();
}
if ( (int) get_user_meta( get_current_user_id(), 'fls_store', true ) !== (int) $w->store_id ) {
	update_user_meta( get_current_user_id(), 'fls_store', (int) $w->store_id );
}
$v          = (int) $w->current_version ? FL_Works::version( $w->id, $w->current_version ) : null;
$can_decide = fls_role_allows( 'decide', $m->role );
$runs_left  = max( 0, FL_Works::MAX_FIX_RUNS - (int) $w->fix_runs );
$deadline   = $w->delivered_at ? FL_Clock::ts( $w->delivered_at ) + 14 * DAY_IN_SECONDS : 0;
?>
<header class="fls-page-head">
	<p class="fls-crumbs"><a href="<?php echo esc_url( home_url( '/studio/works/' ) ); ?>">היסטוריה</a> / <?php echo esc_html( $w->title ); ?></p>
	<h1><?php echo esc_html( $w->title ); ?></h1>
	<p class="fls-meta"><?php fls_view( 'partials/badge', array( 'status' => $w->status ) ); ?> <span>גרסה <?php echo (int) $w->current_version; ?></span><?php if ( $w->sku ) : ?> <span>מק״ט <?php echo esc_html( $w->sku ); ?></span><?php endif; ?><?php if ( $w->style_name ) : ?> <span>סגנון: <?php echo esc_html( $w->style_name ); ?></span><?php endif; ?></p>
</header>

<div class="fls-review">
	<section class="fls-review__compare" aria-label="מקור ותוצאה">
		<?php fls_view( 'partials/compare', array( 'w' => $w, 'v' => $v ) ); ?>
		<?php if ( $v && $v->note ) : ?>
			<p class="fls-note"><strong>הערת הצוות:</strong> <?php echo esc_html( $v->note ); ?></p>
		<?php endif; ?>
	</section>

	<section class="fls-review__decide" id="decide" aria-labelledby="decide-title">
		<h2 id="decide-title">החלטה</h2>
		<?php if ( FL_Works::can_download( $w ) ) : ?>
			<p><?php echo 'closed_no_reply' === $w->status ? 'העבודה נסגרה ללא מענה ביום 14. היחידה נוצלה, והגרסה זמינה להורדה.' : 'הגרסה הזו סגורה וזמינה להורדה.'; ?></p>
			<p><a class="fls-btn" href="<?php echo esc_url( fls_file_url( $w->id, $w->current_version, 'res', true ) ); ?>" download>הורדת גרסה <?php echo (int) $w->current_version; ?></a></p>
		<?php elseif ( 'queued' === $w->status ) : ?>
			<p>התמונה בהפקה. יחידה אחת שמורה לה ותנוצל רק באישור.</p>
		<?php elseif ( 'fixing' === $w->status ) : ?>
			<p>בקשת התיקון התקבלה. נעדכן כשהגרסה הבאה מוכנה. נשארו <?php echo (int) $runs_left; ?> הרצות תיקון.</p>
		<?php elseif ( 'exception' === $w->status ) : ?>
			<p>הצוות בודק את הבקשה, בלי חיוב נוסף. אפשר גם לקבל את הגרסה הנוכחית כפי שהיא.</p>
		<?php elseif ( 'failed' === $w->status ) : ?>
			<p>לא הצלחנו להפיק את התמונה. השריון שוחרר<?php echo 'frameluma' === $w->exception_reason ? ' והוספנו לחנות יחידת זיכוי' : ''; ?>.</p>
		<?php endif; ?>

		<?php if ( $can_decide && $v && in_array( $w->status, array( 'ready', 'exception' ), true ) ) : ?>
			<?php if ( 'ready' === $w->status ) : ?>
				<?php if ( $deadline ) : ?>
					<p class="fls-muted">החלטה עד <?php echo esc_html( wp_date( 'j.n.Y', $deadline ) ); ?>. בלי החלטה העבודה תיסגר ״ללא מענה״ והיחידה תנוצל.</p>
				<?php endif; ?>
				<form method="post" class="fls-decision" data-fls-once data-fls-confirm="לאשר את גרסה <?php echo (int) $v->version; ?>? יחידה אחת תנוצל וההורדה תיפתח.">
					<?php wp_nonce_field( 'fls_decide' ); ?>
					<input type="hidden" name="fls_action" value="decide">
					<input type="hidden" name="decision" value="approve">
					<input type="hidden" name="work_id" value="<?php echo (int) $w->id; ?>">
					<input type="hidden" name="version" value="<?php echo (int) $v->version; ?>">
					<button type="submit" class="fls-btn fls-btn--wide">אישור והורדה</button>
				</form>

				<details class="fls-fix" id="fix">
					<summary>בקשת תיקון <span class="fls-muted">(נשארו <?php echo (int) $runs_left; ?> מתוך <?php echo (int) FL_Works::MAX_FIX_RUNS; ?>)</span></summary>
					<?php if ( ! $runs_left ) : ?>
						<p class="fls-muted">נוצלו שתי הרצות התיקון. בקשה נוספת תעבור לבדיקת הצוות, בלי ריצה ובלי חיוב.</p>
					<?php endif; ?>
					<form method="post" class="fls-form" novalidate data-fls-once>
						<?php wp_nonce_field( 'fls_decide' ); ?>
						<input type="hidden" name="fls_action" value="decide">
						<input type="hidden" name="decision" value="fix">
						<input type="hidden" name="work_id" value="<?php echo (int) $w->id; ?>">
						<input type="hidden" name="version" value="<?php echo (int) $v->version; ?>">
						<fieldset class="fls-field">
							<legend>מה סוג הבקשה?</legend>
							<label><input type="radio" name="fix_type" value="defect" required> פגם במוצר (חלק חסר, חיתוך, צבע שהשתנה)</label>
							<label><input type="radio" name="fix_type" value="preference"> העדפה (מסגור, צל, רקע)</label>
						</fieldset>
						<p class="fls-field"><label for="fls-note">מה לתקן? <span aria-hidden="true">*</span></label><textarea id="fls-note" name="note" rows="4" required></textarea></p>
						<p><button type="submit" class="fls-btn fls-btn--ghost">שליחת בקשת תיקון</button></p>
					</form>
				</details>
			<?php endif; ?>

			<form method="post" class="fls-waive" data-fls-once data-fls-confirm="לקבל את גרסה <?php echo (int) $v->version; ?> כפי שהיא? יחידה אחת תנוצל פעם אחת, וההורדה תיפתח.">
				<?php wp_nonce_field( 'fls_decide' ); ?>
				<input type="hidden" name="fls_action" value="decide">
				<input type="hidden" name="decision" value="waive">
				<input type="hidden" name="work_id" value="<?php echo (int) $w->id; ?>">
				<input type="hidden" name="version" value="<?php echo (int) $v->version; ?>">
				<button type="submit" class="fls-link">ויתור על תיקון: קבלת הגרסה כפי שהיא</button>
			</form>
		<?php elseif ( ! $can_decide && 'ready' === $w->status ) : ?>
			<p class="fls-muted">רק בעלים ומאשרים מחליטים על תמונות. התפקיד שלך: <?php echo esc_html( FL_Stores::ROLES[ $m->role ] ?? $m->role ); ?>.</p>
		<?php endif; ?>
	</section>
</div>

<?php if ( $can_decide && 'ready' === $w->status && $v ) : ?>
	<div class="fls-sticky" data-fls-sticky-for="decide"><a class="fls-btn fls-btn--wide" href="#decide">להחלטה על גרסה <?php echo (int) $v->version; ?></a></div>
<?php endif; ?>

<section class="fls-history" aria-labelledby="hist-title">
	<h2 id="hist-title">גרסאות והחלטות</h2>
	<?php $fls_versions = FL_Works::versions( $w->id ); ?>
	<?php if ( count( $fls_versions ) > 1 ) : ?>
		<ul class="fls-versions">
			<?php foreach ( $fls_versions as $fls_v ) : ?>
				<li><a href="<?php echo esc_url( fls_file_url( $w->id, $fls_v->version, 'res' ) ); ?>" target="_blank" rel="noopener">גרסה <?php echo (int) $fls_v->version; ?></a> · <?php echo esc_html( fls_date( $fls_v->created_at, true ) ); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<ol class="fls-timeline">
		<?php
		$fls_labels = array( 'release' => 'גרסה נמסרה', 'approve' => 'אושרה', 'fix' => 'בקשת תיקון', 'waive' => 'התקבלה כפי שהיא', 'fail' => 'לא הופקה', 'auto_close' => 'נסגרה ללא מענה', 'resolve' => 'חזרה להרצה' );
		foreach ( FL_Works::decisions( $w->id ) as $d ) :
			?>
			<li><strong><?php echo esc_html( $fls_labels[ $d->decision ] ?? $d->decision ); ?></strong> · גרסה <?php echo (int) $d->version; ?> · <?php echo esc_html( fls_user_name( $d->user_id ) ); ?> · <?php echo esc_html( fls_date( $d->created_at, true ) ); ?>
				<?php if ( 'fix' === $d->decision ) : ?>
					<br><span class="fls-muted"><?php echo 'defect' === $d->fix_type ? 'פגם' : 'העדפה'; ?>: <?php echo esc_html( $d->note ); ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
</section>
