<?php
/**
 * OTP helpers: normalize identifier, issue/verify codes, rate limits.
 *
 * @package ElementorMarket
 */

defined( 'ABSPATH' ) || exit;

/**
 * Convert Persian/Arabic digits to Latin.
 */
function em_auth_latin_digits( $value ) {
	$map = array(
		'۰' => '0',
		'۱' => '1',
		'۲' => '2',
		'۳' => '3',
		'۴' => '4',
		'۵' => '5',
		'۶' => '6',
		'۷' => '7',
		'۸' => '8',
		'۹' => '9',
		'٠' => '0',
		'١' => '1',
		'٢' => '2',
		'٣' => '3',
		'٤' => '4',
		'٥' => '5',
		'٦' => '6',
		'٧' => '7',
		'٨' => '8',
		'٩' => '9',
	);
	return strtr( (string) $value, $map );
}

/**
 * Normalize Iranian mobile to 09xxxxxxxxx or empty.
 */
function em_auth_normalize_mobile( $value ) {
	$digits = preg_replace( '/\D+/', '', em_auth_latin_digits( $value ) );
	if ( 0 === strpos( $digits, '0098' ) ) {
		$digits = substr( $digits, 4 );
	} elseif ( 0 === strpos( $digits, '98' ) && 12 === strlen( $digits ) ) {
		$digits = substr( $digits, 2 );
	}
	if ( 10 === strlen( $digits ) && '9' === $digits[0] ) {
		$digits = '0' . $digits;
	}
	return preg_match( '/^09\d{9}$/', $digits ) ? $digits : '';
}

/**
 * Detect channel + normalized value from free-text identifier.
 *
 * @return array{channel:string,value:string}|\WP_Error
 */
function em_auth_parse_identifier( $raw ) {
	$raw = trim( (string) $raw );
	if ( '' === $raw ) {
		return new WP_Error( 'empty', __( 'ایمیل یا شماره موبایل را وارد کنید.', 'elementor-market' ) );
	}

	if ( is_email( $raw ) ) {
		return array(
			'channel' => 'email',
			'value'   => strtolower( sanitize_email( $raw ) ),
		);
	}

	$mobile = em_auth_normalize_mobile( $raw );
	if ( $mobile ) {
		return array(
			'channel' => 'phone',
			'value'   => $mobile,
		);
	}

	return new WP_Error( 'invalid', __( 'فرمت ایمیل یا موبایل معتبر نیست.', 'elementor-market' ) );
}

function em_auth_otp_ttl() {
	return max( 60, (int) apply_filters( 'em_auth_otp_ttl', 300 ) );
}

function em_auth_otp_length() {
	return 6;
}

function em_auth_client_ip() {
	return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
}

function em_auth_rate_key( $bucket ) {
	return 'em_auth_rl_' . md5( $bucket );
}

function em_auth_rate_exceeded( $bucket, $max ) {
	$hits = get_transient( em_auth_rate_key( $bucket ) );
	return is_array( $hits ) && (int) $hits['count'] >= (int) $max;
}

function em_auth_rate_hit( $bucket, $window ) {
	$key  = em_auth_rate_key( $bucket );
	$hits = get_transient( $key );
	if ( ! is_array( $hits ) || (int) $hits['until'] <= time() ) {
		$hits = array(
			'count' => 0,
			'until' => time() + (int) $window,
		);
	}
	$hits['count']++;
	set_transient( $key, $hits, max( 1, (int) $hits['until'] - time() ) );
}

function em_auth_otp_storage_key( $channel, $value ) {
	return 'em_otp_' . md5( $channel . '|' . $value );
}

/**
 * @return array{code:string,expires:int}|\WP_Error
 */
