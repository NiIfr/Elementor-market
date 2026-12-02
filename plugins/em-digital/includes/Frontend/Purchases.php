<?php
namespace EM\Digital\Frontend;

use EM\Digital\Download\SecureDownload;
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
		$orders  = wc_get_orders(
			array(
				'customer_id' => $user_id,
				'status'      => array( 'wc-completed', 'wc-processing' ),
				'limit'       => 50,
			)
		);

		$items = array();
		foreach ( $orders as $order ) {
			foreach ( $order->get_items() as $item ) {
				$pid = $item->get_product_id();
				$items[ $pid ] = array(
					'product_id' => $pid,
					'title'      => $item->get_name(),
					'order_id'   => $order->get_id(),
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
						);
					}
				}
			}
		}

		ob_start();
		?>
		<div class="em-panel em-my-downloads">
			<h2><?php esc_html_e( 'دانلودهای من', 'em-digital' ); ?></h2>
			<?php if ( empty( $items ) ) : ?>
				<p><?php esc_html_e( 'خریدی ثبت نشده است.', 'em-digital' ); ?></p>
			<?php else : ?>
				<ul>
					<?php foreach ( $items as $row ) :
						$ver = Versions::current( $row['product_id'] );
						?>
						<li style="margin-bottom:10px;">
							<strong><?php echo esc_html( $row['title'] ); ?></strong>
							<?php if ( $ver ) : ?>
								— <?php printf( esc_html__( 'نسخه %s', 'em-digital' ), esc_html( $ver->version ) ); ?>
							<?php endif; ?>
							<br/>
							<a class="em-btn em-btn-primary" href="<?php echo esc_url( SecureDownload::url( $row['product_id'] ) ); ?>"><?php esc_html_e( 'دانلود', 'em-digital' ); ?></a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}
}
