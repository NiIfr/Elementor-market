<?php
/**
 * Bootstrap marketplace modules bundled inside the theme.
 *
 * Former standalone plugins (em-core, em-vendor, em-wallet, em-digital,
 * em-ticket, em-license-bridge) now live under modules/ and load with the theme.
 *
 * @package ElementorMarket
 */

defined( 'ABSPATH' ) || exit;

define( 'EM_CORE_VERSION', EM_THEME_VERSION );
// 1.1.5 = prior marketplace tables (through 1.1.4) + per-purchase em_licenses.
// Sites on any earlier version re-run Schema::install() via dbDelta.
define( 'EM_CORE_DB_VERSION', '1.1.5' );
define( 'EM_CORE_FILE', EM_THEME_DIR . '/functions.php' );
define( 'EM_CORE_PATH', EM_THEME_DIR . '/modules/core/' );
define( 'EM_CORE_URL', EM_THEME_URI . '/modules/core/' );

define( 'EM_VENDOR_VERSION', EM_THEME_VERSION );
define( 'EM_VENDOR_FILE', EM_CORE_FILE );
define( 'EM_VENDOR_PATH', EM_THEME_DIR . '/modules/vendor/' );
define( 'EM_VENDOR_URL', EM_THEME_URI . '/modules/vendor/' );

define( 'EM_WALLET_VERSION', EM_THEME_VERSION );
define( 'EM_WALLET_FILE', EM_CORE_FILE );
define( 'EM_WALLET_PATH', EM_THEME_DIR . '/modules/wallet/' );
define( 'EM_WALLET_URL', EM_THEME_URI . '/modules/wallet/' );

define( 'EM_DIGITAL_VERSION', EM_THEME_VERSION );
define( 'EM_DIGITAL_FILE', EM_CORE_FILE );
define( 'EM_DIGITAL_PATH', EM_THEME_DIR . '/modules/digital/' );
define( 'EM_DIGITAL_URL', EM_THEME_URI . '/modules/digital/' );

define( 'EM_TICKET_VERSION', EM_THEME_VERSION );
define( 'EM_TICKET_FILE', EM_CORE_FILE );
define( 'EM_TICKET_PATH', EM_THEME_DIR . '/modules/ticket/' );
define( 'EM_TICKET_URL', EM_THEME_URI . '/modules/ticket/' );

define( 'EM_LICENSE_BRIDGE_VERSION', EM_THEME_VERSION );
define( 'EM_LICENSE_BRIDGE_FILE', EM_CORE_FILE );
define( 'EM_LICENSE_BRIDGE_PATH', EM_THEME_DIR . '/modules/license-bridge/' );

require_once EM_CORE_PATH . 'includes/Autoloader.php';
require_once EM_VENDOR_PATH . 'includes/Autoloader.php';
require_once EM_WALLET_PATH . 'includes/Autoloader.php';
require_once EM_DIGITAL_PATH . 'includes/Autoloader.php';
require_once EM_TICKET_PATH . 'includes/Autoloader.php';
require_once EM_LICENSE_BRIDGE_PATH . 'includes/Bridge.php';
require_once EM_LICENSE_BRIDGE_PATH . 'includes/LicenseService.php';
require_once EM_LICENSE_BRIDGE_PATH . 'includes/LocalProvider.php';
require_once EM_LICENSE_BRIDGE_PATH . 'includes/Client.php';
require_once EM_LICENSE_BRIDGE_PATH . 'includes/Hooks.php';

EM\Core\Autoloader::register();
EM\Vendor\Autoloader::register();
EM\Wallet\Autoloader::register();
EM\Digital\Autoloader::register();
EM\Ticket\Autoloader::register();

/**
 * Install / upgrade marketplace schema when theme is activated or DB version changes.
 */
function em_marketplace_maybe_install() {
	$installed = get_option( 'em_core_db_version' );
	if ( $installed === EM_CORE_DB_VERSION ) {
		return;
	}
	EM\Core\Activator::activate();
}
add_action( 'after_switch_theme', 'em_marketplace_maybe_install' );
add_action( 'init', 'em_marketplace_maybe_install', 5 );

/**
 * Flush rewrite rules when leaving the theme.
 */
function em_marketplace_on_switch_away() {
	EM\Core\Deactivator::deactivate();
}
add_action( 'switch_theme', 'em_marketplace_on_switch_away' );

/**
 * Boot marketplace modules after WooCommerce is available (once).
 */
function em_marketplace_boot() {
	static $booted = false;
	if ( $booted ) {
		return;
	}

	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', static function () {
			echo '<div class="notice notice-error"><p>';
			echo esc_html__( 'قالب المنتور مارکت به ووکامرس نیاز دارد. لطفاً ووکامرس را نصب و فعال کنید.', 'elementor-market' );
			echo '</p></div>';
		} );
		return;
	}

	$booted = true;

	EM\Core\Plugin::instance()->init();
	EM\Vendor\Plugin::instance()->init();
	EM\Wallet\Plugin::instance()->init();
	EM\Digital\Plugin::instance()->init();
	EM\Ticket\Plugin::instance()->init();
	EM\LicenseBridge\Hooks::init();
}

add_action( 'after_setup_theme', static function () {
	if ( class_exists( 'WooCommerce' ) ) {
		em_marketplace_boot();
		return;
	}
	add_action( 'woocommerce_loaded', 'em_marketplace_boot' );
	add_action( 'plugins_loaded', 'em_marketplace_boot', 20 );
}, 20 );
