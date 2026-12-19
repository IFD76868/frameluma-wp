<?php
/** עימוד ששומר את הסינון בכתובת. @var int $total, $per, $page */
$fls_pages = (int) ceil( $total / $per );
if ( $fls_pages < 2 ) {
	return;
}
?>
<nav class="fls-pager" aria-label="עמודים">
	<?php for ( $i = 1; $i <= $fls_pages; $i++ ) : ?>
		<?php if ( $i === $page ) : ?>
			<span aria-current="page"><?php echo (int) $i; ?></span>
		<?php else : ?>
			<a href="<?php echo esc_url( add_query_arg( 'paged', $i ) ); ?>"><?php echo (int) $i; ?></a>
		<?php endif; ?>
	<?php endfor; ?>
</nav>
