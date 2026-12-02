<?php
namespace EM\Core;

defined( 'ABSPATH' ) || exit;

class Plugin {
	/** @var self|null */
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function init() {
		load_theme_textdomain( 'em-core', EM_THEME_DIR . '/languages' );
		load_theme_textdomain( 'elementor-market', EM_THEME_DIR . '/languages' );

		Roles\Roles::init();
		Admin\Menu::init();
		Admin\Settings::init();
		Admin\Dashboard::init();
		Admin\AuditLog::init();
		Notifications\Notifier::init();
		Commerce\Commission::init();
		Commerce\ProductTypes::init();
		Commerce\Bundles::init();
		Reviews\Reviews::init();
		REST\Routes::init();

		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'front_assets' ) );
	}

	public function admin_assets( $hook ) {
		if ( false === strpos( (string) $hook, 'em-' ) && false === strpos( (string) $hook, 'elementor-market' ) ) {
			return;
		}
		wp_enqueue_style( 'em-core-admin', EM_CORE_URL . 'assets/css/admin.css', array(), EM_CORE_VERSION );
		wp_enqueue_script( 'em-core-admin', EM_CORE_URL . 'assets/js/admin.js', array( 'jquery' ), EM_CORE_VERSION, true );
	}

	public function front_assets() {
		wp_enqueue_style( 'em-core-front', EM_CORE_URL . 'assets/css/front.css', array(), EM_CORE_VERSION );
		wp_enqueue_script( 'em-core-front', EM_CORE_URL . 'assets/js/front.js', array( 'jquery' ), EM_CORE_VERSION, true );
		wp_localize_script(
			'em-core-front',
			'emCore',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'restUrl' => esc_url_raw( rest_url( 'em/v1/' ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'i18n'    => array(
					'error'   => __( 'خطایی رخ داد. دوباره تلاش کنید.', 'em-core' ),
					'success' => __( 'با موفقیت انجام شد.', 'em-core' ),
				),
			)
		);
	}
}
