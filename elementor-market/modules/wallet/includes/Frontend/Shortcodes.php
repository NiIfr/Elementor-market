<?php
namespace EM\Wallet\Frontend;

use EM\Core\Helpers;
use EM\Core\Roles\Roles;
use EM\Wallet\WalletService;
use EM\Wallet\Payout\Service;

defined( 'ABSPATH' ) || exit;

class Shortcodes {
	public static function init() {
		add_shortcode( 'em_wallet', array( __CLASS__, 'render' ) );
		add_action( 'admin_post_em_request_payout', array( __CLASS__, 'request_payout' ) );
	}

	public static function render() {
		if ( ! is_user_logged_in() || ! Roles::is_vendor() ) {
			return '<div class="em-notice is-error">' . esc_html__( 'فقط فروشندگان کیف پول دارند.', 'em-wallet' ) . '</div>';
		}

		$user_id = get_current_user_id();
		$wallet  = WalletService::get( $user_id );
		$txs     = WalletService::transactions( $user_id, 30 );
		$min     = Helpers::option( 'payout_min_amount', 100000 );
		$interval = Helpers::option( 'payout_interval_days', 7 );

		ob_start();
		if ( isset( $_GET['em_notice'] ) ) {
			$type = isset( $_GET['em_type'] ) ? sanitize_key( wp_unslash( $_GET['em_type'] ) ) : 'info';
			echo '<div class="em-notice is-' . esc_attr( $type ) . '">' . esc_html( rawurldecode( wp_unslash( $_GET['em_notice'] ) ) ) . '</div>';
		}
		?>
		<div class="em-wallet em-dash-layout em-vendor-panel">
			<header class="em-dash-head">
				<div>
					<p class="em-dash-kicker"><?php esc_html_e( 'فروشنده', 'em-wallet' ); ?></p>
					<h1><?php esc_html_e( 'درخواست تسویه حساب', 'em-wallet' ); ?></h1>
					<p class="em-dash-lead"><?php esc_html_e( 'موجودی قابل برداشت را ببینید و درخواست تسویه ثبت کنید.', 'em-wallet' ); ?></p>
				</div>
				<a class="em-btn em-btn-ghost" href="<?php echo esc_url( home_url( '/vendor-dashboard/' ) ); ?>"><?php esc_html_e( 'بازگشت به پنل فروشنده', 'em-wallet' ); ?></a>
			</header>

			<div class="em-panel em-wallet-balance">
				<div>
					<span class="label"><?php esc_html_e( 'موجودی قابل برداشت فعلی', 'em-wallet' ); ?></span>
					<p class="em-wallet-balance__amount"><?php echo esc_html( Helpers::money( $wallet->available ) ); ?></p>
					<p class="em-wallet-balance__pending"><?php printf( esc_html__( 'در حال نگه‌داشت: %s', 'em-wallet' ), esc_html( Helpers::money( $wallet->pending ) ) ); ?></p>
				</div>
				<span class="em-status is-published"><?php esc_html_e( 'آماده درخواست', 'em-wallet' ); ?></span>
			</div>

			<div class="em-panel">
				<h2 class="em-panel__title"><?php esc_html_e( 'ثبت درخواست تسویه جدید', 'em-wallet' ); ?></h2>
				<p class="em-panel__lead">
					<?php
					printf(
						esc_html__( 'حداقل تسویه: %1$s | فاصله بین درخواست‌ها: %2$s روز', 'em-wallet' ),
						esc_html( Helpers::money( $min ) ),
						esc_html( $interval )
					);
					?>
				</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="em_request_payout" />
					<?php wp_nonce_field( 'em_request_payout' ); ?>
					<button type="submit" class="em-btn em-btn-primary em-btn-block"><?php esc_html_e( 'ثبت درخواست تسویه کل موجودی قابل برداشت', 'em-wallet' ); ?></button>
				</form>
			</div>

			<div class="em-panel">
				<h2 class="em-panel__title"><?php esc_html_e( 'تراکنش‌ها', 'em-wallet' ); ?></h2>
				<table class="em-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'نوع', 'em-wallet' ); ?></th>
							<th scope="col"><?php esc_html_e( 'مبلغ', 'em-wallet' ); ?></th>
							<th scope="col"><?php esc_html_e( 'وضعیت', 'em-wallet' ); ?></th>
							<th scope="col"><?php esc_html_e( 'زمان', 'em-wallet' ); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php if ( empty( $txs ) ) : ?>
						<tr><td colspan="4"><?php esc_html_e( 'تراکنشی نیست.', 'em-wallet' ); ?></td></tr>
					<?php else : foreach ( $txs as $tx ) : ?>
						<tr>
							<td data-label="<?php esc_attr_e( 'نوع', 'em-wallet' ); ?>"><?php echo esc_html( $tx->type ); ?></td>
							<td data-label="<?php esc_attr_e( 'مبلغ', 'em-wallet' ); ?>"><?php echo esc_html( Helpers::money( $tx->amount ) ); ?></td>
							<td data-label="<?php esc_attr_e( 'وضعیت', 'em-wallet' ); ?>"><?php echo esc_html( $tx->status ); ?></td>
							<td data-label="<?php esc_attr_e( 'زمان', 'em-wallet' ); ?>"><?php echo esc_html( $tx->created_at ); ?></td>
						</tr>
					<?php endforeach; endif; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function request_payout() {
		if ( ! is_user_logged_in() || ! Roles::is_vendor() ) {
			wp_die( esc_html__( 'دسترسی ندارید.', 'em-wallet' ) );
		}
		check_admin_referer( 'em_request_payout' );
		$result = Service::request( get_current_user_id() );
		$redirect = wp_get_referer() ?: home_url( '/' );
		if ( is_wp_error( $result ) ) {
			Helpers::redirect_with_notice( $redirect, 'error', $result->get_error_message() );
		}
		Helpers::redirect_with_notice( $redirect, 'success', __( 'درخواست تسویه ثبت شد.', 'em-wallet' ) );
	}
}
