<?php
namespace EM\Vendor\Admin;

use EM\Vendor\Application\Repository;
use EM\Vendor\Application\Invites;
use EM\Core\Helpers;

defined( 'ABSPATH' ) || exit;

class Applications {
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_post_em_vendor_approve', array( __CLASS__, 'approve' ) );
		add_action( 'admin_post_em_vendor_reject', array( __CLASS__, 'reject' ) );
		add_action( 'admin_post_em_vendor_invite_create', array( __CLASS__, 'create_invite' ) );
		add_action( 'admin_post_em_vendor_ultra_toggle', array( __CLASS__, 'toggle_ultra' ) );
		add_action( 'admin_post_em_product_revision_reason', array( __CLASS__, 'set_revision_reason' ) );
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

	public static function create_invite() {
		if ( ! current_user_can( 'em_manage_vendors' ) ) {
			wp_die( esc_html__( 'دسترسی ندارید.', 'em-vendor' ) );
		}
		check_admin_referer( 'em_vendor_invite' );
		$code = Invites::create(
			array(
				'label'         => isset( $_POST['label'] ) ? wp_unslash( $_POST['label'] ) : '',
				'invited_email' => isset( $_POST['invited_email'] ) ? wp_unslash( $_POST['invited_email'] ) : '',
				'created_by'    => get_current_user_id(),
			)
		);
		if ( is_wp_error( $code ) ) {
			Helpers::redirect_with_notice( admin_url( 'admin.php?page=em-vendors' ), 'error', $code->get_error_message() );
		}
		Helpers::redirect_with_notice( admin_url( 'admin.php?page=em-vendors' ), 'success', sprintf( /* translators: %s invite code */ __( 'دعوت ساخته شد: %s', 'em-vendor' ), $code ) );
	}

	public static function toggle_ultra() {
		if ( ! current_user_can( 'em_manage_vendors' ) ) {
			wp_die( esc_html__( 'دسترسی ندارید.', 'em-vendor' ) );
		}
		check_admin_referer( 'em_vendor_ultra' );
		$user_id = isset( $_POST['vendor_user_id'] ) ? absint( $_POST['vendor_user_id'] ) : 0;
		$enable  = ! empty( $_POST['enable'] );
		$result  = Repository::set_ultra( $user_id, $enable, get_current_user_id() );
		if ( is_wp_error( $result ) ) {
			Helpers::redirect_with_notice( admin_url( 'admin.php?page=em-vendors' ), 'error', $result->get_error_message() );
		}
		Helpers::redirect_with_notice( admin_url( 'admin.php?page=em-vendors' ), 'success', $enable ? __( 'طراح اولترا فعال شد.', 'em-vendor' ) : __( 'طراح اولترا غیرفعال شد.', 'em-vendor' ) );
	}

	public static function set_revision_reason() {
		if ( ! current_user_can( 'em_manage_vendors' ) && ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'دسترسی ندارید.', 'em-vendor' ) );
		}
		check_admin_referer( 'em_product_revision_reason' );
		$product_id = absint( $_POST['product_id'] ?? 0 );
		$reason     = sanitize_textarea_field( wp_unslash( $_POST['revision_reason'] ?? '' ) );
		if ( $product_id ) {
			update_post_meta( $product_id, '_em_revision_reason', $reason );
			wp_update_post(
				array(
					'ID'          => $product_id,
					'post_status' => 'pending',
				)
			);
		}
		Helpers::redirect_with_notice( admin_url( 'edit.php?post_type=product' ), 'success', __( 'دلیل اصلاح برای فروشنده ثبت شد.', 'em-vendor' ) );
	}

	public static function render() {
		if ( ! current_user_can( 'em_manage_vendors' ) ) {
			return;
		}
		global $wpdb;
		$apps    = $wpdb->get_results( 'SELECT * FROM ' . Repository::table() . ' ORDER BY FIELD(status,"pending","approved","rejected"), id DESC LIMIT 100' );
		$vendors = $wpdb->get_results( 'SELECT * FROM ' . Repository::vendors_table() . ' ORDER BY id DESC LIMIT 100' );
		$invites = Invites::list_recent( 30 );
		include EM_VENDOR_PATH . 'includes/Admin/views/vendors.php';
	}
}
