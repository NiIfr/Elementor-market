<?php
namespace EM\Wallet\Admin;

use EM\Wallet\Payout\Service;
use EM\Core\Helpers;

defined( 'ABSPATH' ) || exit;

class Payouts {
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 25 );
		add_action( 'admin_post_em_payout_complete', array( __CLASS__, 'complete' ) );
		add_action( 'admin_post_em_payout_reject', array( __CLASS__, 'reject' ) );
	}

	public static function menu() {
		$parent = 'em-dashboard';
		if ( ! current_user_can( 'em_manage_marketplace' ) && current_user_can( 'em_manage_payouts' ) ) {
			add_menu_page(
				__( 'تسویه مارکت', 'em-wallet' ),
				__( 'تسویه مارکت', 'em-wallet' ),
				'em_manage_payouts',
				'em-payouts',
				array( __CLASS__, 'render' ),
				'dashicons-money-alt',
				57
			);
			$parent = 'em-payouts';
		}

		add_submenu_page(
			$parent,
			__( 'تسویه‌ها', 'em-wallet' ),
			__( 'تسویه‌ها', 'em-wallet' ),
			'em_manage_payouts',
			'em-payouts',
			array( __CLASS__, 'render' )
		);
	}

	public static function complete() {
		if ( ! current_user_can( 'em_manage_payouts' ) ) {
			wp_die( esc_html__( 'دسترسی ندارید.', 'em-wallet' ) );
		}
		check_admin_referer( 'em_payout_action' );
		$id       = isset( $_POST['payout_id'] ) ? absint( $_POST['payout_id'] ) : 0;
		$code     = isset( $_POST['transaction_code'] ) ? sanitize_text_field( wp_unslash( $_POST['transaction_code'] ) ) : '';
		$deposit  = isset( $_POST['deposit_id'] ) ? sanitize_text_field( wp_unslash( $_POST['deposit_id'] ) ) : '';
		$processor = isset( $_POST['processor'] ) ? sanitize_text_field( wp_unslash( $_POST['processor'] ) ) : 'manual';
		$note     = isset( $_POST['admin_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['admin_note'] ) ) : '';
		$result   = Service::complete( $id, get_current_user_id(), $code, $note, $deposit, $processor );
		if ( is_wp_error( $result ) ) {
			Helpers::redirect_with_notice( admin_url( 'admin.php?page=em-payouts' ), 'error', $result->get_error_message() );
		}
		Helpers::redirect_with_notice( admin_url( 'admin.php?page=em-payouts' ), 'success', __( 'تسویه ثبت شد و کد تراکنش برای فروشنده ارسال شد.', 'em-wallet' ) );
	}

	public static function reject() {
		if ( ! current_user_can( 'em_manage_payouts' ) ) {
			wp_die( esc_html__( 'دسترسی ندارید.', 'em-wallet' ) );
		}
		check_admin_referer( 'em_payout_action' );
		$id   = isset( $_POST['payout_id'] ) ? absint( $_POST['payout_id'] ) : 0;
		$note = isset( $_POST['admin_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['admin_note'] ) ) : '';
		$result = Service::reject( $id, get_current_user_id(), $note );
		if ( is_wp_error( $result ) ) {
			Helpers::redirect_with_notice( admin_url( 'admin.php?page=em-payouts' ), 'error', $result->get_error_message() );
		}
		Helpers::redirect_with_notice( admin_url( 'admin.php?page=em-payouts' ), 'success', __( 'درخواست رد شد و مبلغ رزرو فقط یک‌بار برگشت داده شد.', 'em-wallet' ) );
	}

	public static function render() {
		if ( ! current_user_can( 'em_manage_payouts' ) ) {
			return;
		}
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT * FROM ' . Service::table() . ' ORDER BY FIELD(status,"pending","completed","rejected"), id DESC LIMIT 100' );
		include EM_WALLET_PATH . 'includes/Admin/views/payouts.php';
	}
}
