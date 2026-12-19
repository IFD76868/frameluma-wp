<?php
/** OPS · /ops — לוח הפקות וחריגים. */
$store_f  = (int) ( $_GET['store'] ?? 0 );
$status_f = sanitize_key( $_GET['status'] ?? '' );
$reason_f = sanitize_key( $_GET['reason'] ?? '' );
$stores   = FL_Stores::all();
$names    = array();
foreach ( $stores as $s ) {
	$names[ (int) $s->id ] = $s->name;
}
$open = FL_Works::query( array( 'store_id' => $store_f, 'status' => $status_f ? $status_f : FL_Works::OPEN_STATUSES, 'limit' => 300 ) )['rows'];
if ( $reason_f ) {
	$open = array_filter( $open, function ( $w ) use ( $reason_f ) { return $w->exception_reason === $reason_f; } );
}
$groups = array(
	'pilot'       => array( 'ממתין לשחרור (פיילוט)', array() ),
	'self'        => array( 'שירות עצמי · דורש טיפול', array() ),
	'exception'   => array( 'חריגים', array() ),
	'unconfirmed' => array( 'נמסר בלי אישור מסירה', array() ),
	'waiting'     => array( 'ממתין להחלטת החנות', array() ),
);
foreach ( $open as $w ) {
	$self = 0 === strpos( $w->idem_key, 'work:self:' );
	if ( 'exception' === $w->status ) {
		$groups['exception'][1][] = $w;
	} elseif ( in_array( $w->status, array( 'queued', 'fixing' ), true ) ) {
		$groups[ $self ? 'self' : 'pilot' ][1][] = $w;
	} elseif ( 'ready' === $w->status && ! (int) $w->delivery_confirmed ) {
		$groups['unconfirmed'][1][] = $w;
	} else {
		$groups['waiting'][1][] = $w;
	}
}
$requests = current_user_can( 'fl_ops' ) ? FL_Requests::query( 0, 'open' ) : array();
?>
<header class="fls-page-head"><h1>לוח הפקות וחריגים</h1></header>
<form method="get" class="fls-filters">
	<label>חנות<select name="store"><option value="0">כל החנויות</option><?php foreach ( $stores as $s ) : ?><option value="<?php echo (int) $s->id; ?>" <?php selected( $store_f, (int) $s->id ); ?>><?php echo esc_html( $s->name ); ?></option><?php endforeach; ?></select></label>
	<label>מצב<select name="status"><option value="">פתוחות</option><?php foreach ( FL_Works::status_labels() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $status_f, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></label>
	<label>סיבת חריגה<select name="reason"><option value="">הכול</option><option value="third_fix" <?php selected( $reason_f, 'third_fix' ); ?>>בקשת תיקון שלישית</option><option value="frameluma" <?php selected( $reason_f, 'frameluma' ); ?>>כשל באחריותנו</option><option value="source" <?php selected( $reason_f, 'source' ); ?>>בעיית מקור</option></select></label>
	<button class="fls-btn" type="submit">סינון</button>
	<a class="fls-btn fls-btn--ghost" href="<?php echo esc_url( home_url( '/ops/new/' ) ); ?>">הפקה חדשה לחנות</a>
</form>

<?php if ( $requests ) : ?>
	<section class="fls-card">
		<h2>בקשות של חנויות</h2>
		<ul class="fls-list">
			<?php foreach ( $requests as $r ) : ?>
				<li><a href="<?php echo esc_url( home_url( '/accounts/' . (int) $r->store_id . '/' ) ); ?>"><?php echo esc_html( $names[ (int) $r->store_id ] ?? '' ); ?></a> · <?php echo esc_html( FL_Requests::TYPES[ $r->type ] ?? $r->type ); ?><?php echo 'refund' === $r->type ? ' · ' . (int) $r->qty . ' יחידות · ' . esc_html( fls_money( (int) $r->amount ) ) : ' · ' . esc_html( FL_Units::PLANS[ $r->target_plan ]['label'] ?? '' ); ?> · <?php echo esc_html( fls_date( $r->created_at ) ); ?></li>
			<?php endforeach; ?>
		</ul>
	</section>
<?php endif; ?>

<?php foreach ( $groups as $key => $g ) : ?>
	<section aria-labelledby="g-<?php echo esc_attr( $key ); ?>">
		<h2 id="g-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $g[0] ); ?> <span class="fls-count"><?php echo count( $g[1] ); ?></span></h2>
		<?php if ( $g[1] ) : ?>
			<table class="fls-table fls-table--compact">
				<thead><tr><th scope="col">עבודה</th><th scope="col">חנות</th><th scope="col">מצב</th><th scope="col">גרסה</th><th scope="col">תיקונים</th><th scope="col">עודכן</th></tr></thead>
				<tbody>
				<?php foreach ( $g[1] as $w ) : ?>
					<tr>
						<td><a href="<?php echo esc_url( home_url( '/ops/work/' . (int) $w->id . '/' ) ); ?>"><?php echo esc_html( $w->title ); ?></a></td>
						<td><?php echo esc_html( $names[ (int) $w->store_id ] ?? '' ); ?></td>
						<td><?php fls_view( 'partials/badge', array( 'status' => $w->status ) ); ?></td>
						<td><?php echo (int) $w->current_version; ?></td>
						<td><?php echo (int) $w->fix_runs; ?>/<?php echo (int) FL_Works::MAX_FIX_RUNS; ?></td>
						<td><?php echo esc_html( fls_date( $w->updated_at, true ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php else : ?>
			<p class="fls-empty">אין.</p>
		<?php endif; ?>
	</section>
<?php endforeach; ?>
