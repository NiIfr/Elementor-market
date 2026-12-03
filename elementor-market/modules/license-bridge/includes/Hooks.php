<?php
namespace EM\LicenseBridge;

defined( 'ABSPATH' ) || exit;

class Hooks {
	public static function init() {
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'on_completed' ), 30 );
		add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'on_completed' ), 30 );
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'product_field' ) );
		add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save_product_field' ) );
		add_shortcode( 'em_my_licenses', array( __CLASS__, 'my_licenses' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'rest' ) );
		add_action( 'admin_post_em_release_license_domain', array( __CLASS__, 'release_domain' ) );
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
		global $post;
		$type = $post ? get_post_meta( $post->ID, '_em_product_type', true ) : '';
		$hint = in_array( $type, array( 'plugin', 'theme' ), true )
			? __( 'برای پلاگین و قالب به‌صورت پیش‌فرض فعال است؛ هر خرید یک کلید جدا با سقف دامنه می‌گیرد.', 'em-license-bridge' )
			: __( 'برای کیت/فایل/پک معمولاً خاموش بگذارید مگر اینکه فعال‌سازی دامنه لازم باشد.', 'em-license-bridge' );

		woocommerce_wp_checkbox(
			array(
				'id'          => '_em_license_enabled',
				'label'       => __( 'نیاز به لایسنس', 'em-license-bridge' ),
				'description' => $hint,
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => '_em_product_slug',
				'label'       => __( 'اسلاگ بسته لایسنس', 'em-license-bridge' ),
				'desc_tip'    => true,
				'description' => __( 'اسلاگ ثابت افزونه/قالب برای REST (مثلاً my-plugin). خالی = نامک نوشته.', 'em-license-bridge' ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'                => '_em_license_max_activations',
				'label'             => __( 'سقف دامنه هر لایسنس', 'em-license-bridge' ),
				'type'              => 'number',
				'custom_attributes' => array(
					'min'  => '1',
					'step' => '1',
				),
				'desc_tip'          => true,
				'description'       => __( 'پیش‌فرض سراسری ۱ دامنه است مگر اینجا مقدار بگذارید.', 'em-license-bridge' ),
			)
		);
	}

	public static function save_product_field( $post_id ) {
		$type = get_post_meta( $post_id, '_em_product_type', true );
		if ( isset( $_POST['em_product_type'] ) ) {
			$type = sanitize_key( wp_unslash( $_POST['em_product_type'] ) );
		}

		$woo_save = isset( $_POST['woocommerce_meta_nonce'] ) || isset( $_POST['_em_license_enabled'] ) || isset( $_POST['_em_product_slug'] );
		if ( $woo_save ) {
			// Checkbox is only posted when checked.
			$enabled = isset( $_POST['_em_license_enabled'] ) ? 1 : 0;
			update_post_meta( $post_id, '_em_license_enabled', $enabled );
		} elseif ( in_array( $type, array( 'plugin', 'theme' ), true ) && ! metadata_exists( 'post', $post_id, '_em_license_enabled' ) ) {
			update_post_meta( $post_id, '_em_license_enabled', 1 );
		}

		if ( isset( $_POST['_em_product_slug'] ) ) {
			update_post_meta( $post_id, '_em_product_slug', sanitize_title( wp_unslash( $_POST['_em_product_slug'] ) ) );
		}
		if ( isset( $_POST['_em_license_max_activations'] ) ) {
			$max = absint( $_POST['_em_license_max_activations'] );
			if ( $max > 0 ) {
				update_post_meta( $post_id, '_em_license_max_activations', $max );
			} else {
				delete_post_meta( $post_id, '_em_license_max_activations' );
			}
		}
	}

	public static function my_licenses() {
		if ( ! is_user_logged_in() ) {
			return '<div class="em-notice is-info">' . esc_html__( 'وارد شوید.', 'em-license-bridge' ) . '</div>';
		}

		$user_id  = get_current_user_id();
		$licenses = Bridge::provider()->get_user_licenses( $user_id );

		ob_start();
		if ( isset( $_GET['em_notice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$type = isset( $_GET['em_type'] ) ? sanitize_key( wp_unslash( $_GET['em_type'] ) ) : 'info'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="em-notice is-' . esc_attr( $type ) . '">' . esc_html( rawurldecode( wp_unslash( $_GET['em_notice'] ) ) ) . '</div>'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.EscapeOutput
		}
		?>
		<div class="em-dash-layout em-buyer-panel em-licenses-panel">
			<header class="em-dash-head">
				<div>
					<p class="em-dash-kicker"><?php esc_html_e( 'پنل خریدار', 'em-license-bridge' ); ?></p>
					<h1><?php esc_html_e( 'لایسنس‌ها و کلیدها', 'em-license-bridge' ); ?></h1>
					<p class="em-dash-lead"><?php esc_html_e( 'هر خرید قالب یا پلاگین یک کلید جدا دارد. دامنه را فعال یا آزاد کنید؛ استفاده نامحدود روی دامنه‌های دیگر مجاز نیست.', 'em-license-bridge' ); ?></p>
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
					<p><?php esc_html_e( 'پس از خرید قالب یا پلاگین، کلید لایسنس اینجا نمایش داده می‌شود. کیت و فایل معمولاً لایسنس ندارند.', 'em-license-bridge' ); ?></p>
					<a class="em-btn em-btn-primary" href="<?php echo esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) ); ?>"><?php esc_html_e( 'مشاهده محصولات فروشگاه', 'em-license-bridge' ); ?></a>
				</div>
			<?php else : ?>
				<div class="em-panel em-licenses-table-wrap">
					<table class="em-table em-licenses-table">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'محصول', 'em-license-bridge' ); ?></th>
								<th scope="col"><?php esc_html_e( 'وضعیت', 'em-license-bridge' ); ?></th>
								<th scope="col"><?php esc_html_e( 'کلید لایسنس', 'em-license-bridge' ); ?></th>
								<th scope="col"><?php esc_html_e( 'دامنه‌ها', 'em-license-bridge' ); ?></th>
							</tr>
						</thead>
						<tbody>
						<?php foreach ( $licenses as $license ) :
							$key     = is_array( $license ) ? ( $license['key'] ?? '' ) : (string) $license;
							$label   = is_array( $license ) ? ( $license['label'] ?? $key ) : $key;
							$status  = is_array( $license ) ? ( $license['status'] ?? 'inactive' ) : 'inactive';
							$domains = is_array( $license ) ? ( $license['domains'] ?? array() ) : array();
							$used    = is_array( $license ) ? (int) ( $license['activations_used'] ?? count( $domains ) ) : 0;
							$max     = is_array( $license ) ? (int) ( $license['max_activations'] ?? 1 ) : 1;
							$active  = 'active' === $status || $used > 0;
							?>
							<tr>
								<td data-label="<?php esc_attr_e( 'محصول', 'em-license-bridge' ); ?>">
									<strong><?php echo esc_html( $label ); ?></strong>
									<?php if ( ! empty( $license['order_id'] ) ) : ?>
										<div style="color:var(--em-muted);font-size:.82rem;">
											<?php printf( esc_html__( 'سفارش #%d', 'em-license-bridge' ), (int) $license['order_id'] ); ?>
										</div>
									<?php endif; ?>
								</td>
								<td data-label="<?php esc_attr_e( 'وضعیت', 'em-license-bridge' ); ?>">
									<?php if ( $active ) : ?>
										<span class="em-status is-published"><?php esc_html_e( 'فعال‌شده', 'em-license-bridge' ); ?></span>
									<?php else : ?>
										<span class="em-status"><?php esc_html_e( 'فعال‌نشده', 'em-license-bridge' ); ?></span>
									<?php endif; ?>
									<div style="color:var(--em-muted);font-size:.78rem;margin-top:4px;">
										<?php echo esc_html( $used . ' / ' . $max ); ?>
									</div>
								</td>
								<td data-label="<?php esc_attr_e( 'کلید', 'em-license-bridge' ); ?>">
									<code class="em-license-chip" tabindex="0"><?php echo esc_html( $key ); ?></code>
								</td>
								<td data-label="<?php esc_attr_e( 'دامنه‌ها', 'em-license-bridge' ); ?>">
									<?php if ( empty( $domains ) ) : ?>
										<span style="color:var(--em-muted);"><?php esc_html_e( 'هنوز دامنه‌ای ثبت نشده', 'em-license-bridge' ); ?></span>
									<?php else : ?>
										<ul class="em-license-domains">
										<?php foreach ( $domains as $row ) :
											$domain = is_array( $row ) ? ( $row['domain'] ?? '' ) : (string) $row;
											if ( ! $domain ) {
												continue;
											}
											?>
											<li>
												<code dir="ltr"><?php echo esc_html( $domain ); ?></code>
												<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
													<input type="hidden" name="action" value="em_release_license_domain" />
													<input type="hidden" name="license_key" value="<?php echo esc_attr( $key ); ?>" />
													<input type="hidden" name="domain" value="<?php echo esc_attr( $domain ); ?>" />
													<?php wp_nonce_field( 'em_release_license_domain' ); ?>
													<button type="submit" class="em-btn em-btn-soft em-btn-sm"><?php esc_html_e( 'آزاد کردن', 'em-license-bridge' ); ?></button>
												</form>
											</li>
										<?php endforeach; ?>
										</ul>
									<?php endif; ?>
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

	public static function release_domain() {
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url( home_url( '/my-licenses/' ) ) );
			exit;
		}
		check_admin_referer( 'em_release_license_domain' );

		$key    = strtoupper( sanitize_text_field( wp_unslash( $_POST['license_key'] ?? '' ) ) );
		$domain = LicenseService::normalize_domain( wp_unslash( $_POST['domain'] ?? '' ) );
		$row    = LicenseService::get_by_key( $key );

		if ( ! $row || (int) $row->user_id !== get_current_user_id() ) {
			wp_safe_redirect( add_query_arg( array( 'em_type' => 'error', 'em_notice' => rawurlencode( __( 'لایسنس معتبر نیست.', 'em-license-bridge' ) ) ), home_url( '/my-licenses/' ) ) );
			exit;
		}

		LicenseService::deactivate( $key, $domain );
		wp_safe_redirect( add_query_arg( array( 'em_type' => 'success', 'em_notice' => rawurlencode( __( 'دامنه آزاد شد.', 'em-license-bridge' ) ) ), home_url( '/my-licenses/' ) ) );
		exit;
	}

	public static function rest() {
		$public = array(
			'permission_callback' => '__return_true',
		);

		register_rest_route(
			'em/v1',
			'/license/activate',
			array_merge(
				$public,
				array(
					'methods'  => 'POST',
					'callback' => array( __CLASS__, 'rest_activate' ),
				)
			)
		);
		register_rest_route(
			'em/v1',
			'/license/deactivate',
			array_merge(
				$public,
				array(
					'methods'  => 'POST',
					'callback' => array( __CLASS__, 'rest_deactivate' ),
				)
			)
		);
		register_rest_route(
			'em/v1',
			'/license/status',
			array_merge(
				$public,
				array(
					'methods'  => 'GET',
					'callback' => array( __CLASS__, 'rest_status' ),
				)
			)
		);
		register_rest_route(
			'em/v1',
			'/license/validate',
			array_merge(
				$public,
				array(
					'methods'  => 'POST',
					'callback' => array( __CLASS__, 'rest_validate' ),
				)
			)
		);
	}

	private static function rest_args( \WP_REST_Request $request ) {
		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = array();
		}
		return array(
			'license' => strtoupper( sanitize_text_field( $params['license'] ?? $request->get_param( 'license' ) ?? '' ) ),
			'domain'  => sanitize_text_field( $params['domain'] ?? $request->get_param( 'domain' ) ?? '' ),
			'slug'    => sanitize_title( $params['slug'] ?? $request->get_param( 'slug' ) ?? '' ),
		);
	}

	public static function rest_activate( \WP_REST_Request $request ) {
		$args   = self::rest_args( $request );
		$result = LicenseService::activate( $args['license'], $args['domain'], $args['slug'] );
		if ( is_wp_error( $result ) ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'code'    => $result->get_error_code(),
					'message' => $result->get_error_message(),
				),
				400
			);
		}
		$status = LicenseService::status( $args['license'], $args['domain'], $args['slug'] );
		return array_merge( array( 'success' => true, 'message' => __( 'لایسنس روی دامنه فعال شد.', 'em-license-bridge' ) ), is_array( $status ) ? $status : array() );
	}

	public static function rest_deactivate( \WP_REST_Request $request ) {
		$args   = self::rest_args( $request );
		$result = LicenseService::deactivate( $args['license'], $args['domain'] );
		if ( is_wp_error( $result ) ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'code'    => $result->get_error_code(),
					'message' => $result->get_error_message(),
				),
				400
			);
		}
		return array(
			'success' => true,
			'message' => __( 'دامنه آزاد شد.', 'em-license-bridge' ),
		);
	}

	public static function rest_status( \WP_REST_Request $request ) {
		$args   = self::rest_args( $request );
		$status = LicenseService::status( $args['license'], $args['domain'], $args['slug'] );
		if ( is_wp_error( $status ) ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'code'    => $status->get_error_code(),
					'message' => $status->get_error_message(),
				),
				400
			);
		}
		return array_merge( array( 'success' => true ), $status );
	}

	public static function rest_validate( \WP_REST_Request $request ) {
		$key     = sanitize_text_field( $request->get_param( 'key' ) ?: ( $request->get_param( 'license' ) ?: '' ) );
		$context = array(
			'domain'     => sanitize_text_field( $request->get_param( 'domain' ) ),
			'product_id' => absint( $request->get_param( 'product_id' ) ),
			'slug'       => sanitize_title( $request->get_param( 'slug' ) ),
		);
		$result = Bridge::provider()->validate( $key, $context );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return rest_ensure_response( $result );
	}
}
