<?php
defined( 'ABSPATH' ) || exit;

function em_theme_setup() {
	load_theme_textdomain( 'elementor-market', EM_THEME_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' )
	);
	add_theme_support( 'custom-logo', array(
		'height'      => 80,
		'width'       => 240,
		'flex-height' => true,
		'flex-width'  => true,
	) );
	add_theme_support( 'woocommerce' );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );

	register_nav_menus(
		array(
			'primary' => __( 'منوی اصلی', 'elementor-market' ),
			'footer'  => __( 'منوی فوتر', 'elementor-market' ),
			'account' => __( 'منوی حساب کاربری', 'elementor-market' ),
		)
	);

	add_image_size( 'em-product-card', 640, 480, true );
}
