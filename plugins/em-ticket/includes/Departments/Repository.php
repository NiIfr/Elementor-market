<?php
namespace EM\Ticket\Departments;

use EM\Core\Helpers;

defined( 'ABSPATH' ) || exit;

class Repository {
	public static function table() {
		return Helpers::table( 'ticket_departments' );
	}

	public static function all_active() {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . self::table() . ' WHERE is_active = 1 ORDER BY sort_order ASC, id ASC' );
	}

	public static function all() {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . self::table() . ' ORDER BY sort_order ASC, id ASC' );
	}

	public static function get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ) );
	}
}
