<?php
/** BAL · /studio/package — בעלים ומפיק. */
$store = fls_current_store();
echo '<header class="fls-page-head"><h1>החבילה שלי</h1></header>';
if ( ! $store || ! fls_can( 'balance', $store ) ) {
	echo '<p class="fls-empty">אין לך הרשאה לצפות ביתרה.</p>';
	return;
}
$bal   = FL_Units::balance( $store->id );
$sub   = FL_Units::current_subscription( $store->id );
$owner = fls_can( 'refund', $store );
?>
<div class="fls-stats">
	<div class="fls-stat"><span class="fls-stat__n"><?php echo (int) $bal['available']; ?></span><span>זמינות</span></div>
	<div class="fls-stat"><span class="fls-stat__n"><?php echo (int) $bal['reserved']; ?></span><span>שמורות להפקות פתוחות</span></div>
	<div class="fls-stat"><span class="fls-stat__n"><?php echo (int) $bal['used']; ?></span><span>נוצלו</span></div>
</div>
<p class="fls-actions"><a class="fls-btn" href="<?php echo esc_url( home_url( '/packages/' ) ); ?>">רכישת חבילה</a></p>

<?php if ( $sub ) : ?>
	<section class="fls-card">
		<h2>מנוי חודשי</h2>
		<p><?php echo esc_html( FL_Units::PLANS[ $sub->plan ]['label'] ?? 'מנוי חודשי' ); ?> · <?php echo $sub->cancel_at_renewal ? 'החידוש בוטל, פעיל עד ' . esc_html( fls_date( $sub->renews_at ) ) : 'החיוב הבא ' . esc_html( fls_date( $sub->renews_at ) ); ?></p>
		<p class="fls-muted">יחידות שלא נוצלו עוברות לשני המחזורים הבאים. ביטול נכנס לתוקף בחיוב הבא, בלי החזר על החודש ששולם.</p>
		<?php if ( $owner && ! $sub->cancel_at_renewal ) : ?>
			<form method="post" class="fls-form fls-form--row" data-fls-once>
				<?php wp_nonce_field( 'fls_plan_change' ); ?>
				<input type="hidden" name="fls_action" value="plan_change">
				<p class="fls-field"><label for="plan">שינוי מסלול</label><select id="plan" name="target_plan"><?php foreach ( FL_Units::PLANS as $k => $p ) : if ( 'monthly' !== $p['kind'] || $k === $sub->plan ) { continue; } ?><option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $p['label'] ); ?></option><?php endforeach; ?></select></p>
				<p><button class="fls-btn fls-btn--ghost" type="submit">בקשת שינוי (מהחיוב הבא)</button></p>
			</form>
			<form method="post" data-fls-once data-fls-confirm="לבטל את החידוש? המנוי פעיל עד <?php echo esc_attr( fls_date( $sub->renews_at ) ); ?>, היחידות שנשארו זמינות עד תום תוקפן, ואין החזר על החודש ששולם.">
				<?php wp_nonce_field( 'fls_cancel_renewal' ); ?>
				<input type="hidden" name="fls_action" value="cancel_renewal">
				<button class="fls-link" type="submit">ביטול חידוש</button>
			</form>
		<?php endif; ?>
	</section>
<?php endif; ?>

<h2>לפי רכישה</h2>
<?php if ( ! $bal['grants'] ) : ?>
	<p class="fls-empty">עדיין אין חבילות. <a href="<?php echo esc_url( home_url( '/packages/' ) ); ?>">לחבילות</a></p>
<?php else : ?>
	<table class="fls-table">
		<thead><tr><th scope="col">רכישה</th><th scope="col">זמינות</th><th scope="col">שמורות</th><th scope="col">נוצלו</th><th scope="col">בתוקף עד</th><th scope="col"><span class="screen-reader-text">החזר</span></th></tr></thead>
		<tbody>
		<?php foreach ( array_reverse( $bal['grants'], true ) as $gid => $row ) : $g = $row['grant']; $can = FL_Units::refundable( $store->id, $gid ); $open = FL_Requests::open_for( $store->id, 'refund', $gid ); ?>
			<tr>
				<td><?php echo esc_html( FL_Units::PLANS[ $g->plan ]['label'] ?? FL_Units::kind_label( $g->kind ) ); ?><?php if ( $g->order_id ) : ?> · <a href="<?php echo esc_url( home_url( '/studio/orders/' . (int) $g->order_id . '/' ) ); ?>">הזמנה <?php echo (int) $g->order_id; ?></a><?php endif; ?></td>
				<td><?php echo (int) $row['available']; ?><?php echo $row['expired'] ? ' <span class="fls-muted">(' . (int) $row['expired'] . ' פגו)</span>' : ''; ?><?php echo $row['refunded'] ? ' <span class="fls-muted">(' . (int) $row['refunded'] . ' הוחזרו)</span>' : ''; ?></td>
				<td><?php echo (int) $row['reserved']; ?></td>
				<td><?php echo (int) $row['used']; ?></td>
				<td><?php echo esc_html( fls_date( $g->expires_at ) ); ?></td>
				<td>
					<?php if ( $open ) : ?>
						<span class="fls-muted">בקשת החזר בבדיקה</span>
					<?php elseif ( $owner && $can['qty'] > 0 ) : ?>
						<details class="fls-refund"><summary>בקשת החזר</summary>
							<form method="post" class="fls-form" data-fls-once>
								<?php wp_nonce_field( 'fls_refund_request' ); ?>
								<input type="hidden" name="fls_action" value="refund_request">
								<input type="hidden" name="grant_id" value="<?php echo (int) $gid; ?>">
								<p class="fls-field"><label for="qty-<?php echo (int) $gid; ?>">כמות להחזר (עד <?php echo (int) $can['qty']; ?>)</label><input id="qty-<?php echo (int) $gid; ?>" name="qty" type="number" min="1" max="<?php echo (int) $can['qty']; ?>" value="<?php echo (int) $can['qty']; ?>" data-fls-price="<?php echo (int) $g->unit_price; ?>"></p>
								<p class="fls-hint">לפי המחיר נטו ששולם: <?php echo esc_html( fls_money( (int) $g->unit_price ) ); ?> ליחידה, לפני מע״מ.</p>
								<p><button class="fls-btn fls-btn--small" type="submit">שליחת בקשה</button></p>
							</form>
						</details>
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
<?php endif; ?>

<h2>תנועות אחרונות</h2>
<table class="fls-table fls-table--compact">
	<thead><tr><th scope="col">תאריך</th><th scope="col">תנועה</th><th scope="col">כמות</th><th scope="col">אסמכתא</th></tr></thead>
	<tbody>
	<?php foreach ( FL_Units::ledger( $store->id, 30 ) as $e ) : ?>
		<tr><td><?php echo esc_html( fls_date( $e->created_at, true ) ); ?></td><td><?php echo esc_html( FL_Units::type_label( $e->type ) ); ?></td><td><?php echo (int) $e->qty; ?></td><td><?php echo 'work' === $e->ref_type ? '<a href="' . esc_url( home_url( '/studio/work/' . (int) $e->ref_id . '/' ) ) . '">עבודה ' . (int) $e->ref_id . '</a>' : esc_html( $e->note ); ?></td></tr>
	<?php endforeach; ?>
	</tbody>
</table>
