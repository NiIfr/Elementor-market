<?php
namespace EM\Vendor\Frontend;

use EM\Core\Roles\Roles;
use EM\Core\Helpers;
use EM\Vendor\Application\Repository;

defined( 'ABSPATH' ) || exit;

class Dashboard {
	public static function init() {
		add_shortcode( 'em_vendor_dashboard', array( __CLASS__, 'render' ) );
	}

	public static function render() {
		if ( ! is_user_logged_in() || ! Roles::is_vendor() ) {
			return '<div class="em-notice is-error">' . esc_html__( 'فقط فروشندگان به این بخش دسترسی دارند.', 'em-vendor' ) . '</div>';
		}

		$user_id = get_current_user_id();
		$vendor  = Repository::get_vendor_by_user( $user_id );
		$wallet  = class_exists( 'EM\\Wallet\\WalletService' ) ? \EM\Wallet\WalletService::get( $user_id ) : null;

		$products = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => array( 'publish', 'pending', 'draft' ),
				'posts_per_page' => 20,
				'meta_key'       => '_em_vendor_id',
				'meta_value'     => $user_id,
			)
		);

		ob_start();
		?>
		<div class="em-dash-layout em-vendor-dashboard">
			<div class="em-dash-head">
				<div>
					<h2><?php esc_html_e( 'داشبورد فروش و درآمد', 'em-vendor' ); ?></h2>
					<p style="margin:6px 0 0;color:var(--em-muted);">
						<?php echo esc_html( $vendor ? $vendor->shop_name : __( 'پنل فروشنده', 'em-vendor' ) ); ?>
						<?php if ( $vendor ) : ?> · <span class="em-status is-published"><?php esc_html_e( 'فروشنده تایید شده', 'em-vendor' ); ?></span><?php endif; ?>
					</p>
				</div>
				<div style="display:flex;gap:8px;flex-wrap:wrap;">
					<a class="em-btn em-btn-ghost" href="<?php echo esc_url( home_url( '/wallet/' ) ); ?>"><?php esc_html_e( 'درخواست تسویه', 'em-vendor' ); ?></a>
					<a class="em-btn em-btn-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=product' ) ); ?>"><?php esc_html_e( 'افزودن محصول', 'em-vendor' ); ?></a>
				</div>
			</div>

			<div class="em-stat-grid">
				<div class="em-stat-card is-dark">
					<span class="label"><?php esc_html_e( 'فروش کل', 'em-vendor' ); ?></span>
					<span class="value"><?php echo esc_html( Helpers::money( $vendor->total_sales ?? 0 ) ); ?></span>
				</div>
				<div class="em-stat-card">
					<span class="label"><?php esc_html_e( 'سفارش‌های موفق', 'em-vendor' ); ?></span>
					<span class="value"><?php echo esc_html( (string) ( $vendor->total_orders ?? 0 ) ); ?></span>
				</div>
				<div class="em-stat-card">
					<span class="label"><?php esc_html_e( 'موجودی قابل برداشت', 'em-vendor' ); ?></span>
					<span class="value"><?php echo esc_html( Helpers::money( $wallet->available ?? 0 ) ); ?></span>
				</div>
				<div class="em-stat-card">
					<span class="label"><?php esc_html_e( 'رضایت خریداران', 'em-vendor' ); ?></span>
					<span class="value"><?php echo esc_html( (string) ( $vendor->rating_avg ?? 0 ) ); ?> ★</span>
				</div>
			</div>

			<div class="em-panel">
				<h3 style="margin-top:0;"><?php esc_html_e( 'آمار فروش به تفکیک محصول', 'em-vendor' ); ?></h3>
				<?php if ( empty( $products ) ) : ?>
					<p><?php esc_html_e( 'هنوز محصولی ثبت نکرده‌اید.', 'em-vendor' ); ?></p>
				<?php else : ?>
					<?php foreach ( $products as $p ) :
						$status = get_post_status( $p );
						$badge  = 'publish' === $status ? 'is-published' : 'is-pending';
						$label  = 'publish' === $status ? __( 'منتشر شده', 'em-vendor' ) : __( 'بررسی مدیر کل', 'em-vendor' );
						$type   = get_post_meta( $p->ID, '_em_product_type', true );
						$types  = Helpers::product_types();
						?>
						<div class="em-list-row">
							<div>
								<strong><?php echo esc_html( get_the_title( $p ) ); ?></strong>
								<div style="color:var(--em-muted);font-size:.86rem;">
									<?php echo esc_html( $types[ $type ] ?? $type ); ?>
									· <span class="em-status <?php echo esc_attr( $badge ); ?>"><?php echo esc_html( $label ); ?></span>
								</div>
							</div>
							<a class="em-btn em-btn-ghost" href="<?php echo esc_url( get_edit_post_link( $p->ID ) ); ?>"><?php esc_html_e( 'ویرایش', 'em-vendor' ); ?></a>
						</div>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>

			<div style="display:flex;gap:8px;flex-wrap:wrap;">
				<a class="em-btn em-btn-ghost" href="<?php echo esc_url( home_url( '/my-downloads/' ) ); ?>"><?php esc_html_e( 'سوییچ به پنل خریدار', 'em-vendor' ); ?></a>
				<a class="em-btn em-btn-ghost" href="<?php echo esc_url( home_url( '/support/' ) ); ?>"><?php esc_html_e( 'تیکت‌های خریداران', 'em-vendor' ); ?></a>
				<a class="em-btn em-btn-dark" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'مشاهده صفحه اصلی مارکت', 'em-vendor' ); ?></a>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}
