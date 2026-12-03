<?php
/**
 * FarazSMS / IPPanel gateway for OTP and general SMS.
 *
 * Providers:
 * - ippanel → Edge API https://edge.ippanel.com/v1/api/send (فراز / آی‌پی‌پنل)
 * - faraz   → Faraz REST https://api.iranpayamak.com/ws/v1/sms/pattern
 *
 * @package ElementorMarket
 */

defined( 'ABSPATH' ) || exit;

/**
 * Convert 09xxxxxxxxx to E.164 (+989…).
 */
function em_sms_to_e164( $mobile ) {
	$mobile = em_auth_normalize_mobile( $mobile );
	if ( ! $mobile ) {
		return '';
	}
	return '+98' . substr( $mobile, 1 );
}

/**
 * SMS settings snapshot.
 *
 * @return array<string,mixed>
 */
function em_sms_settings() {
	$opt = static function ( $key, $default = '' ) {
		return class_exists( 'EM\\Core\\Helpers' ) ? \EM\Core\Helpers::option( $key, $default ) : $default;
	};

	return array(
		'enabled'      => (int) $opt( 'sms_enabled', 0 ),
		'provider'     => sanitize_key( (string) $opt( 'sms_provider', 'ippanel' ) ),
		'api_key'      => (string) $opt( 'sms_api_key', '' ),
		'line_number'  => (string) $opt( 'sms_line_number', '' ),
		'pattern_code' => (string) $opt( 'sms_pattern_code', '' ),
		'pattern_var'  => (string) $opt( 'sms_pattern_var', 'code' ),
	);
}

/**
 * Hook into theme OTP delivery.
 *
 * @param bool   $sent    Previous result.
 * @param string $mobile  Normalized 09…
 * @param string $message Plain message (unused for pattern).
 * @param string $code    OTP digits.
 */
function em_sms_filter_send( $sent, $mobile, $message = '', $code = '' ) {
	if ( $sent ) {
		return $sent;
	}

	$settings = em_sms_settings();
	if ( empty( $settings['enabled'] ) ) {
		return false;
	}

	$result = em_sms_send_otp( $mobile, (string) $code, $settings );
	return ! is_wp_error( $result );
}
if ( function_exists( 'add_filter' ) ) {
	add_filter( 'em_send_sms', 'em_sms_filter_send', 10, 4 );
}

/**
 * Send OTP via configured pattern.
 *
 * @param string               $mobile   09… or +98…
 * @param string               $code     OTP.
 * @param array<string,mixed>|null $settings Optional override.
 * @return true|\WP_Error
 */
function em_sms_send_otp( $mobile, $code, $settings = null ) {
	$settings = is_array( $settings ) ? $settings : em_sms_settings();

	if ( empty( $settings['api_key'] ) || empty( $settings['pattern_code'] ) || empty( $settings['line_number'] ) ) {
		return new WP_Error( 'sms_config', __( 'تنظیمات پیامک ناقص است (کلید API، خط، کد پترن).', 'elementor-market' ) );
	}

	$local = em_auth_normalize_mobile( $mobile );
	if ( ! $local ) {
		return new WP_Error( 'sms_mobile', __( 'شماره موبایل معتبر نیست.', 'elementor-market' ) );
	}

	$var = sanitize_key( $settings['pattern_var'] ? $settings['pattern_var'] : 'code' );
	if ( ! $var ) {
		$var = 'code';
	}

	$provider = $settings['provider'];
	if ( 'faraz' === $provider ) {
		return em_sms_send_faraz_pattern( $local, $code, $var, $settings );
	}

	return em_sms_send_ippanel_pattern( $local, $code, $var, $settings );
}

/**
 * IPPanel Edge pattern send (also used by many Faraz accounts).
 *
 * @return true|\WP_Error
 */
