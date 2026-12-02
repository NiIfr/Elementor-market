<?php
namespace EM\Ticket;

use EM\Core\Helpers;
use EM\Core\Admin\AuditLog;
use EM\Core\Notifications\Notifier;
use EM\Core\Commerce\ProductTypes;
use EM\Ticket\Departments\Repository as Departments;

defined( 'ABSPATH' ) || exit;

class TicketService {
	public static function init() {
		// Handlers via Frontend/Admin.
	}

	public static function tickets_table() {
		return Helpers::table( 'tickets' );
	}

	public static function replies_table() {
		return Helpers::table( 'ticket_replies' );
	}

	public static function create( $user_id, $data ) {
		$department_id = absint( $data['department_id'] ?? 0 );
		$subject       = sanitize_text_field( $data['subject'] ?? '' );
		$message       = wp_kses_post( $data['message'] ?? '' );
		$product_id    = absint( $data['product_id'] ?? 0 );
		$order_id      = absint( $data['order_id'] ?? 0 );
		$priority      = sanitize_key( $data['priority'] ?? 'normal' );

		if ( ! $department_id || ! Departments::get( $department_id ) ) {
			return new \WP_Error( 'department', __( 'دپارتمان معتبر انتخاب کنید.', 'em-ticket' ) );
		}
		if ( ! $subject || ! $message ) {
			return new \WP_Error( 'required', __( 'موضوع و پیام الزامی است.', 'em-ticket' ) );
		}

		$dep       = Departments::get( $department_id );
		$vendor_id = null;

		// Product / vendor tickets require server-side ownership + support checks.
		// Public market departments (sales, technical, finance, license) stay independent.
		$needs_product_gate = $dep && in_array( $dep->slug, array( 'vendor' ), true );
		if ( $needs_product_gate || $product_id || $order_id ) {
			if ( $needs_product_gate && ( ! $product_id || ! $order_id ) ) {
				return new \WP_Error( 'product_ticket', __( 'برای تیکت محصول، سفارش و محصول الزامی است.', 'em-ticket' ) );
			}
			if ( $product_id || $order_id ) {
				$check = self::assert_product_ticket_access( $user_id, $order_id, $product_id );
				if ( is_wp_error( $check ) ) {
					return $check;
				}
				$vendor_id = $check['vendor_id'];
				$order_id  = $check['order_id'];
				$product_id = $check['product_id'];
			}
		}

		if ( $product_id && $dep && 'vendor' === $dep->slug && ! $vendor_id ) {
			$vendor_id = ProductTypes::vendor_id_for_product( $product_id );
		}

		global $wpdb;
		$now = Helpers::now();
		$wpdb->insert(
			self::tickets_table(),
			array(
				'user_id'       => $user_id,
				'department_id' => $department_id,
				'product_id'    => $product_id ?: null,
				'order_id'      => $order_id ?: null,
				'vendor_id'     => $vendor_id,
				'subject'       => $subject,
				'status'        => 'open',
				'priority'      => in_array( $priority, array( 'low', 'normal', 'high', 'urgent' ), true ) ? $priority : 'normal',
				'last_reply_at' => $now,
				'created_at'    => $now,
				'updated_at'    => $now,
			)
		);
		$ticket_id = (int) $wpdb->insert_id;
		self::add_reply( $ticket_id, $user_id, $message, false );
		AuditLog::record( 'ticket_created', 'ticket', $ticket_id, $subject );
		return $ticket_id;
	}

