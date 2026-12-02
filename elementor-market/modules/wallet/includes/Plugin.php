<?php
namespace EM\Wallet;

defined( 'ABSPATH' ) || exit;

class Plugin {
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function init() {
		static $hooks = false;
		if ( $hooks ) {
			return;
		}
		$hooks = true;

		WalletService::init();
		RefundHandler::init();
		Payout\Service::init();
		Admin\Payouts::init();
		Admin\Discrepancies::init();
		Frontend\Shortcodes::init();

		add_action( 'em_process_order_earnings', array( WalletService::class, 'credit_from_order' ) );
		add_action( 'em_vendor_approved', array( WalletService::class, 'ensure_wallet' ) );
		add_action( 'em_release_pending_balances', array( WalletService::class, 'release_pending' ) );

		if ( ! wp_next_scheduled( 'em_release_pending_balances' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', 'em_release_pending_balances' );
		}
	}
}
