<?php
namespace EM\Core\Commerce;

defined( 'ABSPATH' ) || exit;

class Bundles {
	public static function init() {
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'fields' ) );
		add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save' ) );
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'grant_bundle_access' ), 15 );
	}

	public static function fields() {
		global $post;
		$type = get_post_meta( $post->ID, '_em_product_type', true );
		echo '<div class="options_group show_if_simple">';
		woocommerce_wp_text_input(
			array(
				'id'          => '_em_bundle_ids',
				'label'       => __( 'شناسه محصولات باندل (با کاما)', 'em-core' ),
				'desc_tip'    => true,
				'description' => __( 'فقط برای نوع پک/باندل. مثال: 12,45,88', 'em-core' ),
			)
		);
		echo '</div>';
	}

	public static function save( $post_id ) {
		if ( isset( $_POST['_em_bundle_ids'] ) ) {
			$raw = sanitize_text_field( wp_unslash( $_POST['_em_bundle_ids'] ) );
			$ids = array_filter( array_map( 'absint', explode( ',', $raw ) ) );
			update_post_meta( $post_id, '_em_bundle_ids', implode( ',', $ids ) );
		}
	}

	public static function get_bundle_ids( $product_id ) {
		$raw = get_post_meta( $product_id, '_em_bundle_ids', true );
		if ( ! $raw ) {
			return array();
		}
		return array_filter( array_map( 'absint', explode( ',', $raw ) ) );
	}

	public static function grant_bundle_access( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		foreach ( $order->get_items() as $item ) {
			$product_id = $item->get_product_id();
			if ( 'pack' !== get_post_meta( $product_id, '_em_product_type', true ) ) {
				continue;
			}
			$ids = self::get_bundle_ids( $product_id );
			if ( empty( $ids ) ) {
				continue;
			}
			$existing = $order->get_meta( '_em_bundle_granted' );
			$existing = is_array( $existing ) ? $existing : array();
			$existing[ $product_id ] = $ids;
			$order->update_meta_data( '_em_bundle_granted', $existing );
		}
		$order->save();
	}
}