function em_auth_issue_otp( $channel, $value ) {
	$ip = em_auth_client_ip();

	if ( em_auth_rate_exceeded( 'id:' . $channel . ':' . $value, 5 ) ) {
		return new WP_Error( 'rate_id', __( 'تعداد ارسال برای این شناسه زیاد است. کمی بعد دوباره تلاش کنید.', 'elementor-market' ) );
	}
	if ( $ip && em_auth_rate_exceeded( 'ip:' . $ip, 15 ) ) {
		return new WP_Error( 'rate_ip', __( 'تعداد درخواست از این شبکه زیاد است. کمی بعد دوباره تلاش کنید.', 'elementor-market' ) );
	}

	$code = '';
	$len  = em_auth_otp_length();
	for ( $i = 0; $i < $len; $i++ ) {
		$code .= (string) random_int( 0, 9 );
	}

	$payload = array(
		'hash'    => wp_hash_password( $code ),
		'expires' => time() + em_auth_otp_ttl(),
		'tries'   => 0,
		'channel' => $channel,
		'value'   => $value,
	);
	set_transient( em_auth_otp_storage_key( $channel, $value ), $payload, em_auth_otp_ttl() );

	em_auth_rate_hit( 'id:' . $channel . ':' . $value, HOUR_IN_SECONDS );
	if ( $ip ) {
		em_auth_rate_hit( 'ip:' . $ip, HOUR_IN_SECONDS );
	}

	$sent = em_auth_deliver_otp( $channel, $value, $code );
	if ( is_wp_error( $sent ) ) {
		delete_transient( em_auth_otp_storage_key( $channel, $value ) );
		return $sent;
	}

	$result = array(
		'expires' => $payload['expires'],
	);

	if ( defined( 'EM_OTP_DEBUG' ) && EM_OTP_DEBUG ) {
		$result['debug_code'] = $code;
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		error_log( '[EM_OTP_DEBUG] ' . $channel . ':' . $value . ' => ' . $code );
	}

	return $result;
}

/**
 * @return true|\WP_Error
 */
function em_auth_deliver_otp( $channel, $value, $code ) {
	$message = sprintf(
		/* translators: %s OTP code */
		__( 'کد ورود المنتور مارکت: %s', 'elementor-market' ),
		$code
	);

	if ( 'email' === $channel ) {
		$subject = __( 'کد ورود المنتور مارکت', 'elementor-market' );
		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
		$ok      = wp_mail( $value, $subject, $message, $headers );
		if ( ! $ok && ! ( defined( 'EM_OTP_DEBUG' ) && EM_OTP_DEBUG ) ) {
			return new WP_Error( 'mail_failed', __( 'ارسال ایمیل ناموفق بود. بعداً دوباره تلاش کنید.', 'elementor-market' ) );
		}
		return true;
	}

	// Phone / SMS.
	$sms_enabled = (int) ( class_exists( 'EM\\Core\\Helpers' ) ? \EM\Core\Helpers::option( 'sms_enabled', 0 ) : 0 );

	if ( ! $sms_enabled ) {
		if ( defined( 'EM_OTP_DEBUG' ) && EM_OTP_DEBUG ) {
			return true;
		}
		return new WP_Error(
			'sms_disabled',
			__( 'ورود با موبایل فعلاً فعال نیست. از ایمیل استفاده کنید یا پیامک را در تنظیمات مارکت فعال کنید.', 'elementor-market' )
		);
	}

	if ( function_exists( 'em_sms_send_otp' ) ) {
		$gateway = em_sms_send_otp( $value, $code );
		if ( ! is_wp_error( $gateway ) ) {
			return true;
		}
		if ( defined( 'EM_OTP_DEBUG' ) && EM_OTP_DEBUG ) {
			return true;
		}
		return $gateway;
	}

	/**
	 * Deliver SMS. Return true on success.
	 *
	 * @param bool   $sent    Default false.
	 * @param string $mobile  Normalized mobile.
	 * @param string $message Message body.
	 * @param string $code    Raw OTP.
	 */
	$sent = apply_filters( 'em_send_sms', false, $value, $message, $code );

	if ( $sent ) {
		return true;
	}

	if ( defined( 'EM_OTP_DEBUG' ) && EM_OTP_DEBUG ) {
		return true;
	}

	return new WP_Error(
		'sms_failed',
		__( 'ارسال پیامک ناموفق بود. درگاه پیامک را بررسی کنید یا با ایمیل وارد شوید.', 'elementor-market' )
	);
}