	/**
	 * Verify order ownership, product-in-order, seller match, support validity.
	 *
	 * @param int $user_id    Buyer.
	 * @param int $order_id   Order ID.
	 * @param int $product_id Product ID.
	 * @return array|\WP_Error
	 */
	public static function assert_product_ticket_access( $user_id, $order_id, $product_id ) {
		if ( ! function_exists( 'wc_get_order' ) ) {
			return new \WP_Error( 'woocommerce', __( 'ووکامرس در دسترس نیست.', 'em-ticket' ) );
		}

		$order = $order_id ? wc_get_order( $order_id ) : null;
		if ( ! $order || (int) $order->get_user_id() !== (int) $user_id ) {
			return new \WP_Error( 'order_owner', __( 'مالکیت این سفارش برای شما تأیید نشد.', 'em-ticket' ) );
		}

		$found_item = null;
		foreach ( $order->get_items() as $item ) {
			if ( (int) $item->get_product_id() === (int) $product_id ) {
				$found_item = $item;
				break;
			}
		}
		if ( ! $found_item ) {
			return new \WP_Error( 'product_order', __( 'این محصول در سفارش انتخاب‌شده نیست.', 'em-ticket' ) );
		}

		$vendor_id = ProductTypes::vendor_id_for_product( $product_id );
		if ( ! $vendor_id ) {
			return new \WP_Error( 'vendor', __( 'فروشنده محصول یافت نشد.', 'em-ticket' ) );
		}

		if ( class_exists( __NAMESPACE__ . '\\Support' ) && ! Support::is_support_valid( $user_id, $product_id ) ) {
			return new \WP_Error( 'support_expired', __( 'اعتبار پشتیبانی این محصول به پایان رسیده است.', 'em-ticket' ) );
		}

		return array(
			'order_id'   => (int) $order_id,
			'product_id' => (int) $product_id,
			'vendor_id'  => (int) $vendor_id,
		);
	}

	public static function add_reply( $ticket_id, $user_id, $message, $is_staff = false, $attachments = array() ) {
		global $wpdb;
		$ticket = self::get( $ticket_id );
		if ( ! $ticket ) {
			return new \WP_Error( 'not_found', __( 'تیکت یافت نشد.', 'em-ticket' ) );
		}

		$now = Helpers::now();
		$wpdb->insert(
			self::replies_table(),
			array(
				'ticket_id'   => $ticket_id,
				'user_id'     => $user_id,
				'message'     => wp_kses_post( $message ),
				'attachments' => $attachments ? wp_json_encode( $attachments ) : null,
				'is_staff'    => $is_staff ? 1 : 0,
				'created_at'  => $now,
			)
		);

		$status = $is_staff ? 'answered' : 'waiting';
		if ( 'closed' === $ticket->status ) {
			$status = 'open';
		}

		$wpdb->update(
			self::tickets_table(),
			array(
				'status'        => $status,
				'last_reply_at' => $now,
				'updated_at'    => $now,
			),
			array( 'id' => $ticket_id )
		);

		$notify_user = $is_staff ? (int) $ticket->user_id : 0;
		if ( ! $is_staff && $ticket->assigned_to ) {
			$notify_user = (int) $ticket->assigned_to;
		} elseif ( ! $is_staff && $ticket->vendor_id ) {
			$notify_user = (int) $ticket->vendor_id;
		}

		if ( $notify_user && $notify_user !== $user_id ) {
			Notifier::send( 'ticket_reply', $notify_user, array( 'ticket_id' => $ticket_id ) );
		}

		return (int) $wpdb->insert_id;
	}

	public static function get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::tickets_table() . ' WHERE id = %d', $id ) );
	}

	public static function replies( $ticket_id ) {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM ' . self::replies_table() . ' WHERE ticket_id = %d ORDER BY id ASC', $ticket_id )
		);
	}

	public static function for_user( $user_id ) {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM ' . self::tickets_table() . ' WHERE user_id = %d ORDER BY updated_at DESC', $user_id )
		);
	}

	public static function for_vendor( $vendor_user_id ) {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM ' . self::tickets_table() . ' WHERE vendor_id = %d ORDER BY updated_at DESC', $vendor_user_id )
		);
	}

	public static function set_status( $ticket_id, $status ) {
		global $wpdb;
		$allowed = array( 'open', 'answered', 'waiting', 'closed' );
		if ( ! in_array( $status, $allowed, true ) ) {
			return false;
		}
		return false !== $wpdb->update(
			self::tickets_table(),
			array(
				'status'     => $status,
				'updated_at' => Helpers::now(),
			),
			array( 'id' => $ticket_id )
		);
	}

	public static function user_can_view( $ticket, $user_id ) {
		if ( ! $ticket ) {
			return false;
		}
		if ( (int) $ticket->user_id === (int) $user_id ) {
			return true;
		}
		if ( (int) $ticket->vendor_id === (int) $user_id ) {
			return true;
		}
		if ( user_can( $user_id, 'em_manage_tickets' ) ) {
			return true;
		}
		return false;
	}
}
