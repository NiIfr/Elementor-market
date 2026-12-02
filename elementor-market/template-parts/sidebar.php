<?php
defined( 'ABSPATH' ) || exit;

$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$uri      = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
$path     = trim( (string) parse_url( $uri, PHP_URL_PATH ), '/' );
$is_vendor = is_user_logged_in() && class_exists( 'EM\\Core\\Roles\\Roles' ) && \EM\Core\Roles\Roles::is_vendor();

$type_counts = array();
if ( class_exists( 'EM\\Core\\Helpers' ) ) {
	foreach ( array_keys( \EM\Core\Helpers::product_types() ) as $type_key ) {
		$type_counts[ $type_key ] = (int) ( new WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_em_product_type',
				'meta_value'     => $type_key,
			)
		) )->found_posts;
	}
}
$total = array_sum( $type_counts );

$nav_active = static function ( $slug ) use ( $path ) {
	return ( $path === $slug || 0 === strpos( $path, $slug . '/' ) ) ? ' is-active' : '';
};
?>
<aside class="em-sidebar em-sidebar--panel" aria-label="<?php esc_attr_e( 'ناوبری پنل', 'elementor-market' ); ?>">
	<a class="em-brand-block" href="<?php echo esc_url( home_url( '/' ) ); ?>">
		<span class="em-brand-mark" aria-hidden="true">EM</span>
		<span class="em-brand-text">
			<strong>المنتور مارکت</strong>
			<span>elementor-market.ir</span>
		</span>
	</a>

	<div>
		<div class="em-side-section-title"><?php esc_html_e( 'حساب کاربری', 'elementor-market' ); ?></div>
		<ul class="em-side-nav">
			<li>
				<a class="<?php echo esc_attr( trim( $nav_active( 'my-account' ) ) ); ?>" href="<?php echo esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' ) ); ?>">
					<span><?php esc_html_e( 'بررسی کلی', 'elementor-market' ); ?></span>
				</a>
			</li>
			<li>
				<a class="<?php echo esc_attr( trim( $nav_active( 'my-downloads' ) ) ); ?>" href="<?php echo esc_url( home_url( '/my-downloads/' ) ); ?>">
					<span><?php esc_html_e( 'دانلودهای من', 'elementor-market' ); ?></span>
				</a>
			</li>
			<li>
				<a class="<?php echo esc_attr( trim( $nav_active( 'my-licenses' ) ) ); ?>" href="<?php echo esc_url( home_url( '/my-licenses/' ) ); ?>">
					<span><?php esc_html_e( 'لایسنس‌ها', 'elementor-market' ); ?></span>
				</a>
			</li>
			<li>
				<a class="<?php echo esc_attr( trim( $nav_active( 'support' ) ) ); ?>" href="<?php echo esc_url( home_url( '/support/' ) ); ?>">
					<span><?php esc_html_e( 'تیکت‌ها و پشتیبانی', 'elementor-market' ); ?></span>
				</a>
			</li>
		</ul>
	</div>

	<?php if ( $is_vendor ) : ?>
	<div>
		<div class="em-side-section-title"><?php esc_html_e( 'فروشنده', 'elementor-market' ); ?></div>
		<ul class="em-side-nav">
			<li>
				<a class="<?php echo esc_attr( trim( $nav_active( 'vendor-dashboard' ) ) ); ?>" href="<?php echo esc_url( home_url( '/vendor-dashboard/' ) ); ?>">
					<span><?php esc_html_e( 'پیشخوان فروشنده', 'elementor-market' ); ?></span>
				</a>
			</li>
			<li>
				<a class="<?php echo esc_attr( trim( $nav_active( 'wallet' ) ) ); ?>" href="<?php echo esc_url( home_url( '/wallet/' ) ); ?>">
					<span><?php esc_html_e( 'درخواست تسویه', 'elementor-market' ); ?></span>
				</a>
			</li>
		</ul>
	</div>
	<?php endif; ?>

	<div>
		<div class="em-side-section-title"><?php esc_html_e( 'ویترین محصولات', 'elementor-market' ); ?></div>
		<ul class="em-side-nav">
			<li>
				<a href="<?php echo esc_url( $shop_url ); ?>">
					<span><?php esc_html_e( 'همه آثار', 'elementor-market' ); ?></span>
					<span class="em-side-count"><?php echo esc_html( $total ?: '—' ); ?></span>
				</a>
			</li>
			<li>
				<a href="<?php echo esc_url( add_query_arg( 'em_type', 'kit', $shop_url ) ); ?>">
					<span><?php esc_html_e( 'کیت المنتور', 'elementor-market' ); ?></span>
					<span class="em-side-count"><?php echo esc_html( $type_counts['kit'] ?? 0 ); ?></span>
				</a>
			</li>
			<li>
				<a href="<?php echo esc_url( add_query_arg( 'em_type', 'plugin', $shop_url ) ); ?>">
					<span><?php esc_html_e( 'پلاگین‌ها', 'elementor-market' ); ?></span>
					<span class="em-side-count"><?php echo esc_html( $type_counts['plugin'] ?? 0 ); ?></span>
				</a>
			</li>
			<?php if ( current_user_can( 'em_manage_marketplace' ) ) : ?>
				<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=em-dashboard' ) ); ?>"><?php esc_html_e( 'مدیریت کل سایت', 'elementor-market' ); ?></a></li>
			<?php endif; ?>
		</ul>
	</div>

	<div class="em-seller-cta">
		<h3><?php esc_html_e( 'پشتیبانی مارکت', 'elementor-market' ); ?></h3>
		<p><?php esc_html_e( 'برای سوالات فروش، مالی یا لایسنس تیکت عمومی ثبت کنید.', 'elementor-market' ); ?></p>
		<a class="em-btn em-btn-ghost em-btn-block" href="<?php echo esc_url( home_url( '/support/' ) ); ?>"><?php esc_html_e( 'ارسال تیکت پشتیبانی', 'elementor-market' ); ?></a>
	</div>
</aside>