/**
 * @return true|\WP_Error
 */
function em_auth_verify_otp( $channel, $value, $code ) {
	$code = em_auth_latin_digits( preg_replace( '/\s+/', '', (string) $code ) );
	if ( ! preg_match( '/^\d{4,8}$/', $code ) ) {
		return new WP_Error( 'bad_code', __( 'کد واردشده معتبر نیست.', 'elementor-market' ) );
	}

	$key  = em_auth_otp_storage_key( $channel, $value );
	$data = get_transient( $key );
	if ( ! is_array( $data ) || empty( $data['hash'] ) ) {
		return new WP_Error( 'expired', __( 'کد منقضی شده یا یافت نشد. دوباره ارسال کنید.', 'elementor-market' ) );
	}

	if ( ! empty( $data['expires'] ) && time() > (int) $data['expires'] ) {
		delete_transient( $key );
		return new WP_Error( 'expired', __( 'کد منقضی شده است. دوباره ارسال کنید.', 'elementor-market' ) );
	}

	$tries = (int) ( $data['tries'] ?? 0 );
	if ( $tries >= 5 ) {
		delete_transient( $key );
		return new WP_Error( 'locked', __( 'تعداد تلاش اشتباه زیاد بود. کد جدید بگیرید.', 'elementor-market' ) );
	}

	if ( ! wp_check_password( $code, $data['hash'] ) ) {
		$data['tries'] = $tries + 1;
		set_transient( $key, $data, max( 1, (int) $data['expires'] - time() ) );
		return new WP_Error( 'mismatch', __( 'کد اشتباه است.', 'elementor-market' ) );
	}

	delete_transient( $key );
	return true;
}

/**
 * @return \WP_User|false
 */
function em_auth_find_user( $channel, $value ) {
	if ( 'email' === $channel ) {
		$user = get_user_by( 'email', $value );
		return $user ?: false;
	}

	$users = get_users(
		array(
			'meta_key'   => 'em_mobile',
			'meta_value' => $value,
			'number'     => 1,
			'count_total'=> false,
		)
	);
	return $users ? $users[0] : false;
}

/**
 * Create customer for a verified identifier.
 *
 * @return \WP_User|\WP_Error
 */
function em_auth_create_user( $channel, $value ) {
	if ( 'email' === $channel ) {
		$local = sanitize_user( current( explode( '@', $value ) ), true );
		if ( ! $local ) {
			$local = 'user';
		}
		$login = $local;
		$i     = 1;
		while ( username_exists( $login ) ) {
			$login = $local . $i;
			$i++;
		}
		$user_id = wp_insert_user(
			array(
				'user_login'   => $login,
				'user_email'   => $value,
				'user_pass'    => wp_generate_password( 24 ),
				'display_name' => $local,
				'role'         => 'customer',
			)
		);
	} else {
		$login = 'm' . $value;
		if ( username_exists( $login ) ) {
			$login = 'm' . $value . wp_generate_password( 4, false, false );
		}
		$email = $value . '@phone.elementor-market.local';
		$user_id = wp_insert_user(
			array(
				'user_login'   => $login,
				'user_email'   => $email,
				'user_pass'    => wp_generate_password( 24 ),
				'display_name' => $value,
				'role'         => 'customer',
			)
		);
	}

	if ( is_wp_error( $user_id ) ) {
		return $user_id;
	}

	if ( 'phone' === $channel ) {
		update_user_meta( $user_id, 'em_mobile', $value );
	}

	return get_user_by( 'id', $user_id );
}
