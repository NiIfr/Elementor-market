<?php
namespace EM\LicenseBridge;

defined( 'ABSPATH' ) || exit;

class Hooks {
	public static function init() {
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'on_completed' ), 30 );
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'product_field' ) );
		add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save_product_field' ) );
		add_shortcode( 'em_my_licenses', array( __CLASS__, 'my_licenses' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'rest' ) );
	}

	public static function on_completed( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		Bridge::provider()->issue_for_order( $order );
		/**
		 * Fires after license bridge attempted issuance.
		 *
		 * @param \WC_Order $order Order.
		 */
		do_action( 'em_licenses_issued', $order );
	}

	public static function product_field() {
		woocommerce_wp_checkbox(
			array(
				'id'          => '_em_license_enabled',
				'label'       => __( 'نیاز به لایسنس', 'em-license-bridge' ),
				'description' => __( 'پس از اتصال پلاگین لایسنس، برای این محصول لایسنس صادر می‌شود.', 'em-license-bridge' ),
			)
		);
	}

	public static function save_product_field( $post_id ) {
		$value = isset( $_POST['_em_license_enabled'] ) ? 'yes' : 'no';
		update_post_meta( $post_id, '_em_license_enabled', 'yes' === $value ? 1 : 0 );
	}

	public static function my_licenses() {
		if ( ! is_user_logged_in() ) {
			return '<div class="em-notice is-info">' . esc_html__( 'وارد شوید.', 'em-license-bridge' ) . '</div>';
		}
		$licenses = Bridge::provider()->get_user_licenses( get_current_user_id() );
		if ( empty( $licenses ) ) {
			return '<div class="em-panel"><p>' . esc_html__( 'لایسنسی ثبت نشده یا پلاگین لایسنس هنوز متصل نیست.', 'em-license-bridge' ) . '</p></div>';
		}
		ob_start();
		echo '<div class="em-panel"><ul>';
		foreach ( $licenses as $license ) {
			$key   = is_array( $license ) ? ( $license['key'] ?? '' ) : (string) $license;
			$label = is_array( $license ) ? ( $license['label'] ?? $key ) : $key;
			echo '<li><code>' . esc_html( $key ) . '</code> — ' . esc_html( $label ) . '</li>';
		}
		echo '</ul></div>';
		return ob_get_clean();
	}

	public static function rest() {
		register_rest_route(
			'em/v1',
			'/license/validate',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => static function ( $request ) {
					$key     = sanitize_text_field( $request->get_param( 'key' ) );
					$context = array(
						'domain'     => sanitize_text_field( $request->get_param( 'domain' ) ),
						'product_id' => absint( $request->get_param( 'product_id' ) ),
					);
					$result = Bridge::provider()->validate( $key, $context );
					if ( is_wp_error( $result ) ) {
						return $result;
					}
					return rest_ensure_response( $result );
				},
			)
		);
	}
}
