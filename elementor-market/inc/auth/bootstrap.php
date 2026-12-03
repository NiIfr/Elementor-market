<?php
/**
 * Auth bootstrap: OTP login/register for guests hitting account CTAs.
 *
 * @package ElementorMarket
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/otp.php';
require_once __DIR__ . '/sms-ippanel.php';
require_once __DIR__ . '/ajax.php';

/**
 * Front-end auth page URL (ثبت‌نام / ورود).
 */
function em_auth_url( $redirect_to = '' ) {
	$url = home_url( '/register/' );
	if ( $redirect_to ) {
		$url = add_query_arg( 'redirect_to', rawurlencode( $redirect_to ), $url );
	}
	return $url;
}

/**
 * Point login_url() to the themed auth page (keeps admin wp-login usable via ?em_wp_login=1).
 */
function em_auth_filter_login_url( $login_url, $redirect = '', $force_reauth = false ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $login_url;
	}
	return em_auth_url( $redirect );
}
add_filter( 'login_url', 'em_auth_filter_login_url', 10, 3 );

/**
 * Redirect classic wp-login form to auth page (except password reset / explicit admin).
 */
function em_auth_redirect_wp_login() {
	if ( isset( $_REQUEST['em_wp_login'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : 'login'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( in_array( $action, array( 'logout', 'lostpassword', 'retrievepassword', 'resetpass', 'rp', 'confirmaction' ), true ) ) {
		return;
	}
	if ( ! empty( $_GET['interim-login'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}

	$redirect = isset( $_REQUEST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_REQUEST['redirect_to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	wp_safe_redirect( em_auth_url( $redirect ) );
	exit;
}
add_action( 'login_form_login', 'em_auth_redirect_wp_login' );

/**
 * Enqueue auth assets on the auth template / register page.
 */
function em_auth_enqueue_assets() {
	if ( ! is_page_template( 'page-templates/template-auth.php' ) && ! is_page( 'register' ) ) {
		return;
	}

	wp_enqueue_script(
		'em-auth',
		EM_THEME_URI . '/assets/js/auth.js',
		array(),
		EM_THEME_VERSION,
		true
	);
	wp_localize_script(
		'em-auth',
		'emAuth',
		array(
			'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
			'nonce'      => wp_create_nonce( 'em_auth' ),
			'redirectTo' => isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : home_url( '/my-downloads/' ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			'i18n'       => array(
				'sending'  => __( 'در حال ارسال کد…', 'elementor-market' ),
				'verifying'=> __( 'در حال بررسی…', 'elementor-market' ),
				'resend'   => __( 'ارسال مجدد کد', 'elementor-market' ),
				'error'    => __( 'خطایی رخ داد. دوباره تلاش کنید.', 'elementor-market' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'em_auth_enqueue_assets', 30 );

/**
 * Markup for OTP auth form.
 */
function em_auth_render_form() {
	if ( is_user_logged_in() ) {
		ob_start();
		?>
		<div class="em-notice is-success"><?php esc_html_e( 'وارد شده‌اید.', 'elementor-market' ); ?></div>
		<p>
			<a class="em-btn em-btn-primary" href="<?php echo esc_url( home_url( '/my-downloads/' ) ); ?>"><?php esc_html_e( 'رفتن به پنل خریدار', 'elementor-market' ); ?></a>
		</p>
		<?php
		return ob_get_clean();
	}

	ob_start();
	?>
	<div class="em-auth-otp" data-em-auth>
		<div class="em-auth-otp__intro">
			<h2 class="em-auth-otp__title"><?php esc_html_e( 'ورود یا ثبت‌نام', 'elementor-market' ); ?></h2>
			<p class="em-auth-otp__lead"><?php esc_html_e( 'با ایمیل یا شماره موبایل وارد شوید؛ کد یک‌بارمصرف برایتان ارسال می‌شود.', 'elementor-market' ); ?></p>
		</div>

		<div class="em-auth-otp__alert" data-auth-alert hidden role="alert"></div>

		<form class="em-auth-otp__step is-active" data-auth-step="identifier" novalidate>
			<div class="em-form-row">
				<label for="em-auth-identifier"><?php esc_html_e( 'ایمیل یا شماره موبایل', 'elementor-market' ); ?></label>
				<input id="em-auth-identifier" name="identifier" type="text" inputmode="email" autocomplete="username" required placeholder="email@example.com یا 09xxxxxxxxx" dir="ltr" />
			</div>
			<button type="submit" class="em-btn em-btn-primary em-btn-block" data-auth-submit-id>
				<?php esc_html_e( 'دریافت کد تأیید', 'elementor-market' ); ?>
			</button>
		</form>

		<form class="em-auth-otp__step" data-auth-step="code" novalidate hidden>
			<p class="em-auth-otp__hint" data-auth-hint></p>
			<div class="em-form-row">
				<label for="em-auth-code"><?php esc_html_e( 'کد تأیید', 'elementor-market' ); ?></label>
				<input id="em-auth-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" required maxlength="8" placeholder="------" dir="ltr" />
			</div>
			<button type="submit" class="em-btn em-btn-primary em-btn-block" data-auth-submit-code>
				<?php esc_html_e( 'ورود به حساب', 'elementor-market' ); ?>
			</button>
			<div class="em-auth-otp__toolbar">
				<button type="button" class="em-btn em-btn-ghost em-btn-sm" data-auth-back><?php esc_html_e( 'تغییر ایمیل / موبایل', 'elementor-market' ); ?></button>
				<button type="button" class="em-btn em-btn-soft em-btn-sm" data-auth-resend><?php esc_html_e( 'ارسال مجدد کد', 'elementor-market' ); ?></button>
			</div>
		</form>
	</div>
	<?php
	return ob_get_clean();
}

add_shortcode( 'em_auth_form', 'em_auth_render_form' );
