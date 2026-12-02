<?php
defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', static function () {
	add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );
} );

add_filter( 'loop_shop_columns', static function () {
	return 3;
} );

add_filter( 'loop_shop_per_page', static function () {
	return 12;
} );

/**
 * Show market product type badge on cards.
 */
add_action( 'woocommerce_before_shop_loop_item_title', static function () {
	global $product;
	if ( ! $product ) {
		return;
	}
	$type = get_post_meta( $product->get_id(), '_em_product_type', true );
	if ( ! $type ) {
		return;
	}
	$types = class_exists( '\\EM\\Core\\Helpers' ) ? \EM\Core\Helpers::product_types() : array();
	$label = $types[ $type ] ?? $type;
	echo '<span class="em-type-badge">' . esc_html( $label ) . '</span>';
}, 5 );
