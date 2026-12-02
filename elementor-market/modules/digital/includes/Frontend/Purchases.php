<?php
namespace EM\Digital\Frontend;

use EM\Digital\Download\SecureDownload;
use EM\Digital\Download\FreeGrants;
use EM\Digital\Admin\Versions;

defined( 'ABSPATH' ) || exit;

class Purchases {
	public static function init() {
		add_shortcode( 'em_my_downloads', array( __CLASS__, 'render' ) );
	}

	public static function render() {
		if ( ! is_user_logged_in() ) {
			return '<div class="em-notice is-info">' . esc_html__( 'وارد شوید.', 'em-digital' ) . '</div>';
		}

		$user_id = get_current_user_id();
		$orders  = function_exists( 'wc_get_orders' ) ? wc_get_orders(
			array(
				'customer_id' => $user_id,
				'status'      => array( 'wc-completed', 'wc-processing' ),
				'limit'       => 50,
			)
		) : array();

		$items = array();
		foreach ( $orders as $order ) {
			foreach ( $order->get_items() as $item ) {
				$pid = $item->get_product_id();
				$items[ $pid ] = array(
					'product_id' => $pid,
					'title'      => $item->get_name(),
					'order_id'   => $order->get_id(),
					'source'     => 'purchase',
				);
			}
			$granted = $order->get_meta( '_em_bundle_granted' );
			if ( is_array( $granted ) ) {
				foreach ( $granted as $bundle_ids ) {
					foreach ( (array) $bundle_ids as $pid ) {
						$items[ $pid ] = array(
							'product_id' => $pid,
							'title'      => get_the_title( $pid ),
							'order_id'   => $order->get_id(),
							'source'     => 'bundle',
						);
					}
				}
			}
		}

		foreach ( FreeGrants::for_user( $user_id ) as $grant ) {
			$pid = (int) $grant->product_id;
			if ( isset( $items[ $pid ] ) ) {
				continue;
			}
			$items[ $pid ] = array(
				'product_id' => $pid,
				'title'      => get_the_title( $pid ),
				'order_id'   => 0,
				'source'     => 'free',
			);
		}

		$license_count = 0;
		if ( class_exists( 'EM\\LicenseBridge\\Bridge' ) ) {
			$license_count = count( \EM\LicenseBridge\Bridge::provider()->get_user_licenses( $user_id ) );
		}

		ob_start();
		?>
		<div class="em-dash-layout em-my-downloads">
			<div class="em-dash-head">
				<h2><?php esc_html_e( 'دانلودها و لایسنس‌های من', 'em-digital' ); ?></h2>
				<a class="em-btn em-btn-ghost" href="<?php echo esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) ); ?>"><?php esc_html_e( 'بازگشت به فروشگاه', 'em-digital' ); ?></a>
			</div>

			<div class="em-stat-grid" style="grid-template-columns:repeat(3,minmax(0,1fr));">
				<div class="em-stat-card">
					<span class="label"><?php esc_html_e( 'محصولات خریداری‌شده', 'em-digital' ); ?></span>
					<span class="value"><?php echo esc_html( (string) count( $items ) ); ?></span>
				</div>
				<div class="em-stat-card">
					<span class="label"><?php esc_html_e( 'لایسنس‌ها', 'em-digital' ); ?></span>
					<span class="value"><?php echo esc_html( (string) $license_count ); ?></span>
				</div>
				<div class="em-stat-card">
					<span class="label"><?php esc_html_e( 'پشتیبانی', 'em-digital' ); ?></span>
					<span class="value"><a href="<?php echo esc_url( home_url( '/support/' ) ); ?>"><?php esc_html_e( 'تیکت', 'em-digital' ); ?></a></span>
				</div>
			</div>

			<div class="em-panel">
				<?php if ( empty( $items ) ) : ?>
					<p><?php esc_html_e( 'هنوز دانلود یا خریدی ثبت نشده است.', 'em-digital' ); ?></p>
				<?php else : ?>
					<?php foreach ( $items as $row ) :
						$ver = Versions::current( $row['product_id'] );
						?>
						<div class="em-list-row" style="align-items:flex-start;">
							<div>
								<strong><?php echo esc_html( $row['title'] ); ?></strong>
								<div style="color:var(--em-muted);font-size:.86rem;margin:4px 0 8px;">
									<?php
									if ( ! empty( $row['source'] ) && 'free' === $row['source'] ) {
										esc_html_e( 'دریافت رایگان', 'em-digital' );
										echo ' · ';
									}
									if ( $ver ) {
										printf( esc_html__( 'نسخه %s', 'em-digital' ), esc_html( $ver->version ) );
									} else {
										esc_html_e( 'آماده دانلود', 'em-digital' );
									}
									?>
								</div>
								<div style="display:flex;gap:8px;flex-wrap:wrap;">
									<a class="em-btn em-btn-primary" href="<?php echo esc_url( SecureDownload::url( $row['product_id'] ) ); ?>"><?php esc_html_e( 'دانلود فایل نصب', 'em-digital' ); ?></a>
									<?php if ( empty( $row['source'] ) || 'free' !== $row['source'] ) : ?>
										<a class="em-btn em-btn-ghost" href="<?php echo esc_url( add_query_arg( array( 'product_id' => $row['product_id'], 'order_id' => $row['order_id'] ), home_url( '/support/' ) ) ); ?>"><?php esc_html_e( 'تیکت به طراح', 'em-digital' ); ?></a>
										<?php if ( class_exists( 'EM\\Ticket\\Support' ) && \EM\Ticket\Support::user_has_paid_purchase( $user_id, $row['product_id'] ) ) : ?>
											<?php
											$until = \EM\Ticket\Support::support_until_for_user_product( $user_id, $row['product_id'] );
											?>
											<a class="em-btn em-btn-soft" href="<?php echo esc_url( \EM\Ticket\Support::renew_url( $row['product_id'] ) ); ?>">
												<?php esc_html_e( 'تمدید پشتیبانی', 'em-digital' ); ?>
											</a>
											<?php if ( $until ) : ?>
												<span style="color:var(--em-muted);font-size:.82rem;align-self:center;">
													<?php
													printf(
														/* translators: %s date */
														esc_html__( 'اعتبار تا %s', 'em-digital' ),
														esc_html( $until )
													);
													?>
												</span>
											<?php endif; ?>
										<?php endif; ?>
									<?php endif; ?>
								</div>
							</div>
						</div>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}
