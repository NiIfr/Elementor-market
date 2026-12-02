<?php
namespace EM\Wallet;

use EM\Core\Helpers;
use EM\Core\Commerce\Commission;
use EM\Core\Commerce\ProductTypes;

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

	public static function ensure_wallet( $user_id ) {
		global $wpdb;
		$exists = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table() . ' WHERE user_id = %d', $user_id ) );
		if ( $exists ) {
			return (int) $exists;
		}
		$wpdb->insert(
			self::table(),
			array(
				'user_id'    => $user_id,
				'updated_at' => Helpers::now(),
			),
			array( '%d', '%s' )
		);
		return (int) $wpdb->insert_id;
	}

	public static function get( $user_id ) {
		global $wpdb;
		self::ensure_wallet( $user_id );
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE user_id = %d', $user_id ) );
	}

	public static function credit_from_order( $order ) {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$hold_days = (int) Helpers::option( 'hold_days', 7 );
		$available_at = gmdate( 'Y-m-d H:i:s', time() + ( $hold_days * DAY_IN_SECONDS ) );
		// Store in local WP time roughly:
		$available_at = date( 'Y-m-d H:i:s', strtotime( Helpers::now() ) + ( $hold_days * DAY_IN_SECONDS ) );

		foreach ( $order->get_items() as $item ) {
			$product_id = $item->get_product_id();
			$vendor_id  = ProductTypes::vendor_id_for_product( $product_id );
			if ( ! $vendor_id || ! \EM\Core\Roles\Roles::is_vendor( $vendor_id ) ) {
				continue;
			}

			$line_total = (float) $item->get_total();
			$split      = Commission::split_line_total( $line_total, $vendor_id );
			if ( $split['vendor_net'] <= 0 ) {
				continue;
			}

			$wallet_id = self::ensure_wallet( $vendor_id );
			self::add_transaction(
				array(
					'wallet_id'      => $wallet_id,
					'user_id'        => $vendor_id,
					'type'           => 'sale_credit',
					'amount'         => $split['vendor_net'],
					'reference_type' => 'order_item',
					'reference_id'   => $item->get_id(),
					'order_id'       => $order->get_id(),
					'product_id'     => $product_id,
					'status'         => $hold_days > 0 ? 'pending' : 'completed',
					'available_at'   => $hold_days > 0 ? $available_at : Helpers::now(),
					'meta'           => array(
						'gross'      => $split['gross'],
						'commission' => $split['commission'],
						'rate'       => $split['rate'],
					),
				)
			);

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
		}
	}

	public static function add_transaction( $data ) {
		global $wpdb;
		$wallet = self::get( $data['user_id'] );
		$meta   = isset( $data['meta'] ) ? wp_json_encode( $data['meta'] ) : null;
		$wpdb->insert(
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
		return (int) $wpdb->insert_id;
	}

	public static function release_pending() {
		global $wpdb;
		$now = Helpers::now();
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM " . self::tx_table() . " WHERE status = 'pending' AND type = 'sale_credit' AND available_at IS NOT NULL AND available_at <= %s LIMIT 200",
				$now
			)
		);

		foreach ( $rows as $row ) {
			$wpdb->query(
				$wpdb->prepare(
					'UPDATE ' . self::table() . ' SET pending = GREATEST(pending - %f, 0), available = available + %f, updated_at = %s WHERE id = %d',
					$row->amount,
					$row->amount,
					$now,
					$row->wallet_id
				)
			);
			$wpdb->update(
				self::tx_table(),
				array( 'status' => 'completed' ),
				array( 'id' => $row->id ),
				array( '%s' ),
				array( '%d' )
			);
		}
	}

	public static function debit_available( $user_id, $amount, $type, $meta = array() ) {
		global $wpdb;
		$wallet = self::get( $user_id );
		if ( (float) $wallet->available < (float) $amount ) {
			return new \WP_Error( 'insufficient', __( 'موجودی کافی نیست.', 'em-wallet' ) );
		}

		$wpdb->query(
			$wpdb->prepare(
				'UPDATE ' . self::table() . ' SET available = available - %f, updated_at = %s WHERE id = %d AND available >= %f',
				$amount,
				Helpers::now(),
				$wallet->id,
				$amount
			)
		);
		if ( ! $wpdb->rows_affected ) {
			return new \WP_Error( 'insufficient', __( 'موجودی کافی نیست.', 'em-wallet' ) );
		}

		$wallet = self::get( $user_id );
		return self::add_transaction(
			array(
				'wallet_id' => $wallet->id,
				'user_id'   => $user_id,
				'type'      => $type,
				'amount'    => -1 * abs( (float) $amount ),
				'status'    => 'completed',
				'meta'      => $meta,
			)
		);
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
