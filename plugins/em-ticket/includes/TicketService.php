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

		$vendor_id = null;
		$dep       = Departments::get( $department_id );
		if ( $product_id && $dep && 'vendor' === $dep->slug ) {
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
