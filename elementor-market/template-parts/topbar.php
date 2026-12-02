<?php
defined( 'ABSPATH' ) || exit;
$shop_url  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$is_vendor = is_user_logged_in() && class_exists( 'EM\\Core\\Roles\\Roles' ) && \EM\Core\Roles\Roles::is_vendor();
$user      = is_user_logged_in() ? wp_get_current_user() : null;
$initials  = '';
if ( $user && $user->display_name ) {
	$parts = preg_split( '/\s+/u', trim( $user->display_name ) );
	$initials = mb_substr( $parts[0] ?? '', 0, 1 );
	if ( ! empty( $parts[1] ) ) {
		$initials .= mb_substr( $parts[1], 0, 1 );
	}
}
?>
<div class="em-topbar em-topbar--panel">
	<div class="em-topbar__brand-line">
		<span class="em-topbar__context"><?php esc_html_e( 'حساب کاربری و خریدها', 'elementor-market' ); ?></span>
	</div>
	<form class="em-search" role="search" method="get" action="<?php echo esc_url( $shop_url ); ?>">
		<label class="screen-reader-text" for="em-panel-search"><?php esc_html_e( 'جستجو در فروشگاه', 'elementor-market' ); ?></label>
		<input id="em-panel-search" type="search" name="s" placeholder="<?php esc_attr_e( 'جستجوی قالب، کیت، پلاگین...', 'elementor-market' ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>" />
		<input type="hidden" name="post_type" value="product" />
		<button type="submit"><span><?php esc_html_e( 'جستجو', 'elementor-market' ); ?></span></button>
	</form>
	<div class="em-top-actions">
		<a class="em-btn em-btn-ghost em-btn-sm" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'ویترین فروشگاه', 'elementor-market' ); ?></a>
		<?php if ( $is_vendor ) : ?>
			<a class="em-btn em-btn-soft em-btn-sm" href="<?php echo esc_url( home_url( '/vendor-dashboard/' ) ); ?>"><?php esc_html_e( 'پنل فروشنده', 'elementor-market' ); ?></a>
		<?php else : ?>
			<a class="em-btn em-btn-soft em-btn-sm" href="<?php echo esc_url( home_url( '/become-vendor/' ) ); ?>"><?php esc_html_e( 'فروشنده شوید', 'elementor-market' ); ?></a>
		<?php endif; ?>
		<?php if ( $user ) : ?>
			<div class="em-topbar-user" title="<?php echo esc_attr( $user->display_name ); ?>">
				<span class="em-topbar-user__avatar" aria-hidden="true"><?php echo esc_html( $initials ?: 'U' ); ?></span>
				<span class="em-topbar-user__meta">
					<strong><?php echo esc_html( $user->display_name ); ?></strong>
					<small><?php echo $is_vendor ? esc_html__( 'فروشنده / طراح', 'elementor-market' ) : esc_html__( 'خریدار', 'elementor-market' ); ?></small>
				</span>
			</div>
		<?php endif; ?>
	</div>
</div>
