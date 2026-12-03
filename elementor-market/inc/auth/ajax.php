<?php
/**
 * Auth AJAX: send / verify OTP.
 *
 * @package ElementorMarket
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_ajax_nopriv_em_auth_send_otp', 'em_auth_ajax_send_otp' );
add_action( 'wp_ajax_em_auth_send_otp', 'em_auth_ajax_send_otp' );
add_action( 'wp_ajax_nopriv_em_auth_verify_otp', 'em_auth_ajax_verify_otp' );
add_action( 'wp_ajax_em_auth_verify_otp', 'em_auth_ajax_verify_otp' );

function em_auth_ajax_check_nonce() {
	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'em_auth' ) ) {
		wp_send_json_error(
			array(
				'code'    => 'nonce',
				'message' => __( 'نشست منقضی شده. صفحه را تازه کنید.', 'elementor-market' ),
			),
			403
		);
	}
}

function em_auth_ajax_send_otp() {
	em_auth_ajax_check_nonce();

	if ( is_user_logged_in() ) {
		wp_send_json_success(
			array(
				'redirect' => home_url( '/my-downloads/' ),
				'message'  => __( 'قبلاً وارد شده‌اید.', 'elementor-market' ),
			)
		);
	}

	$raw    = isset( $_POST['identifier'] ) ? wp_unslash( $_POST['identifier'] ) : '';
	$parsed = em_auth_parse_identifier( $raw );
	if ( is_wp_error( $parsed ) ) {
		wp_send_json_error(
			array(
				'code'    => $parsed->get_error_code(),
				'message' => $parsed->get_error_message(),
			),
			400
		);
	}

	$issued = em_auth_issue_otp( $parsed['channel'], $parsed['value'] );
	if ( is_wp_error( $issued ) ) {
		wp_send_json_error(
			array(
				'code'    => $issued->get_error_code(),
				'message' => $issued->get_error_message(),
			),
			400
		);
	}

	$mask = 'email' === $parsed['channel']
		? $parsed['value']
		: substr( $parsed['value'], 0, 4 ) . '***' . substr( $parsed['value'], -2 );

	wp_send_json_success(
		array(
			'channel'  => $parsed['channel'],
			'value'    => $parsed['value'],
			'mask'     => $mask,
			'expires'  => (int) $issued['expires'],
			'message'  => 'email' === $parsed['channel']
				? __( 'کد تأیید به ایمیل شما ارسال شد.', 'elementor-market' )
				: __( 'کد تأیید به موبایل شما ارسال شد.', 'elementor-market' ),
			'debug_code' => $issued['debug_code'] ?? null,
		)
	);
}

function em_auth_ajax_verify_otp() {
	em_auth_ajax_check_nonce();

	if ( is_user_logged_in() ) {
		wp_send_json_success(
			array(
				'redirect' => home_url( '/my-downloads/' ),
			)
		);
	}

	$raw    = isset( $_POST['identifier'] ) ? wp_unslash( $_POST['identifier'] ) : '';
	$code   = isset( $_POST['code'] ) ? wp_unslash( $_POST['code'] ) : '';
	$parsed = em_auth_parse_identifier( $raw );
	if ( is_wp_error( $parsed ) ) {
		wp_send_json_error(
			array(
				'code'    => $parsed->get_error_code(),
				'message' => $parsed->get_error_message(),
			),
			400
		);
	}

	$check = em_auth_verify_otp( $parsed['channel'], $parsed['value'], $code );
	if ( is_wp_error( $check ) ) {
		wp_send_json_error(
			array(
				'code'    => $check->get_error_code(),
				'message' => $check->get_error_message(),
			),
			400
		);
	}

	$user = em_auth_find_user( $parsed['channel'], $parsed['value'] );
	if ( ! $user ) {
		$user = em_auth_create_user( $parsed['channel'], $parsed['value'] );
		if ( is_wp_error( $user ) ) {
			wp_send_json_error(
				array(
					'code'    => $user->get_error_code(),
					'message' => $user->get_error_message(),
				),
				400
			);
		}
	}

	wp_set_current_user( $user->ID );
	wp_set_auth_cookie( $user->ID, true );
	do_action( 'wp_login', $user->user_login, $user );

	$redirect = isset( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : '';
	if ( ! $redirect || false !== strpos( $redirect, 'wp-login.php' ) ) {
		$redirect = home_url( '/my-downloads/' );
	}

	wp_send_json_success(
		array(
			'redirect' => $redirect,
			'message'  => __( 'ورود موفقیت‌آمیز بود.', 'elementor-market' ),
		)
	);
}
