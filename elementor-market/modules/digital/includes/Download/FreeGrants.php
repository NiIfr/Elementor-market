<?php
namespace EM\Digital\Download;

use EM\Core\Helpers;

defined( 'ABSPATH' ) || exit;

/**
 * Idempotent free-product access grants (no order / no commission).
 */
class FreeGrants {
	public static function init() {
		add_action( 'admin_post_em_claim_free_download', array( __CLASS__, 'handle_claim' ) );
		add_action( 'admin_post_nopriv_em_claim_free_download', array( __CLASS__, 'handle_claim_login' ) );
	}

	public static function table() {
		return Helpers::table( 'free_grants' );
	}

	/**
	 * Whether the product is published and truly free.
	 *
	 * @param int|\WC_Product $product Product.
	 */
	public static function is_truly_free( $product ) {
		if ( is_numeric( $product ) ) {
			$product = function_exists( 'wc_get_product' ) ? wc_get_product( (int) $product ) : null;
		}
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return false;
		}
		if ( 'publish' !== get_post_status( $product->get_id() ) ) {
			return false;
		}
		$price = $product->get_price();
		return ( '' === $price || null === $price || (float) $price <= 0.0 );
	}

	public static function has_grant( $user_id, $product_id ) {
		global $wpdb;
		$id = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT id FROM ' . self::table() . ' WHERE user_id = %d AND product_id = %d LIMIT 1',
				absint( $user_id ),
				absint( $product_id )
			)
		);
		return (bool) $id;
	}

	/**
	 * Grant access once. Reclaim returns existing id — no duplicate, no commission.
	 *
	 * @param int $user_id    User ID.
	 * @param int $product_id Product ID.
	 * @return int|\WP_Error Grant ID.
	 */
	public static function grant( $user_id, $product_id ) {
		$user_id    = absint( $user_id );
		$product_id = absint( $product_id );

		if ( ! self::is_truly_free( $product_id ) ) {
			return new \WP_Error( 'not_free', __( 'این محصول برای دریافت رایگان واجد شرایط نیست.', 'em-digital' ) );
		}

		if ( self::has_grant( $user_id, $product_id ) ) {
			global $wpdb;
			return (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT id FROM ' . self::table() . ' WHERE user_id = %d AND product_id = %d LIMIT 1',
					$user_id,
					$product_id
				)
			);
		}

		global $wpdb;
		$inserted = $wpdb->insert(
			self::table(),
			array(
				'user_id'    => $user_id,
				'product_id' => $product_id,
				'created_at' => Helpers::now(),
			),
			array( '%d', '%d', '%s' )
		);

		if ( false === $inserted ) {
			// Unique race — re-read.
			if ( self::has_grant( $user_id, $product_id ) ) {
				return (int) $wpdb->get_var(
					$wpdb->prepare(
						'SELECT id FROM ' . self::table() . ' WHERE user_id = %d AND product_id = %d LIMIT 1',
						$user_id,
						$product_id
					)
				);
			}
			return new \WP_Error( 'grant_failed', __( 'ثبت دسترسی رایگان ناموفق بود.', 'em-digital' ) );
		}

		return (int) $wpdb->insert_id;
	}

	public static function for_user( $user_id, $limit = 50 ) {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table() . ' WHERE user_id = %d ORDER BY id DESC LIMIT %d',
				absint( $user_id ),
				$limit
			)
		);
	}

	public static function claim_url( $product_id ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action'     => 'em_claim_free_download',
					'product_id' => absint( $product_id ),
				),
				admin_url( 'admin-post.php' )
			),
			'em_claim_free_' . absint( $product_id )
		);
	}

	public static function handle_claim_login() {
		$product_id = isset( $_GET['product_id'] ) ? absint( $_GET['product_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		wp_safe_redirect( wp_login_url( self::claim_url( $product_id ) ) );
		exit;
	}

	public static function handle_claim() {
		if ( ! is_user_logged_in() ) {
			self::handle_claim_login();
		}
		$product_id = isset( $_REQUEST['product_id'] ) ? absint( $_REQUEST['product_id'] ) : 0;
		check_admin_referer( 'em_claim_free_' . $product_id );

		$result = self::grant( get_current_user_id(), $product_id );
		if ( is_wp_error( $result ) ) {
			Helpers::redirect_with_notice( get_permalink( $product_id ) ?: home_url( '/' ), 'error', $result->get_error_message() );
		}

		wp_safe_redirect( SecureDownload::url( $product_id ) );
		exit;
	}
}
