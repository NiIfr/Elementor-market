<?php
namespace EM\Vendor;

defined( 'ABSPATH' ) || exit;

class Plugin {
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function init() {
		Application\Repository::class;
		Admin\Applications::init();
		Frontend\Shortcodes::init();
		Frontend\Dashboard::init();
		Frontend\VendorProfile::init();

		add_action( 'init', array( $this, 'rewrite' ) );
		add_filter( 'query_vars', array( $this, 'query_vars' ) );
	}

	public function rewrite() {
		add_rewrite_rule( '^vendor/([^/]+)/?', 'index.php?em_vendor_shop=$matches[1]', 'top' );
	}

	public function query_vars( $vars ) {
		$vars[] = 'em_vendor_shop';
		return $vars;
	}
}
