<?php
defined( 'ABSPATH' ) || exit;

$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );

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
?>
<aside class="em-sidebar" aria-label="<?php esc_attr_e( 'ناوبری مارکت', 'elementor-market' ); ?>">
	<a class="em-brand-block" href="<?php echo esc_url( home_url( '/' ) ); ?>">
		<span class="em-brand-mark" aria-hidden="true">E</span>
		<span class="em-brand-text">
			<strong>المنتور مارکت</strong>
			<span>elementor-market.ir</span>
		</span>
	</a>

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
				<a href="<?php echo esc_url( add_query_arg( 'em_type', 'theme', $shop_url ) ); ?>">
					<span><?php esc_html_e( 'قالب آماده', 'elementor-market' ); ?></span>
					<span class="em-side-count"><?php echo esc_html( $type_counts['theme'] ?? 0 ); ?></span>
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
			<li>
				<a href="<?php echo esc_url( add_query_arg( 'em_type', 'file', $shop_url ) ); ?>">
					<span><?php esc_html_e( 'فایل کاربردی', 'elementor-market' ); ?></span>
					<span class="em-side-count"><?php echo esc_html( $type_counts['file'] ?? 0 ); ?></span>
				</a>
			</li>
			<li>
				<a href="<?php echo esc_url( add_query_arg( 'em_type', 'pack', $shop_url ) ); ?>">
					<span><?php esc_html_e( 'پک‌ها', 'elementor-market' ); ?></span>
					<span class="em-side-count"><?php echo esc_html( $type_counts['pack'] ?? 0 ); ?></span>
				</a>
			</li>
		</ul>
	</div>

	<div>
		<div class="em-side-section-title"><?php esc_html_e( 'پنل‌ها و نقش‌ها', 'elementor-market' ); ?></div>
		<ul class="em-side-nav">
			<li><a href="<?php echo esc_url( home_url( '/vendor-dashboard/' ) ); ?>"><?php esc_html_e( 'پنل فروشنده و آمار فروش', 'elementor-market' ); ?></a></li>
			<li><a href="<?php echo esc_url( home_url( '/my-downloads/' ) ); ?>"><?php esc_html_e( 'پنل خریدار و دانلودها', 'elementor-market' ); ?></a></li>
			<li><a href="<?php echo esc_url( home_url( '/support/' ) ); ?>"><?php esc_html_e( 'پشتیبانی و تیکت', 'elementor-market' ); ?></a></li>
			<?php if ( current_user_can( 'em_manage_marketplace' ) ) : ?>
				<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=em-dashboard' ) ); ?>"><?php esc_html_e( 'مدیریت کل سایت', 'elementor-market' ); ?></a></li>
			<?php endif; ?>
		</ul>
	</div>

	<div class="em-seller-cta">
		<h3><?php esc_html_e( 'طراحی‌ات را بفروش', 'elementor-market' ); ?></h3>
		<p><?php esc_html_e( '۸۰٪ سهم فروش + پنل گزارش لحظه‌ای و تسویه دوره‌ای.', 'elementor-market' ); ?></p>
		<a class="em-btn em-btn-primary" style="width:100%;" href="<?php echo esc_url( home_url( '/become-vendor/' ) ); ?>"><?php esc_html_e( 'ثبت‌نام فروشنده', 'elementor-market' ); ?></a>
	</div>
</aside>
