<?php
namespace EM\Core;

defined( 'ABSPATH' ) || exit;

class Helpers {
	public static function option( $key, $default = null ) {
		$value = get_option( 'em_' . $key, $default );
		return $value;
	}

	public static function update_option( $key, $value ) {
		return update_option( 'em_' . $key, $value );
	}

	public static function money( $amount ) {
		$label = self::option( 'currency_label', 'تومان' );
		return number_format_i18n( (float) $amount ) . ' ' . $label;
	}

	public static function now() {
		return current_time( 'mysql' );
	}

	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'em_' . $name;
	}

	public static function verify_nonce( $action = 'em_action' ) {
		$nonce = isset( $_REQUEST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ) : '';
		return wp_verify_nonce( $nonce, $action );
	}

	public static function redirect_with_notice( $url, $type, $message ) {
		$url = add_query_arg(
			array(
				'em_notice' => rawurlencode( $message ),
				'em_type'   => $type,
			),
			$url
		);
		wp_safe_redirect( $url );
		exit;
	}

	public static function product_types() {
		return array(
			'plugin' => __( 'پلاگین', 'em-core' ),
			'kit'    => __( 'کیت المنتور', 'em-core' ),
			'theme'  => __( 'قالب', 'em-core' ),
			'file'   => __( 'فایل', 'em-core' ),
			'pack'   => __( 'پک / باندل', 'em-core' ),
		);
	}
}
