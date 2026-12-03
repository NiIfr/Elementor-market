<?php
defined( 'ABSPATH' ) || exit;
use EM\Core\Helpers;

if ( isset( $_GET['em_notice'] ) ) {
	$type = isset( $_GET['em_type'] ) ? sanitize_key( wp_unslash( $_GET['em_type'] ) ) : 'success';
	echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( rawurldecode( wp_unslash( $_GET['em_notice'] ) ) ) . '</p></div>';
}
?>
<div class="wrap em-admin-wrap">
	<h1><?php esc_html_e( 'تنظیمات المنتور مارکت', 'em-core' ); ?></h1>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="em_save_settings" />
		<?php wp_nonce_field( 'em_save_settings' ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th><label for="em_site_name"><?php esc_html_e( 'نام سایت', 'em-core' ); ?></label></th>
				<td><input name="em_site_name" id="em_site_name" type="text" class="regular-text" value="<?php echo esc_attr( Helpers::option( 'site_name', 'المنتور مارکت' ) ); ?>" /></td>
			</tr>
			<tr>
				<th><label for="em_commission_rate"><?php esc_html_e( 'کمیسیون پلتفرم (%)', 'em-core' ); ?></label></th>
				<td><input name="em_commission_rate" id="em_commission_rate" type="number" step="0.01" min="0" max="100" value="<?php echo esc_attr( Helpers::option( 'commission_rate', 20 ) ); ?>" /></td>
			</tr>
			<tr>
				<th><label for="em_hold_days"><?php esc_html_e( 'دوره نگه‌داشت فروش (روز)', 'em-core' ); ?></label></th>
				<td><input name="em_hold_days" id="em_hold_days" type="number" min="0" value="<?php echo esc_attr( Helpers::option( 'hold_days', 7 ) ); ?>" /></td>
			</tr>
			<tr>
				<th><label for="em_payout_min_amount"><?php esc_html_e( 'حداقل مبلغ تسویه', 'em-core' ); ?></label></th>
				<td><input name="em_payout_min_amount" id="em_payout_min_amount" type="number" min="0" value="<?php echo esc_attr( Helpers::option( 'payout_min_amount', 100000 ) ); ?>" /></td>
			</tr>
			<tr>
				<th><label for="em_payout_interval_days"><?php esc_html_e( 'بازه مجاز بین درخواست‌های تسویه (روز)', 'em-core' ); ?></label></th>
				<td><input name="em_payout_interval_days" id="em_payout_interval_days" type="number" min="0" value="<?php echo esc_attr( Helpers::option( 'payout_interval_days', 7 ) ); ?>" /></td>
			</tr>
			<tr>
				<th><label for="em_currency_label"><?php esc_html_e( 'برچسب ارز', 'em-core' ); ?></label></th>
				<td><input name="em_currency_label" id="em_currency_label" type="text" value="<?php echo esc_attr( Helpers::option( 'currency_label', 'تومان' ) ); ?>" /></td>
			</tr>
			<tr>
				<th><label for="em_sms_enabled"><?php esc_html_e( 'فعال‌سازی SMS', 'em-core' ); ?></label></th>
				<td>
					<label>
						<input name="em_sms_enabled" id="em_sms_enabled" type="checkbox" value="1" <?php checked( (int) Helpers::option( 'sms_enabled', 0 ), 1 ); ?> />
						<?php esc_html_e( 'ارسال پیامک OTP ورود و رویدادهای مهم (نیاز به فیلتر em_send_sms)', 'em-core' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'ورود با ایمیل همیشه فعال است. ورود با موبایل پس از فعال‌سازی SMS و اتصال درگاه از طریق فیلتر em_send_sms کار می‌کند. برای تست محلی می‌توانید EM_OTP_DEBUG را در wp-config تعریف کنید.', 'em-core' ); ?></p>
				</td>
			</tr>
		</table>
		<?php submit_button( __( 'ذخیره تنظیمات', 'em-core' ) ); ?>
	</form>
</div>