function em_sms_send_ippanel_pattern( $mobile09, $code, $var, $settings ) {
	$from = trim( (string) $settings['line_number'] );
	if ( 0 !== strpos( $from, '+' ) ) {
		// Accept 3000505 / 983000505 / +983000505.
		$digits = preg_replace( '/\D+/', '', $from );
		if ( 0 === strpos( $digits, '98' ) ) {
			$from = '+' . $digits;
		} else {
			$from = '+98' . $digits;
		}
	}

	$body = array(
		'sending_type' => 'pattern',
		'from_number'  => $from,
		'code'         => (string) $settings['pattern_code'],
		'recipients'   => array( em_sms_to_e164( $mobile09 ) ),
		'params'       => array(
			$var => (string) $code,
		),
	);

	$response = wp_remote_post(
		'https://edge.ippanel.com/v1/api/send',
		array(
			'timeout' => 20,
			'headers' => array(
				'Authorization' => (string) $settings['api_key'],
				'Content-Type'  => 'application/json',
				'Accept'        => 'application/json',
			),
			'body'    => wp_json_encode( $body ),
		)
	);

	return em_sms_parse_ippanel_response( $response );
}

/**
 * FarazSMS (iranpayamak) pattern API.
 *
 * @return true|\WP_Error
 */
function em_sms_send_faraz_pattern( $mobile09, $code, $var, $settings ) {
	$line = preg_replace( '/\D+/', '', (string) $settings['line_number'] );

	$body = array(
		'code'          => (string) $settings['pattern_code'],
		'recipient'     => $mobile09,
		'line_number'   => $line,
		'number_format' => 'english',
		'attributes'    => array(
			$var => (string) $code,
		),
	);

	$response = wp_remote_post(
		'https://api.iranpayamak.com/ws/v1/sms/pattern',
		array(
			'timeout' => 20,
			'headers' => array(
				'Api-Key'      => (string) $settings['api_key'],
				'Content-Type' => 'application/json',
				'Accept'       => 'application/json',
			),
			'body'    => wp_json_encode( $body ),
		)
	);

	return em_sms_parse_faraz_response( $response );
}

/**
 * @param array|\WP_Error $response wp_remote_post result.
 * @return true|\WP_Error
 */
function em_sms_parse_ippanel_response( $response ) {
	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'sms_http', $response->get_error_message() );
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	$raw  = (string) wp_remote_retrieve_body( $response );
	$data = json_decode( $raw, true );

	$ok = false;
	if ( is_array( $data ) ) {
		if ( isset( $data['meta']['status'] ) ) {
			$ok = (bool) $data['meta']['status'];
		} elseif ( isset( $data['status'] ) ) {
			$ok = (bool) $data['status'];
		} elseif ( $code >= 200 && $code < 300 && ! empty( $data['data'] ) ) {
			$ok = true;
		}
	}

	if ( $ok ) {
		return true;
	}

	$message = '';
	if ( is_array( $data ) ) {
		$message = (string) ( $data['meta']['message'] ?? $data['message'] ?? $data['error_message'] ?? '' );
	}
	if ( ! $message ) {
		$message = sprintf(
			/* translators: %d HTTP status */
			__( 'خطای درگاه پیامک (HTTP %d)', 'elementor-market' ),
			$code
		);
	}

	/**
	 * Fires when IPPanel/Faraz SMS send fails (for logging).
	 *
	 * @param string               $message Human message.
	 * @param array|\WP_Error|null $response Raw response.
	 */
	do_action( 'em_sms_send_failed', $message, $response );

	return new WP_Error( 'sms_failed', $message );
}

/**
 * @param array|\WP_Error $response wp_remote_post result.
 * @return true|\WP_Error
 */
function em_sms_parse_faraz_response( $response ) {
	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'sms_http', $response->get_error_message() );
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	$raw  = (string) wp_remote_retrieve_body( $response );
	$data = json_decode( $raw, true );

	if ( $code >= 200 && $code < 300 ) {
		return true;
	}

	$message = '';
	if ( is_array( $data ) ) {
		$message = (string) ( $data['message'] ?? $data['error'] ?? $data['meta']['message'] ?? '' );
		if ( ! $message && ! empty( $data['errors'] ) && is_array( $data['errors'] ) ) {
			$first = reset( $data['errors'] );
			if ( is_array( $first ) ) {
				$message = (string) reset( $first );
			} elseif ( is_string( $first ) ) {
				$message = $first;
			}
		}
	}
	if ( ! $message ) {
		$message = sprintf(
			/* translators: %d HTTP status */
			__( 'خطای فراز اس‌ام‌اس (HTTP %d)', 'elementor-market' ),
			$code
		);
	}

	do_action( 'em_sms_send_failed', $message, $response );

	return new WP_Error( 'sms_failed', $message );
}
