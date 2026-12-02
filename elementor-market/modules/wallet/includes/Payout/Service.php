<?php
namespace EM\Wallet\Payout;

use EM\Core\Helpers;
use EM\Core\Admin\AuditLog;
use EM\Core\Notifications\Notifier;
use EM\Wallet\WalletService;

defined( 'ABSPATH' ) || exit;

class Service {
	public static function init() {
		// Admin handlers in Admin\Payouts.
	}

	public static function table() {
		return Helpers::table( 'payout_requests' );
	}

	public static function can_request( $user_id ) {
		$wallet = WalletService::get( $user_id );
		$min    = (float) Helpers::option( 'payout_min_amount', 100000 );
		if ( (float) $wallet->available < $min ) {
			return new \WP_Error(
				'min_amount',
				sprintf(
					/* translators: %s: money */
					__( 'حداقل مبلغ قابل تسویه %s است.', 'em-wallet' ),
					Helpers::money( $min )
				)
			);
		}

		$interval = (int) Helpers::option( 'payout_interval_days', 7 );
		if ( $interval > 0 ) {
			global $wpdb;
			$last = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT created_at FROM " . self::table() . " WHERE user_id = %d AND status IN ('pending','completed') ORDER BY id DESC LIMIT 1",
					$user_id
				)
			);
			if ( $last ) {
				$next = strtotime( $last ) + ( $interval * DAY_IN_SECONDS );
				if ( time() < $next ) {
					return new \WP_Error(
						'interval',
						sprintf(
							__( 'تا %s امکان ثبت درخواست تسویه جدید ندارید.', 'em-wallet' ),
							date_i18n( 'Y/m/d H:i', $next )
						)
					);
				}
			}
		}

		$pending = self::has_pending( $user_id );
		if ( $pending ) {
			return new \WP_Error( 'pending', __( 'یک درخواست تسویه در انتظار بررسی دارید.', 'em-wallet' ) );
		}

		return true;
	}

	public static function has_pending( $user_id ) {
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM " . self::table() . " WHERE user_id = %d AND status = 'pending'",
				$user_id
			)
		);
	}

	public static function request( $user_id, $amount = null ) {
		$can = self::can_request( $user_id );
		if ( is_wp_error( $can ) ) {
			return $can;
		}

		$wallet = WalletService::get( $user_id );
		$amount = null === $amount ? (float) $wallet->available : (float) $amount;
		if ( $amount <= 0 || $amount > (float) $wallet->available ) {
			return new \WP_Error( 'amount', __( 'مبلغ نامعتبر است.', 'em-wallet' ) );
		}

		$debit = WalletService::debit_available( $user_id, $amount, 'payout_hold', array( 'stage' => 'request' ) );
		if ( is_wp_error( $debit ) ) {
			return $debit;
		}

		global $wpdb;
		$sheba = get_user_meta( $user_id, 'em_sheba', true );
		$now   = Helpers::now();
		$wpdb->insert(
			self::table(),
			array(
				'user_id'    => $user_id,
				'amount'     => $amount,
				'sheba'      => $sheba,
				'status'     => 'pending',
				'created_at' => $now,
				'updated_at' => $now,
			)
		);

		$id = (int) $wpdb->insert_id;
		AuditLog::record( 'payout_requested', 'payout', $id, __( 'درخواست تسویه ثبت شد.', 'em-wallet' ), array( 'amount' => $amount ) );

		// Notify admins via email if possible.
		$admins = get_users( array( 'role' => 'administrator', 'number' => 5 ) );
		foreach ( $admins as $admin ) {
			Notifier::send( 'payout_requested', $admin->ID, array( 'amount' => $amount, 'vendor_id' => $user_id ) );
		}

		return $id;
	}

	public static function complete( $payout_id, $admin_id, $transaction_code, $note = '' ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $payout_id ) );
		if ( ! $row || 'pending' !== $row->status ) {
			return new \WP_Error( 'invalid', __( 'درخواست معتبر نیست.', 'em-wallet' ) );
		}
		if ( ! $transaction_code ) {
			return new \WP_Error( 'code', __( 'کد تراکنش الزامی است.', 'em-wallet' ) );
		}

		$now = Helpers::now();
		$wpdb->update(
			self::table(),
			array(
				'status'           => 'completed',
				'transaction_code' => sanitize_text_field( $transaction_code ),
				'admin_note'       => sanitize_textarea_field( $note ),
				'processed_by'     => $admin_id,
				'processed_at'     => $now,
				'updated_at'       => $now,
			),
			array( 'id' => $payout_id )
		);

		$wallet = WalletService::get( $row->user_id );
		$wpdb->query(
			$wpdb->prepare(
				'UPDATE ' . WalletService::table() . ' SET lifetime_paid = lifetime_paid + %f, updated_at = %s WHERE id = %d',
				$row->amount,
				$now,
				$wallet->id
			)
		);

		WalletService::add_transaction(
			array(
				'wallet_id'      => $wallet->id,
				'user_id'        => $row->user_id,
				'type'           => 'payout_completed',
				'amount'         => 0,
				'reference_type' => 'payout',
				'reference_id'   => $payout_id,
				'status'         => 'completed',
				'meta'           => array(
					'transaction_code' => $transaction_code,
					'amount'           => $row->amount,
				),
			)
		);

		Notifier::send(
			'payout_completed',
			$row->user_id,
			array(
				'transaction_code' => $transaction_code,
				'amount'           => $row->amount,
			)
		);
		AuditLog::record( 'payout_completed', 'payout', $payout_id, __( 'تسویه انجام و کد تراکنش ثبت شد.', 'em-wallet' ), array( 'code' => $transaction_code ) );
		return true;
	}

	public static function reject( $payout_id, $admin_id, $note = '' ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $payout_id ) );
		if ( ! $row || 'pending' !== $row->status ) {
			return new \WP_Error( 'invalid', __( 'درخواست معتبر نیست.', 'em-wallet' ) );
		}

		// Refund to available.
		$wallet_id = WalletService::ensure_wallet( $row->user_id );
		$wpdb->query(
			$wpdb->prepare(
				'UPDATE ' . WalletService::table() . ' SET available = available + %f, updated_at = %s WHERE id = %d',
				$row->amount,
				Helpers::now(),
				$wallet_id
			)
		);
		WalletService::add_transaction(
			array(
				'wallet_id'      => $wallet_id,
				'user_id'        => $row->user_id,
				'type'           => 'payout_refund',
				'amount'         => (float) $row->amount,
				'reference_type' => 'payout',
				'reference_id'   => $payout_id,
				'status'         => 'completed',
				'meta'           => array( 'note' => $note ),
			)
		);

		$wpdb->update(
			self::table(),
			array(
				'status'       => 'rejected',
				'admin_note'   => sanitize_textarea_field( $note ),
				'processed_by' => $admin_id,
				'processed_at' => Helpers::now(),
				'updated_at'   => Helpers::now(),
			),
			array( 'id' => $payout_id )
		);

		AuditLog::record( 'payout_rejected', 'payout', $payout_id, __( 'درخواست تسویه رد و مبلغ برگشت داده شد.', 'em-wallet' ) );
		return true;
	}
}
