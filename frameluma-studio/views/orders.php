<?php
/** ORDERS · /studio/orders — בעלים. הזמנות החנות בלבד. */
$store = fls_current_store();
echo '<header class="fls-page-head"><h1>הזמנות</h1></header>';
if ( ! $store || ! fls_can( 'orders', $store ) ) {
	echo '<p class="fls-empty">רק בעלי החנות רואים הזמנות.</p>';
	return;
}
$orders = fls_store_orders( $store->id );
if ( ! $orders ) {
	echo '<p class="fls-empty">עדיין אין הזמנות. <a href="' . esc_url( home_url( '/packages/' ) ) . '">לחבילות</a></p>';
	return;
}
?>
<table class="fls-table">
	<thead><tr><th scope="col">הזמנה</th><th scope="col">תאריך</th><th scope="col">חבילה</th><th scope="col">סכום</th><th scope="col">מצב</th></tr></thead>
	<tbody>
	<?php foreach ( $orders as $o ) : ?>
		<tr>
			<td><a href="<?php echo esc_url( home_url( '/studio/orders/' . $o->get_id() . '/' ) ); ?>">#<?php echo esc_html( $o->get_order_number() ); ?></a></td>
			<td><?php echo esc_html( $o->get_date_created() ? $o->get_date_created()->date_i18n( 'j.n.Y' ) : '' ); ?></td>
			<td><?php echo esc_html( implode( ', ', array_map( function ( $i ) { return $i->get_name(); }, $o->get_items() ) ) ); ?></td>
			<td><?php echo wp_kses_post( $o->get_formatted_order_total() ); ?></td>
			<td><?php echo esc_html( wc_get_order_status_name( $o->get_status() ) ); ?></td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
