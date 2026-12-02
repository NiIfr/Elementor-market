<?php
namespace EM\Core\Commerce;

use EM\Core\Helpers;

defined( 'ABSPATH' ) || exit;

class Commission {
	public static function init() {
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'on_order_completed' ), 20 );
		add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'on_order_completed' ), 20 );
	}

	public static function rate_for_vendor( $vendor_user_id ) {
		global $wpdb;
		$custom = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT commission_rate FROM {$wpdb->prefix}em_vendors WHERE user_id = %d",
				$vendor_user_id
			)
		);
		if ( null !== $custom && '' !== $custom ) {
			return (float) $custom;
		}
		return (float) Helpers::option( 'commission_rate', 20 );
	}

	public static function on_order_completed( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		/**
		 * Credit vendor wallets. Item-level unique constraints make this idempotent.
		 * Soft order meta only reduces concurrent fan-out; it is not the source of truth.
		 *
		 * @param \WC_Order $order Order object.
		 */
		do_action( 'em_process_order_earnings', $order );

		if ( ! $order->get_meta( '_em_commission_processed' ) ) {
			$order->update_meta_data( '_em_commission_processed', Helpers::now() );
			$order->save();
		}
	}

	public static function split_line_total( $line_total, $vendor_user_id ) {
		$rate       = self::rate_for_vendor( $vendor_user_id );
		$commission = round( $line_total * ( $rate / 100 ), 2 );
		$vendor_net = round( $line_total - $commission, 2 );
		return array(
			'gross'      => (float) $line_total,
			'rate'       => $rate,
			'commission' => $commission,
			'vendor_net' => $vendor_net,
			'basis'      => 'line_total',
		);
	}
}
