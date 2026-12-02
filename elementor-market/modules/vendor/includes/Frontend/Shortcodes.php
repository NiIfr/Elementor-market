<?php
namespace EM\Vendor\Frontend;

use EM\Vendor\Application\Repository;
use EM\Core\Roles\Roles;

defined( 'ABSPATH' ) || exit;

class Shortcodes {
	public static function init() {
		add_shortcode( 'em_become_vendor', array( __CLASS__, 'become_vendor' ) );
		add_action( 'admin_post_em_submit_vendor_application', array( __CLASS__, 'handle_submit' ) );
		add_action( 'admin_post_nopriv_em_submit_vendor_application', array( __CLASS__, 'handle_submit' ) );
	}

	public static function become_vendor() {
		if ( ! is_user_logged_in() ) {
			return '<div class="em-notice is-info">' . esc_html__( 'برای ثبت درخواست فروشندگی وارد شوید.', 'em-vendor' ) . '</div>';
		}

		$user_id = get_current_user_id();
		if ( Roles::is_vendor( $user_id ) ) {
			return '<div class="em-notice is-success">' . esc_html__( 'شما هم‌اکنون فروشنده هستید.', 'em-vendor' ) . ' <a href="' . esc_url( home_url( '/vendor-dashboard/' ) ) . '">' . esc_html__( 'ورود به پنل', 'em-vendor' ) . '</a></div>';
		}

		$invite_prefill = isset( $_GET['invite'] ) ? sanitize_text_field( wp_unslash( $_GET['invite'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$app = Repository::get_user_application( $user_id );
		ob_start();

		if ( isset( $_GET['em_notice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$type = isset( $_GET['em_type'] ) ? sanitize_key( wp_unslash( $_GET['em_type'] ) ) : 'info'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="em-notice is-' . esc_attr( $type ) . '">' . esc_html( rawurldecode( wp_unslash( $_GET['em_notice'] ) ) ) . '</div>'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		if ( $app && 'pending' === $app->status ) {
			echo '<div class="em-panel"><p>' . esc_html__( 'درخواست شما در صف بررسی مدیر است.', 'em-vendor' ) . '</p></div>';
			return ob_get_clean();
		}

		if ( $app && 'rejected' === $app->status ) {
			echo '<div class="em-notice is-error">' . esc_html__( 'درخواست قبلی رد شده. با دعوت معتبر می‌توانید دوباره ارسال کنید.', 'em-vendor' );
			if ( $app->admin_note ) {
				echo '<br/>' . esc_html( $app->admin_note );
			}
			echo '</div>';
		}
		?>
		<div class="em-panel em-become-vendor">
			<p><?php esc_html_e( 'ثبت‌نام فروشندگی فقط با دعوت معتبر و تأیید مدیریت امکان‌پذیر است.', 'em-vendor' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="em_submit_vendor_application" />
				<?php wp_nonce_field( 'em_submit_vendor_application' ); ?>
				<div class="em-form-row">
					<label><?php esc_html_e( 'کد دعوت', 'em-vendor' ); ?></label>
					<input type="text" name="invite_code" required value="<?php echo esc_attr( $invite_prefill ); ?>" autocomplete="off" />
				</div>
				<div class="em-form-row">
					<label><?php esc_html_e( 'نام فروشگاه', 'em-vendor' ); ?></label>
					<input type="text" name="shop_name" required />
				</div>
				<div class="em-form-grid-2">
					<div class="em-form-row">
						<label><?php esc_html_e( 'نامک فروشگاه', 'em-vendor' ); ?></label>
						<input type="text" name="shop_slug" placeholder="my-shop" />
					</div>
					<div class="em-form-row">
						<label><?php esc_html_e( 'موبایل', 'em-vendor' ); ?></label>
						<input type="text" name="phone" required />
					</div>
				</div>
				<div class="em-form-row">
					<label><?php esc_html_e( 'توضیحات', 'em-vendor' ); ?></label>
					<textarea name="description" rows="4"></textarea>
				</div>
				<div class="em-form-grid-2">
					<div class="em-form-row">
						<label><?php esc_html_e( 'شبا', 'em-vendor' ); ?></label>
						<input type="text" name="sheba" placeholder="IR..." />
					</div>
					<div class="em-form-row">
						<label><?php esc_html_e( 'کد ملی (اختیاری)', 'em-vendor' ); ?></label>
						<input type="text" name="national_id" />
					</div>
				</div>
				<button type="submit" class="em-btn em-btn-primary"><?php esc_html_e( 'ارسال درخواست', 'em-vendor' ); ?></button>
			</form>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function handle_submit() {
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url() );
			exit;
		}
		check_admin_referer( 'em_submit_vendor_application' );

		$result = Repository::create(
			get_current_user_id(),
			array(
				'invite_code' => isset( $_POST['invite_code'] ) ? wp_unslash( $_POST['invite_code'] ) : '',
				'shop_name'   => isset( $_POST['shop_name'] ) ? wp_unslash( $_POST['shop_name'] ) : '',
				'shop_slug'   => isset( $_POST['shop_slug'] ) ? wp_unslash( $_POST['shop_slug'] ) : '',
				'description' => isset( $_POST['description'] ) ? wp_unslash( $_POST['description'] ) : '',
				'phone'       => isset( $_POST['phone'] ) ? wp_unslash( $_POST['phone'] ) : '',
				'sheba'       => isset( $_POST['sheba'] ) ? wp_unslash( $_POST['sheba'] ) : '',
				'national_id' => isset( $_POST['national_id'] ) ? wp_unslash( $_POST['national_id'] ) : '',
			)
		);

		$redirect = wp_get_referer() ?: home_url( '/become-vendor/' );
		if ( is_wp_error( $result ) ) {
			\EM\Core\Helpers::redirect_with_notice( $redirect, 'error', $result->get_error_message() );
		}
		\EM\Core\Helpers::redirect_with_notice( $redirect, 'success', __( 'درخواست ثبت شد و پس از بررسی مدیر فعال می‌شود.', 'em-vendor' ) );
	}
}
