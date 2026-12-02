<?php
namespace EM\LicenseBridge;

defined( 'ABSPATH' ) || exit;

class Hooks {
	public static function init() {
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'on_completed' ), 30 );
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'product_field' ) );
		add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save_product_field' ) );
		add_shortcode( 'em_my_licenses', array( __CLASS__, 'my_licenses' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'rest' ) );
	}

	public static function on_completed( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		Bridge::provider()->issue_for_order( $order );
		/**
		 * Fires after license bridge attempted issuance.
		 *
		 * @param \WC_Order $order Order.
		 */
		do_action( 'em_licenses_issued', $order );
	}

	public static function product_field() {
		woocommerce_wp_checkbox(
			array(
				'id'          => '_em_license_enabled',
				'label'       => __( 'نیاز به لایسنس', 'em-license-bridge' ),
				'description' => __( 'پس از اتصال پلاگین لایسنس، برای این محصول لایسنس صادر می‌شود.', 'em-license-bridge' ),
			)
		);
	}

	public static function save_product_field( $post_id ) {
		$value = isset( $_POST['_em_license_enabled'] ) ? 'yes' : 'no';
		update_post_meta( $post_id, '_em_license_enabled', 'yes' === $value ? 1 : 0 );
	}

	public static function my_licenses() {
		if ( ! is_user_logged_in() ) {
			return '<div class="em-notice is-info">' . esc_html__( 'وارد شوید.', 'em-license-bridge' ) . '</div>';
		}
		$licenses = Bridge::provider()->get_user_licenses( get_current_user_id() );

		ob_start();
		?>
		<div class="em-dash-layout em-buyer-panel em-licenses-panel">
			<header class="em-dash-head">
				<div>
					<p class="em-dash-kicker"><?php esc_html_e( 'پنل خریدار', 'em-license-bridge' ); ?></p>
					<h1><?php esc_html_e( 'لایسنس‌ها و کلیدها', 'em-license-bridge' ); ?></h1>
					<p class="em-dash-lead"><?php esc_html_e( 'کلیدهای فعال‌سازی محصولات خریداری‌شده را ببینید و در صورت نیاز دامنه را مدیریت کنید.', 'em-license-bridge' ); ?></p>
				</div>
				<div class="em-dash-head__actions">
					<span class="em-chip"><?php echo esc_html( sprintf( /* translators: %d count */ __( '%d لایسنس', 'em-license-bridge' ), is_array( $licenses ) ? count( $licenses ) : 0 ) ); ?></span>
					<a class="em-btn em-btn-ghost" href="<?php echo esc_url( home_url( '/my-downloads/' ) ); ?>"><?php esc_html_e( 'دانلودهای من', 'em-license-bridge' ); ?></a>
				</div>
			</header>

			<?php if ( empty( $licenses ) ) : ?>
				<div class="em-panel em-empty-state em-empty-state--dashed">
					<div class="em-empty-state__icon" aria-hidden="true">🔑</div>
					<h2><?php esc_html_e( 'لایسنسی ثبت نشده', 'em-license-bridge' ); ?></h2>
					<p><?php esc_html_e( 'لایسنسی ثبت نشده یا پلاگین لایسنس هنوز متصل نیست. محصولات رایگان معمولاً کلید لایسنس ندارند.', 'em-license-bridge' ); ?></p>
					<a class="em-btn em-btn-primary" href="<?php echo esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) ); ?>"><?php esc_html_e( 'مشاهده محصولات فروشگاه', 'em-license-bridge' ); ?></a>
				</div>
			<?php else : ?>
				<div class="em-panel em-licenses-table-wrap">
					<table class="em-table em-licenses-table">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'محصول / برچسب', 'em-license-bridge' ); ?></th>
								<th scope="col"><?php esc_html_e( 'وضعیت', 'em-license-bridge' ); ?></th>
								<th scope="col"><?php esc_html_e( 'کلید لایسنس', 'em-license-bridge' ); ?></th>
							</tr>
						</thead>
						<tbody>
						<?php foreach ( $licenses as $license ) :
							$key    = is_array( $license ) ? ( $license['key'] ?? '' ) : (string) $license;
							$label  = is_array( $license ) ? ( $license['label'] ?? $key ) : $key;
							$status = is_array( $license ) ? ( $license['status'] ?? 'active' ) : 'active';
							$active = 'active' === $status || 'activated' === $status;
							?>
							<tr>
								<td data-label="<?php esc_attr_e( 'محصول', 'em-license-bridge' ); ?>">
									<strong><?php echo esc_html( $label ); ?></strong>
								</td>
								<td data-label="<?php esc_attr_e( 'وضعیت', 'em-license-bridge' ); ?>">
									<?php if ( $active ) : ?>
										<span class="em-status is-published"><?php esc_html_e( 'فعال', 'em-license-bridge' ); ?></span>
									<?php else : ?>
										<span class="em-status"><?php esc_html_e( 'فعال‌نشده', 'em-license-bridge' ); ?></span>
									<?php endif; ?>
								</td>
								<td data-label="<?php esc_attr_e( 'کلید', 'em-license-bridge' ); ?>">
									<code class="em-license-chip" tabindex="0"><?php echo esc_html( $key ); ?></code>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function rest() {
		register_rest_route(
			'em/v1',
			'/license/validate',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => static function ( $request ) {
					$key     = sanitize_text_field( $request->get_param( 'key' ) );
					$context = array(
						'domain'     => sanitize_text_field( $request->get_param( 'domain' ) ),
						'product_id' => absint( $request->get_param( 'product_id' ) ),
					);
					$result = Bridge::provider()->validate( $key, $context );
					if ( is_wp_error( $result ) ) {
						return $result;
					}
					return rest_ensure_response( $result );
				},
			)
		);
	}
}
