<?php
namespace EM\Digital\Frontend;

use EM\Core\Helpers;
use EM\Digital\Admin\Versions;

defined( 'ABSPATH' ) || exit;

class ProductDisplay {
	public static function init() {
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'meta' ), 25 );
	}

	public static function meta() {
		global $product;
		if ( ! $product ) {
			return;
		}
		$id   = $product->get_id();
		$type = get_post_meta( $id, '_em_product_type', true );
		$demo = get_post_meta( $id, '_em_demo_url', true );
		$ver  = Versions::current( $id );
		$types = Helpers::product_types();
		?>
		<div class="em-product-meta">
			<?php if ( $type ) : ?>
				<p><strong><?php esc_html_e( 'نوع:', 'em-digital' ); ?></strong> <?php echo esc_html( $types[ $type ] ?? $type ); ?></p>
			<?php endif; ?>
			<?php if ( $ver ) : ?>
				<p><strong><?php esc_html_e( 'نسخه:', 'em-digital' ); ?></strong> <?php echo esc_html( $ver->version ); ?></p>
				<p><strong><?php esc_html_e( 'سازگاری:', 'em-digital' ); ?></strong>
					WP <?php echo esc_html( $ver->wp_min ?: get_post_meta( $id, '_em_wp_min', true ) ?: '—' ); ?>
					| Elementor <?php echo esc_html( $ver->elementor_min ?: get_post_meta( $id, '_em_elementor_min', true ) ?: '—' ); ?>
					| PHP <?php echo esc_html( $ver->php_min ?: get_post_meta( $id, '_em_php_min', true ) ?: '—' ); ?>
				</p>
			<?php endif; ?>
			<?php if ( $demo ) : ?>
				<p><a class="em-btn em-btn-ghost" href="<?php echo esc_url( $demo ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'مشاهده دمو', 'em-digital' ); ?></a></p>
			<?php endif; ?>
		</div>
		<?php
	}
}
