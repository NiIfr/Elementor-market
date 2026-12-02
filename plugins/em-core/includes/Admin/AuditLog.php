<?php
namespace EM\Core\Admin;

use EM\Core\Helpers;

defined( 'ABSPATH' ) || exit;

class AuditLog {
	public static function init() {
		// No hooks needed beyond menu render.
	}

	public static function record( $action, $object_type = null, $object_id = null, $message = '', $meta = array() ) {
		global $wpdb;
		$wpdb->insert(
			Helpers::table( 'audit_log' ),
			array(
				'actor_id'    => get_current_user_id() ?: null,
				'action'      => sanitize_key( $action ),
				'object_type' => $object_type ? sanitize_key( $object_type ) : null,
				'object_id'   => $object_id ? absint( $object_id ) : null,
				'message'     => sanitize_textarea_field( $message ),
				'meta'        => $meta ? wp_json_encode( $meta ) : null,
				'ip'          => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : null,
				'created_at'  => Helpers::now(),
			),
			array( '%d', '%s', '%s', '%d', '%s', '%s', '%s', '%s' )
		);
	}

	public static function render() {
		if ( ! current_user_can( 'em_manage_marketplace' ) ) {
			return;
		}
		global $wpdb;
		$rows = $wpdb->get_results(
			"SELECT * FROM {$wpdb->prefix}em_audit_log ORDER BY id DESC LIMIT 100"
		);
		include EM_CORE_PATH . 'includes/Admin/views/audit-log.php';
	}
}
