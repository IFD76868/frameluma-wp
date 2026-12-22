<?php
/** שורת עבודה ברשימה. @var object $w, string $base (/studio/work/ או /ops/work/) */
$fls_base = $base ?? '/studio/work/';
?>
<li class="fls-work">
	<a href="<?php echo esc_url( home_url( $fls_base . (int) $w->id . '/' ) ); ?>">
		<?php if ( (int) $w->current_version > 0 ) : ?>
			<img src="<?php echo esc_url( fls_file_url( $w->id, $w->current_version, 'res' ) ); ?>" alt="" loading="lazy" width="72" height="72">
		<?php else : ?>
			<span class="fls-work__ph" aria-hidden="true"></span>
		<?php endif; ?>
		<span class="fls-work__main">
			<strong><?php echo esc_html( $w->title ); ?></strong>
			<span class="fls-muted"><?php echo $w->sku ? esc_html( $w->sku ) . ' · ' : ''; ?>גרסה <?php echo (int) $w->current_version; ?> · עודכן <?php echo esc_html( fls_date( $w->updated_at ) ); ?></span>
		</span>
		<?php fls_view( 'partials/badge', array( 'status' => $w->status ) ); ?>
	</a>
</li>
