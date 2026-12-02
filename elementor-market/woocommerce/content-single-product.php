<?php
/**
 * Single product — Figma «صفحه محصول پولی و رایگان».
 *
 * @package ElementorMarket
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! $product instanceof WC_Product ) {
	return;
}

$id        = $product->get_id();
$type      = get_post_meta( $id, '_em_product_type', true );
$demo      = get_post_meta( $id, '_em_demo_url', true );
$version   = get_post_meta( $id, '_em_current_version', true );
$wp_min    = get_post_meta( $id, '_em_wp_min', true );
$el_min    = get_post_meta( $id, '_em_elementor_min', true );
$updated   = get_post_meta( $id, '_em_last_update', true );
$support   = get_post_meta( $id, '_em_support_label', true ) ?: __( '۶ ماه پشتیبانی مستقیم', 'elementor-market' );
$license   = get_post_meta( $id, '_em_license_label', true ) ?: __( 'استفاده دائمی روی یک دامنه فعال', 'elementor-market' );
$types     = class_exists( 'EM\\Core\\Helpers' ) ? \EM\Core\Helpers::product_types() : array();
$vendor    = em_product_vendor_meta( $id );
$is_free   = $product->is_type( 'simple' ) && ( '' === $product->get_price() || 0.0 === (float) $product->get_price() );
$gallery   = $product->get_gallery_image_ids();
$type_label = ( $type && isset( $types[ $type ] ) ) ? $types[ $type ] : __( 'محصول', 'elementor-market' );

do_action( 'woocommerce_before_single_product' );

if ( post_password_required() ) {
	echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}
?>
<div id="product-<?php the_ID(); ?>" <?php wc_product_class( 'em-product-v2', $product ); ?>>

	<nav class="em-breadcrumb" aria-label="<?php esc_attr_e( 'مسیر صفحه', 'elementor-market' ); ?>">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'خانه', 'elementor-market' ); ?></a>
		<span>/</span>
		<a href="<?php echo esc_url( em_shop_url( $type ? array( 'em_type' => $type ) : array() ) ); ?>"><?php echo esc_html( $type_label ); ?></a>
		<span>/</span>
		<span><?php the_title(); ?></span>
	</nav>

	<div class="em-product-v2__grid">
		<div class="em-product-v2__media">
			<div class="em-gallery-main">
				<?php
				if ( has_post_thumbnail() ) {
					the_post_thumbnail( 'large' );
				} else {
					echo '<span class="em-media-placeholder" aria-hidden="true"></span>';
				}
				?>
			</div>
			<?php if ( $gallery || has_post_thumbnail() ) : ?>
				<div class="em-gallery-thumbs" role="list">
					<?php if ( has_post_thumbnail() ) : ?>
						<button type="button" class="is-active" role="listitem"><?php echo get_the_post_thumbnail( $id, 'thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
					<?php endif; ?>
					<?php foreach ( array_slice( $gallery, 0, 4 ) as $img_id ) : ?>
						<button type="button" role="listitem"><?php echo wp_get_attachment_image( $img_id, 'thumbnail' ); ?></button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<aside class="em-buybox">
			<h1 class="em-buybox__title"><?php the_title(); ?></h1>
			<div class="em-buybox__vendor">
				<span><?php echo esc_html( $vendor['name'] ); ?></span>
				<?php if ( $vendor['verified'] || ! empty( $vendor['ultra'] ) ) : ?>
					<span class="em-verified" title="<?php esc_attr_e( 'طراح اولترا', 'elementor-market' ); ?>" aria-label="<?php esc_attr_e( 'طراح اولترا', 'elementor-market' ); ?>">✓</span>
				<?php endif; ?>
				<?php if ( ! empty( $vendor['ultra'] ) ) : ?>
					<span class="em-ultra-badge"><?php esc_html_e( 'طراح اولترا', 'elementor-market' ); ?></span>
				<?php endif; ?>
			</div>

			<div class="em-buybox__price <?php echo $is_free ? 'is-free' : ''; ?>">
				<?php
				if ( $is_free ) {
					esc_html_e( 'رایگان', 'elementor-market' );
				} else {
					echo wp_kses_post( $product->get_price_html() );
				}
				?>
			</div>

			<div class="em-buybox__actions">
				<?php if ( $is_free ) : ?>
					<?php if ( class_exists( 'EM\\Digital\\Download\\FreeGrants' ) ) : ?>
						<a class="em-btn em-btn-success" href="<?php echo esc_url( \EM\Digital\Download\FreeGrants::claim_url( $id ) ); ?>">
							<?php esc_html_e( 'دانلود رایگان', 'elementor-market' ); ?>
						</a>
					<?php else : ?>
						<a class="em-btn em-btn-success" href="<?php echo esc_url( home_url( '/my-downloads/' ) ); ?>">
							<?php esc_html_e( 'دانلود رایگان', 'elementor-market' ); ?>
						</a>
					<?php endif; ?>
				<?php else : ?>
					<?php woocommerce_template_single_add_to_cart(); ?>
				<?php endif; ?>
				<?php if ( $demo ) : ?>
					<a class="em-btn em-btn-ghost" href="<?php echo esc_url( $demo ); ?>" target="_blank" rel="noopener">
						<?php esc_html_e( 'مشاهده دمو', 'elementor-market' ); ?>
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M14 5h5v5M19 5l-9 9M10 5H5v14h14v-5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
					</a>
				<?php endif; ?>
			</div>

			<div class="em-spec-grid">
				<div>
					<span class="label"><?php esc_html_e( 'سازگاری', 'elementor-market' ); ?></span>
					<strong>
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: Elementor version 2: WP version */
								__( 'المنتور %1$s و وردپرس %2$s', 'elementor-market' ),
								$el_min ? $el_min . '+' : '—',
								$wp_min ? $wp_min : '—'
							)
						);
						?>
					</strong>
				</div>
				<div>
					<span class="label"><?php esc_html_e( 'نسخه فعلی', 'elementor-market' ); ?></span>
					<strong><?php echo esc_html( $version ? 'v' . $version : '—' ); ?></strong>
				</div>
				<div>
					<span class="label"><?php esc_html_e( 'آخرین به‌روزرسانی', 'elementor-market' ); ?></span>
					<strong><?php echo esc_html( $updated ?: get_the_modified_date( 'Y/m/d' ) ); ?></strong>
				</div>
				<div>
					<span class="label"><?php esc_html_e( 'پشتیبانی', 'elementor-market' ); ?></span>
					<strong><?php echo esc_html( $support ); ?></strong>
				</div>
				<div class="em-spec-grid__wide">
					<span class="label"><?php esc_html_e( 'لایسنس', 'elementor-market' ); ?></span>
					<strong><?php echo esc_html( $license ); ?></strong>
				</div>
			</div>
		</aside>
	</div>

	<section class="em-product-desc">
		<h2><?php esc_html_e( 'محتویات فایل و توضیحات', 'elementor-market' ); ?></h2>
		<div class="em-entry-content">
			<?php woocommerce_template_single_excerpt(); ?>
			<?php the_content(); ?>
		</div>
		<div class="em-feature-strip">
			<div class="em-feature-item">
				<strong><?php esc_html_e( 'دانلود آنی', 'elementor-market' ); ?></strong>
				<span><?php esc_html_e( 'پس از خرید از پنل دانلود کنید.', 'elementor-market' ); ?></span>
			</div>
			<div class="em-feature-item">
				<strong><?php esc_html_e( 'ویدیو و PDF فارسی', 'elementor-market' ); ?></strong>
				<span><?php esc_html_e( 'راهنمای نصب همراه محصول.', 'elementor-market' ); ?></span>
			</div>
			<div class="em-feature-item">
				<strong><?php esc_html_e( 'تنظیم‌شده برای راست‌چین', 'elementor-market' ); ?></strong>
				<span><?php esc_html_e( 'آماده برای پروژه‌های ایرانی.', 'elementor-market' ); ?></span>
			</div>
		</div>
	</section>

	<section id="reviews" class="em-product-reviews">
		<?php comments_template(); ?>
	</section>
</div>
<?php
do_action( 'woocommerce_after_single_product' );
