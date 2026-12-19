<?php
/**
 * מעטפת לכל עמודי הסטודיו: כותרת ופוטר של התבנית, ניווט צד בסטודיו, ותצוגה לפי נתיב.
 *
 * @package frameluma-studio
 */

$fls_route  = fls_route();
$fls_routes = fls_routes();
$fls_access = $fls_routes[ $fls_route ][1];
// תבניות בלוקים: קודם מרנדרים את החלקים, כדי שהסגנונות שלהם ייכנסו ל-wp_head.
$fls_header = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' );
$fls_footer = do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' );
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class( 'fls fls-route-' . $fls_route ); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks">
<?php echo $fls_header; // phpcs:ignore ?>
<main class="fls-main fls-main--<?php echo esc_attr( $fls_access ); ?>" id="fls-main">
<?php
$fls_flash = fls_flash();
if ( 'gate' === $fls_access ) {
	echo '<div class="fls-gate">';
	if ( $fls_flash ) {
		fls_view( 'partials/notice', array( 'notice' => $fls_flash ) );
	}
	fls_view( 'gate-' . $fls_route );
	echo '</div>';
} else {
	$fls_nav = in_array( $fls_access, array( 'production', 'sales' ), true ) ? 'staff' : 'studio';
	echo '<div class="fls-layout">';
	fls_view( 'partials/nav-' . $fls_nav, array( 'route' => $fls_route ) );
	echo '<div class="fls-content">';
	if ( $fls_flash ) {
		fls_view( 'partials/notice', array( 'notice' => $fls_flash ) );
	}
	fls_view( str_replace( '_', '-', $fls_route ), array( 'id' => (int) get_query_var( 'fls_id' ) ) );
	echo '</div></div>';
}
?>
</main>
<?php echo $fls_footer; // phpcs:ignore ?>
</div>
<?php wp_footer(); ?>
</body>
</html>
