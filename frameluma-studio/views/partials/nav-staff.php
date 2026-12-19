<?php
/** ניווט הצוות. @var string $route */
$fls_items = array();
if ( current_user_can( 'fl_production' ) ) {
	$fls_items[] = array( array( 'ops', 'opjob' ), '/ops/', 'לוח הפקות וחריגים' );
	$fls_items[] = array( array( 'ops_new' ), '/ops/new/', 'הפקה חדשה לחנות' );
}
if ( current_user_can( 'fl_sales' ) || current_user_can( 'fl_ops' ) ) {
	$fls_items[] = array( array( 'accounts', 'account' ), '/accounts/', 'פניות וחנויות' );
}
?>
<nav class="fls-nav fls-nav--staff" aria-label="ניווט הצוות">
	<div class="fls-nav__store"><strong>צוות FrameLuma</strong><span class="fls-muted"><?php echo esc_html( wp_get_current_user()->display_name ); ?></span></div>
	<ul>
		<?php foreach ( $fls_items as $fls_i ) : ?>
			<li><a href="<?php echo esc_url( home_url( $fls_i[1] ) ); ?>" <?php echo in_array( $route, $fls_i[0], true ) ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $fls_i[2] ); ?></a></li>
		<?php endforeach; ?>
		<?php if ( FL_Stores::for_user( get_current_user_id() ) ) : ?>
			<li class="fls-nav__staff"><a href="<?php echo esc_url( home_url( '/studio/' ) ); ?>">הסטודיו שלי</a></li>
		<?php endif; ?>
	</ul>
</nav>
