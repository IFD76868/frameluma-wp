<?php
/** @var array $notice msg, type (ok|error|info). */
$fls_t = $notice['type'] ?? 'ok';
?>
<div class="fls-notice fls-notice--<?php echo esc_attr( $fls_t ); ?>" role="<?php echo 'error' === $fls_t ? 'alert' : 'status'; ?>" tabindex="-1"><?php echo esc_html( $notice['msg'] ); ?></div>
