<?php
/**
 * Plugin Name: EM License Bridge — پل لایسنس
 * Plugin URI:  https://weblabs.ir
 * Description: هوک و اینترفیس آماده برای اتصال پلاگین لایسنس جدا به المنتور مارکت.
 * Version:     1.0.0
 * Author:      Weblabs
 * Author URI:  https://weblabs.ir
 * Text Domain: em-license-bridge
 * Requires Plugins: em-core, woocommerce
 */

defined( 'ABSPATH' ) || exit;

define( 'EM_LICENSE_BRIDGE_VERSION', '1.0.0' );
define( 'EM_LICENSE_BRIDGE_FILE', __FILE__ );
define( 'EM_LICENSE_BRIDGE_PATH', plugin_dir_path( __FILE__ ) );

require_once EM_LICENSE_BRIDGE_PATH . 'includes/Bridge.php';
require_once EM_LICENSE_BRIDGE_PATH . 'includes/Hooks.php';

add_action( 'plugins_loaded', static function () {
	if ( ! class_exists( 'EM\\Core\\Plugin' ) ) {
		return;
	}
	EM\LicenseBridge\Hooks::init();
} );
