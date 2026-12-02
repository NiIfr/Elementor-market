<?php
/**
 * Storefront site header — Figma UX v2.
 *
 * @package ElementorMarket
 */

defined( 'ABSPATH' ) || exit;

$shop_url  = em_shop_url();
$free_url  = em_free_shop_url();
$cart_count = ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
$is_shop   = function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() );
$is_free   = $is_shop && isset( $_GET['em_price'] ) && 'free' === sanitize_key( wp_unslash( $_GET['em_price'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$account   = is_user_logged_in() ? home_url( '/my-downloads/' ) : home_url( '/register/' );
$compact   = is_product() || ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() ) );
?>
<header class="em-site-header<?php echo $compact ? ' is-compact' : ''; ?>">
	<div class="em-site-header__inner">
		<a class="em-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<span class="em-brand-mark" aria-hidden="true">
				<svg width="28" height="28" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
					<circle cx="16" cy="16" r="15" stroke="currentColor" stroke-width="2"/>
					<path d="M10 20.5L16 9l6 11.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
					<path d="M12.2 16.5h7.6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
				</svg>
			</span>
			<span class="em-brand-name">المنتور مارکت</span>
		</a>

		<nav class="em-site-nav" aria-label="<?php esc_attr_e( 'ناوبری اصلی', 'elementor-market' ); ?>">
			<a class="<?php echo ( $is_shop && ! $is_free ) ? 'is-active' : ''; ?>" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'فروشگاه', 'elementor-market' ); ?></a>
			<a class="<?php echo $is_free ? 'is-active' : ''; ?>" href="<?php echo esc_url( $free_url ); ?>"><?php esc_html_e( 'محصولات رایگان', 'elementor-market' ); ?></a>
		</nav>

		<?php if ( ! $compact || is_product() ) : ?>
			<form class="em-header-search" role="search" method="get" action="<?php echo esc_url( $shop_url ); ?>">
				<span class="em-header-search__icon" aria-hidden="true">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/><path d="M20 20l-3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
				</span>
				<input type="search" name="s" placeholder="<?php esc_attr_e( 'جستجوی قالب، کیت، افزونه...', 'elementor-market' ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>" />
				<input type="hidden" name="post_type" value="product" />
			</form>
		<?php endif; ?>

		<div class="em-header-actions">
			<?php if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() ) ) : ?>
				<a class="em-link-continue" href="<?php echo esc_url( $shop_url ); ?>">
					<?php esc_html_e( 'ادامه خرید در فروشگاه', 'elementor-market' ); ?>
					<span aria-hidden="true">←</span>
				</a>
			<?php else : ?>
				<a class="em-btn em-btn-dark em-btn-account" href="<?php echo esc_url( $account ); ?>">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8" r="3.5" stroke="currentColor" stroke-width="2"/><path d="M5 19c1.5-3.2 4-5 7-5s5.5 1.8 7 5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
					<?php esc_html_e( 'حساب کاربری', 'elementor-market' ); ?>
				</a>
				<?php if ( function_exists( 'wc_get_cart_url' ) ) : ?>
					<a class="em-icon-btn" href="<?php echo esc_url( wc_get_cart_url() ); ?>" aria-label="<?php esc_attr_e( 'سبد خرید', 'elementor-market' ); ?>">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 7h13l-1.2 9.2a2 2 0 0 1-2 1.8H9.4a2 2 0 0 1-2-1.7L6.2 4H3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="10" cy="20" r="1.4" fill="currentColor"/><circle cx="17" cy="20" r="1.4" fill="currentColor"/></svg>
						<?php if ( $cart_count > 0 ) : ?>
							<span class="em-badge-dot"><?php echo esc_html( $cart_count ); ?></span>
						<?php endif; ?>
					</a>
				<?php endif; ?>
			<?php endif; ?>
		</div>
	</div>
</header>
