<?php
/**
 * Custom single product content — Figma glass marketplace layout.
 *
 * @package ElementorMarket
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! $product ) {
	return;
}

$id      = $product->get_id();
$type    = get_post_meta( $id, '_em_product_type', true );
$demo    = get_post_meta( $id, '_em_demo_url', true );
$version = get_post_meta( $id, '_em_current_version', true );
$types   = class_exists( 'EM\\Core\\Helpers' ) ? \EM\Core\Helpers::product_types() : array();
$vendor_id = class_exists( 'EM\\Core\\Commerce\\ProductTypes' ) ? \EM\Core\Commerce\ProductTypes::vendor_id_for_product( $id ) : (int) get_post_field( 'post_author', $id );
$vendor    = ( $vendor_id && class_exists( 'EM\\Vendor\\Application\\Repository' ) ) ? \EM\Vendor\Application\Repository::get_vendor_by_user( $vendor_id ) : null;
$rating    = $product->get_average_rating();
$count     = $product->get_rating_count();

do_action( 'woocommerce_before_single_product' );
?>
<div id="product-<?php the_ID(); ?>" <?php wc_product_class( 'em-product-layout', $product ); ?>>

	<aside class="em-buy-card">
		<div class="price"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>
		<?php woocommerce_template_single_add_to_cart(); ?>
		<?php if ( $demo ) : ?>
			<a class="em-btn em-btn-ghost" style="width:100%;color:#fff !important;border-color:rgba(255,255,255,.2);background:rgba(255,255,255,.06);" href="<?php echo esc_url( $demo ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'مشاهده پیش‌نمایش زنده', 'elementor-market' ); ?></a>
		<?php endif; ?>
		<p class="trust"><?php esc_html_e( 'تحویل آنی پس از پرداخت · پشتیبانی تیکتی', 'elementor-market' ); ?></p>

		<?php if ( $vendor ) : ?>
			<div class="em-seller-mini" style="background:rgba(255,255,255,.04);border-color:rgba(255,255,255,.08);color:#fff;margin-top:18px;">
				<strong><?php echo esc_html( $vendor->shop_name ); ?></strong>
				<div style="opacity:.75;font-size:.85rem;margin:6px 0 10px;"><?php esc_html_e( 'فروشنده تایید شده', 'elementor-market' ); ?></div>
				<a class="em-btn em-btn-soft" href="<?php echo esc_url( home_url( '/vendor/' . $vendor->shop_slug . '/' ) ); ?>"><?php esc_html_e( 'مشاهده فروشگاه طراح', 'elementor-market' ); ?></a>
			</div>
		<?php endif; ?>
	</aside>

	<div class="em-product-main">
		<div class="em-product-meta-row">
			<?php if ( $version ) : ?>
				<span class="em-tag is-dark">v<?php echo esc_html( $version ); ?></span>
			<?php endif; ?>
			<?php if ( $type && isset( $types[ $type ] ) ) : ?>
				<span class="em-tag is-accent"><?php echo esc_html( $types[ $type ] ); ?></span>
			<?php endif; ?>
			<?php if ( $rating ) : ?>
				<span class="em-tag is-soft">★ <?php echo esc_html( $rating ); ?> (<?php echo esc_html( $count ); ?>)</span>
			<?php endif; ?>
		</div>

		<h1 class="em-product-title"><?php the_title(); ?></h1>

		<div class="em-gallery-frame">
			<?php
			if ( has_post_thumbnail() ) {
				the_post_thumbnail( 'large' );
			} else {
				echo '<span style="color:#fff;opacity:.6;">' . esc_html__( 'پیش‌نمایش محصول', 'elementor-market' ) . '</span>';
			}
			?>
		</div>

		<div class="em-panel">
			<div class="em-tabs">
				<span class="is-active"><?php esc_html_e( 'ویژگی‌های کلیدی', 'elementor-market' ); ?></span>
				<a href="#tab-description"><?php esc_html_e( 'توضیحات', 'elementor-market' ); ?></a>
				<a href="#reviews"><?php esc_html_e( 'نظرات مشتریان', 'elementor-market' ); ?></a>
			</div>

			<div id="tab-description">
				<?php woocommerce_template_single_excerpt(); ?>
				<div class="em-entry-content"><?php the_content(); ?></div>
			</div>

			<div class="em-feature-grid">
				<div class="em-feature-item">
					<strong><?php esc_html_e( 'دانلود آنی', 'elementor-market' ); ?></strong>
					<span><?php esc_html_e( 'پس از خرید از پنل دانلود کنید.', 'elementor-market' ); ?></span>
				</div>
				<div class="em-feature-item">
					<strong><?php esc_html_e( 'RTL و فارسی', 'elementor-market' ); ?></strong>
					<span><?php esc_html_e( 'آماده برای پروژه‌های ایرانی.', 'elementor-market' ); ?></span>
				</div>
				<div class="em-feature-item">
					<strong><?php esc_html_e( 'سازگاری', 'elementor-market' ); ?></strong>
					<span>
						WP <?php echo esc_html( get_post_meta( $id, '_em_wp_min', true ) ?: '—' ); ?>
						· Elementor <?php echo esc_html( get_post_meta( $id, '_em_elementor_min', true ) ?: '—' ); ?>
					</span>
				</div>
				<div class="em-feature-item">
					<strong><?php esc_html_e( 'پشتیبانی تیکتی', 'elementor-market' ); ?></strong>
					<span><?php esc_html_e( 'ارتباط مستقیم با فروشنده یا دپارتمان فنی.', 'elementor-market' ); ?></span>
				</div>
			</div>
		</div>

		<div id="reviews" class="em-panel" style="margin-top:16px;">
			<?php comments_template(); ?>
		</div>
	</div>
</div>
<?php
do_action( 'woocommerce_after_single_product' );
