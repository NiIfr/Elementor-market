<?php
/**
 * Homepage — Figma «صفحه اصلی جدید».
 *
 * @package ElementorMarket
 */

defined( 'ABSPATH' ) || exit;
get_header();

$shop_url = em_shop_url();
$types    = class_exists( 'EM\\Core\\Helpers' ) ? \EM\Core\Helpers::product_types() : array(
	'theme'  => 'قالب وردپرس',
	'kit'    => 'کیت المنتور',
	'plugin' => 'افزونه',
	'file'   => 'فایل کاربردی',
	'pack'   => 'پک',
);

$type_order = array( 'theme', 'kit', 'plugin', 'file' );
$featured   = array();
$latest     = array();

if ( function_exists( 'wc_get_products' ) ) {
	$featured = wc_get_products(
		array(
			'status' => 'publish',
			'limit'  => 3,
			'orderby'=> 'date',
			'order'  => 'DESC',
		)
	);
	$latest = wc_get_products(
		array(
			'status' => 'publish',
			'limit'  => 8,
			'orderby'=> 'date',
			'order'  => 'DESC',
		)
	);
}

/**
 * Render a featured product card.
 *
 * @param WC_Product $product Product.
 * @param string     $size    large|compact.
 */
$render_card = static function ( $product, $size = 'compact' ) {
	if ( ! $product ) {
		return;
	}
	$id     = $product->get_id();
	$demo   = get_post_meta( $id, '_em_demo_url', true );
	$vendor = em_product_vendor_meta( $id );
	$link   = get_permalink( $id );
	$thumb  = get_the_post_thumbnail( $id, 'large' );
	?>
	<article class="em-feat-card em-feat-card--<?php echo esc_attr( $size ); ?>">
		<a class="em-feat-card__media" href="<?php echo esc_url( $link ); ?>">
			<?php
			if ( $thumb ) {
				echo $thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			} else {
				echo '<span class="em-media-placeholder" aria-hidden="true"></span>';
			}
			?>
		</a>
		<div class="em-feat-card__body">
			<h3 class="em-feat-card__title"><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h3>
			<div class="em-feat-card__vendor">
				<span><?php echo esc_html( $vendor['name'] ); ?></span>
				<?php if ( $vendor['verified'] || ! empty( $vendor['ultra'] ) ) : ?>
					<span class="em-verified" title="<?php esc_attr_e( 'طراح اولترا', 'elementor-market' ); ?>" aria-label="<?php esc_attr_e( 'طراح اولترا', 'elementor-market' ); ?>">✓</span>
				<?php endif; ?>
			</div>
			<div class="em-feat-card__foot">
				<span class="em-feat-card__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
				<?php if ( $demo ) : ?>
					<a class="em-btn em-btn-primary em-btn-sm" href="<?php echo esc_url( $demo ); ?>" target="_blank" rel="noopener">
						<?php esc_html_e( 'مشاهده دمو', 'elementor-market' ); ?>
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M14 5h5v5M19 5l-9 9M10 5H5v14h14v-5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
					</a>
				<?php else : ?>
					<a class="em-btn em-btn-primary em-btn-sm" href="<?php echo esc_url( $link ); ?>"><?php esc_html_e( 'مشاهده', 'elementor-market' ); ?></a>
				<?php endif; ?>
			</div>
		</div>
	</article>
	<?php
};
?>
<section class="em-home-hero">
	<div class="em-home-hero__inner">
		<h1><?php esc_html_e( 'قالب، کیت و افزونه برای پروژه بعدی‌ات', 'elementor-market' ); ?></h1>
		<p><?php esc_html_e( 'محصولات استاندارد از Weblabs و طراحان منتخب — با پیش‌نمایش زنده و دانلود آنی.', 'elementor-market' ); ?></p>

		<form class="em-hero-search" role="search" method="get" action="<?php echo esc_url( $shop_url ); ?>">
			<input type="search" name="s" placeholder="<?php esc_attr_e( 'جستجو بین قالب‌ها، کیت‌های المنتور، افزونه‌ها...', 'elementor-market' ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>" />
			<input type="hidden" name="post_type" value="product" />
			<button type="submit" class="em-btn em-btn-primary"><?php esc_html_e( 'جستجو', 'elementor-market' ); ?></button>
		</form>

		<div class="em-type-pills" role="list">
			<?php foreach ( $type_order as $key ) : ?>
				<?php if ( empty( $types[ $key ] ) ) { continue; } ?>
				<a role="listitem" href="<?php echo esc_url( em_shop_url( array( 'em_type' => $key ) ) ); ?>"><?php echo esc_html( $types[ $key ] ); ?></a>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<?php if ( ! empty( $featured ) ) : ?>
<section class="em-section em-featured-asym">
	<div class="em-featured-asym__grid">
		<div class="em-featured-asym__main">
			<?php $render_card( $featured[0], 'large' ); ?>
		</div>
		<div class="em-featured-asym__side">
			<?php
			if ( ! empty( $featured[1] ) ) {
				$render_card( $featured[1], 'compact' );
			}
			if ( ! empty( $featured[2] ) ) {
				$render_card( $featured[2], 'compact' );
			}
			?>
		</div>
	</div>
</section>
<?php endif; ?>

<section class="em-section">
	<header class="em-section-head">
		<div>
			<h2><?php esc_html_e( 'تازه‌های منتخب مارکت', 'elementor-market' ); ?></h2>
			<p><?php esc_html_e( 'جدیدترین آثار آماده برای پروژه‌های واقعی.', 'elementor-market' ); ?></p>
		</div>
		<a class="em-link-more" href="<?php echo esc_url( $shop_url ); ?>">
			<?php esc_html_e( 'مشاهده همه در فروشگاه', 'elementor-market' ); ?>
			<span aria-hidden="true">—</span>
		</a>
	</header>

	<?php if ( function_exists( 'woocommerce_product_loop' ) ) : ?>
		<?php echo do_shortcode( '[products limit="8" columns="4" orderby="date"]' ); ?>
	<?php elseif ( empty( $latest ) ) : ?>
		<div class="em-empty-soft">
			<p><?php esc_html_e( 'هنوز محصولی منتشر نشده. پس از اتصال ووکامرس، ویترین اینجا پر می‌شود.', 'elementor-market' ); ?></p>
			<a class="em-btn em-btn-ghost" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'رفتن به فروشگاه', 'elementor-market' ); ?></a>
		</div>
	<?php endif; ?>
</section>
<?php
get_footer();
