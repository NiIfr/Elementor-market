<?php
namespace EM\Ticket\Admin;

use EM\Ticket\TicketService;
use EM\Ticket\Departments\Repository as Departments;
use EM\Core\Helpers;

defined( 'ABSPATH' ) || exit;

class Tickets {
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 30 );
		add_action( 'admin_post_em_admin_ticket_reply', array( __CLASS__, 'reply' ) );
		add_action( 'admin_post_em_admin_ticket_status', array( __CLASS__, 'status' ) );
	}

	public static function menu() {
		add_submenu_page(
			'em-dashboard',
			__( 'تیکت‌ها', 'em-ticket' ),
			__( 'تیکت‌ها', 'em-ticket' ),
			'em_manage_tickets',
			'em-tickets',
			array( __CLASS__, 'render' )
		);
	}

	public static function reply() {
		if ( ! current_user_can( 'em_manage_tickets' ) ) {
			wp_die( esc_html__( 'دسترسی ندارید.', 'em-ticket' ) );
		}
		check_admin_referer( 'em_admin_ticket' );
		$ticket_id = absint( $_POST['ticket_id'] ?? 0 );
		$message   = wp_kses_post( wp_unslash( $_POST['message'] ?? '' ) );
		TicketService::add_reply( $ticket_id, get_current_user_id(), $message, true );
		Helpers::redirect_with_notice( admin_url( 'admin.php?page=em-tickets&ticket_id=' . $ticket_id ), 'success', __( 'پاسخ ثبت شد.', 'em-ticket' ) );
	}

	public static function status() {
		if ( ! current_user_can( 'em_manage_tickets' ) ) {
			wp_die( esc_html__( 'دسترسی ندارید.', 'em-ticket' ) );
		}
		check_admin_referer( 'em_admin_ticket' );
		$ticket_id = absint( $_POST['ticket_id'] ?? 0 );
		$status    = sanitize_key( $_POST['status'] ?? 'closed' );
		TicketService::set_status( $ticket_id, $status );
		Helpers::redirect_with_notice( admin_url( 'admin.php?page=em-tickets&ticket_id=' . $ticket_id ), 'success', __( 'وضعیت به‌روز شد.', 'em-ticket' ) );
	}

	public static function render() {
		if ( ! current_user_can( 'em_manage_tickets' ) ) {
			return;
		}
		global $wpdb;
		$ticket_id = isset( $_GET['ticket_id'] ) ? absint( $_GET['ticket_id'] ) : 0;
		if ( $ticket_id ) {
			$ticket  = TicketService::get( $ticket_id );
			$replies = TicketService::replies( $ticket_id );
			$deps    = Departments::all();
			include EM_TICKET_PATH . 'includes/Admin/views/ticket-single.php';
			return;
		}

		$tickets = $wpdb->get_results( 'SELECT t.*, d.name AS department_name FROM ' . TicketService::tickets_table() . ' t LEFT JOIN ' . Departments::table() . ' d ON d.id = t.department_id ORDER BY t.updated_at DESC LIMIT 100' );
		include EM_TICKET_PATH . 'includes/Admin/views/tickets.php';
	}
}
