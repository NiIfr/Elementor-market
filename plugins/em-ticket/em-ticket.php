<?php
/**
 * Plugin Name: EM Ticket — پشتیبانی با دپارتمان
 * Plugin URI:  https://weblabs.ir
 * Description: سیستم تیکت پشتیبانی با انتخاب دپارتمان، اتصال به سفارش/محصول و پاسخ فروشنده/ادمین.
 * Version:     1.0.0
 * Author:      Weblabs
 * Author URI:  https://weblabs.ir
 * Text Domain: em-ticket
 * Requires Plugins: em-core
 */

defined( 'ABSPATH' ) || exit;

define( 'EM_TICKET_VERSION', '1.0.0' );
define( 'EM_TICKET_FILE', __FILE__ );
define( 'EM_TICKET_PATH', plugin_dir_path( __FILE__ ) );
define( 'EM_TICKET_URL', plugin_dir_url( __FILE__ ) );

require_once EM_TICKET_PATH . 'includes/Autoloader.php';
EM\Ticket\Autoloader::register();

add_action( 'plugins_loaded', static function () {
	if ( ! class_exists( 'EM\\Core\\Plugin' ) ) {
		return;
	}
	EM\Ticket\Plugin::instance()->init();
} );
