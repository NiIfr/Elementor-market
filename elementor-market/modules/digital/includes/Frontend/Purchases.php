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
					'order'      => $order,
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
							'order'      => $order,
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
				'order'      => null,
			);
		}

		$license_count = 0;
		if ( class_exists( 'EM\\LicenseBridge\\Bridge' ) ) {
			$license_count = count( \EM\LicenseBridge\Bridge::provider()->get_user_licenses( $user_id ) );
		}

		ob_start();
		?>
		<div class="em-dash-layout em-buyer-panel em-my-downloads">
			<header class="em-dash-head">
				<div>
					<p class="em-dash-kicker"><?php esc_html_e( 'پنل خریدار', 'em-digital' ); ?></p>
					<h1><?php esc_html_e( 'دانلودهای من', 'em-digital' ); ?></h1>
					<p class="em-dash-lead"><?php esc_html_e( 'فایل‌های خریداری‌شده، اعتبار پشتیبانی و دسترسی سریع به لایسنس و تیکت محصول.', 'em-digital' ); ?></p>
				</div>
				<div class="em-dash-head__actions">
					<span class="em-chip" aria-label="<?php echo esc_attr( sprintf( /* translators: %d count */ __( '%d محصول', 'em-digital' ), count( $items ) ) ); ?>">
						<?php echo esc_html( sprintf( /* translators: %d count */ __( '%d محصول', 'em-digital' ), count( $items ) ) ); ?>
					</span>
					<a class="em-btn em-btn-ghost" href="<?php echo esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) ); ?>"><?php esc_html_e( 'بازگشت به فروشگاه', 'em-digital' ); ?></a>
				</div>
			</header>

			<div class="em-stat-grid em-stat-grid--3" role="list">
				<div class="em-stat-card" role="listitem">
					<span class="label"><?php esc_html_e( 'محصولات خریداری‌شده', 'em-digital' ); ?></span>
					<span class="value"><?php echo esc_html( (string) count( $items ) ); ?></span>
				</div>
				<div class="em-stat-card" role="listitem">
					<span class="label"><?php esc_html_e( 'لایسنس‌ها', 'em-digital' ); ?></span>
					<span class="value"><?php echo esc_html( (string) $license_count ); ?></span>
					<a class="em-stat-card__link" href="<?php echo esc_url( home_url( '/my-licenses/' ) ); ?>"><?php esc_html_e( 'مشاهده لایسنس‌ها', 'em-digital' ); ?></a>
				</div>
				<div class="em-stat-card" role="listitem">
					<span class="label"><?php esc_html_e( 'پشتیبانی', 'em-digital' ); ?></span>
					<span class="value"><?php esc_html_e( 'تیکت', 'em-digital' ); ?></span>
					<a class="em-stat-card__link" href="<?php echo esc_url( home_url( '/support/' ) ); ?>"><?php esc_html_e( 'رفتن به پشتیبانی', 'em-digital' ); ?></a>
				</div>
			</div>

			<?php if ( empty( $items ) ) : ?>
				<div class="em-panel em-empty-state">
					<p><?php esc_html_e( 'هنوز دانلود یا خریدی ثبت نشده است.', 'em-digital' ); ?></p>
					<a class="em-btn em-btn-primary" href="<?php echo esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) ); ?>"><?php esc_html_e( 'مشاهده محصولات فروشگاه', 'em-digital' ); ?></a>
				</div>
			<?php else : ?>
				<div class="em-download-list">
					<?php
					foreach ( $items as $row ) :
						$pid     = (int) $row['product_id'];
						$ver     = Versions::current( $pid );
						$is_free = ! empty( $row['source'] ) && 'free' === $row['source'];
						$until   = null;
						$expired = false;
						if ( ! $is_free && class_exists( 'EM\\Ticket\\Support' ) && \EM\Ticket\Support::user_has_paid_purchase( $user_id, $pid ) ) {
							$until = \EM\Ticket\Support::support_until_for_user_product( $user_id, $pid );
							if ( $until && strtotime( $until ) < time() ) {
								$expired = true;
							}
						}
						$thumb = get_the_post_thumbnail( $pid, 'thumbnail', array( 'class' => 'em-download-card__img' ) );
						$card_class = 'em-download-card' . ( $expired ? ' is-expired' : '' );
						?>
						<article class="<?php echo esc_attr( $card_class ); ?>">
							<div class="em-download-card__media" aria-hidden="true">
								<?php
								if ( $thumb ) {
									echo $thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								} else {
									echo '<span class="em-media-placeholder em-download-card__ph"></span>';
								}
								?>
							</div>
							<div class="em-download-card__body">
								<div class="em-download-card__title-row">
									<h2 class="em-download-card__title"><?php echo esc_html( $row['title'] ); ?></h2>
									<?php if ( $is_free ) : ?>
										<span class="em-status is-accent"><?php esc_html_e( 'دریافت رایگان', 'em-digital' ); ?></span>
									<?php else : ?>
										<span class="em-status is-published"><?php esc_html_e( 'تکمیل‌شده', 'em-digital' ); ?></span>
									<?php endif; ?>
									<?php if ( $expired ) : ?>
										<span class="em-status is-warn"><?php esc_html_e( 'پشتیبانی منقضی', 'em-digital' ); ?></span>
									<?php endif; ?>
								</div>
								<div class="em-download-card__meta">
									<?php if ( $ver ) : ?>
										<span><?php printf( esc_html__( 'نسخه %s', 'em-digital' ), esc_html( $ver->version ) ); ?></span>
									<?php else : ?>
										<span><?php esc_html_e( 'آماده دانلود', 'em-digital' ); ?></span>
									<?php endif; ?>
									<?php if ( $until ) : ?>
										<span>
											<?php
											echo $expired
												? esc_html( sprintf( /* translators: %s date */ __( 'پایان پشتیبانی: %s', 'em-digital' ), $until ) )
												: esc_html( sprintf( /* translators: %s date */ __( 'پشتیبانی تا %s', 'em-digital' ), $until ) );
											?>
										</span>
									<?php endif; ?>
								</div>
								<div class="em-download-card__actions">
									<?php if ( $expired && class_exists( 'EM\\Ticket\\Support' ) ) : ?>
										<a class="em-btn em-btn-primary" href="<?php echo esc_url( \EM\Ticket\Support::renew_url( $pid ) ); ?>">
											<?php esc_html_e( 'تمدید پشتیبانی', 'em-digital' ); ?>
										</a>
										<a class="em-btn em-btn-ghost" href="<?php echo esc_url( SecureDownload::url( $pid ) ); ?>">
											<?php esc_html_e( 'دانلود فایل', 'em-digital' ); ?>
										</a>
									<?php else : ?>
										<a class="em-btn em-btn-primary" href="<?php echo esc_url( SecureDownload::url( $pid ) ); ?>">
											<?php esc_html_e( 'دانلود فایل نصب', 'em-digital' ); ?>
										</a>
									<?php endif; ?>
									<a class="em-btn em-btn-ghost" href="<?php echo esc_url( home_url( '/my-licenses/' ) ); ?>">
										<?php esc_html_e( 'مشاهده لایسنس', 'em-digital' ); ?>
									</a>
									<?php if ( ! $is_free ) : ?>
										<a class="em-btn em-btn-soft em-btn-sm" href="<?php echo esc_url( add_query_arg( array( 'product_id' => $pid, 'order_id' => $row['order_id'] ), home_url( '/support/' ) ) ); ?>">
											<?php esc_html_e( 'تیکت به طراح', 'em-digital' ); ?>
										</a>
										<?php if ( ! $expired && class_exists( 'EM\\Ticket\\Support' ) && \EM\Ticket\Support::user_has_paid_purchase( $user_id, $pid ) ) : ?>
											<a class="em-btn em-btn-soft em-btn-sm" href="<?php echo esc_url( \EM\Ticket\Support::renew_url( $pid ) ); ?>">
												<?php esc_html_e( 'تمدید پشتیبانی', 'em-digital' ); ?>
											</a>
										<?php endif; ?>
									<?php endif; ?>
								</div>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}
}
