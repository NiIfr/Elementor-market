<?php
/**
 * Plugin Name: EM Wallet — کیف پول و تسویه
 * Plugin URI:  https://weblabs.ir
 * Description: کیف پول فروشنده، دوره نگه‌داشت، درخواست تسویه و ثبت کد تراکنش توسط مدیر.
 * Version:     1.0.0
 * Author:      Weblabs
 * Author URI:  https://weblabs.ir
 * Text Domain: em-wallet
 * Requires Plugins: em-core, woocommerce
 */

defined( 'ABSPATH' ) || exit;

define( 'EM_WALLET_VERSION', '1.0.0' );
define( 'EM_WALLET_FILE', __FILE__ );
define( 'EM_WALLET_PATH', plugin_dir_path( __FILE__ ) );
define( 'EM_WALLET_URL', plugin_dir_url( __FILE__ ) );

require_once EM_WALLET_PATH . 'includes/Autoloader.php';
EM\Wallet\Autoloader::register();

add_action( 'plugins_loaded', static function () {
	if ( ! class_exists( 'EM\\Core\\Plugin' ) ) {
		return;
	}
	EM\Wallet\Plugin::instance()->init();
} );
