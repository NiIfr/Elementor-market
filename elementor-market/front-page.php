<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<section class="em-hero">
	<div class="em-hero-bg" aria-hidden="true"></div>
	<div class="em-container em-hero-inner">
		<p class="em-brand-kicker">Elementor Market</p>
		<h1 class="em-hero-title">المنتور مارکت</h1>
		<p class="em-hero-lead"><?php esc_html_e( 'مارکت حرفه‌ای پلاگین، کیت المنتور، قالب، فایل و پک — بخرید یا بفروشید.', 'elementor-market' ); ?></p>
		<div class="em-hero-cta">
			<?php if ( function_exists( 'wc_get_page_permalink' ) ) : ?>
				<a class="em-btn em-btn-primary" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'مشاهده محصولات', 'elementor-market' ); ?></a>
			<?php endif; ?>
			<a class="em-btn em-btn-ghost" href="<?php echo esc_url( home_url( '/become-vendor/' ) ); ?>"><?php esc_html_e( 'فروشنده شوید', 'elementor-market' ); ?></a>
		</div>
	</div>
</section>

<section class="em-section">
	<div class="em-container">
		<header class="em-section-head">
			<h2><?php esc_html_e( 'جدیدترین محصولات', 'elementor-market' ); ?></h2>
			<p><?php esc_html_e( 'آخرین افزونه‌ها، کیت‌ها و پک‌های آماده برای پروژه‌های واقعی.', 'elementor-market' ); ?></p>
		</header>
		<?php
		if ( function_exists( 'woocommerce_product_loop' ) ) {
			echo do_shortcode( '[products limit="8" columns="4" orderby="date"]' );
		}
		?>
	</div>
</section>

<section class="em-section em-section-alt">
	<div class="em-container em-split">
		<div>
			<h2><?php esc_html_e( 'برای خریداران', 'elementor-market' ); ?></h2>
			<p><?php esc_html_e( 'دانلود امن، نسخه‌بندی، دمو، پشتیبانی تیکتی و لایسنس برای محصولات منتخب.', 'elementor-market' ); ?></p>
		</div>
		<div>
			<h2><?php esc_html_e( 'برای فروشندگان', 'elementor-market' ); ?></h2>
			<p><?php esc_html_e( 'ثبت درخواست فروشندگی، کیف پول، دوره نگه‌داشت و تسویه با کد تراکنش.', 'elementor-market' ); ?></p>
			<a class="em-btn em-btn-primary" href="<?php echo esc_url( home_url( '/become-vendor/' ) ); ?>"><?php esc_html_e( 'شروع فروش', 'elementor-market' ); ?></a>
		</div>
	</div>
</section>
<?php
get_footer();
