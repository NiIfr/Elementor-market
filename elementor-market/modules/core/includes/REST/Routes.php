<?php
namespace EM\Core\REST;

defined( 'ABSPATH' ) || exit;

class Routes {
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register' ) );
	}

	public static function register() {
		register_rest_route(
			'em/v1',
			'/me',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'me' ),
				'permission_callback' => static function () {
					return is_user_logged_in();
				},
			)
		);

		register_rest_route(
			'em/v1',
			'/stats',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'stats' ),
				'permission_callback' => static function () {
					return current_user_can( 'em_manage_marketplace' );
				},
			)
		);
	}

	public static function me() {
		$user_id = get_current_user_id();
		return rest_ensure_response(
			array(
				'id'       => $user_id,
				'name'     => wp_get_current_user()->display_name,
				'isVendor' => \EM\Core\Roles\Roles::is_vendor( $user_id ),
			)
		);
	}

	public static function stats() {
		global $wpdb;
		return rest_ensure_response(
			array(
				'pendingVendors' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}em_vendor_applications WHERE status='pending'" ),
				'pendingPayouts' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}em_payout_requests WHERE status='pending'" ),
				'openTickets'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}em_tickets WHERE status IN ('open','answered','waiting')" ),
			)
		);
	}
}
