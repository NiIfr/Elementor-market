<?php
namespace EM\Core;

defined( 'ABSPATH' ) || exit;

class Activator {
	public static function activate() {
		Roles\Roles::install();
		Database\Schema::install();
		self::seed_defaults();
		flush_rewrite_rules();
		update_option( 'em_core_db_version', EM_CORE_DB_VERSION );
	}

	private static function seed_defaults() {
		$defaults = array(
			'commission_rate'       => 20,
			'hold_days'             => 7,
			'payout_min_amount'     => 100000,
			'payout_interval_days'  => 7,
			'currency_label'        => 'تومان',
			'sms_enabled'           => 0,
			'site_name'             => 'المنتور مارکت',
		);

		foreach ( $defaults as $key => $value ) {
			if ( false === get_option( 'em_' . $key ) ) {
				update_option( 'em_' . $key, $value );
			}
		}
	}
}
