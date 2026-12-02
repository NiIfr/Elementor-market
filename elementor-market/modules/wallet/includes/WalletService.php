<?php
namespace EM\Wallet;

use EM\Core\Helpers;
use EM\Core\Commerce\Commission;
use EM\Core\Commerce\ProductTypes;
use EM\Core\Admin\AuditLog;

defined( 'ABSPATH' ) || exit;

class WalletService {
	public static function init() {
		// Hooks registered in Plugin.
	}

	public static function table() {
		return Helpers::table( 'wallets' );
	}

	public static function tx_table() {
		return Helpers::table( 'wallet_transactions' );
	}

	public static function discrepancy_table() {
		return Helpers::table( 'wallet_discrepancies' );
	}

	public static function begin() {
		global $wpdb;
		$wpdb->query( 'START TRANSACTION' );
	}

	public static function commit() {
		global $wpdb;
		$wpdb->query( 'COMMIT' );
	}

	public static function rollback() {
		global $wpdb;
		$wpdb->query( 'ROLLBACK' );
	}

	public static function ensure_wallet( $user_id ) {
		global $wpdb;
		$user_id = absint( $user_id );
		$id      = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table() . ' WHERE user_id = %d', $user_id ) );
		if ( $id ) {
			return (int) $id;
		}

		$inserted = $wpdb->insert(
			self::table(),
			array(
				'user_id'    => $user_id,
				'updated_at' => Helpers::now(),
			),
			array( '%d', '%s' )
		);

		if ( false === $inserted ) {
			// Race on UNIQUE user_id — re-read.
			$id = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table() . ' WHERE user_id = %d', $user_id ) );
			return (int) $id;
		}

		return (int) $wpdb->insert_id;
	}

	public static function get( $user_id ) {
		global $wpdb;
		self::ensure_wallet( $user_id );
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE user_id = %d', $user_id ) );
	}

	public static function find_transaction( $type, $reference_type, $reference_id ) {
		global $wpdb;
		return $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . self::tx_table() . ' WHERE type = %s AND reference_type = %s AND reference_id = %d LIMIT 1',
				$type,
				$reference_type,
				$reference_id
			)
		);
	}

	/**
	 * Credit vendor wallets from a paid/processing order (idempotent per order item).
	 *
	 * @param \WC_Order $order Order.
	 */
	public static function credit_from_order( $order ) {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$hold_days    = (int) Helpers::option( 'hold_days', 7 );
		$available_at = date( 'Y-m-d H:i:s', strtotime( Helpers::now() ) + ( $hold_days * DAY_IN_SECONDS ) );

		foreach ( $order->get_items() as $item ) {
			$item_id    = (int) $item->get_id();
			$product_id = (int) $item->get_product_id();
			$vendor_id  = ProductTypes::vendor_id_for_product( $product_id );

			if ( ! $vendor_id || ! \EM\Core\Roles\Roles::is_vendor( $vendor_id ) ) {
				continue;
			}

			if ( self::find_transaction( 'sale_credit', 'order_item', $item_id ) ) {
				continue;
			}

			$line_total = (float) $item->get_total();
			$split      = Commission::split_line_total( $line_total, $vendor_id );
			if ( $split['vendor_net'] <= 0 ) {
				continue;
			}

			try {
				self::begin();
				$wallet_id = self::ensure_wallet( $vendor_id );

				$tx_id = self::insert_transaction(
					array(
						'wallet_id'      => $wallet_id,
						'user_id'        => $vendor_id,
						'type'           => 'sale_credit',
						'amount'         => $split['vendor_net'],
						'reference_type' => 'order_item',
						'reference_id'   => $item_id,
						'order_id'       => $order->get_id(),
						'product_id'     => $product_id,
						'status'         => $hold_days > 0 ? 'pending' : 'completed',
						'available_at'   => $hold_days > 0 ? $available_at : Helpers::now(),
						'meta'           => array(
							'gross'        => $split['gross'],
							'commission'   => $split['commission'],
							'rate'         => $split['rate'],
							'basis'        => $split['basis'],
							'vendor_id'    => $vendor_id,
							'original_net' => $split['vendor_net'],
						),
					)
				);

				if ( ! $tx_id ) {
					self::rollback();
					continue;
				}

				global $wpdb;
				if ( $hold_days > 0 ) {
					$wpdb->query(
						$wpdb->prepare(
							'UPDATE ' . self::table() . ' SET pending = pending + %f, lifetime_earned = lifetime_earned + %f, updated_at = %s WHERE id = %d',
							$split['vendor_net'],
							$split['vendor_net'],
							Helpers::now(),
							$wallet_id
						)
					);
				} else {
					$wpdb->query(
						$wpdb->prepare(
							'UPDATE ' . self::table() . ' SET available = available + %f, lifetime_earned = lifetime_earned + %f, updated_at = %s WHERE id = %d',
							$split['vendor_net'],
							$split['vendor_net'],
							Helpers::now(),
							$wallet_id
						)
					);
				}

				$wpdb->query(
					$wpdb->prepare(
						'UPDATE ' . Helpers::table( 'vendors' ) . ' SET total_sales = total_sales + %f, total_orders = total_orders + 1, updated_at = %s WHERE user_id = %d',
						$line_total,
						Helpers::now(),
						$vendor_id
					)
				);

				self::refresh_balance_after( $tx_id, $wallet_id );
				self::commit();
			} catch ( \Throwable $e ) {
				self::rollback();
			}
		}
	}

	/**
	 * Decode credit meta JSON to array.
	 *
	 * @param object $credit Credit row.
	 * @return array
	 */
	public static function credit_meta( $credit ) {
		if ( ! $credit || empty( $credit->meta ) ) {
			return array();
		}
		$meta = json_decode( (string) $credit->meta, true );
		return is_array( $meta ) ? $meta : array();
	}

	/**
	 * Original vendor net recorded at credit time (legacy fallback: amount).
	 *
	 * @param object $credit Credit row.
	 */
	public static function original_net_for_credit( $credit ) {
		$meta = self::credit_meta( $credit );
		if ( isset( $meta['original_net'] ) ) {
			return round( (float) $meta['original_net'], 2 );
		}
		return round( (float) $credit->amount, 2 );
	}

	/**
	 * Sum absolute sale_reversal amounts linked to a credit row.
	 *
	 * @param int $credit_id Credit transaction ID.
	 */
	public static function sum_reversals_for_credit( $credit_id ) {
		global $wpdb;
		$credit_id = absint( $credit_id );
		$rows      = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT amount, meta FROM " . self::tx_table() . " WHERE type = 'sale_reversal' AND meta LIKE %s",
				'%' . $wpdb->esc_like( '"reversed_credit_id":' . $credit_id ) . '%'
			)
		);
		$total = 0.0;
		foreach ( (array) $rows as $row ) {
			$meta = json_decode( (string) $row->meta, true );
			if ( is_array( $meta ) && (int) ( $meta['reversed_credit_id'] ?? 0 ) === $credit_id ) {
				$total += abs( (float) $row->amount );
			}
		}
		return round( $total, 2 );
	}

	/**
	 * Remaining reversible vendor net for an order item credit.
	 *
	 * @param int $order_item_id Order item ID.
	 */
	public static function remaining_reversible( $order_item_id ) {
		$credit = self::find_transaction( 'sale_credit', 'order_item', absint( $order_item_id ) );
		if ( ! $credit ) {
			return 0.0;
		}
		$original  = self::original_net_for_credit( $credit );
		$reversed  = self::sum_reversals_for_credit( (int) $credit->id );
		$remaining = max( 0, round( $original - $reversed, 2 ) );

		if ( 'pending' === $credit->status ) {
			$remaining = min( $remaining, round( (float) $credit->amount, 2 ) );
		}

		return $remaining;
	}

	/**
	 * Reverse a previously credited order item (partial/full refund or cancel).
	 *
	 * Pending partials shrink credit.amount + wallet pending and keep status pending
	 * so leftover releases once at available_at.
	 *
	 * @param int   $order_item_id WC order item ID.
	 * @param float $reverse_amount Amount to reverse (vendor net). If 0, remaining reversible.
	 * @param array $context Extra meta.
	 * @return true|\WP_Error
	 */
	public static function reverse_order_item_credit( $order_item_id, $reverse_amount = 0, $context = array() ) {
		$order_item_id = absint( $order_item_id );
		$type_ref_id   = ! empty( $context['partial_id'] ) ? (int) $context['partial_id'] : $order_item_id;
		$ref_type      = ! empty( $context['partial_id'] ) ? 'order_item_refund' : 'order_item';

		// Fast-path idempotency outside txn.
		if ( self::find_transaction( 'sale_reversal', $ref_type, $type_ref_id ) ) {
			return true;
		}

		try {
			self::begin();
			global $wpdb;

			$credit = $wpdb->get_row(
				$wpdb->prepare(
					'SELECT * FROM ' . self::tx_table() . ' WHERE type = %s AND reference_type = %s AND reference_id = %d LIMIT 1 FOR UPDATE',
					'sale_credit',
					'order_item',
					$order_item_id
				)
			);

			if ( ! $credit ) {
				self::commit();
				return true;
			}

			if ( self::find_transaction( 'sale_reversal', $ref_type, $type_ref_id ) ) {
				self::commit();
				return true;
			}

			$cap = self::remaining_reversible_locked( $credit );
			$amount = $reverse_amount > 0 ? min( (float) $reverse_amount, $cap ) : $cap;
			$amount = round( $amount, 2 );
			if ( $amount <= 0 ) {
				self::commit();
				return true;
			}

			$wallet_id = (int) $credit->wallet_id;
			$user_id   = (int) $credit->user_id;
			$moved     = false;

			if ( 'pending' === $credit->status ) {
				$new_amount = round( (float) $credit->amount - $amount, 2 );
				$new_status = $new_amount <= 0.009 ? 'reversed' : 'pending';
				$claimed    = $wpdb->query(
					$wpdb->prepare(
						'UPDATE ' . self::tx_table() . ' SET amount = %f, status = %s WHERE id = %d AND status = %s AND amount >= %f',
						max( 0, $new_amount ),
						$new_status,
						$credit->id,
						'pending',
						$amount
					)
				);

				if ( $claimed ) {
					$wpdb->query(
						$wpdb->prepare(
							'UPDATE ' . self::table() . ' SET pending = GREATEST(pending - %f, 0), lifetime_earned = GREATEST(lifetime_earned - %f, 0), updated_at = %s WHERE id = %d',
							$amount,
							$amount,
							Helpers::now(),
							$wallet_id
						)
					);
					$moved = true;
				}
				// If CAS failed, credit likely released concurrently — fall through to available path.
			}

			if ( ! $moved ) {
				$debited = $wpdb->query(
					$wpdb->prepare(
						'UPDATE ' . self::table() . ' SET available = available - %f, lifetime_earned = GREATEST(lifetime_earned - %f, 0), updated_at = %s WHERE id = %d AND available >= %f',
						$amount,
						$amount,
						Helpers::now(),
						$wallet_id,
						$amount
					)
				);

				if ( ! $debited ) {
					self::rollback();
					$disc_ref_id = ! empty( $context['partial_id'] )
						? (int) $context['partial_id']
						: ( ! empty( $context['refund_id'] ) ? (int) $context['refund_id'] : $order_item_id );
					self::record_discrepancy(
						$user_id,
						$amount,
						'refund_after_payout',
						array(
							'order_id'       => $credit->order_id,
							'product_id'     => $credit->product_id,
							'order_item_id'  => $order_item_id,
							'context'        => $context,
							'reference_type' => 'order_item_refund',
							'reference_id'   => $disc_ref_id,
						)
					);
					return new \WP_Error( 'discrepancy', __( 'مبلغ قبلاً تسویه شده؛ برای بررسی مالی ثبت شد.', 'em-wallet' ) );
				}

				// Mark credit reversed only when remaining is fully consumed.
				$still = self::remaining_reversible_locked( $credit ) - $amount;
				if ( $still <= 0.009 ) {
					$wpdb->update(
						self::tx_table(),
						array( 'status' => 'reversed', 'amount' => 0 ),
						array( 'id' => $credit->id ),
						array( '%s', '%f' ),
						array( '%d' )
					);
				}
				$moved = true;
			}

			$tx_id = self::insert_transaction(
				array(
					'wallet_id'      => $wallet_id,
					'user_id'        => $user_id,
					'type'           => 'sale_reversal',
					'amount'         => -1 * abs( $amount ),
					'reference_type' => $ref_type,
					'reference_id'   => $type_ref_id,
					'order_id'       => $credit->order_id,
					'product_id'     => $credit->product_id,
					'status'         => 'completed',
					'meta'           => array_merge(
						array( 'reversed_credit_id' => (int) $credit->id ),
						$context
					),
				)
			);

			if ( ! $tx_id ) {
				self::rollback();
				return new \WP_Error( 'duplicate', __( 'برگشت قبلاً ثبت شده است.', 'em-wallet' ) );
			}

			$wpdb->query(
				$wpdb->prepare(
					'UPDATE ' . Helpers::table( 'vendors' ) . ' SET total_sales = GREATEST(total_sales - %f, 0), updated_at = %s WHERE user_id = %d',
					$amount,
					Helpers::now(),
					$user_id
				)
			);

			self::refresh_balance_after( $tx_id, $wallet_id );
			self::commit();
			return true;
		} catch ( \Throwable $e ) {
			self::rollback();
			return new \WP_Error( 'reverse_failed', $e->getMessage() );
		}
	}

	/**
	 * Remaining reversible using an already-locked credit row (no extra fetch).
	 *
	 * @param object $credit Credit row.
	 */
	private static function remaining_reversible_locked( $credit ) {
		$original  = self::original_net_for_credit( $credit );
		$reversed  = self::sum_reversals_for_credit( (int) $credit->id );
		$remaining = max( 0, round( $original - $reversed, 2 ) );
		if ( 'pending' === $credit->status ) {
			$remaining = min( $remaining, round( (float) $credit->amount, 2 ) );
		}
		return $remaining;
	}

	/**
	 * Record finance discrepancy (idempotent on reason + reference).
	 *
	 * @param int    $user_id User ID.
	 * @param float  $amount  Amount.
	 * @param string $reason  Reason key.
	 * @param array  $meta    Meta (may include reference_type / reference_id).
	 */
	public static function record_discrepancy( $user_id, $amount, $reason, $meta = array() ) {
		global $wpdb;
		$reason         = sanitize_key( $reason );
		$reference_type = isset( $meta['reference_type'] ) ? sanitize_key( $meta['reference_type'] ) : 'order';
		$reference_id   = isset( $meta['reference_id'] ) ? absint( $meta['reference_id'] ) : ( isset( $meta['order_id'] ) ? absint( $meta['order_id'] ) : 0 );

		if ( $reference_type && $reference_id ) {
			$existing = $wpdb->get_var(
				$wpdb->prepare(
					'SELECT id FROM ' . self::discrepancy_table() . ' WHERE reason = %s AND reference_type = %s AND reference_id = %d LIMIT 1',
					$reason,
					$reference_type,
					$reference_id
				)
			);
			if ( $existing ) {
				return (int) $existing;
			}
		}

		$inserted = $wpdb->insert(
			self::discrepancy_table(),
			array(
				'user_id'        => absint( $user_id ),
				'order_id'       => isset( $meta['order_id'] ) ? absint( $meta['order_id'] ) : null,
				'product_id'     => isset( $meta['product_id'] ) ? absint( $meta['product_id'] ) : null,
				'payout_id'      => isset( $meta['payout_id'] ) ? absint( $meta['payout_id'] ) : null,
				'amount'         => (float) $amount,
				'reason'         => $reason,
				'reference_type' => $reference_type ?: null,
				'reference_id'   => $reference_id ?: null,
				'status'         => 'open',
				'meta'           => wp_json_encode( $meta ),
				'created_at'     => Helpers::now(),
			)
		);

		if ( false === $inserted ) {
			// Unique race — re-read.
			if ( $reference_type && $reference_id ) {
				$existing = $wpdb->get_var(
					$wpdb->prepare(
						'SELECT id FROM ' . self::discrepancy_table() . ' WHERE reason = %s AND reference_type = %s AND reference_id = %d LIMIT 1',
						$reason,
						$reference_type,
						$reference_id
					)
				);
				if ( $existing ) {
					return (int) $existing;
				}
			}
			return 0;
		}

		$id = (int) $wpdb->insert_id;
		AuditLog::record( 'wallet_discrepancy', 'wallet_discrepancy', $id, __( 'اختلاف مالی برای بررسی تیم مالی ثبت شد.', 'em-wallet' ), $meta );
		return $id;
	}

	public static function insert_transaction( $data ) {
		global $wpdb;
		$wallet = self::get( $data['user_id'] );
		$meta   = isset( $data['meta'] ) ? wp_json_encode( $data['meta'] ) : null;

		$result = $wpdb->insert(
			self::tx_table(),
			array(
				'wallet_id'      => $data['wallet_id'],
				'user_id'        => $data['user_id'],
				'type'           => $data['type'],
				'amount'         => $data['amount'],
				'balance_after'  => (float) $wallet->available,
				'reference_type' => $data['reference_type'] ?? null,
				'reference_id'   => $data['reference_id'] ?? null,
				'order_id'       => $data['order_id'] ?? null,
				'product_id'     => $data['product_id'] ?? null,
				'status'         => $data['status'] ?? 'completed',
				'available_at'   => $data['available_at'] ?? null,
				'meta'           => $meta,
				'created_at'     => Helpers::now(),
			)
		);

		if ( false === $result ) {
			return 0; // Duplicate unique key or DB error.
		}

		return (int) $wpdb->insert_id;
	}

	/** @deprecated Use insert_transaction */
	public static function add_transaction( $data ) {
		return self::insert_transaction( $data );
	}

	public static function refresh_balance_after( $tx_id, $wallet_id ) {
		global $wpdb;
		$available = (float) $wpdb->get_var( $wpdb->prepare( 'SELECT available FROM ' . self::table() . ' WHERE id = %d', $wallet_id ) );
		$wpdb->update(
			self::tx_table(),
			array( 'balance_after' => $available ),
			array( 'id' => $tx_id ),
			array( '%f' ),
			array( '%d' )
		);
	}

	public static function release_pending() {
		global $wpdb;
		$now  = Helpers::now();
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, wallet_id, amount FROM " . self::tx_table() . " WHERE status = 'pending' AND type = 'sale_credit' AND available_at IS NOT NULL AND available_at <= %s LIMIT 200",
				$now
			)
		);

		foreach ( $rows as $row ) {
			try {
				self::begin();
				$locked = $wpdb->get_row(
					$wpdb->prepare(
						'SELECT id, wallet_id, amount, status FROM ' . self::tx_table() . ' WHERE id = %d FOR UPDATE',
						$row->id
					)
				);
				if ( ! $locked || 'pending' !== $locked->status ) {
					self::rollback();
					continue;
				}
				$amount  = (float) $locked->amount;
				$updated = $wpdb->query(
					$wpdb->prepare(
						"UPDATE " . self::tx_table() . " SET status = 'completed' WHERE id = %d AND status = 'pending'",
						$locked->id
					)
				);
				if ( ! $updated || $amount <= 0 ) {
					self::rollback();
					continue;
				}
				$wpdb->query(
					$wpdb->prepare(
						'UPDATE ' . self::table() . ' SET pending = GREATEST(pending - %f, 0), available = available + %f, updated_at = %s WHERE id = %d',
						$amount,
						$amount,
						$now,
						$locked->wallet_id
					)
				);
				self::refresh_balance_after( $locked->id, $locked->wallet_id );
				self::commit();
			} catch ( \Throwable $e ) {
				self::rollback();
			}
		}
	}

	public static function debit_available( $user_id, $amount, $type, $meta = array(), $reference_type = null, $reference_id = null ) {
		global $wpdb;
		$amount = abs( (float) $amount );
		$wallet = self::get( $user_id );

		try {
			self::begin();
			$updated = $wpdb->query(
				$wpdb->prepare(
					'UPDATE ' . self::table() . ' SET available = available - %f, updated_at = %s WHERE id = %d AND available >= %f',
					$amount,
					Helpers::now(),
					$wallet->id,
					$amount
				)
			);
			if ( ! $updated ) {
				self::rollback();
				return new \WP_Error( 'insufficient', __( 'موجودی کافی نیست.', 'em-wallet' ) );
			}

			$tx_id = self::insert_transaction(
				array(
					'wallet_id'      => $wallet->id,
					'user_id'        => $user_id,
					'type'           => $type,
					'amount'         => -1 * $amount,
					'reference_type' => $reference_type,
					'reference_id'   => $reference_id,
					'status'         => 'completed',
					'meta'           => $meta,
				)
			);
			if ( ! $tx_id ) {
				self::rollback();
				return new \WP_Error( 'duplicate', __( 'تراکنش تکراری است.', 'em-wallet' ) );
			}
			self::refresh_balance_after( $tx_id, $wallet->id );
			self::commit();
			return $tx_id;
		} catch ( \Throwable $e ) {
			self::rollback();
			return new \WP_Error( 'debit_failed', $e->getMessage() );
		}
	}

	public static function credit_available( $user_id, $amount, $type, $meta = array(), $reference_type = null, $reference_id = null ) {
		global $wpdb;
		$amount    = abs( (float) $amount );
		$wallet_id = self::ensure_wallet( $user_id );

		try {
			self::begin();
			if ( $reference_type && $reference_id && self::find_transaction( $type, $reference_type, $reference_id ) ) {
				self::rollback();
				return true;
			}
			$wpdb->query(
				$wpdb->prepare(
					'UPDATE ' . self::table() . ' SET available = available + %f, updated_at = %s WHERE id = %d',
					$amount,
					Helpers::now(),
					$wallet_id
				)
			);
			$tx_id = self::insert_transaction(
				array(
					'wallet_id'      => $wallet_id,
					'user_id'        => $user_id,
					'type'           => $type,
					'amount'         => $amount,
					'reference_type' => $reference_type,
					'reference_id'   => $reference_id,
					'status'         => 'completed',
					'meta'           => $meta,
				)
			);
			if ( ! $tx_id ) {
				self::rollback();
				return new \WP_Error( 'duplicate', __( 'تراکنش تکراری است.', 'em-wallet' ) );
			}
			self::refresh_balance_after( $tx_id, $wallet_id );
			self::commit();
			return $tx_id;
		} catch ( \Throwable $e ) {
			self::rollback();
			return new \WP_Error( 'credit_failed', $e->getMessage() );
		}
	}

	public static function transactions( $user_id, $limit = 50 ) {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM ' . self::tx_table() . ' WHERE user_id = %d ORDER BY id DESC LIMIT %d',
				$user_id,
				$limit
			)
		);
	}
}
