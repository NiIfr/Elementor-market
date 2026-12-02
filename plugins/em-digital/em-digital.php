<?php
/**
 * Plugin Name: EM Digital — دانلود و نسخه محصولات
 * Plugin URI:  https://weblabs.ir
 * Description: دانلود امن، نسخه‌بندی، changelog، سازگاری و دمو برای محصولات دیجیتال مارکت.
 * Version:     1.0.0
 * Author:      Weblabs
 * Author URI:  https://weblabs.ir
 * Text Domain: em-digital
 * Requires Plugins: em-core, woocommerce
 */

defined( 'ABSPATH' ) || exit;

define( 'EM_DIGITAL_VERSION', '1.0.0' );
define( 'EM_DIGITAL_FILE', __FILE__ );
define( 'EM_DIGITAL_PATH', plugin_dir_path( __FILE__ ) );
define( 'EM_DIGITAL_URL', plugin_dir_url( __FILE__ ) );

require_once EM_DIGITAL_PATH . 'includes/Autoloader.php';
EM\Digital\Autoloader::register();

add_action( 'plugins_loaded', static function () {
	if ( ! class_exists( 'EM\\Core\\Plugin' ) ) {
		return;
	}
	EM\Digital\Plugin::instance()->init();
} );
