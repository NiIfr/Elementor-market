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

		if ( self::has_pending( $user_id ) ) {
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

		global $wpdb;
		$sheba = get_user_meta( $user_id, 'em_sheba', true );
		$now   = Helpers::now();

		try {
			WalletService::begin();

			// Re-check pending inside transaction.
			if ( self::has_pending( $user_id ) ) {
				WalletService::rollback();
				return new \WP_Error( 'pending', __( 'یک درخواست تسویه در انتظار بررسی دارید.', 'em-wallet' ) );
			}

			$debited = $wpdb->query(
				$wpdb->prepare(
					'UPDATE ' . WalletService::table() . ' SET available = available - %f, updated_at = %s WHERE id = %d AND available >= %f',
					$amount,
					$now,
					$wallet->id,
					$amount
				)
			);
			if ( ! $debited ) {
				WalletService::rollback();
				return new \WP_Error( 'insufficient', __( 'موجودی کافی نیست.', 'em-wallet' ) );
			}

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
			$payout_id = (int) $wpdb->insert_id;
			if ( ! $payout_id ) {
				WalletService::rollback();
				return new \WP_Error( 'insert_failed', __( 'ثبت درخواست ناموفق بود.', 'em-wallet' ) );
			}

			$tx_id = WalletService::insert_transaction(
				array(
					'wallet_id'      => $wallet->id,
					'user_id'        => $user_id,
					'type'           => 'payout_hold',
					'amount'         => -1 * abs( $amount ),
					'reference_type' => 'payout',
					'reference_id'   => $payout_id,
					'status'         => 'completed',
					'meta'           => array( 'stage' => 'request' ),
				)
			);
			if ( ! $tx_id ) {
				WalletService::rollback();
				return new \WP_Error( 'duplicate', __( 'تراکنش تکراری است.', 'em-wallet' ) );
			}

			WalletService::refresh_balance_after( $tx_id, $wallet->id );
			WalletService::commit();
		} catch ( \Throwable $e ) {
			WalletService::rollback();
			return new \WP_Error( 'request_failed', $e->getMessage() );
		}

		AuditLog::record( 'payout_requested', 'payout', $payout_id, __( 'درخواست تسویه ثبت شد.', 'em-wallet' ), array( 'amount' => $amount ) );

		$finance_users = get_users(
			array(
				'role__in' => array( 'administrator', 'em_finance' ),
				'number'   => 10,
			)
		);
		foreach ( $finance_users as $admin ) {
			if ( user_can( $admin, 'em_manage_payouts' ) ) {
				Notifier::send( 'payout_requested', $admin->ID, array( 'amount' => $amount, 'vendor_id' => $user_id ) );
			}
		}

		return $payout_id;
	}

	public static function complete( $payout_id, $admin_id, $transaction_code, $note = '', $deposit_id = '', $processor = '' ) {
		global $wpdb;
		if ( ! $transaction_code ) {
			return new \WP_Error( 'code', __( 'کد تراکنش الزامی است.', 'em-wallet' ) );
		}

		$now = Helpers::now();
		try {
			WalletService::begin();
			$updated = $wpdb->query(
				$wpdb->prepare(
					"UPDATE " . self::table() . " SET status = 'completed', transaction_code = %s, deposit_id = %s, processor = %s, admin_note = %s, processed_by = %d, processed_at = %s, updated_at = %s WHERE id = %d AND status = 'pending'",
					sanitize_text_field( $transaction_code ),
					sanitize_text_field( $deposit_id ),
					sanitize_text_field( $processor ?: 'manual' ),
					sanitize_textarea_field( $note ),
					$admin_id,
					$now,
					$now,
					$payout_id
				)
			);
			if ( ! $updated ) {
				WalletService::rollback();
				return new \WP_Error( 'invalid', __( 'درخواست معتبر نیست یا قبلاً پردازش شده.', 'em-wallet' ) );
			}

			$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $payout_id ) );
			$wallet = WalletService::get( $row->user_id );

			$wpdb->query(
				$wpdb->prepare(
					'UPDATE ' . WalletService::table() . ' SET lifetime_paid = lifetime_paid + %f, updated_at = %s WHERE id = %d',
					$row->amount,
					$now,
					$wallet->id
				)
			);

			$tx_id = WalletService::insert_transaction(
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
						'deposit_id'       => $deposit_id,
						'processor'        => $processor ?: 'manual',
						'amount'           => $row->amount,
						'processed_by'     => $admin_id,
						'processed_at'     => $now,
					),
				)
			);
			if ( ! $tx_id ) {
				WalletService::rollback();
				return new \WP_Error( 'duplicate', __( 'تکمیل تسویه قبلاً ثبت شده است.', 'em-wallet' ) );
			}

			WalletService::commit();
		} catch ( \Throwable $e ) {
			WalletService::rollback();
			return new \WP_Error( 'complete_failed', $e->getMessage() );
		}

		Notifier::send(
			'payout_completed',
			$row->user_id,
			array(
				'transaction_code' => $transaction_code,
				'amount'           => $row->amount,
			)
		);
		AuditLog::record(
			'payout_completed',
			'payout',
			$payout_id,
			__( 'تسویه انجام و کد تراکنش ثبت شد.', 'em-wallet' ),
			array(
				'code'         => $transaction_code,
				'deposit_id'   => $deposit_id,
				'processor'    => $processor,
				'processed_by' => $admin_id,
			)
		);
		return true;
	}

	public static function reject( $payout_id, $admin_id, $note = '' ) {
		global $wpdb;
		$now = Helpers::now();

		try {
			WalletService::begin();
			$updated = $wpdb->query(
				$wpdb->prepare(
					"UPDATE " . self::table() . " SET status = 'rejected', admin_note = %s, processed_by = %d, processed_at = %s, updated_at = %s WHERE id = %d AND status = 'pending'",
					sanitize_textarea_field( $note ),
					$admin_id,
					$now,
					$now,
					$payout_id
				)
			);
			if ( ! $updated ) {
				WalletService::rollback();
				return new \WP_Error( 'invalid', __( 'درخواست معتبر نیست یا قبلاً پردازش شده.', 'em-wallet' ) );
			}

			$row       = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $payout_id ) );
			$wallet_id = WalletService::ensure_wallet( $row->user_id );

			$wpdb->query(
				$wpdb->prepare(
					'UPDATE ' . WalletService::table() . ' SET available = available + %f, updated_at = %s WHERE id = %d',
					$row->amount,
					$now,
					$wallet_id
				)
			);

			$tx_id = WalletService::insert_transaction(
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
			if ( ! $tx_id ) {
				WalletService::rollback();
				return new \WP_Error( 'duplicate', __( 'برگشت مبلغ قبلاً انجام شده است.', 'em-wallet' ) );
			}

			WalletService::refresh_balance_after( $tx_id, $wallet_id );
			WalletService::commit();
		} catch ( \Throwable $e ) {
			WalletService::rollback();
			return new \WP_Error( 'reject_failed', $e->getMessage() );
		}

		AuditLog::record( 'payout_rejected', 'payout', $payout_id, __( 'درخواست تسویه رد و مبلغ فقط یک‌بار برگشت داده شد.', 'em-wallet' ) );
		return true;
	}
}
