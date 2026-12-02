<?php
namespace EM\Ticket;

use EM\Core\Helpers;

defined( 'ABSPATH' ) || exit;

/**
 * Support window + renewals (once per order item payment).
 */
class Support {
	const DEFAULT_MONTHS = 6;
	const RENEWAL_OPTION = 'em_support_renewal_product_id';

	public static function init() {
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'on_order_paid' ), 25 );
		add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'on_order_paid' ), 25 );

		add_action( 'admin_post_em_renew_support', array( __CLASS__, 'handle_renew_request' ) );
		add_action( 'admin_post_nopriv_em_renew_support', array( __CLASS__, 'handle_renew_login' ) );

		add_filter( 'woocommerce_add_cart_item_data', array( __CLASS__, 'cart_item_data' ), 10, 3 );
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'display_cart_item' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'order_line_item_meta' ), 10, 4 );
		add_filter( 'woocommerce_cart_item_name', array( __CLASS__, 'cart_item_name' ), 10, 3 );
	}

	public static function renewals_table() {
		return Helpers::table( 'support_renewals' );
	}

	public static function default_months() {
		return (int) apply_filters( 'em_support_months', self::DEFAULT_MONTHS );
	}

	/**
	 * Stable payment key: order id + order item id (status-independent).
	 *
	 * @param int $order_id      Order ID.
	 * @param int $order_item_id Order item ID.
	 */
	public static function payment_event_id( $order_id, $order_item_id ) {
		return 'order_' . absint( $order_id ) . '_item_' . absint( $order_item_id );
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

		foreach ( $order->get_items() as $item ) {
			$product_id = (int) $item->get_product_id();
			$is_renewal = (bool) $item->get_meta( '_em_support_renewal' ) || (bool) get_post_meta( $product_id, '_em_is_support_renewal', true );

			if ( $is_renewal ) {
				$event_id = self::payment_event_id( $order->get_id(), $item->get_id() );
				$result   = self::apply_renewal( $order, $item, $event_id );
				if ( is_wp_error( $result ) ) {
					self::log_renewal_error( $result, $order, $item, $event_id );
				}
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
	 * Load renewal row by stable payment event id.
	 *
	 * @param string $event_id Payment event id.
	 * @return object|null
	 */
	public static function find_renewal_by_payment_event( $event_id ) {
		global $wpdb;
		$event_id = sanitize_text_field( $event_id );
		if ( ! $event_id ) {
			return null;
		}
		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . self::renewals_table() . ' WHERE payment_event_id = %s LIMIT 1',
				$event_id
			)
		);
		return $row ?: null;
	}

	/**
	 * Whether a DB row is a usable renewal for this order item event.
	 *
	 * @param object|null    $row      Renewal row.
	 * @param string         $event_id Expected payment event id.
	 * @param \WC_Order|null $order    Order (optional check).
	 * @param object|null    $item     Order item (optional check).
	 */
	public static function is_valid_renewal_row( $row, $event_id, $order = null, $item = null ) {
		if ( ! $row || empty( $row->payment_event_id ) || empty( $row->support_until ) ) {
			return false;
		}
		if ( (string) $row->payment_event_id !== (string) $event_id ) {
			return false;
		}
		if ( $order && (int) $row->order_id !== (int) $order->get_id() ) {
			return false;
		}
		if ( $item && (int) $row->order_item_id !== (int) $item->get_id() ) {
			return false;
		}
		return true;
	}

	/**
	 * Sync order-item meta from a confirmed renewal row (does not advance dates).
	 *
	 * @param \WC_Order_Item $item Order item.
	 * @param object         $row  Renewal row.
	 */
	public static function sync_item_from_renewal_row( $item, $row ) {
		$item->update_meta_data( '_em_support_until', $row->support_until );
		$item->update_meta_data( '_em_renewal_applied', 1 );
		if ( ! empty( $row->product_id ) ) {
			$item->update_meta_data( '_em_renewal_product_id', (int) $row->product_id );
		}
		if ( ! empty( $row->months ) ) {
			$item->update_meta_data( '_em_support_months', (int) $row->months );
		}
		$item->save();
	}

	/**
	 * Decide outcome after an insert attempt (pure helper for tests + apply_renewal).
	 *
	 * @param bool        $inserted          Whether insert reported success.
	 * @param object|null $row_after_failure Row re-read by payment_event_id when insert failed.
	 * @return array{status:string,row:?object}
	 */
	public static function resolve_insert_outcome( $inserted, $row_after_failure ) {
		if ( $inserted ) {
			return array(
				'status' => 'inserted',
				'row'    => null,
			);
		}
		if ( $row_after_failure && ! empty( $row_after_failure->payment_event_id ) && ! empty( $row_after_failure->support_until ) ) {
			return array(
				'status' => 'concurrent',
				'row'    => $row_after_failure,
			);
		}
		return array(
			'status' => 'failed',
			'row'    => null,
		);
	}

	/**
	 * Extend support once per fixed order+item payment key.
	 *
	 * Re-running the same event never advances support_until again: an existing
	 * row is authoritative. Insert failure only succeeds when that row is found.
	 *
	 * @param \WC_Order      $order    Order.
	 * @param \WC_Order_Item $item     Item.
	 * @param string         $event_id Unique payment event key.
	 * @return true|\WP_Error
	 */
	public static function apply_renewal( $order, $item, $event_id ) {
		global $wpdb;
		$event_id = sanitize_text_field( $event_id );

		$existing = self::find_renewal_by_payment_event( $event_id );
		if ( self::is_valid_renewal_row( $existing, $event_id, $order, $item ) ) {
			self::sync_item_from_renewal_row( $item, $existing );
			return true;
		}

		$target_product = (int) ( $item->get_meta( '_em_renewal_product_id' ) ?: 0 );
		if ( ! $target_product ) {
			return new \WP_Error( 'renewal_target', __( 'محصول مقصد تمدید مشخص نیست.', 'em-ticket' ) );
		}

		$months  = (int) ( $item->get_meta( '_em_support_months' ) ?: get_post_meta( $item->get_product_id(), '_em_support_months', true ) ?: self::default_months() );
		$user_id = (int) $order->get_user_id();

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

		/**
		 * Allow tests / diagnostics to force insert outcome without touching DB.
		 *
		 * @param bool|int $inserted Insert result.
		 * @param string   $event_id Event id.
		 */
		$inserted = apply_filters( 'em_support_renewal_insert_result', $inserted, $event_id );

		$outcome = self::resolve_insert_outcome(
			false !== $inserted && (bool) $inserted,
			false === $inserted || ! $inserted ? self::find_renewal_by_payment_event( $event_id ) : null
		);

		if ( 'inserted' === $outcome['status'] ) {
			// Confirm the row exists before marking the order item successful.
			$row = self::find_renewal_by_payment_event( $event_id );
			if ( ! self::is_valid_renewal_row( $row, $event_id, $order, $item ) ) {
				$error = new \WP_Error(
					'renewal_insert_unconfirmed',
					__( 'درج تمدید گزارش شد ولی رکورد قابل تأیید یافت نشد.', 'em-ticket' ),
					array(
						'event_id'      => $event_id,
						'order_id'      => $order->get_id(),
						'order_item_id' => $item->get_id(),
					)
				);
				return $error;
			}
			self::sync_item_from_renewal_row( $item, $row );
			return true;
		}

		if ( 'concurrent' === $outcome['status'] && self::is_valid_renewal_row( $outcome['row'], $event_id, $order, $item ) ) {
			self::sync_item_from_renewal_row( $item, $outcome['row'] );
			return true;
		}

		return new \WP_Error(
			'renewal_insert_failed',
			__( 'ثبت تمدید پشتیبانی در دیتابیس ناموفق بود؛ رویداد باید دوباره پردازش شود.', 'em-ticket' ),
			array(
				'event_id'      => $event_id,
				'order_id'      => $order->get_id(),
				'order_item_id' => $item->get_id(),
				'product_id'    => $target_product,
				'wpdb_error'    => isset( $wpdb->last_error ) ? (string) $wpdb->last_error : '',
			)
		);
	}

	/**
	 * Log renewal failures to WooCommerce logger so the paid event can be retried.
	 *
	 * @param \WP_Error      $error    Error.
	 * @param \WC_Order      $order    Order.
	 * @param \WC_Order_Item $item     Item.
	 * @param string         $event_id Event id.
	 */
	public static function log_renewal_error( $error, $order, $item, $event_id ) {
		$message = sprintf(
			'[em-support-renewal] %s | order=%d item=%d event=%s data=%s',
			$error->get_error_message(),
			$order ? (int) $order->get_id() : 0,
			$item ? (int) $item->get_id() : 0,
			$event_id,
			wp_json_encode( $error->get_error_data() )
		);

		if ( function_exists( 'wc_get_logger' ) ) {
			wc_get_logger()->error(
				$message,
				array(
					'source'   => 'em-support-renewal',
					'order_id' => $order ? $order->get_id() : 0,
					'event_id' => $event_id,
				)
			);
			return;
		}

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( $message );
		}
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

	/**
	 * Whether the user has a paid purchase of the product (not free grant).
	 *
	 * @param int $user_id    User ID.
	 * @param int $product_id Target product ID.
	 */
	public static function user_has_paid_purchase( $user_id, $product_id ) {
		$user_id    = absint( $user_id );
		$product_id = absint( $product_id );
		if ( ! $user_id || ! $product_id || ! function_exists( 'wc_get_orders' ) ) {
			return false;
		}

		$orders = wc_get_orders(
			array(
				'customer_id' => $user_id,
				'status'      => array( 'wc-completed', 'wc-processing' ),
				'limit'       => 50,
			)
		);
		foreach ( $orders as $order ) {
			foreach ( $order->get_items() as $item ) {
				if ( (int) $item->get_product_id() !== $product_id ) {
					continue;
				}
				// Skip renewal line items themselves.
				if ( $item->get_meta( '_em_support_renewal' ) ) {
					continue;
				}
				$product = $item->get_product();
				if ( $product && ( '' === $product->get_price() || (float) $product->get_price() <= 0 ) ) {
					// Historical free order lines do not qualify as paid purchase for renew.
					continue;
				}
				return true;
			}
		}
		return false;
	}

	/**
	 * Woo product used as the renewal SKU in cart/checkout.
	 */
	public static function renewal_product_id() {
		$id = (int) get_option( self::RENEWAL_OPTION, 0 );
		if ( $id && function_exists( 'wc_get_product' ) && wc_get_product( $id ) ) {
			return $id;
		}

		$found = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_em_is_support_renewal',
				'meta_value'     => '1',
			)
		);
		if ( ! empty( $found[0] ) ) {
			update_option( self::RENEWAL_OPTION, (int) $found[0], false );
			return (int) $found[0];
		}

		return self::ensure_renewal_product();
	}

	/**
	 * Create a virtual renewal product if none exists.
	 */
	public static function ensure_renewal_product() {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return 0;
		}

		$price = (float) apply_filters( 'em_support_renewal_price', 190000 );
		$id    = wp_insert_post(
			array(
				'post_type'   => 'product',
				'post_status' => 'publish',
				'post_title'  => __( 'تمدید پشتیبانی محصول', 'em-ticket' ),
				'post_content'=> __( 'تمدید دوره پشتیبانی برای یک محصول خریداری‌شده.', 'em-ticket' ),
			),
			true
		);
		if ( is_wp_error( $id ) || ! $id ) {
			return 0;
		}

		update_post_meta( $id, '_em_is_support_renewal', '1' );
		update_post_meta( $id, '_virtual', 'yes' );
		update_post_meta( $id, '_sold_individually', 'yes' );
		update_post_meta( $id, '_regular_price', (string) $price );
		update_post_meta( $id, '_price', (string) $price );
		update_option( self::RENEWAL_OPTION, (int) $id, false );
		return (int) $id;
	}

	public static function renew_url( $product_id ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action'     => 'em_renew_support',
					'product_id' => absint( $product_id ),
				),
				admin_url( 'admin-post.php' )
			),
			'em_renew_support_' . absint( $product_id )
		);
	}

	public static function handle_renew_login() {
		$product_id = isset( $_GET['product_id'] ) ? absint( $_GET['product_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		wp_safe_redirect( wp_login_url( self::renew_url( $product_id ) ) );
		exit;
	}

	/**
	 * Validate ownership of target product, add renewal SKU to cart, go to checkout.
	 */
	public static function handle_renew_request() {
		if ( ! is_user_logged_in() ) {
			self::handle_renew_login();
		}

		$product_id = isset( $_REQUEST['product_id'] ) ? absint( $_REQUEST['product_id'] ) : 0;
		check_admin_referer( 'em_renew_support_' . $product_id );

		$user_id = get_current_user_id();
		if ( ! self::user_has_paid_purchase( $user_id, $product_id ) ) {
			Helpers::redirect_with_notice( home_url( '/my-downloads/' ), 'error', __( 'برای تمدید باید خرید معتبر این محصول را داشته باشید.', 'em-ticket' ) );
		}

		$renewal_id = self::renewal_product_id();
		if ( ! $renewal_id || ! function_exists( 'WC' ) || ! WC()->cart ) {
			Helpers::redirect_with_notice( home_url( '/my-downloads/' ), 'error', __( 'محصول تمدید در دسترس نیست.', 'em-ticket' ) );
		}

		// Avoid stacking duplicate renewals for the same target in cart.
		foreach ( WC()->cart->get_cart() as $key => $cart_item ) {
			if ( ! empty( $cart_item['_em_support_renewal'] ) && (int) ( $cart_item['_em_renewal_product_id'] ?? 0 ) === $product_id ) {
				WC()->cart->remove_cart_item( $key );
			}
		}

		$added = WC()->cart->add_to_cart(
			$renewal_id,
			1,
			0,
			array(),
			array(
				'_em_support_renewal'    => 1,
				'_em_renewal_product_id' => $product_id,
				'_em_support_months'     => self::default_months(),
			)
		);

		if ( ! $added ) {
			Helpers::redirect_with_notice( home_url( '/my-downloads/' ), 'error', __( 'افزودن تمدید به سبد ناموفق بود.', 'em-ticket' ) );
		}

		$checkout = function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/checkout/' );
		wp_safe_redirect( $checkout );
		exit;
	}

	public static function cart_item_data( $cart_item_data, $product_id, $variation_id ) {
		if ( empty( $cart_item_data['_em_support_renewal'] ) ) {
			return $cart_item_data;
		}
		$cart_item_data['unique_key'] = md5( 'renew_' . ( $cart_item_data['_em_renewal_product_id'] ?? 0 ) . '_' . microtime( true ) );
		return $cart_item_data;
	}

	public static function display_cart_item( $item_data, $cart_item ) {
		if ( empty( $cart_item['_em_support_renewal'] ) ) {
			return $item_data;
		}
		$target = (int) ( $cart_item['_em_renewal_product_id'] ?? 0 );
		$item_data[] = array(
			'key'   => __( 'محصول مقصد', 'em-ticket' ),
			'value' => $target ? get_the_title( $target ) : '—',
		);
		$item_data[] = array(
			'key'   => __( 'مدت تمدید', 'em-ticket' ),
			'value' => sprintf(
				/* translators: %d months */
				__( '%d ماه', 'em-ticket' ),
				(int) ( $cart_item['_em_support_months'] ?? self::default_months() )
			),
		);
		return $item_data;
	}

	public static function cart_item_name( $name, $cart_item, $cart_item_key ) {
		if ( empty( $cart_item['_em_support_renewal'] ) ) {
			return $name;
		}
		$target = (int) ( $cart_item['_em_renewal_product_id'] ?? 0 );
		if ( ! $target ) {
			return $name;
		}
		return $name . ' — ' . get_the_title( $target );
	}

	public static function order_line_item_meta( $item, $cart_item_key, $values, $order ) {
		if ( empty( $values['_em_support_renewal'] ) ) {
			return;
		}
		$item->add_meta_data( '_em_support_renewal', 1, true );
		$item->add_meta_data( '_em_renewal_product_id', absint( $values['_em_renewal_product_id'] ?? 0 ), true );
		$item->add_meta_data( '_em_support_months', absint( $values['_em_support_months'] ?? self::default_months() ), true );
	}
}
