<?php
namespace EM\Wallet\Admin;

use EM\Core\Helpers;
use EM\Wallet\WalletService;

defined( 'ABSPATH' ) || exit;

class Discrepancies {
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 26 );
	}

	public static function menu() {
		$parent = current_user_can( 'em_manage_marketplace' ) ? 'em-dashboard' : 'em-payouts';
		add_submenu_page(
			$parent,
			__( 'اختلاف‌های مالی', 'em-wallet' ),
			__( 'اختلاف‌های مالی', 'em-wallet' ),
			'em_manage_payouts',
			'em-wallet-discrepancies',
			array( __CLASS__, 'render' )
		);
	}

	public static function render() {
		if ( ! current_user_can( 'em_manage_payouts' ) ) {
			return;
		}
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT * FROM ' . WalletService::discrepancy_table() . ' ORDER BY FIELD(status,"open","resolved"), id DESC LIMIT 100' );
		?>
		<div class="wrap em-admin-wrap">
			<h1><?php esc_html_e( 'اختلاف‌های مالی (بررسی دستی)', 'em-wallet' ); ?></h1>
			<p class="description"><?php esc_html_e( 'مواردی مثل بازپرداخت بعد از تسویه که بدون کسر خودکار مانده منفی، برای تیم مالی ثبت شده‌اند.', 'em-wallet' ); ?></p>
			<table class="widefat striped">
				<thead>
					<tr>
						<th>#</th>
						<th><?php esc_html_e( 'فروشنده', 'em-wallet' ); ?></th>
						<th><?php esc_html_e( 'مبلغ', 'em-wallet' ); ?></th>
						<th><?php esc_html_e( 'دلیل', 'em-wallet' ); ?></th>
						<th><?php esc_html_e( 'سفارش', 'em-wallet' ); ?></th>
						<th><?php esc_html_e( 'وضعیت', 'em-wallet' ); ?></th>
						<th><?php esc_html_e( 'زمان', 'em-wallet' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php if ( empty( $rows ) ) : ?>
					<tr><td colspan="7"><?php esc_html_e( 'موردی نیست.', 'em-wallet' ); ?></td></tr>
				<?php else : foreach ( $rows as $row ) :
					$user = get_userdata( $row->user_id );
					?>
					<tr>
						<td><?php echo esc_html( $row->id ); ?></td>
						<td><?php echo esc_html( $user ? $user->display_name : $row->user_id ); ?></td>
						<td><?php echo esc_html( Helpers::money( $row->amount ) ); ?></td>
						<td><code><?php echo esc_html( $row->reason ); ?></code></td>
						<td><?php echo esc_html( $row->order_id ?: '—' ); ?></td>
						<td><?php echo esc_html( $row->status ); ?></td>
						<td><?php echo esc_html( $row->created_at ); ?></td>
					</tr>
				<?php endforeach; endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
