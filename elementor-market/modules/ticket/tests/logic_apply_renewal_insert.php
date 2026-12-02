<?php
/**
 * Dev tests for support renewal insert outcomes (no WordPress / DB).
 *
 * Covers:
 * 1) successful insert
 * 2) concurrent same-event registration (insert fails, row exists)
 * 3) real insert failure with no row
 *
 * Run: php elementor-market/modules/ticket/tests/logic_apply_renewal_insert.php
 */

define( 'ABSPATH', __DIR__ . '/' );

if ( ! function_exists( 'absint' ) ) {
	function absint( $n ) {
		return abs( (int) $n );
	}
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $s ) {
		return is_string( $s ) ? trim( strip_tags( $s ) ) : '';
	}
}
if ( ! function_exists( '__' ) ) {
	function __( $s, $d = null ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames
		return $s;
	}
}
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $tag, $value ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		return $value;
	}
}
if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		private $code;
		private $message;
		private $data;
		public function __construct( $code = '', $message = '', $data = '' ) {
			$this->code    = $code;
			$this->message = $message;
			$this->data    = $data;
		}
		public function get_error_code() {
			return $this->code;
		}
		public function get_error_message() {
			return $this->message;
		}
		public function get_error_data() {
			return $this->data;
		}
	}
}

if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $t ) {
		return $t instanceof WP_Error;
	}
}

spl_autoload_register(
	static function ( $class ) {
		if ( 'EM\\Core\\Helpers' === $class ) {
			eval(
				'namespace EM\\Core; class Helpers {
					public static function table( $n ) { return "wp_em_" . $n; }
					public static function now() { return "2026-01-01 00:00:00"; }
					public static function option( $k, $d = null ) { return $d; }
					public static function redirect_with_notice() {}
					public static function money( $n ) { return (string) $n; }
				}'
			);
		}
	}
);

require_once dirname( __DIR__ ) . '/includes/Support.php';

use EM\Ticket\Support;

function em_assert( $label, $cond ) {
	if ( ! $cond ) {
		fwrite( STDERR, "FAIL: {$label}\n" );
		exit( 1 );
	}
	echo "OK: {$label}\n";
}

// --- 1) Successful insert ---
$ok = Support::resolve_insert_outcome( true, null );
em_assert( 'successful insert → status=inserted', 'inserted' === $ok['status'] );
em_assert( 'successful insert → no fallback row', null === $ok['row'] );

// --- 2) Concurrent same renewal (insert fails, row exists for fixed key) ---
$event = Support::payment_event_id( 100, 5 );
$row   = (object) array(
	'id'               => 9,
	'payment_event_id' => $event,
	'support_until'    => '2026-07-01 00:00:00',
	'order_id'         => 100,
	'order_item_id'    => 5,
	'product_id'       => 55,
	'months'           => 6,
);
$concurrent = Support::resolve_insert_outcome( false, $row );
em_assert( 'concurrent → status=concurrent', 'concurrent' === $concurrent['status'] );
em_assert( 'concurrent → same support_until preserved', '2026-07-01 00:00:00' === $concurrent['row']->support_until );
em_assert( 'concurrent row validates for event', Support::is_valid_renewal_row( $row, $event ) );

// Re-processing same event must keep the stored until (not invent a new one).
$again = Support::resolve_insert_outcome( false, $row );
em_assert( 'replay concurrent keeps identical until', $again['row']->support_until === $row->support_until );

// --- 3) Real insert failure without a row ---
$failed = Support::resolve_insert_outcome( false, null );
em_assert( 'real failure → status=failed', 'failed' === $failed['status'] );
em_assert( 'real failure → no row', null === $failed['row'] );
em_assert( 'invalid empty row rejected', ! Support::is_valid_renewal_row( null, $event ) );
em_assert( 'invalid row missing until rejected', ! Support::is_valid_renewal_row( (object) array( 'payment_event_id' => $event ), $event ) );

// Event id stability (status-independent).
em_assert( 'payment_event_id stable', 'order_100_item_5' === $event );

echo "All apply_renewal insert outcome checks passed.\n";
exit( 0 );
