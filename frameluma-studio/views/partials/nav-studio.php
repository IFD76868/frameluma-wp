<?php
/** ניווט הסטודיו: צד בדסקטופ, לשוניות גלילה במובייל. @var string $route */
$fls_store  = fls_current_store();
$fls_stores = FL_Stores::for_user( get_current_user_id() );
?>
<nav class="fls-nav" aria-label="ניווט הסטודיו">
	<?php if ( $fls_store ) : ?>
		<div class="fls-nav__store">
			<?php if ( count( $fls_stores ) > 1 ) : ?>
				<form method="post" class="fls-store-switch">
					<?php wp_nonce_field( 'fls_switch_store' ); ?>
					<input type="hidden" name="fls_action" value="switch_store">
					<label for="fls-store">חנות</label>
					<select id="fls-store" name="store_id" onchange="this.form.submit()">
						<?php foreach ( $fls_stores as $s ) : ?>
							<option value="<?php echo (int) $s->id; ?>" <?php selected( (int) $s->id, (int) $fls_store->id ); ?>><?php echo esc_html( $s->name ); ?></option>
						<?php endforeach; ?>
					</select>
					<noscript><button type="submit">החלפה</button></noscript>
				</form>
			<?php else : ?>
				<strong><?php echo esc_html( $fls_store->name ); ?></strong>
			<?php endif; ?>
			<span class="fls-muted"><?php echo esc_html( FL_Stores::ROLES[ $fls_store->member_role ] ?? '' ); ?></span>
		</div>
	<?php endif; ?>
	<ul>
		<?php foreach ( fls_studio_nav() as $fls_i ) : ?>
			<li><a href="<?php echo esc_url( home_url( $fls_i[1] ) ); ?>" <?php echo ( $fls_i[0] === $route || ( 'work' === $route && 'works' === $fls_i[0] ) || ( 'order' === $route && 'orders' === $fls_i[0] ) ) ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $fls_i[2] ); ?></a></li>
		<?php endforeach; ?>
		<?php if ( fls_is_staff() ) : ?>
			<li class="fls-nav__staff"><a href="<?php echo esc_url( home_url( current_user_can( 'fl_production' ) ? '/ops/' : '/accounts/' ) ); ?>">אזור הצוות</a></li>
		<?php endif; ?>
	</ul>
</nav>
