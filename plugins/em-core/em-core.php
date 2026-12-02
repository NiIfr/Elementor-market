<?php
/**
 * Plugin Name: EM Core — هسته المنتور مارکت
 * Plugin URI:  https://weblabs.ir
 * Description: هسته مارکت‌پلیس المنتور مارکت: نقش‌ها، کمیسیون، تنظیمات، اعلان و گزارش ادمین.
 * Version:     1.0.0
 * Author:      Weblabs
 * Author URI:  https://weblabs.ir
 * Text Domain: em-core
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * WC requires at least: 7.0
 */

defined( 'ABSPATH' ) || exit;

define( 'EM_CORE_VERSION', '1.0.0' );
define( 'EM_CORE_FILE', __FILE__ );
define( 'EM_CORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'EM_CORE_URL', plugin_dir_url( __FILE__ ) );
define( 'EM_CORE_DB_VERSION', '1.0.0' );

require_once EM_CORE_PATH . 'includes/Autoloader.php';
EM\Core\Autoloader::register();

register_activation_hook( __FILE__, array( 'EM\\Core\\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'EM\\Core\\Deactivator', 'deactivate' ) );

add_action( 'plugins_loaded', static function () {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', static function () {
			echo '<div class="notice notice-error"><p>';
			echo esc_html__( 'پلاگین EM Core به ووکامرس نیاز دارد. لطفاً ووکامرس را نصب و فعال کنید.', 'em-core' );
			echo '</p></div>';
		} );
		return;
	}

	EM\Core\Plugin::instance()->init();
} );
