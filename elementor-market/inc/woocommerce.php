<?php
/**
 * WooCommerce theme integrations — Figma UX v2.
 *
 * @package ElementorMarket
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function () {
		add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );
	}
);

add_filter(
	'loop_shop_columns',
	static function () {
		return 4;
	}
);

add_filter(
	'loop_shop_per_page',
	static function () {
		return 12;
	}
);

/**
 * Catalog filters: type / free|paid / bestsellers.
 */
add_action(
	'woocommerce_product_query',
	static function ( $q ) {
		if ( is_admin() ) {
			return;
		}

		$meta_query = (array) $q->get( 'meta_query' );

		if ( isset( $_GET['em_type'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$type = sanitize_key( wp_unslash( $_GET['em_type'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( $type ) {
				$meta_query[] = array(
					'key'   => '_em_product_type',
					'value' => $type,
				);
			}
		}

		if ( isset( $_GET['em_price'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$price = sanitize_key( wp_unslash( $_GET['em_price'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( 'free' === $price ) {
				$meta_query[] = array(
					'relation' => 'OR',
					array(
						'key'     => '_price',
						'value'   => array( '', '0' ),
						'compare' => 'IN',
					),
					array(
						'key'     => '_price',
						'value'   => 0,
						'compare' => '<=',
						'type'    => 'NUMERIC',
					),
				);
			} elseif ( 'paid' === $price ) {
				$meta_query[] = array(
					'key'     => '_price',
					'value'   => 0,
					'compare' => '>',
					'type'    => 'NUMERIC',
				);
			}
		}

		$q->set( 'meta_query', $meta_query );

		if ( isset( $_GET['em_sort'] ) && 'best' === sanitize_key( wp_unslash( $_GET['em_sort'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$q->set( 'orderby', 'meta_value_num' );
			$q->set( 'meta_key', 'total_sales' );
			$q->set( 'order', 'DESC' );
		}
	}
);

/**
 * Type badge on cards.
 */
add_action(
	'woocommerce_before_shop_loop_item_title',
	static function () {
		global $product;
		if ( ! $product ) {
			return;
		}
		$type  = get_post_meta( $product->get_id(), '_em_product_type', true );
		$types = class_exists( '\\EM\\Core\\Helpers' ) ? \EM\Core\Helpers::product_types() : array();
		if ( ! $type ) {
			return;
		}
		$label = $types[ $type ] ?? $type;
		echo '<span class="em-type-badge">' . esc_html( $label ) . '</span>';
	},
	5
);

/**
 * Vendor line under title.
 */
add_action(
	'woocommerce_after_shop_loop_item_title',
	static function () {
		global $product;
		if ( ! $product || ! function_exists( 'em_product_vendor_meta' ) ) {
			return;
		}
		$vendor = em_product_vendor_meta( $product->get_id() );
		echo '<div class="em-card-vendor">';
		echo '<span>' . esc_html( $vendor['name'] ) . '</span>';
		if ( ! empty( $vendor['verified'] ) || ! empty( $vendor['ultra'] ) ) {
			echo '<span class="em-verified" title="' . esc_attr__( 'طراح اولترا', 'elementor-market' ) . '" aria-label="' . esc_attr__( 'طراح اولترا', 'elementor-market' ) . '">✓</span>';
		}
		echo '</div>';
	},
	6
);

/**
 * Replace default loop add-to-cart with demo / free-download actions.
 */
remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
add_action(
	'woocommerce_after_shop_loop_item',
	static function () {
		global $product;
		if ( ! $product ) {
			return;
		}
		$id      = $product->get_id();
		$demo    = get_post_meta( $id, '_em_demo_url', true );
		$is_free = '' === $product->get_price() || 0.0 === (float) $product->get_price();
		echo '<div class="em-card-actions">';
		if ( $demo ) {
			echo '<a class="em-btn em-btn-soft em-btn-sm" href="' . esc_url( $demo ) . '" target="_blank" rel="noopener">' . esc_html__( 'مشاهده دمو', 'elementor-market' ) . '</a>';
		} else {
			echo '<a class="em-btn em-btn-soft em-btn-sm" href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html__( 'مشاهده', 'elementor-market' ) . '</a>';
		}
		if ( $is_free ) {
			$free_url = class_exists( 'EM\\Digital\\Download\\FreeGrants' )
				? \EM\Digital\Download\FreeGrants::claim_url( $id )
				: get_permalink( $id );
			echo '<a class="em-btn em-btn-success em-btn-sm" href="' . esc_url( $free_url ) . '">' . esc_html__( 'دانلود رایگان', 'elementor-market' ) . '</a>';
		}
		echo '</div>';
	},
	15
);

/**
 * Style cart / checkout wrappers.
 */
add_action(
	'woocommerce_before_cart',
	static function () {
		echo '<div class="em-cart-layout"><div class="em-cart-main">';
		$n = ( WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
		echo '<h1 class="em-cart-title">' . esc_html( sprintf( /* translators: %d item count */ __( 'سبد خرید شما (%d محصول)', 'elementor-market' ), $n ) ) . '</h1>';
	},
	5
);

add_action(
	'woocommerce_before_cart_collaterals',
	static function () {
		echo '</div><aside class="em-cart-summary">';
		echo '<h2>' . esc_html__( 'خلاصه پرداخت', 'elementor-market' ) . '</h2>';
	},
	1
);

add_action(
	'woocommerce_after_cart',
	static function () {
		echo '</aside></div>';
	},
	50
);

add_filter(
	'woocommerce_order_button_text',
	static function () {
		return __( 'پرداخت آنلاین و دریافت فایل', 'elementor-market' );
	}
);

add_filter(
	'woocommerce_product_single_add_to_cart_text',
	static function () {
		return __( 'افزودن به سبد', 'elementor-market' );
	}
);
