<?php
namespace EM\Wallet;

use EM\Core\Commerce\ProductTypes;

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

		// Full refund with no line items: reverse all credits for the order.
		if ( empty( $refunded_items ) ) {
			self::reverse_all_order_credits( $order, array( 'refund_id' => $refund_id, 'full' => true ) );
			return;
		}

		foreach ( $order->get_items() as $item ) {
			$item_id = (int) $item->get_id();
			if ( ! isset( $refunded_items[ $item_id ] ) ) {
				continue;
			}

			$gross_refunded = (float) $refunded_items[ $item_id ];
			$line_total     = (float) $item->get_total();
			$vendor_id      = ProductTypes::vendor_id_for_product( $item->get_product_id() );
			if ( ! $vendor_id ) {
				continue;
			}

			$credit = WalletService::find_transaction( 'sale_credit', 'order_item', $item_id );
			if ( ! $credit ) {
				continue;
			}

			// Proportion of original vendor net based on refunded gross vs line total.
			$ratio  = $line_total > 0 ? min( 1, $gross_refunded / $line_total ) : 1;
			$amount = round( (float) $credit->amount * $ratio, 2 );

			WalletService::reverse_order_item_credit(
				$item_id,
				$amount,
				array(
					'partial_id' => $refund_id * 100000 + $item_id,
					'refund_id'  => $refund_id,
					'ratio'      => $ratio,
				)
			);
		}
	}

	public static function on_order_cancelled( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		self::reverse_all_order_credits( $order, array( 'cancelled' => true ) );
	}

	private static function reverse_all_order_credits( $order, $context = array() ) {
		foreach ( $order->get_items() as $item ) {
			WalletService::reverse_order_item_credit(
				(int) $item->get_id(),
				0,
				$context
			);
		}
	}
}
