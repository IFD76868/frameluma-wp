<?php
/** DASH · /studio */
$store = fls_current_store();
if ( ! $store ) {
	echo '<header class="fls-page-head"><h1>הסטודיו שלי</h1></header>';
	fls_view( 'partials/no-store' );
	return;
}
$bal     = FL_Units::balance( $store->id );
$pending = FL_Works::query( array( 'store_id' => $store->id, 'status' => array( 'ready', 'exception' ), 'limit' => 20 ) );
$active  = FL_Works::query( array( 'store_id' => $store->id, 'status' => array( 'queued', 'fixing' ), 'limit' => 10 ) );
$recent  = FL_Works::query( array( 'store_id' => $store->id, 'status' => FL_Works::FINAL_USED, 'limit' => 6 ) );
$role    = $store->member_role;
?>
<header class="fls-page-head">
	<h1>הסטודיו של <?php echo esc_html( $store->name ); ?></h1>
	<?php if ( 'self_service' !== $store->onboard_step ) : ?>
		<p class="fls-muted">פיילוט · <?php echo esc_html( FL_Stores::STEPS[ $store->onboard_step ] ?? '' ); ?>. הצוות מפיק עבורכם, ואתם מאשרים כאן.</p>
	<?php endif; ?>
</header>

<div class="fls-stats">
	<a class="fls-stat" href="#pending"><span class="fls-stat__n"><?php echo (int) $pending['total']; ?></span><span>ממתינות לאישור</span></a>
	<a class="fls-stat" href="#active"><span class="fls-stat__n"><?php echo (int) $active['total']; ?></span><span>בהפקה ובתיקון</span></a>
	<?php if ( fls_can( 'balance', $store ) ) : ?>
		<a class="fls-stat" href="<?php echo esc_url( home_url( '/studio/package/' ) ); ?>"><span class="fls-stat__n"><?php echo (int) $bal['available']; ?></span><span>יחידות זמינות · <?php echo (int) $bal['reserved']; ?> שמורות</span></a>
	<?php endif; ?>
</div>

<section id="pending" aria-labelledby="pending-title">
	<h2 id="pending-title">ממתינות לאישור</h2>
	<?php if ( $pending['rows'] ) : ?>
		<ul class="fls-works"><?php foreach ( $pending['rows'] as $w ) { fls_view( 'partials/work-row', array( 'w' => $w ) ); } ?></ul>
	<?php else : ?>
		<p class="fls-empty"><?php echo fls_role_allows( 'decide', $role ) ? 'אין תמונות שמחכות להחלטה שלך.' : 'אין תמונות שמחכות לאישור.'; ?></p>
	<?php endif; ?>
</section>

<section id="active" aria-labelledby="active-title">
	<h2 id="active-title">בהפקה ובתיקון</h2>
	<?php if ( $active['rows'] ) : ?>
		<ul class="fls-works"><?php foreach ( $active['rows'] as $w ) { fls_view( 'partials/work-row', array( 'w' => $w ) ); } ?></ul>
	<?php elseif ( fls_can( 'produce', $store ) && fls_self_service_open( $store ) ) : ?>
		<p class="fls-empty">אין הפקות פתוחות. <a href="<?php echo esc_url( home_url( '/studio/new/' ) ); ?>">הפקה חדשה</a></p>
	<?php else : ?>
		<p class="fls-empty">אין הפקות פתוחות. בפיילוט שולחים לנו תמונות מקור, והצוות פותח את ההפקה.</p>
	<?php endif; ?>
</section>

<?php if ( $recent['rows'] ) : ?>
	<section aria-labelledby="recent-title">
		<h2 id="recent-title">אושרו לאחרונה</h2>
		<ul class="fls-works"><?php foreach ( $recent['rows'] as $w ) { fls_view( 'partials/work-row', array( 'w' => $w ) ); } ?></ul>
		<p><a href="<?php echo esc_url( home_url( '/studio/works/' ) ); ?>">כל ההיסטוריה ←</a></p>
	</section>
<?php endif; ?>
