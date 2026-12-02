<?php
/**
 * WooCommerce wrapper — shop archive with Figma filter bar.
 *
 * @package ElementorMarket
 */

defined( 'ABSPATH' ) || exit;
get_header();

$shop_url   = em_shop_url();
$types      = class_exists( 'EM\\Core\\Helpers' ) ? \EM\Core\Helpers::product_types() : array(
	'theme'  => 'قالب وردپرس',
	'kit'    => 'کیت المنتور',
	'plugin' => 'افزونه',
	'file'   => 'فایل کاربردی',
	'pack'   => 'پک',
);
$cur_type   = isset( $_GET['em_type'] ) ? sanitize_key( wp_unslash( $_GET['em_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$cur_price  = isset( $_GET['em_price'] ) ? sanitize_key( wp_unslash( $_GET['em_price'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$cur_sort   = isset( $_GET['em_sort'] ) ? sanitize_key( wp_unslash( $_GET['em_sort'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$is_archive = ( function_exists( 'is_shop' ) && is_shop() ) || is_product_taxonomy() || is_search();
?>
<div class="em-store-wrap">
	<?php if ( $is_archive ) : ?>
		<section class="em-shop-toolbar">
			<div class="em-shop-toolbar__row">
				<div class="em-shop-toolbar__title">
					<h1><?php esc_html_e( 'فروشگاه محصولات', 'elementor-market' ); ?></h1>
					<a class="em-chip <?php echo '' === $cur_type ? 'is-accent' : ''; ?>" href="<?php echo esc_url( em_shop_url( array_filter( array( 'em_price' => $cur_price, 'em_sort' => $cur_sort ) ) ) ); ?>"><?php esc_html_e( 'همه', 'elementor-market' ); ?></a>
				</div>
				<div class="em-type-pills em-type-pills--shop" role="list">
					<?php foreach ( $types as $key => $label ) : ?>
						<a role="listitem" class="<?php echo $cur_type === $key ? 'is-active' : ''; ?>" href="<?php echo esc_url( em_shop_url( array_filter( array( 'em_type' => $key, 'em_price' => $cur_price, 'em_sort' => $cur_sort ) ) ) ); ?>"><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="em-shop-toolbar__filters">
				<a class="em-chip <?php echo ( '' === $cur_price && 'best' !== $cur_sort ) ? 'is-dark' : ''; ?>" href="<?php echo esc_url( em_shop_url( array_filter( array( 'em_type' => $cur_type ) ) ) ); ?>"><?php esc_html_e( 'همه', 'elementor-market' ); ?></a>
				<a class="em-chip <?php echo 'free' === $cur_price ? 'is-dark' : ''; ?>" href="<?php echo esc_url( em_shop_url( array_filter( array( 'em_type' => $cur_type, 'em_price' => 'free' ) ) ) ); ?>"><?php esc_html_e( 'رایگان', 'elementor-market' ); ?></a>
				<a class="em-chip <?php echo 'paid' === $cur_price ? 'is-dark' : ''; ?>" href="<?php echo esc_url( em_shop_url( array_filter( array( 'em_type' => $cur_type, 'em_price' => 'paid' ) ) ) ); ?>"><?php esc_html_e( 'پولی', 'elementor-market' ); ?></a>
				<a class="em-chip <?php echo 'best' === $cur_sort ? 'is-dark' : ''; ?>" href="<?php echo esc_url( em_shop_url( array_filter( array( 'em_type' => $cur_type, 'em_price' => $cur_price, 'em_sort' => 'best' ) ) ) ); ?>"><?php esc_html_e( 'پرفروش‌ترین', 'elementor-market' ); ?></a>
			</div>
		</section>
	<?php endif; ?>

	<div class="em-woo-content">
		<?php woocommerce_content(); ?>
	</div>
</div>
<?php
get_footer();
