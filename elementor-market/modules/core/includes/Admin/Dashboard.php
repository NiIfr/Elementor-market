<?php
namespace EM\Core\Admin;

use EM\Core\Helpers;

defined( 'ABSPATH' ) || exit;

class Dashboard {
	public static function init() {
		// Reserved for widgets/hooks.
	}

	public static function render() {
		if ( ! current_user_can( 'em_manage_marketplace' ) ) {
			return;
		}

		global $wpdb;
		$stats = array(
			'pending_vendors'  => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}em_vendor_applications WHERE status='pending'" ),
			'pending_payouts'  => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}em_payout_requests WHERE status='pending'" ),
			'open_tickets'     => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}em_tickets WHERE status IN ('open','answered','waiting')" ),
			'active_vendors'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}em_vendors WHERE status='active'" ),
			'gmv'              => (float) $wpdb->get_var( "SELECT COALESCE(SUM(total_sales),0) FROM {$wpdb->prefix}em_vendors" ),
			'commission_rate'  => Helpers::option( 'commission_rate', 20 ),
		);

		include EM_CORE_PATH . 'includes/Admin/views/dashboard.php';
	}
}
