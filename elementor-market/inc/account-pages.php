<?php
/**
 * Create/ensure marketplace account pages and Woo endpoints content helpers.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'after_switch_theme', 'em_theme_create_pages' );

function em_theme_create_pages() {
	$pages = array(
		'become-vendor'     => array(
			'title'   => 'فروشنده شوید',
			'content' => '[em_become_vendor]',
		),
		'vendor-dashboard'  => array(
			'title'   => 'پنل فروشنده',
			'content' => '[em_vendor_dashboard]',
		),
		'wallet'            => array(
			'title'   => 'کیف پول',
			'content' => '[em_wallet]',
		),
		'my-downloads'      => array(
			'title'   => 'دانلودهای من',
			'content' => '[em_my_downloads]',
		),
		'support'           => array(
			'title'   => 'پشتیبانی',
			'content' => '[em_tickets]',
		),
		'my-licenses'       => array(
			'title'   => 'لایسنس‌های من',
			'content' => '[em_my_licenses]',
		),
		'register'          => array(
			'title'   => 'ثبت‌نام',
			'content' => '',
			'template'=> 'page-templates/template-auth.php',
		),
	);

	foreach ( $pages as $slug => $page ) {
		$existing = get_page_by_path( $slug );
		if ( $existing ) {
			$page_id = $existing->ID;
		} else {
			$page_id = wp_insert_post(
				array(
					'post_title'   => $page['title'],
					'post_name'    => $slug,
					'post_content' => $page['content'],
					'post_status'  => 'publish',
					'post_type'    => 'page',
				)
			);
		}
		if ( ! is_wp_error( $page_id ) && ! empty( $page['template'] ) ) {
			update_post_meta( $page_id, '_wp_page_template', $page['template'] );
		}
	}

	flush_rewrite_rules();
}

/**
 * Filter shop catalog by Elementor Market product type.
 */
add_action( 'woocommerce_product_query', static function ( $q ) {
	if ( is_admin() || ! isset( $_GET['em_type'] ) ) {
		return;
	}
	$type = sanitize_key( wp_unslash( $_GET['em_type'] ) );
	if ( ! $type ) {
		return;
	}
	$meta_query = (array) $q->get( 'meta_query' );
	$meta_query[] = array(
		'key'   => '_em_product_type',
		'value' => $type,
	);
	$q->set( 'meta_query', $meta_query );
} );
