<?php
/**
 * Template Name: ثبت‌نام / ورود مارکت
 * Template Post Type: page
 *
 * @package ElementorMarket
 */

defined( 'ABSPATH' ) || exit;
get_header();

$mode = isset( $_GET['as'] ) ? sanitize_key( wp_unslash( $_GET['as'] ) ) : 'buyer';
if ( ! in_array( $mode, array( 'buyer', 'seller' ), true ) ) {
	$mode = 'buyer';
}
?>
<div class="em-auth-wrap">
	<div class="em-auth-card">
		<div class="em-auth-form">
			<div class="em-auth-tabs">
				<a class="<?php echo 'buyer' === $mode ? 'is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'as', 'buyer' ) ); ?>"><?php esc_html_e( 'ثبت‌نام خریدار', 'elementor-market' ); ?></a>
				<a class="<?php echo 'seller' === $mode ? 'is-active' : ''; ?>" href="<?php echo esc_url( home_url( '/become-vendor/' ) ); ?>"><?php esc_html_e( 'ثبت‌نام فروشنده / طراح', 'elementor-market' ); ?></a>
			</div>

			<?php if ( is_user_logged_in() ) : ?>
				<div class="em-notice is-success"><?php esc_html_e( 'وارد شده‌اید.', 'elementor-market' ); ?></div>
				<p>
					<a class="em-btn em-btn-primary" href="<?php echo esc_url( home_url( '/my-downloads/' ) ); ?>"><?php esc_html_e( 'رفتن به پنل خریدار', 'elementor-market' ); ?></a>
				</p>
			<?php else : ?>
				<?php if ( 'buyer' === $mode ) : ?>
					<?php echo do_shortcode( '[woocommerce_my_account]' ); ?>
				<?php endif; ?>
				<div class="em-entry-content"><?php the_content(); ?></div>
			<?php endif; ?>
		</div>
		<div class="em-auth-brand">
			<div>
				<div class="em-brand-block" style="border:0;padding:0;margin-bottom:24px;">
					<span class="em-brand-mark">E</span>
					<span class="em-brand-text"><strong>المنتور مارکت</strong><span>elementor-market.ir</span></span>
				</div>
				<h2 style="margin:0 0 12px;font-size:1.7rem;line-height:1.35;"><?php esc_html_e( 'به جمع طراحان و خریداران المنتور بپیوندید', 'elementor-market' ); ?></h2>
				<p style="opacity:.8;"><?php esc_html_e( 'با یک حساب، قالب را آنی دانلود کنید یا به‌عنوان فروشنده تا ۸۰٪ درآمد داشته باشید.', 'elementor-market' ); ?></p>
			</div>
			<div class="em-seller-cta" style="margin-top:24px;">
				<h3><?php esc_html_e( 'ویژه فروشندگان', 'elementor-market' ); ?></h3>
				<p><?php esc_html_e( 'پنل اختصاصی آمار فروش لحظه‌ای + تسویه دوره‌ای با کد تراکنش.', 'elementor-market' ); ?></p>
			</div>
		</div>
	</div>
</div>
<?php
get_footer();
