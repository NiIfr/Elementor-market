<?php
namespace EM\Digital\Download;

use EM\Core\Helpers;
use EM\Core\Reviews\Reviews;
use EM\Digital\Admin\Versions;
use EM\Core\Commerce\Bundles;

defined( 'ABSPATH' ) || exit;

class SecureDownload {
	public static function init() {
		add_action( 'init', array( __CLASS__, 'endpoint' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle' ) );
	}

	public static function endpoint() {
		add_rewrite_rule( '^em-download/([0-9]+)/?', 'index.php?em_download_product=$matches[1]', 'top' );
		add_rewrite_tag( '%em_download_product%', '([0-9]+)' );
	}

	public static function url( $product_id ) {
		return home_url( '/em-download/' . absint( $product_id ) . '/' );
	}

	public static function user_can_download( $user_id, $product_id ) {
		if ( user_can( $user_id, 'manage_woocommerce' ) ) {
			return true;
		}
		if ( Reviews::user_purchased_product( $user_id, $product_id ) ) {
			return true;
		}
		if ( class_exists( __NAMESPACE__ . '\\FreeGrants' ) && FreeGrants::has_grant( $user_id, $product_id ) ) {
			return true;
		}

		// Bundle access: purchased a pack containing this product.
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return false;
		}
		$orders = wc_get_orders(
			array(
				'customer_id' => $user_id,
				'status'      => array( 'wc-completed', 'wc-processing' ),
				'limit'       => 50,
			)
		);
		foreach ( $orders as $order ) {
			$granted = $order->get_meta( '_em_bundle_granted' );
			if ( ! is_array( $granted ) ) {
				continue;
			}
			foreach ( $granted as $ids ) {
				if ( in_array( (int) $product_id, array_map( 'intval', (array) $ids ), true ) ) {
					return true;
				}
			}
		}
		return false;
	}

	public static function handle() {
		$product_id = absint( get_query_var( 'em_download_product' ) );
		if ( ! $product_id ) {
			return;
		}

		if ( ! is_user_logged_in() ) {
			auth_redirect();
			exit;
		}

		$user_id = get_current_user_id();
		if ( ! self::user_can_download( $user_id, $product_id ) ) {
			wp_die( esc_html__( 'اجازه دانلود این محصول را ندارید.', 'em-digital' ), 403 );
		}

		$version = Versions::current( $product_id );
		$file    = null;
		$path    = null;

		if ( $version && $version->file_id ) {
			$path = get_attached_file( (int) $version->file_id );
		} elseif ( $version && $version->file_url ) {
			$file = $version->file_url;
		} else {
			// Fallback to Woo downloadable files.
			$product = wc_get_product( $product_id );
			if ( $product && $product->is_downloadable() ) {
				$downloads = $product->get_downloads();
				$first     = reset( $downloads );
				if ( $first ) {
					$file = $first->get_file();
				}
			}
		}

		global $wpdb;
		$wpdb->insert(
			Helpers::table( 'download_logs' ),
			array(
				'user_id'    => $user_id,
				'product_id' => $product_id,
				'version'    => $version->version ?? null,
				'ip'         => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : null,
				'user_agent' => isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 255 ) : null,
				'created_at' => Helpers::now(),
			)
		);

		if ( $path && file_exists( $path ) ) {
			nocache_headers();
			header( 'Content-Type: application/octet-stream' );
			header( 'Content-Disposition: attachment; filename="' . basename( $path ) . '"' );
			header( 'Content-Length: ' . filesize( $path ) );
			readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			exit;
		}

		if ( $file ) {
			wp_redirect( esc_url_raw( $file ) );
			exit;
		}

		wp_die( esc_html__( 'فایل دانلود در دسترس نیست.', 'em-digital' ) );
	}
}
