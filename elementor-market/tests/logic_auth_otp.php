<?php
/**
 * Lightweight checks for OTP identifier helpers (no WordPress boot).
 *
 * Run: php elementor-market/tests/logic_auth_otp.php
 */

$root = dirname( __DIR__ );

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

if ( ! function_exists( 'is_email' ) ) {
	function is_email( $email ) {
		return (bool) filter_var( $email, FILTER_VALIDATE_EMAIL );
	}
}
if ( ! function_exists( 'sanitize_email' ) ) {
	function sanitize_email( $email ) {
		return strtolower( trim( $email ) );
	}
}
if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = null ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		return $text;
	}
}
if ( ! class_exists( 'WP_Error', false ) ) {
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
if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $thing ) {
		return $thing instanceof WP_Error;
	}
}

require_once $root . '/inc/auth/otp.php';

$fails = 0;
function assert_true( $cond, $label ) {
	global $fails;
	if ( $cond ) {
		echo "OK  $label\n";
	} else {
		echo "FAIL $label\n";
		$fails++;
	}
}

assert_true( '09123456789' === em_auth_normalize_mobile( '0912-345-6789' ), 'normalize dashed mobile' );
assert_true( '09123456789' === em_auth_normalize_mobile( '+98 912 345 6789' ), 'normalize +98 mobile' );
assert_true( '09123456789' === em_auth_normalize_mobile( '۹۱۲۳۴۵۶۷۸۹' ), 'normalize persian digits' );
assert_true( '' === em_auth_normalize_mobile( '12345' ), 'reject short number' );

$email = em_auth_parse_identifier( 'User@Example.COM' );
assert_true( ! is_wp_error( $email ) && 'email' === $email['channel'] && 'user@example.com' === $email['value'], 'parse email' );

$phone = em_auth_parse_identifier( '0912 345 6789' );
assert_true( ! is_wp_error( $phone ) && 'phone' === $phone['channel'] && '09123456789' === $phone['value'], 'parse phone' );

$bad = em_auth_parse_identifier( 'not-valid' );
assert_true( is_wp_error( $bad ), 'reject garbage identifier' );

$empty = em_auth_parse_identifier( '' );
assert_true( is_wp_error( $empty ), 'reject empty' );

require_once $root . '/inc/auth/sms-ippanel.php';
assert_true( '+989123456789' === em_sms_to_e164( '0912-345-6789' ), 'e164 from local mobile' );
assert_true( '' === em_sms_to_e164( 'bad' ), 'e164 rejects bad mobile' );

exit( $fails > 0 ? 1 : 0 );
