<?php
defined( 'ABSPATH' ) || exit;
get_header();

$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$types    = class_exists( 'EM\\Core\\Helpers' ) ? \EM\Core\Helpers::product_types() : array(
	'plugin' => 'پلاگین',
	'kit'    => 'کیت المنتور',
	'theme'  => 'قالب',
	'file'   => 'فایل',
	'pack'   => 'پک',
);
?>
<section class="em-hero">
	<div class="em-hero-copy">
		<span class="em-hero-kicker">Elementor Market</span>
		<h1><?php esc_html_e( 'مرجع تخصصی قالب، کیت و پلاگین‌های المنتور', 'elementor-market' ); ?></h1>
		<p><?php esc_html_e( 'جدیدترین قالب‌ها و کیت‌های فارسی با پیش‌نمایش زنده، دانلود آنی و پنل اختصاصی فروشندگان.', 'elementor-market' ); ?></p>
		<div class="em-hero-actions">
			<a class="em-btn em-btn-primary" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'مشاهده ویترین الان', 'elementor-market' ); ?></a>
			<a class="em-btn em-btn-ghost" href="<?php echo esc_url( home_url( '/vendor-dashboard/' ) ); ?>"><?php esc_html_e( 'پیش‌نمایش پنل فروشنده', 'elementor-market' ); ?></a>
		</div>
	</div>
	<div class="em-hero-feature">
		<div class="em-tag-row">
			<span class="em-tag is-accent"><?php esc_html_e( 'ویژه', 'elementor-market' ); ?></span>
			<span class="em-tag"><?php esc_html_e( 'قالب فروشگاهی', 'elementor-market' ); ?></span>
		</div>
		<h2><?php esc_html_e( 'قالب فروشگاهی روبی شاپ', 'elementor-market' ); ?></h2>
		<div class="em-price"><?php esc_html_e( 'از ۵۹۰٬۰۰۰ تومان', 'elementor-market' ); ?></div>
	</div>
</section>

<section class="em-section">
	<div class="em-filter-pills">
		<a class="is-active" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'همه', 'elementor-market' ); ?></a>
		<?php foreach ( $types as $key => $label ) : ?>
			<a href="<?php echo esc_url( add_query_arg( 'em_type', $key, $shop_url ) ); ?>"><?php echo esc_html( $label ); ?></a>
		<?php endforeach; ?>
	</div>

	<header class="em-section-head">
		<div>
			<h2><?php esc_html_e( 'جدیدترین قالب‌ها، کیت‌ها و فایل‌های کاربردی', 'elementor-market' ); ?></h2>
			<p><?php esc_html_e( 'منتخب آثار آماده برای پروژه‌های واقعی، با دمو و پشتیبانی تیکتی.', 'elementor-market' ); ?></p>
		</div>
		<a class="em-btn em-btn-ghost" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'همه محصولات', 'elementor-market' ); ?></a>
	</header>

	<?php
	if ( function_exists( 'woocommerce_product_loop' ) ) {
		echo do_shortcode( '[products limit="8" columns="4" orderby="date"]' );
	}
	?>
</section>

<section class="em-section">
	<div class="em-stat-grid">
		<div class="em-stat-card is-dark">
			<span class="label"><?php esc_html_e( 'سهم فروشنده', 'elementor-market' ); ?></span>
			<span class="value">۸۰٪</span>
		</div>
		<div class="em-stat-card">
			<span class="label"><?php esc_html_e( 'دانلود آنی', 'elementor-market' ); ?></span>
			<span class="value"><?php esc_html_e( 'فعال', 'elementor-market' ); ?></span>
		</div>
		<div class="em-stat-card">
			<span class="label"><?php esc_html_e( 'پیش‌نمایش زنده', 'elementor-market' ); ?></span>
			<span class="value"><?php esc_html_e( 'دمو', 'elementor-market' ); ?></span>
		</div>
		<div class="em-stat-card">
			<span class="label"><?php esc_html_e( 'پشتیبانی', 'elementor-market' ); ?></span>
			<span class="value"><?php esc_html_e( 'تیکتی', 'elementor-market' ); ?></span>
		</div>
	</div>
</section>
<?php
get_footer();
