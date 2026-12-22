<?php
/** HISTORY · /studio/works?q=&status=&from=&to=&paged= */
$store = fls_current_store();
echo '<header class="fls-page-head"><h1>היסטוריה</h1></header>';
if ( ! $store ) {
	fls_view( 'partials/no-store' );
	return;
}
$q      = sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) );
$status = sanitize_key( $_GET['status'] ?? '' );
$from   = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '' ) ? $_GET['from'] : '';
$to     = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '' ) ? $_GET['to'] : '';
$page   = max( 1, (int) ( $_GET['paged'] ?? 1 ) );
$per    = 20;
$res    = FL_Works::query( array( 'store_id' => $store->id, 'status' => isset( FL_Works::status_labels()[ $status ] ) ? $status : '', 'q' => $q, 'from' => $from, 'to' => $to, 'limit' => $per, 'offset' => ( $page - 1 ) * $per ) );
$any    = $q || $status || $from || $to;
?>
<form method="get" class="fls-filters" role="search">
	<label>דגם<input type="search" name="q" value="<?php echo esc_attr( $q ); ?>" placeholder="שם או מק״ט"></label>
	<label>מצב<select name="status"><option value="">הכול</option><?php foreach ( FL_Works::status_labels() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $status, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></label>
	<label>מתאריך<input type="date" name="from" value="<?php echo esc_attr( $from ); ?>"></label>
	<label>עד<input type="date" name="to" value="<?php echo esc_attr( $to ); ?>"></label>
	<button type="submit" class="fls-btn">סינון</button>
	<?php if ( $any ) : ?><a class="fls-reset" href="<?php echo esc_url( home_url( '/studio/works/' ) ); ?>">איפוס</a><?php endif; ?>
</form>
<p class="fls-muted" role="status"><?php echo (int) $res['total']; ?> עבודות</p>
<?php if ( $res['rows'] ) : ?>
	<ul class="fls-works"><?php foreach ( $res['rows'] as $w ) { fls_view( 'partials/work-row', array( 'w' => $w ) ); } ?></ul>
	<?php fls_view( 'partials/pager', array( 'total' => $res['total'], 'per' => $per, 'page' => $page ) ); ?>
<?php else : ?>
	<div class="fls-empty"><?php echo $any ? 'אין עבודות שמתאימות לסינון.' : 'עדיין אין עבודות.'; ?><?php if ( $any ) : ?> <a href="<?php echo esc_url( home_url( '/studio/works/' ) ); ?>">איפוס הסינון</a><?php endif; ?></div>
<?php endif; ?>
