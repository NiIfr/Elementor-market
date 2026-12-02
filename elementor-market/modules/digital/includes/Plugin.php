<?php
namespace EM\Digital;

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
		Admin\Versions::init();
		Download\SecureDownload::init();
		Download\FreeGrants::init();
		Frontend\Purchases::init();
		Frontend\ProductDisplay::init();
	}
}
