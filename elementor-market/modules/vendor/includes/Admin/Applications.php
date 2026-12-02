<?php
namespace EM\Vendor\Admin;

use EM\Vendor\Application\Repository;
use EM\Core\Helpers;

defined( 'ABSPATH' ) || exit;

class Applications {
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_post_em_vendor_approve', array( __CLASS__, 'approve' ) );
		add_action( 'admin_post_em_vendor_reject', array( __CLASS__, 'reject' ) );
	}

	public static function menu() {
		add_submenu_page(
			'em-dashboard',
			__( 'فروشندگان', 'em-vendor' ),
			__( 'فروشندگان', 'em-vendor' ),
			'em_manage_vendors',
			'em-vendors',
			array( __CLASS__, 'render' )
		);
	}

	public static function approve() {
		if ( ! current_user_can( 'em_manage_vendors' ) ) {
			wp_die( esc_html__( 'دسترسی ندارید.', 'em-vendor' ) );
		}
		check_admin_referer( 'em_vendor_review' );
		$id   = isset( $_POST['application_id'] ) ? absint( $_POST['application_id'] ) : 0;
		$note = isset( $_POST['admin_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['admin_note'] ) ) : '';
		$result = Repository::approve( $id, get_current_user_id(), $note );
		if ( is_wp_error( $result ) ) {
			Helpers::redirect_with_notice( admin_url( 'admin.php?page=em-vendors' ), 'error', $result->get_error_message() );
		}
		Helpers::redirect_with_notice( admin_url( 'admin.php?page=em-vendors' ), 'success', __( 'فروشنده تأیید شد.', 'em-vendor' ) );
	}

	public static function reject() {
		if ( ! current_user_can( 'em_manage_vendors' ) ) {
			wp_die( esc_html__( 'دسترسی ندارید.', 'em-vendor' ) );
		}
		check_admin_referer( 'em_vendor_review' );
		$id   = isset( $_POST['application_id'] ) ? absint( $_POST['application_id'] ) : 0;
		$note = isset( $_POST['admin_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['admin_note'] ) ) : '';
		$result = Repository::reject( $id, get_current_user_id(), $note );
		if ( is_wp_error( $result ) ) {
			Helpers::redirect_with_notice( admin_url( 'admin.php?page=em-vendors' ), 'error', $result->get_error_message() );
		}
		Helpers::redirect_with_notice( admin_url( 'admin.php?page=em-vendors' ), 'success', __( 'درخواست رد شد.', 'em-vendor' ) );
	}

	public static function render() {
		if ( ! current_user_can( 'em_manage_vendors' ) ) {
			return;
		}
		global $wpdb;
		$apps = $wpdb->get_results( 'SELECT * FROM ' . Repository::table() . ' ORDER BY FIELD(status,"pending","approved","rejected"), id DESC LIMIT 100' );
		$vendors = $wpdb->get_results( 'SELECT * FROM ' . Repository::vendors_table() . ' ORDER BY id DESC LIMIT 100' );
		include EM_VENDOR_PATH . 'includes/Admin/views/vendors.php';
	}
}
