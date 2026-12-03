<?php
defined( 'ABSPATH' ) || exit;

function em_theme_assets() {
	wp_enqueue_style(
		'em-fonts-fallback',
		'https://cdn.jsdelivr.net/npm/vazirmatn@33.003/Vazirmatn-font-face.css',
		array(),
		null
	);

	wp_enqueue_style(
		'elementor-market',
		EM_THEME_URI . '/assets/css/main.css',
		array( 'em-fonts-fallback' ),
		EM_THEME_VERSION
	);

	wp_enqueue_script(
		'elementor-market',
		EM_THEME_URI . '/assets/js/main.js',
		array(),
		EM_THEME_VERSION,
		true
	);
}
