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
	);

	foreach ( $pages as $slug => $page ) {
		$existing = get_page_by_path( $slug );
		if ( $existing ) {
			continue;
		}
		wp_insert_post(
			array(
				'post_title'   => $page['title'],
				'post_name'    => $slug,
				'post_content' => $page['content'],
				'post_status'  => 'publish',
				'post_type'    => 'page',
			)
		);
	}

	flush_rewrite_rules();
}
