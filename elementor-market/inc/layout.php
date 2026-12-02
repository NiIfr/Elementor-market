<?php
/**
 * Layout helpers — storefront vs account panel shell.
 *
 * @package ElementorMarket
 */

defined( 'ABSPATH' ) || exit;

/**
 * Paths that keep the CRM-style sidebar shell.
 *
 * @return string[]
 */
function em_panel_path_prefixes() {
	return array(
		'vendor-dashboard',
		'my-downloads',
		'support',
		'become-vendor',
		'wallet',
		'vendor-apply',
		'my-account',
		'my-licenses',
	);
}

/**
 * Whether the current request should use the account/panel shell.
 */
function em_is_panel_layout() {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return false;
	}

	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$path = trim( (string) parse_url( $uri, PHP_URL_PATH ), '/' );
	$home = trim( (string) parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $home && 0 === strpos( $path, $home . '/' ) ) {
		$path = substr( $path, strlen( $home ) + 1 );
	} elseif ( $home && $path === $home ) {
		$path = '';
	}

	foreach ( em_panel_path_prefixes() as $prefix ) {
		if ( $path === $prefix || 0 === strpos( $path, $prefix . '/' ) ) {
			return true;
		}
	}

	if ( function_exists( 'is_account_page' ) && is_account_page() ) {
		return true;
	}

	/**
	 * Filter panel layout detection.
	 *
	 * @param bool $is_panel Whether panel shell applies.
	 */
	return (bool) apply_filters( 'em_is_panel_layout', false );
}

/**
 * Shop URL with optional free filter.
 */
function em_shop_url( $args = array() ) {
	$base = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
	return $args ? add_query_arg( $args, $base ) : $base;
}

/**
 * Free products shop URL.
 */
function em_free_shop_url() {
	return em_shop_url( array( 'em_price' => 'free' ) );
}

/**
 * Vendor display name + verified flag for a product.
 *
 * @param int $product_id Product ID.
 * @return array{name:string,verified:bool,ultra:bool,url:string}
 */
function em_product_vendor_meta( $product_id ) {
	$vendor_id = class_exists( 'EM\\Core\\Commerce\\ProductTypes' )
		? \EM\Core\Commerce\ProductTypes::vendor_id_for_product( $product_id )
		: (int) get_post_field( 'post_author', $product_id );

	$out = array(
		'name'     => get_the_author_meta( 'display_name', $vendor_id ) ?: __( 'فروشنده', 'elementor-market' ),
		'verified' => false,
		'ultra'    => false,
		'url'      => '',
	);

	if ( $vendor_id && class_exists( 'EM\\Vendor\\Application\\Repository' ) ) {
		$vendor = \EM\Vendor\Application\Repository::get_vendor_by_user( $vendor_id );
		if ( $vendor && 'active' === $vendor->status ) {
			$out['name'] = $vendor->shop_name ?: $out['name'];
			// Blue tick + Ultra label only when admin explicitly enabled is_ultra.
			$out['ultra']    = ! empty( $vendor->is_ultra );
			$out['verified'] = $out['ultra'];
			$out['url']      = home_url( '/vendor/' . $vendor->shop_slug . '/' );
		}
	}

	return $out;
}
