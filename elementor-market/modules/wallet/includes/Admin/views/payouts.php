<?php
defined( 'ABSPATH' ) || exit;
use EM\Core\Helpers;
if ( isset( $_GET['em_notice'] ) ) {
	$type = isset( $_GET['em_type'] ) ? sanitize_key( wp_unslash( $_GET['em_type'] ) ) : 'success';
	echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( rawurldecode( wp_unslash( $_GET['em_notice'] ) ) ) . '</p></div>';
}
?>
<div class="wrap em-admin-wrap">
	<h1><?php esc_html_e( 'درخواست‌های تسویه', 'em-wallet' ); ?></h1>
	<table class="widefat striped">
		<thead>
			<tr>
				<th>#</th>
				<th><?php esc_html_e( 'فروشنده', 'em-wallet' ); ?></th>
				<th><?php esc_html_e( 'مبلغ', 'em-wallet' ); ?></th>
				<th><?php esc_html_e( 'شبا', 'em-wallet' ); ?></th>
				<th><?php esc_html_e( 'وضعیت', 'em-wallet' ); ?></th>
				<th><?php esc_html_e( 'کد / واریز', 'em-wallet' ); ?></th>
				<th><?php esc_html_e( 'مسئول', 'em-wallet' ); ?></th>
				<th><?php esc_html_e( 'اقدام', 'em-wallet' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php if ( empty( $rows ) ) : ?>
			<tr><td colspan="8"><?php esc_html_e( 'موردی نیست.', 'em-wallet' ); ?></td></tr>
		<?php else : foreach ( $rows as $row ) :
			$user = get_userdata( $row->user_id );
			$proc = $row->processed_by ? get_userdata( $row->processed_by ) : null;
			?>
			<tr>
				<td><?php echo esc_html( $row->id ); ?></td>
				<td><?php echo esc_html( $user ? $user->display_name : $row->user_id ); ?></td>
				<td><?php echo esc_html( Helpers::money( $row->amount ) ); ?></td>
				<td><code><?php echo esc_html( $row->sheba ); ?></code></td>
				<td><span class="em-badge is-<?php echo esc_attr( $row->status ); ?>"><?php echo esc_html( $row->status ); ?></span></td>
				<td>
					<?php echo esc_html( $row->transaction_code ?: '—' ); ?>
					<?php if ( ! empty( $row->deposit_id ) ) : ?>
						<br/><small><?php echo esc_html( $row->deposit_id ); ?></small>
					<?php endif; ?>
					<?php if ( ! empty( $row->processed_at ) ) : ?>
						<br/><small><?php echo esc_html( $row->processed_at ); ?></small>
					<?php endif; ?>
				</td>
				<td><?php echo esc_html( $proc ? $proc->display_name : '—' ); ?></td>
				<td>
					<?php if ( 'pending' === $row->status ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:grid;gap:6px;max-width:300px;">
							<?php wp_nonce_field( 'em_payout_action' ); ?>
							<input type="hidden" name="payout_id" value="<?php echo esc_attr( $row->id ); ?>" />
							<input type="text" name="transaction_code" placeholder="<?php esc_attr_e( 'کد تراکنش', 'em-wallet' ); ?>" required />
							<input type="text" name="deposit_id" placeholder="<?php esc_attr_e( 'شناسه واریز', 'em-wallet' ); ?>" />
							<input type="text" name="processor" placeholder="<?php esc_attr_e( 'پردازش‌گر (مثلاً manual)', 'em-wallet' ); ?>" value="manual" />
							<input type="text" name="admin_note" placeholder="<?php esc_attr_e( 'یادداشت', 'em-wallet' ); ?>" />
							<button class="button button-primary" name="action" value="em_payout_complete"><?php esc_html_e( 'تسویه و ارسال کد', 'em-wallet' ); ?></button>
							<button class="button em-confirm" data-confirm="<?php esc_attr_e( 'رد شود و مبلغ فقط یک‌بار برگردد؟', 'em-wallet' ); ?>" name="action" value="em_payout_reject"><?php esc_html_e( 'رد', 'em-wallet' ); ?></button>
						</form>
					<?php else : ?>
						—
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; endif; ?>
		</tbody>
	</table>
</div>
