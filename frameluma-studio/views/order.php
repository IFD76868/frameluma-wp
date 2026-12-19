<?php
/** ORDER · /studio/orders/{id} — בעלים. @var int $id */
$store = fls_current_store();
$o     = function_exists( 'wc_get_order' ) ? wc_get_order( $id ) : null;
if ( ! $store || ! fls_can( 'orders', $store ) || ! $o || (int) $o->get_meta( '_fls_store_id' ) !== (int) $store->id ) {
	fls_not_found();
}
global $wpdb;
$grants = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . FL_DB::t( 'grants' ) . ' WHERE store_id=%d AND order_id=%d', $store->id, $id ) );
$bal    = FL_Units::balance( $store->id );
?>
<header class="fls-page-head">
	<p class="fls-crumbs"><a href="<?php echo esc_url( home_url( '/studio/orders/' ) ); ?>">הזמנות</a> / #<?php echo esc_html( $o->get_order_number() ); ?></p>
	<h1>הזמנה #<?php echo esc_html( $o->get_order_number() ); ?></h1>
	<p class="fls-meta"><span><?php echo esc_html( wc_get_order_status_name( $o->get_status() ) ); ?></span> <span><?php echo esc_html( $o->get_date_created() ? $o->get_date_created()->date_i18n( 'j.n.Y H:i' ) : '' ); ?></span><?php if ( $o->get_meta( '_fls_terms_version' ) ) : ?> <span>תנאים גרסה <?php echo esc_html( $o->get_meta( '_fls_terms_version' ) ); ?></span><?php endif; ?></p>
</header>
<table class="fls-table">
	<tbody>
		<?php foreach ( $o->get_items() as $item ) : ?>
			<tr><th scope="row"><?php echo esc_html( $item->get_name() ); ?></th><td><?php echo wp_kses_post( wc_price( $item->get_subtotal(), array( 'currency' => $o->get_currency() ) ) ); ?></td></tr>
		<?php endforeach; ?>
		<?php if ( $o->get_discount_total() > 0 ) : ?><tr><th scope="row">הנחה</th><td>−<?php echo wp_kses_post( wc_price( $o->get_discount_total(), array( 'currency' => $o->get_currency() ) ) ); ?></td></tr><?php endif; ?>
		<tr><th scope="row">מע״מ</th><td><?php echo wp_kses_post( wc_price( $o->get_total_tax(), array( 'currency' => $o->get_currency() ) ) ); ?></td></tr>
		<tr><th scope="row">סה״כ ששולם</th><td><strong><?php echo wp_kses_post( wc_price( $o->get_total(), array( 'currency' => $o->get_currency() ) ) ); ?></strong></td></tr>
		<?php foreach ( $o->get_refunds() as $r ) : ?>
			<tr><th scope="row">החזר מאושר · <?php echo esc_html( $r->get_date_created() ? $r->get_date_created()->date_i18n( 'j.n.Y' ) : '' ); ?></th><td>−<?php echo wp_kses_post( wc_price( $r->get_amount(), array( 'currency' => $o->get_currency() ) ) ); ?></td></tr>
		<?php endforeach; ?>
	</tbody>
</table>
<h2>זיכוי החבילה</h2>
<?php if ( ! $grants ) : ?>
	<p class="fls-empty"><?php echo $o->is_paid() ? 'התשלום אושר, החבילה בעדכון. רעננו בעוד רגע.' : 'החבילה תזוכה כשהתשלום יאושר.'; ?></p>
<?php else : ?>
	<ul class="fls-list">
	<?php foreach ( $grants as $g ) : $row = $bal['grants'][ (int) $g->id ] ?? null; ?>
		<li><?php echo esc_html( FL_Units::PLANS[ $g->plan ]['label'] ?? FL_Units::kind_label( $g->kind ) ); ?>: <?php echo (int) $g->units; ?> יחידות · זמינות <?php echo (int) ( $row['available'] ?? 0 ); ?>, שמורות <?php echo (int) ( $row['reserved'] ?? 0 ); ?>, נוצלו <?php echo (int) ( $row['used'] ?? 0 ); ?>, הוחזרו <?php echo (int) ( $row['refunded'] ?? 0 ); ?> · בתוקף עד <?php echo esc_html( fls_date( $g->expires_at ) ); ?></li>
	<?php endforeach; ?>
	</ul>
	<h3>תנועות</h3>
	<ul class="fls-list">
		<?php foreach ( $grants as $g ) : foreach ( FL_Units::ledger( $store->id, 50, $g->id ) as $e ) : ?>
			<li><?php echo esc_html( fls_date( $e->created_at, true ) ); ?> · <?php echo esc_html( FL_Units::type_label( $e->type ) ); ?> <?php echo (int) $e->qty; ?></li>
		<?php endforeach; endforeach; ?>
	</ul>
<?php endif; ?>
