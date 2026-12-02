<?php
/**
 * Elementor Market theme functions.
 *
 * @package ElementorMarket
 */

defined( 'ABSPATH' ) || exit;

define( 'EM_THEME_VERSION', '1.1.0' );
define( 'EM_THEME_DIR', get_template_directory() );
define( 'EM_THEME_URI', get_template_directory_uri() );

require_once EM_THEME_DIR . '/inc/setup.php';
require_once EM_THEME_DIR . '/inc/assets.php';
require_once EM_THEME_DIR . '/inc/woocommerce.php';
require_once EM_THEME_DIR . '/inc/account-pages.php';

add_action( 'after_setup_theme', 'em_theme_setup' );
add_action( 'wp_enqueue_scripts', 'em_theme_assets' );
