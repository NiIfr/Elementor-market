<?php
/**
 * Template Name: ثبت‌نام / ورود مارکت
 * Template Post Type: page
 *
 * @package ElementorMarket
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="em-auth-wrap">
	<div class="em-auth-card">
		<div class="em-auth-form">
			<div class="em-auth-tabs">
				<span class="is-active"><?php esc_html_e( 'ورود / ثبت‌نام', 'elementor-market' ); ?></span>
			</div>

			<?php
			if ( function_exists( 'em_auth_render_form' ) ) {
				echo em_auth_render_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in renderer.
			}
			?>
			<div class="em-entry-content"><?php the_content(); ?></div>
		</div>
		<div class="em-auth-brand">
			<div>
				<div class="em-brand-block" style="border:0;padding:0;margin-bottom:24px;">
					<span class="em-brand-mark">E</span>
					<span class="em-brand-text"><strong>المنتور مارکت</strong><span>elementor-market.ir</span></span>
				</div>
				<h2 style="margin:0 0 12px;font-size:1.7rem;line-height:1.35;"><?php esc_html_e( 'به جمع طراحان و خریداران المنتور بپیوندید', 'elementor-market' ); ?></h2>
				<p style="opacity:.8;"><?php esc_html_e( 'با ایمیل یا موبایل و کد یک‌بارمصرف وارد شوید؛ دانلود آنی یا فروش تا ۸۰٪ درآمد.', 'elementor-market' ); ?></p>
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
