<?php
/**
 * Elementor Market theme functions.
 *
 * Marketplace logic (former em-* plugins) is bundled under modules/.
 *
 * @package ElementorMarket
 */

defined( 'ABSPATH' ) || exit;

define( 'EM_THEME_VERSION', '1.3.2' );
define( 'EM_THEME_DIR', get_template_directory() );
define( 'EM_THEME_URI', get_template_directory_uri() );

require_once EM_THEME_DIR . '/inc/setup.php';
require_once EM_THEME_DIR . '/inc/layout.php';
require_once EM_THEME_DIR . '/inc/assets.php';
require_once EM_THEME_DIR . '/inc/woocommerce.php';
require_once EM_THEME_DIR . '/inc/account-pages.php';
require_once EM_THEME_DIR . '/inc/auth/bootstrap.php';
require_once EM_THEME_DIR . '/inc/marketplace.php';

add_action( 'after_setup_theme', 'em_theme_setup' );
add_action( 'wp_enqueue_scripts', 'em_theme_assets' );
