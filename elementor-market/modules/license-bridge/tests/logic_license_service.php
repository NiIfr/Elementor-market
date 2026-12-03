<?php
/**
 * Pure logic checks for license key + domain rules (no WordPress DB).
 *
 * Run: php elementor-market/modules/license-bridge/tests/logic_license_service.php
 */

define( 'ABSPATH', __DIR__ . '/' );

if ( ! function_exists( 'absint' ) ) {
	function absint( $n ) {
		return abs( (int) $n );
	}
}
if ( ! function_exists( 'sanitize_title' ) ) {
	function sanitize_title( $s ) {
		$s = strtolower( trim( (string) $s ) );
		$s = preg_replace( '/[^a-z0-9\-]+/', '-', $s );
		return trim( $s, '-' );
	}
}
if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data ) {
		return json_encode( $data );
	}
}
if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		private $code;
		private $message;
		public function __construct( $code = '', $message = '' ) {
			$this->code    = $code;
			$this->message = $message;
		}
		public function get_error_code() {
			return $this->code;
		}
		public function get_error_message() {
			return $this->message;
		}
	}
}

spl_autoload_register(
	static function ( $class ) {
		if ( 'EM\\Core\\Helpers' === $class ) {
			eval(
				'namespace EM\\Core; class Helpers {
					public static function table( $n ) { return "wp_em_" . $n; }
					public static function now() { return "2026-01-01 00:00:00"; }
				}'
			);
		}
	}
);

require_once dirname( __DIR__ ) . '/includes/LicenseService.php';

use EM\LicenseBridge\LicenseService;

function em_assert( $label, $cond ) {
	if ( ! $cond ) {
		fwrite( STDERR, "FAIL: {$label}\n" );
		exit( 1 );
	}
	echo "OK: {$label}\n";
}

$key = LicenseService::generate_key();
em_assert( 'key has 4 chunks', 4 === count( explode( '-', $key ) ) );
em_assert( 'key charset avoids ambiguous chars', ! preg_match( '/[IO01]/', $key ) );

em_assert( 'normalize strips protocol www port path', 'shop.ir' === LicenseService::normalize_domain( 'https://WWW.Shop.ir:443/path' ) );
em_assert( 'normalize empty stays empty', '' === LicenseService::normalize_domain( '  ' ) );

$license = (object) array(
	'status'          => 'active',
	'product_slug'    => 'ava-theme',
	'max_activations' => 1,
	'activations'     => wp_json_encode(
		array(
			array(
				'domain'       => 'one.ir',
				'activated_at' => '2026-01-01T00:00:00+00:00',
			),
		)
	),
);
em_assert( 'activations decode', 1 === count( LicenseService::activations( $license ) ) );
em_assert( 'valid active license', LicenseService::is_valid( $license ) );
$license->status = 'revoked';
em_assert( 'revoked invalid', ! LicenseService::is_valid( $license ) );

echo "All license service logic checks passed.\n";
exit( 0 );
