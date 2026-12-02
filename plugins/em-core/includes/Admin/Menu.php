<?php
namespace EM\Core\Admin;

defined( 'ABSPATH' ) || exit;

class Menu {
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register' ) );
	}

	public static function register() {
		add_menu_page(
			__( 'المنتور مارکت', 'em-core' ),
			__( 'المنتور مارکت', 'em-core' ),
			'em_manage_marketplace',
			'em-dashboard',
			array( Dashboard::class, 'render' ),
			'dashicons-store',
			56
		);

		add_submenu_page(
			'em-dashboard',
			__( 'داشبورد', 'em-core' ),
			__( 'داشبورد', 'em-core' ),
			'em_manage_marketplace',
			'em-dashboard',
			array( Dashboard::class, 'render' )
		);

		add_submenu_page(
			'em-dashboard',
			__( 'تنظیمات', 'em-core' ),
			__( 'تنظیمات', 'em-core' ),
			'em_manage_settings',
			'em-settings',
			array( Settings::class, 'render' )
		);

		add_submenu_page(
			'em-dashboard',
			__( 'لاگ عملیات', 'em-core' ),
			__( 'لاگ عملیات', 'em-core' ),
			'em_manage_marketplace',
			'em-audit-log',
			array( AuditLog::class, 'render' )
		);
	}
}
