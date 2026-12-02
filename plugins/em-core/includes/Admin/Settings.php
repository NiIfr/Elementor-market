<?php
namespace EM\Core\Admin;

use EM\Core\Helpers;

defined( 'ABSPATH' ) || exit;

class Settings {
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_post_em_save_settings', array( __CLASS__, 'save' ) );
	}

	public static function register() {
		register_setting( 'em_settings', 'em_commission_rate' );
		register_setting( 'em_settings', 'em_hold_days' );
		register_setting( 'em_settings', 'em_payout_min_amount' );
		register_setting( 'em_settings', 'em_payout_interval_days' );
		register_setting( 'em_settings', 'em_currency_label' );
		register_setting( 'em_settings', 'em_sms_enabled' );
		register_setting( 'em_settings', 'em_site_name' );
	}

	public static function save() {
		if ( ! current_user_can( 'em_manage_settings' ) ) {
			wp_die( esc_html__( 'دسترسی ندارید.', 'em-core' ) );
		}
		check_admin_referer( 'em_save_settings' );

		$fields = array(
			'commission_rate'      => 'float',
			'hold_days'            => 'int',
			'payout_min_amount'    => 'float',
			'payout_interval_days' => 'int',
			'currency_label'       => 'text',
			'sms_enabled'          => 'int',
			'site_name'            => 'text',
		);

		foreach ( $fields as $key => $type ) {
			$raw = isset( $_POST[ 'em_' . $key ] ) ? wp_unslash( $_POST[ 'em_' . $key ] ) : '';
			if ( 'sms_enabled' === $key ) {
				$value = isset( $_POST['em_sms_enabled'] ) ? 1 : 0;
			} elseif ( 'float' === $type ) {
				$value = (float) $raw;
			} elseif ( 'int' === $type ) {
				$value = (int) $raw;
			} else {
				$value = sanitize_text_field( $raw );
			}
			Helpers::update_option( $key, $value );
		}

		AuditLog::record( 'settings_updated', 'settings', 0, __( 'تنظیمات مارکت به‌روزرسانی شد.', 'em-core' ) );
		Helpers::redirect_with_notice( admin_url( 'admin.php?page=em-settings' ), 'success', __( 'تنظیمات ذخیره شد.', 'em-core' ) );
	}

	public static function render() {
		if ( ! current_user_can( 'em_manage_settings' ) ) {
			return;
		}
		include EM_CORE_PATH . 'includes/Admin/views/settings.php';
	}
}
