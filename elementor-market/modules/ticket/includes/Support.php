<?php
namespace EM\Ticket;

use EM\Core\Helpers;

defined( 'ABSPATH' ) || exit;

/**
 * Support window + renewals (once per payment event).
 */
class Support {
	const DEFAULT_MONTHS = 6;

	public static function init() {
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'on_order_paid' ), 25 );
		add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'on_order_paid' ), 25 );
	}

	public static function renewals_table() {
		return Helpers::table( 'support_renewals' );
	}

	public static function default_months() {
		return (int) apply_filters( 'em_support_months', self::DEFAULT_MONTHS );
	}

	/**
	 * Seed support_until on order items for paid purchases / renewals.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function on_order_paid( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$event_id = 'order_' . $order->get_id() . '_' . $order->get_status();
		foreach ( $order->get_items() as $item ) {
			$product_id = (int) $item->get_product_id();
			$is_renewal = (bool) $item->get_meta( '_em_support_renewal' ) || (bool) get_post_meta( $product_id, '_em_is_support_renewal', true );

			if ( $is_renewal ) {
				self::apply_renewal( $order, $item, $event_id . '_item_' . $item->get_id() );
				continue;
			}

			if ( $item->get_meta( '_em_support_until' ) ) {
				continue;
			}

			$months = (int) ( get_post_meta( $product_id, '_em_support_months', true ) ?: self::default_months() );
			$until  = gmdate( 'Y-m-d H:i:s', strtotime( '+' . max( 1, $months ) . ' months' ) );
			$item->update_meta_data( '_em_support_until', $until );
			$item->update_meta_data( '_em_support_months', $months );
			$item->save();
		}
	}

	/**
	 * Extend support once per payment event.
	 *
	 * @param \WC_Order      $order   Order.
	 * @param \WC_Order_Item $item    Item.
	 * @param string         $event_id Unique payment event key.
	 */
	public static function apply_renewal( $order, $item, $event_id ) {
		global $wpdb;
		$event_id   = sanitize_text_field( $event_id );
		$exists     = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT id FROM ' . self::renewals_table() . ' WHERE payment_event_id = %s LIMIT 1',
				$event_id
			)
		);
		if ( $exists ) {
			return true; // Idempotent.
		}

		$target_product = (int) ( $item->get_meta( '_em_renewal_product_id' ) ?: $item->get_product_id() );
		$months         = (int) ( $item->get_meta( '_em_support_months' ) ?: get_post_meta( $item->get_product_id(), '_em_support_months', true ) ?: self::default_months() );
		$user_id        = (int) $order->get_user_id();

		$current = self::support_until_for_user_product( $user_id, $target_product );
		$base    = $current && strtotime( $current ) > time() ? strtotime( $current ) : time();
		$until   = gmdate( 'Y-m-d H:i:s', strtotime( '+' . max( 1, $months ) . ' months', $base ) );

		$inserted = $wpdb->insert(
			self::renewals_table(),
			array(
				'user_id'          => $user_id,
				'order_id'         => $order->get_id(),
				'order_item_id'    => $item->get_id(),
				'product_id'       => $target_product,
				'payment_event_id' => $event_id,
				'months'           => $months,
				'support_until'    => $until,
				'created_at'       => Helpers::now(),
			)
		);

		if ( false === $inserted ) {
			return false;
		}

		$item->update_meta_data( '_em_support_until', $until );
		$item->update_meta_data( '_em_renewal_applied', 1 );
		$item->save();
		return true;
	}

	public static function support_until_for_user_product( $user_id, $product_id ) {
		$user_id    = absint( $user_id );
		$product_id = absint( $product_id );
		$latest     = null;

		if ( function_exists( 'wc_get_orders' ) ) {
			$orders = wc_get_orders(
				array(
					'customer_id' => $user_id,
					'status'      => array( 'wc-completed', 'wc-processing' ),
					'limit'       => 50,
				)
			);
			foreach ( $orders as $order ) {
				foreach ( $order->get_items() as $item ) {
					if ( (int) $item->get_product_id() !== $product_id && (int) $item->get_meta( '_em_renewal_product_id' ) !== $product_id ) {
						continue;
					}
					$until = $item->get_meta( '_em_support_until' );
					if ( $until && ( ! $latest || strtotime( $until ) > strtotime( $latest ) ) ) {
						$latest = $until;
					}
				}
			}
		}

		global $wpdb;
		$row = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT support_until FROM ' . self::renewals_table() . ' WHERE user_id = %d AND product_id = %d ORDER BY support_until DESC LIMIT 1',
				$user_id,
				$product_id
			)
		);
		if ( $row && ( ! $latest || strtotime( $row ) > strtotime( $latest ) ) ) {
			$latest = $row;
		}

		return $latest;
	}

	public static function is_support_valid( $user_id, $product_id ) {
		$until = self::support_until_for_user_product( $user_id, $product_id );
		return $until && strtotime( $until ) >= time();
	}
}
