<?php
defined( 'ABSPATH' ) || exit;
$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$cart_count = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
?>
<div class="em-topbar">
	<form class="em-search" role="search" method="get" action="<?php echo esc_url( $shop_url ); ?>">
		<input type="search" name="s" placeholder="<?php esc_attr_e( 'جستجوی قالب فروشگاهی، کیت شرکتی، پلاگین...', 'elementor-market' ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>" />
		<input type="hidden" name="post_type" value="product" />
		<button type="submit"><span><?php esc_html_e( 'جستجو', 'elementor-market' ); ?></span>⌕</button>
	</form>
	<div class="em-top-actions">
		<?php if ( function_exists( 'wc_get_cart_url' ) ) : ?>
			<a class="em-icon-btn" href="<?php echo esc_url( wc_get_cart_url() ); ?>" aria-label="<?php esc_attr_e( 'سبد خرید', 'elementor-market' ); ?>">
				🛒
				<?php if ( $cart_count > 0 ) : ?>
					<span class="em-badge-dot"><?php echo esc_html( $cart_count ); ?></span>
				<?php endif; ?>
			</a>
		<?php endif; ?>
		<?php if ( is_user_logged_in() ) : ?>
			<a class="em-btn em-btn-dark" href="<?php echo esc_url( home_url( '/my-downloads/' ) ); ?>"><?php esc_html_e( 'ورود به پنل', 'elementor-market' ); ?></a>
		<?php else : ?>
			<a class="em-btn em-btn-dark" href="<?php echo esc_url( home_url( '/register/' ) ); ?>"><?php esc_html_e( 'ورود به پنل', 'elementor-market' ); ?></a>
		<?php endif; ?>
	</div>
</div>
