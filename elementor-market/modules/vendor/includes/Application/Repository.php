<?php
namespace EM\Vendor\Application;

use EM\Core\Helpers;
use EM\Core\Roles\Roles;
use EM\Core\Admin\AuditLog;
use EM\Core\Notifications\Notifier;

defined( 'ABSPATH' ) || exit;

class Repository {
	public static function table() {
		return Helpers::table( 'vendor_applications' );
	}

	public static function vendors_table() {
		return Helpers::table( 'vendors' );
	}

	public static function get_user_application( $user_id ) {
		global $wpdb;
		return $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE user_id = %d ORDER BY id DESC LIMIT 1', $user_id )
		);
	}

	public static function create( $user_id, $data ) {
		global $wpdb;
		$existing = self::get_user_application( $user_id );
		if ( $existing && in_array( $existing->status, array( 'pending', 'approved' ), true ) ) {
			return new \WP_Error( 'exists', __( 'درخواست فعال دارید.', 'em-vendor' ) );
		}

		$invite = Invites::find_valid( $data['invite_code'] ?? '' );
		if ( is_wp_error( $invite ) ) {
			return $invite;
		}

		$shop_name = sanitize_text_field( $data['shop_name'] ?? '' );
		$shop_slug = sanitize_title( $data['shop_slug'] ?? $shop_name );
		if ( ! $shop_name || ! $shop_slug ) {
			return new \WP_Error( 'invalid', __( 'نام فروشگاه الزامی است.', 'em-vendor' ) );
		}

		$now = Helpers::now();
		$wpdb->insert(
			self::table(),
			array(
				'user_id'     => $user_id,
				'invite_id'   => (int) $invite->id,
				'invite_code' => $invite->code,
				'shop_name'   => $shop_name,
				'shop_slug'   => $shop_slug,
				'description' => sanitize_textarea_field( $data['description'] ?? '' ),
				'phone'       => sanitize_text_field( $data['phone'] ?? '' ),
				'sheba'       => sanitize_text_field( $data['sheba'] ?? '' ),
				'national_id' => sanitize_text_field( $data['national_id'] ?? '' ),
				'documents'   => ! empty( $data['documents'] ) ? wp_json_encode( $data['documents'] ) : null,
				'status'      => 'pending',
				'created_at'  => $now,
				'updated_at'  => $now,
			)
		);

		$app_id = (int) $wpdb->insert_id;
		if ( ! $app_id ) {
			return new \WP_Error( 'create_failed', __( 'ثبت درخواست ناموفق بود.', 'em-vendor' ) );
		}

		Invites::mark_used( (int) $invite->id, $user_id, $app_id );
		AuditLog::record( 'vendor_application_created', 'vendor_application', $app_id, __( 'درخواست فروشندگی ثبت شد.', 'em-vendor' ), array( 'invite_id' => (int) $invite->id ) );
		return $app_id;
	}

	public static function approve( $application_id, $admin_id, $note = '' ) {
		global $wpdb;
		$app = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $application_id ) );
		if ( ! $app || 'pending' !== $app->status ) {
			return new \WP_Error( 'invalid', __( 'درخواست معتبر نیست.', 'em-vendor' ) );
		}

		$now = Helpers::now();
		$wpdb->update(
			self::table(),
			array(
				'status'      => 'approved',
				'admin_note'  => sanitize_textarea_field( $note ),
				'reviewed_by' => $admin_id,
				'reviewed_at' => $now,
				'updated_at'  => $now,
			),
			array( 'id' => $application_id ),
			array( '%s', '%s', '%d', '%s', '%s' ),
			array( '%d' )
		);

		$exists = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::vendors_table() . ' WHERE user_id = %d', $app->user_id ) );
		if ( $exists ) {
			$wpdb->update(
				self::vendors_table(),
				array(
					'shop_name'   => $app->shop_name,
					'shop_slug'   => $app->shop_slug,
					'description' => $app->description,
					'phone'       => $app->phone,
					'sheba'       => $app->sheba,
					'status'      => 'active',
					'updated_at'  => $now,
				),
				array( 'user_id' => $app->user_id )
			);
		} else {
			$wpdb->insert(
				self::vendors_table(),
				array(
					'user_id'     => $app->user_id,
					'shop_name'   => $app->shop_name,
					'shop_slug'   => $app->shop_slug,
					'description' => $app->description,
					'phone'       => $app->phone,
					'sheba'       => $app->sheba,
					'is_ultra'    => 0,
					'status'      => 'active',
					'created_at'  => $now,
					'updated_at'  => $now,
				)
			);
		}

		// Normal approval never grants Ultra — admin must activate explicitly.
		Roles::promote_to_vendor( $app->user_id );
		update_user_meta( $app->user_id, 'em_phone', $app->phone );
		update_user_meta( $app->user_id, 'em_sheba', $app->sheba );

		/**
		 * Ensure wallet exists for vendor.
		 */
		do_action( 'em_vendor_approved', $app->user_id, $application_id );

		Notifier::send( 'vendor_approved', $app->user_id );
		AuditLog::record( 'vendor_approved', 'vendor_application', $application_id, __( 'فروشنده تأیید شد.', 'em-vendor' ) );
		return true;
	}

	public static function reject( $application_id, $admin_id, $note = '' ) {
		global $wpdb;
		$app = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $application_id ) );
		if ( ! $app || 'pending' !== $app->status ) {
			return new \WP_Error( 'invalid', __( 'درخواست معتبر نیست.', 'em-vendor' ) );
		}

		$now = Helpers::now();
		$wpdb->update(
			self::table(),
			array(
				'status'      => 'rejected',
				'admin_note'  => sanitize_textarea_field( $note ),
				'reviewed_by' => $admin_id,
				'reviewed_at' => $now,
				'updated_at'  => $now,
			),
			array( 'id' => $application_id )
		);

		Notifier::send( 'vendor_rejected', $app->user_id, array( 'note' => $note ) );
		AuditLog::record( 'vendor_rejected', 'vendor_application', $application_id, __( 'درخواست فروشندگی رد شد.', 'em-vendor' ), array( 'note' => $note ) );
		return true;
	}

	public static function get_vendor_by_user( $user_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::vendors_table() . ' WHERE user_id = %d', $user_id ) );
	}

	public static function get_vendor_by_slug( $slug ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::vendors_table() . ' WHERE shop_slug = %s AND status = %s', $slug, 'active' ) );
	}

	/**
	 * Explicit admin Ultra activation/deactivation.
	 *
	 * @param int  $vendor_user_id Vendor user ID.
	 * @param bool $enabled        Enable Ultra.
	 * @param int  $admin_id       Actor.
	 */
	public static function set_ultra( $vendor_user_id, $enabled, $admin_id ) {
		global $wpdb;
		$vendor_user_id = absint( $vendor_user_id );
		$vendor         = self::get_vendor_by_user( $vendor_user_id );
		if ( ! $vendor || 'active' !== $vendor->status ) {
			return new \WP_Error( 'invalid', __( 'فروشنده فعال یافت نشد.', 'em-vendor' ) );
		}

		$wpdb->update(
			self::vendors_table(),
			array(
				'is_ultra'   => $enabled ? 1 : 0,
				'updated_at' => Helpers::now(),
			),
			array( 'user_id' => $vendor_user_id ),
			array( '%d', '%s' ),
			array( '%d' )
		);

		AuditLog::record(
			$enabled ? 'vendor_ultra_enabled' : 'vendor_ultra_disabled',
			'vendor',
			(int) $vendor->id,
			$enabled ? __( 'طراح اولترا فعال شد.', 'em-vendor' ) : __( 'طراح اولترا غیرفعال شد.', 'em-vendor' ),
			array( 'admin_id' => absint( $admin_id ) )
		);
		return true;
	}

	public static function is_ultra( $vendor_user_id ) {
		$vendor = self::get_vendor_by_user( absint( $vendor_user_id ) );
		return $vendor && ! empty( $vendor->is_ultra );
	}
}
