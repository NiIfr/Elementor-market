<?php
namespace EM\Wallet;

defined( 'ABSPATH' ) || exit;

class RefundHandler {
	public static function init() {
		add_action( 'woocommerce_order_refunded', array( __CLASS__, 'on_order_refunded' ), 20, 2 );
		add_action( 'woocommerce_order_status_cancelled', array( __CLASS__, 'on_order_cancelled' ), 20 );
		add_action( 'woocommerce_order_status_failed', array( __CLASS__, 'on_order_cancelled' ), 20 );
	}

	/**
	 * @param int $order_id Order ID.
	 * @param int $refund_id Refund ID.
	 */
	public static function on_order_refunded( $order_id, $refund_id ) {
		$order  = wc_get_order( $order_id );
		$refund = wc_get_order( $refund_id );
		if ( ! $order || ! $refund ) {
			return;
		}

		$refunded_items = array();
		foreach ( $refund->get_items() as $refund_item ) {
			$refunded_items[ (int) $refund_item->get_meta( '_refunded_item_id' ) ] = abs( (float) $refund_item->get_total() );
		}

		if ( empty( $refunded_items ) ) {
			self::handle_amount_only_refund( $order, $refund );
			return;
		}

		foreach ( $order->get_items() as $item ) {
			$item_id = (int) $item->get_id();
			if ( ! isset( $refunded_items[ $item_id ] ) ) {
				continue;
			}

			$credit = WalletService::find_transaction( 'sale_credit', 'order_item', $item_id );
			if ( ! $credit ) {
				continue;
			}

			$gross_refunded = (float) $refunded_items[ $item_id ];
			$line_total     = (float) $item->get_total();
			$original_net   = WalletService::original_net_for_credit( $credit );
			$ratio          = $line_total > 0 ? min( 1, $gross_refunded / $line_total ) : 1;
			$requested      = round( $original_net * $ratio, 2 );
			$remaining      = WalletService::remaining_reversible( $item_id );
			$amount         = min( $requested, $remaining );

			if ( $amount <= 0 ) {
				continue;
			}

			WalletService::reverse_order_item_credit(
				$item_id,
				$amount,
				array(
					'partial_id' => (int) $refund_id * 100000 + $item_id,
					'refund_id'  => (int) $refund_id,
					'ratio'      => $ratio,
				)
			);
		}
	}

	/**
	 * Amount-only refunds: reverse remaining only when fullness is verified;
	 * otherwise open an idempotent finance discrepancy.
	 *
	 * @param \WC_Order $order  Order.
	 * @param \WC_Order $refund Refund.
	 */
	private static function handle_amount_only_refund( $order, $refund ) {
		$refund_id = (int) $refund->get_id();
		$context   = array(
			'refund_id' => $refund_id,
			'full'      => true,
		);

		if ( self::is_verified_full_refund( $order, $refund ) ) {
			self::reverse_remaining_order_credits( $order, $context );
			return;
		}

		$vendor_id = 0;
		foreach ( $order->get_items() as $item ) {
			$credit = WalletService::find_transaction( 'sale_credit', 'order_item', (int) $item->get_id() );
			if ( $credit ) {
				$vendor_id = (int) $credit->user_id;
				break;
			}
		}

		WalletService::record_discrepancy(
			$vendor_id,
			abs( (float) $refund->get_amount() ),
			'unallocated_amount_refund',
			array(
				'order_id'       => $order->get_id(),
				'refund_id'      => $refund_id,
				'reference_type' => 'refund',
				'reference_id'   => $refund_id,
			)
		);
	}

	/**
	 * Verify that an amount-only refund covers the order's remaining refundable total.
	 *
	 * @param \WC_Order $order  Order.
	 * @param \WC_Order $refund Refund.
	 */
	private static function is_verified_full_refund( $order, $refund ) {
		$refund_amount = abs( (float) $refund->get_amount() );
		if ( $refund_amount <= 0 ) {
			return false;
		}

		$epsilon = 0.02;

		if ( method_exists( $order, 'get_remaining_refund_amount' ) ) {
			// After Woo records this refund, remaining ≈ 0 means full.
			$remaining = (float) $order->get_remaining_refund_amount();
			if ( $remaining <= $epsilon ) {
				return true;
			}
			// If remaining before this refund would equal refund amount, treat as full.
			if ( abs( ( $remaining + $refund_amount ) - (float) $order->get_total() ) > $epsilon
				&& abs( $remaining ) <= $epsilon ) {
				return true;
			}
		}

		$total_refunded = 0.0;
		if ( method_exists( $order, 'get_total_refunded' ) ) {
			$total_refunded = (float) $order->get_total_refunded();
		}

		$order_total = (float) $order->get_total();
		if ( $order_total > 0 && abs( $total_refunded - $order_total ) <= $epsilon ) {
			return true;
		}

		// Explicit full when refund amount alone matches order total (single full refund).
		if ( $order_total > 0 && abs( $refund_amount - $order_total ) <= $epsilon ) {
			return true;
		}

		return false;
	}

	public static function on_order_cancelled( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		self::reverse_remaining_order_credits( $order, array( 'cancelled' => true ) );
	}

	/**
	 * Reverse only remaining reversible amount per credited item.
	 *
	 * @param \WC_Order $order   Order.
	 * @param array     $context Context meta.
	 */
	private static function reverse_remaining_order_credits( $order, $context = array() ) {
		foreach ( $order->get_items() as $item ) {
			$item_id   = (int) $item->get_id();
			$remaining = WalletService::remaining_reversible( $item_id );
			if ( $remaining <= 0 ) {
				continue;
			}
			WalletService::reverse_order_item_credit( $item_id, $remaining, $context );
		}
	}
}
