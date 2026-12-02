<?php
namespace EM\Vendor\Frontend;

use EM\Vendor\Application\Repository;
use EM\Core\Helpers;

defined( 'ABSPATH' ) || exit;

class VendorProfile {
	public static function init() {
		add_filter( 'template_include', array( __CLASS__, 'template' ) );
		add_shortcode( 'em_vendor_profile', array( __CLASS__, 'shortcode' ) );
	}

	public static function template( $template ) {
		$slug = get_query_var( 'em_vendor_shop' );
		if ( ! $slug ) {
			return $template;
		}
		$custom = locate_template( array( 'vendor-profile.php' ) );
		if ( $custom ) {
			return $custom;
		}
		return EM_VENDOR_PATH . 'includes/Frontend/views/vendor-profile.php';
	}

	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'slug' => '' ), $atts );
		$slug = $atts['slug'] ?: get_query_var( 'em_vendor_shop' );
		if ( ! $slug ) {
			return '';
		}
		$vendor = Repository::get_vendor_by_slug( $slug );
		if ( ! $vendor ) {
			return '<div class="em-notice is-error">' . esc_html__( 'فروشگاه یافت نشد.', 'em-vendor' ) . '</div>';
		}

		$products = new \WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => 12,
				'meta_key'       => '_em_vendor_id',
				'meta_value'     => $vendor->user_id,
			)
		);

		ob_start();
		?>
		<section class="em-vendor-profile">
			<header class="em-panel">
				<h1>
					<?php echo esc_html( $vendor->shop_name ); ?>
					<?php if ( ! empty( $vendor->is_ultra ) ) : ?>
						<span class="em-verified" title="<?php esc_attr_e( 'طراح اولترا', 'em-vendor' ); ?>">✓</span>
						<span class="em-ultra-badge"><?php esc_html_e( 'طراح اولترا', 'em-vendor' ); ?></span>
					<?php endif; ?>
				</h1>
				<p><?php echo esc_html( $vendor->description ); ?></p>
				<p>
					<?php
					printf(
						esc_html__( 'امتیاز %1$s از %2$s رأی | فروش: %3$s', 'em-vendor' ),
						esc_html( $vendor->rating_avg ),
						esc_html( $vendor->rating_count ),
						esc_html( Helpers::money( $vendor->total_sales ) )
					);
					?>
				</p>
			</header>
			<div class="em-vendor-products">
				<?php if ( $products->have_posts() ) : ?>
					<ul class="products columns-3">
						<?php
						while ( $products->have_posts() ) {
							$products->the_post();
							wc_get_template_part( 'content', 'product' );
						}
						wp_reset_postdata();
						?>
					</ul>
				<?php else : ?>
					<p><?php esc_html_e( 'محصولی منتشر نشده است.', 'em-vendor' ); ?></p>
				<?php endif; ?>
			</div>
		</section>
		<?php
		return ob_get_clean();
	}
}
