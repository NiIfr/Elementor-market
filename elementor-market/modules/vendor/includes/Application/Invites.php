<?php
namespace EM\Vendor\Application;

use EM\Core\Helpers;
use EM\Core\Admin\AuditLog;

defined( 'ABSPATH' ) || exit;

class Invites {
	public static function table() {
		return Helpers::table( 'vendor_invites' );
	}

	/**
	 * Create an invite code (admin).
	 *
	 * @param array $args label, invited_email, expires_at, created_by.
	 * @return string|\WP_Error Invite code.
	 */
	public static function create( $args = array() ) {
		global $wpdb;
		$code = strtoupper( wp_generate_password( 12, false, false ) );
		$now  = Helpers::now();

		$inserted = $wpdb->insert(
			self::table(),
			array(
				'code'          => $code,
				'label'         => sanitize_text_field( $args['label'] ?? '' ),
				'invited_email' => sanitize_email( $args['invited_email'] ?? '' ),
				'created_by'    => absint( $args['created_by'] ?? get_current_user_id() ),
				'status'        => 'active',
				'expires_at'    => ! empty( $args['expires_at'] ) ? $args['expires_at'] : null,
				'created_at'    => $now,
			)
		);

		if ( false === $inserted ) {
			return new \WP_Error( 'invite_create', __( 'ساخت دعوت ناموفق بود.', 'em-vendor' ) );
		}

		AuditLog::record( 'vendor_invite_created', 'vendor_invite', (int) $wpdb->insert_id, __( 'دعوت فروشندگی صادر شد.', 'em-vendor' ), array( 'code' => $code ) );
		return $code;
	}

	/**
	 * Find a still-valid unused invite by code.
	 *
	 * @param string $code Invite code.
	 * @return object|\WP_Error
	 */
	public static function find_valid( $code ) {
		global $wpdb;
		$code = strtoupper( sanitize_text_field( $code ) );
		if ( ! $code ) {
			return new \WP_Error( 'invite_required', __( 'کد دعوت الزامی است.', 'em-vendor' ) );
		}

		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE code = %s LIMIT 1', $code )
		);

		if ( ! $row || 'active' !== $row->status ) {
			return new \WP_Error( 'invite_invalid', __( 'کد دعوت معتبر نیست.', 'em-vendor' ) );
		}

		if ( $row->expires_at && strtotime( $row->expires_at ) < time() ) {
			return new \WP_Error( 'invite_expired', __( 'کد دعوت منقضی شده است.', 'em-vendor' ) );
		}

		if ( ! empty( $row->used_by ) ) {
			return new \WP_Error( 'invite_used', __( 'کد دعوت قبلاً استفاده شده است.', 'em-vendor' ) );
		}

		return $row;
	}

	/**
	 * Mark invite consumed after application create.
	 *
	 * @param int $invite_id      Invite ID.
	 * @param int $user_id        User ID.
	 * @param int $application_id Application ID.
	 */
	public static function mark_used( $invite_id, $user_id, $application_id ) {
		global $wpdb;
		$wpdb->update(
			self::table(),
			array(
				'status'         => 'used',
				'used_by'        => absint( $user_id ),
				'application_id' => absint( $application_id ),
				'used_at'        => Helpers::now(),
			),
			array(
				'id'     => absint( $invite_id ),
				'status' => 'active',
			),
			array( '%s', '%d', '%d', '%s' ),
			array( '%d', '%s' )
		);
	}

	public static function list_recent( $limit = 50 ) {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' ORDER BY id DESC LIMIT %d', $limit )
		);
	}
}
