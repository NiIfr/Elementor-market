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
						<?php esc_html_e( 'ارسال پیامک OTP ورود با فراز اس‌ام‌اس / IPPanel', 'em-core' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'ورود با ایمیل همیشه فعال است. برای موبایل، پترن OTP را در پنل پیامک بسازید و تنظیمات زیر را پر کنید.', 'em-core' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="em_sms_provider"><?php esc_html_e( 'درگاه پیامک', 'em-core' ); ?></label></th>
				<td>
					<select name="em_sms_provider" id="em_sms_provider">
						<option value="ippanel" <?php selected( Helpers::option( 'sms_provider', 'ippanel' ), 'ippanel' ); ?>><?php esc_html_e( 'IPPanel Edge (پیشنهادی — فراز / آی‌پی‌پنل)', 'em-core' ); ?></option>
						<option value="faraz" <?php selected( Helpers::option( 'sms_provider', 'ippanel' ), 'faraz' ); ?>><?php esc_html_e( 'فراز اس‌ام‌اس (api.iranpayamak.com)', 'em-core' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th><label for="em_sms_api_key"><?php esc_html_e( 'کلید API / توکن', 'em-core' ); ?></label></th>
				<td>
					<?php $has_key = (string) Helpers::option( 'sms_api_key', '' ) !== ''; ?>
					<input name="em_sms_api_key" id="em_sms_api_key" type="password" class="regular-text" value="" autocomplete="new-password" placeholder="<?php echo $has_key ? esc_attr__( 'ذخیره شده — برای تغییر، کلید جدید وارد کنید', 'em-core' ) : ''; ?>" />
					<p class="description"><?php esc_html_e( 'توکن را از پنل فراز اس‌ام‌اس یا IPPanel بگیرید. خالی بگذارید تا مقدار فعلی حفظ شود.', 'em-core' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="em_sms_line_number"><?php esc_html_e( 'شماره خط ارسال', 'em-core' ); ?></label></th>
				<td>
					<input name="em_sms_line_number" id="em_sms_line_number" type="text" class="regular-text" dir="ltr" value="<?php echo esc_attr( Helpers::option( 'sms_line_number', '' ) ); ?>" placeholder="+983000505" />
					<p class="description"><?php esc_html_e( 'برای IPPanel معمولاً +983000505؛ برای فراز همان خط پنل (مثلاً 9000…).', 'em-core' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="em_sms_pattern_code"><?php esc_html_e( 'کد پترن OTP', 'em-core' ); ?></label></th>
				<td>
					<input name="em_sms_pattern_code" id="em_sms_pattern_code" type="text" class="regular-text" dir="ltr" value="<?php echo esc_attr( Helpers::option( 'sms_pattern_code', '' ) ); ?>" />
					<p class="description"><?php esc_html_e( 'کد پترن تأییدشده در پنل (مثلاً شامل متغیر code).', 'em-core' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="em_sms_pattern_var"><?php esc_html_e( 'نام متغیر پترن', 'em-core' ); ?></label></th>
				<td>
					<input name="em_sms_pattern_var" id="em_sms_pattern_var" type="text" class="regular-text" dir="ltr" value="<?php echo esc_attr( Helpers::option( 'sms_pattern_var', 'code' ) ); ?>" placeholder="code" />
					<p class="description"><?php esc_html_e( 'نام متغیر داخل پترن که کد OTP در آن جایگذاری می‌شود (پیش‌فرض: code).', 'em-core' ); ?></p>
				</td>
			</tr>
		</table>
		<?php submit_button( __( 'ذخیره تنظیمات', 'em-core' ) ); ?>
	</form>
</div>
