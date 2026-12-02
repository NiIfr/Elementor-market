<?php
namespace EM\Core\Roles;

defined( 'ABSPATH' ) || exit;

class Roles {
	const VENDOR  = 'em_vendor';
	const FINANCE = 'em_finance';
	const BUYER   = 'customer';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'ensure_caps' ), 20 );
	}

	public static function install() {
		add_role(
			self::VENDOR,
			__( 'فروشنده مارکت', 'em-core' ),
			array(
				'read'                       => true,
				'upload_files'               => true,
				'edit_products'              => true,
				'edit_published_products'    => true,
				'publish_products'           => false,
				'delete_products'            => true,
				'delete_published_products'  => true,
				'em_access_vendor_dashboard' => true,
				'em_manage_own_products'     => true,
				'em_request_payout'          => true,
				'em_reply_product_tickets'   => true,
			)
		);

		add_role(
			self::FINANCE,
			__( 'مسئول مالی مارکت', 'em-core' ),
			array(
				'read'             => true,
				'em_manage_payouts'=> true,
				'em_view_reports'  => true,
			)
		);

		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( self::admin_caps() as $cap ) {
				$admin->add_cap( $cap );
			}
		}
	}

	public static function ensure_caps() {
		if ( ! get_role( self::FINANCE ) ) {
			self::install();
		}

		$admin = get_role( 'administrator' );
		if ( ! $admin ) {
			return;
		}
		foreach ( self::admin_caps() as $cap ) {
			if ( ! $admin->has_cap( $cap ) ) {
				$admin->add_cap( $cap );
			}
		}

		$finance = get_role( self::FINANCE );
		if ( $finance ) {
			$finance->add_cap( 'read' );
			$finance->add_cap( 'em_manage_payouts' );
			$finance->add_cap( 'em_view_reports' );
		}
	}

	public static function admin_caps() {
		return array(
			'em_manage_marketplace',
			'em_manage_vendors',
			'em_manage_payouts',
			'em_manage_tickets',
			'em_view_reports',
			'em_manage_settings',
		);
	}

	public static function is_vendor( $user_id = 0 ) {
		$user_id = $user_id ?: get_current_user_id();
		$user    = get_userdata( $user_id );
		return $user && in_array( self::VENDOR, (array) $user->roles, true );
	}

	public static function promote_to_vendor( $user_id ) {
		$user = new \WP_User( $user_id );
		$user->add_role( self::VENDOR );
		update_user_meta( $user_id, 'em_vendor_since', current_time( 'mysql' ) );
	}

	public static function demote_vendor( $user_id ) {
		$user = new \WP_User( $user_id );
		$user->remove_role( self::VENDOR );
	}
}
