<?php
/**
 * Plugin Name: EM Vendor — فروشندگان المنتور مارکت
 * Plugin URI:  https://weblabs.ir
 * Description: درخواست فروشندگی، تأیید ادمین، پروفایل و پنل فروشنده.
 * Version:     1.0.0
 * Author:      Weblabs
 * Author URI:  https://weblabs.ir
 * Text Domain: em-vendor
 * Requires Plugins: em-core, woocommerce
 */

defined( 'ABSPATH' ) || exit;

define( 'EM_VENDOR_VERSION', '1.0.0' );
define( 'EM_VENDOR_FILE', __FILE__ );
define( 'EM_VENDOR_PATH', plugin_dir_path( __FILE__ ) );
define( 'EM_VENDOR_URL', plugin_dir_url( __FILE__ ) );

require_once EM_VENDOR_PATH . 'includes/Autoloader.php';
EM\Vendor\Autoloader::register();

add_action( 'plugins_loaded', static function () {
	if ( ! class_exists( 'EM\\Core\\Plugin' ) ) {
		add_action( 'admin_notices', static function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'EM Vendor به پلاگین EM Core نیاز دارد.', 'em-vendor' ) . '</p></div>';
		} );
		return;
	}
	EM\Vendor\Plugin::instance()->init();
} );
