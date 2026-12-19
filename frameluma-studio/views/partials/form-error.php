<?php
$fls_f = fls_form();
if ( ! empty( $fls_f['error'] ) ) :
	?>
	<div class="fls-notice fls-notice--error" role="alert" tabindex="-1" data-fls-focus><?php echo esc_html( $fls_f['error'] ); ?></div>
	<?php
endif;
