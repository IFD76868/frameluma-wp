<?php
/**
 * FrameLuma theme functions.
 *
 * @package frameluma
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FRAMELUMA_VERSION', '0.3.0' );

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'woocommerce' );
		add_theme_support( 'editor-styles' );
		add_editor_style( 'assets/css/frameluma.css' );
		remove_theme_support( 'core-block-patterns' );
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'frameluma', get_theme_file_uri( 'assets/css/frameluma.css' ), array(), FRAMELUMA_VERSION );
		wp_enqueue_script( 'frameluma', get_theme_file_uri( 'assets/js/frameluma.js' ), array(), FRAMELUMA_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
);

add_action(
	'init',
	function () {
		register_block_pattern_category( 'frameluma', array( 'label' => 'FrameLuma' ) );

		register_block_style(
			'core/button',
			array(
				'name'  => 'fl-outline',
				'label' => 'מסגרת (משני)',
			)
		);
		register_block_style(
			'core/group',
			array(
				'name'  => 'fl-dark',
				'label' => 'רקע שחור',
			)
		);
		register_block_style(
			'core/group',
			array(
				'name'  => 'fl-card',
				'label' => 'כרטיס עם קו',
			)
		);
	}
);

/**
 * WooCommerce מוסיף אוטומטית אייקון חשבון לכותרת. אצלנו יש "כניסה לסטודיו", אז מסירים כפילות.
 */
add_filter(
	'hooked_block_types',
	function ( $hooked, $position, $anchor, $context ) {
		return array_values( array_diff( $hooked, array( 'woocommerce/customer-account' ) ) );
	},
	20,
	4
);

/**
 * הוספה לעגלה לפי מק״ט: /?fl_add=FL-ONCE-20
 * כך כפתורי עמוד החבילות לא תלויים במזהה המוצר, שמשתנה בין התקנות.
 */
add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['fl_add'] ) || ! function_exists( 'WC' ) ) {
			return;
		}
		$sku        = sanitize_text_field( wp_unslash( $_GET['fl_add'] ) );
		$product_id = wc_get_product_id_by_sku( $sku );
		if ( $product_id && WC()->cart ) {
			WC()->cart->add_to_cart( $product_id, 1 );
		}
		wp_safe_redirect( $product_id ? wc_get_cart_url() : home_url( '/packages/' ) );
		exit;
	}
);
