<?php
namespace EM\Vendor\Frontend;

use EM\Core\Roles\Roles;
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
		<div class="em-vendor-dashboard">
			<div class="em-panel">
				<h2><?php echo esc_html( $vendor ? $vendor->shop_name : __( 'پنل فروشنده', 'em-vendor' ) ); ?></h2>
				<p>
					<?php
					printf(
						/* translators: 1: sales 2: orders */
						esc_html__( 'فروش کل: %1$s | سفارش‌ها: %2$s | امتیاز: %3$s', 'em-vendor' ),
						esc_html( number_format_i18n( (float) ( $vendor->total_sales ?? 0 ) ) ),
						esc_html( (string) ( $vendor->total_orders ?? 0 ) ),
						esc_html( (string) ( $vendor->rating_avg ?? 0 ) )
					);
					?>
				</p>
				<p>
					<a class="em-btn em-btn-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=product' ) ); ?>"><?php esc_html_e( 'افزودن محصول', 'em-vendor' ); ?></a>
					<a class="em-btn em-btn-ghost" href="<?php echo esc_url( home_url( '/account/wallet/' ) ); ?>"><?php esc_html_e( 'کیف پول و تسویه', 'em-vendor' ); ?></a>
				</p>
			</div>

			<div class="em-panel">
				<h3><?php esc_html_e( 'محصولات من', 'em-vendor' ); ?></h3>
				<?php if ( empty( $products ) ) : ?>
					<p><?php esc_html_e( 'هنوز محصولی ثبت نکرده‌اید.', 'em-vendor' ); ?></p>
				<?php else : ?>
					<ul class="em-product-list">
						<?php foreach ( $products as $p ) : ?>
							<li>
								<a href="<?php echo esc_url( get_edit_post_link( $p->ID ) ); ?>"><?php echo esc_html( $p->post_title ); ?></a>
								— <span><?php echo esc_html( get_post_status_object( $p->post_status )->label ?? $p->post_status ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}
