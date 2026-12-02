<?php
defined( 'ABSPATH' ) || exit;
?>
<div class="wrap em-admin-wrap">
	<h1><?php esc_html_e( 'لاگ عملیات', 'em-core' ); ?></h1>
	<table class="widefat striped">
		<thead>
			<tr>
				<th><?php esc_html_e( 'شناسه', 'em-core' ); ?></th>
				<th><?php esc_html_e( 'عملیات', 'em-core' ); ?></th>
				<th><?php esc_html_e( 'پیام', 'em-core' ); ?></th>
				<th><?php esc_html_e( 'کاربر', 'em-core' ); ?></th>
				<th><?php esc_html_e( 'زمان', 'em-core' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php if ( empty( $rows ) ) : ?>
			<tr><td colspan="5"><?php esc_html_e( 'موردی ثبت نشده است.', 'em-core' ); ?></td></tr>
		<?php else : ?>
			<?php foreach ( $rows as $row ) : ?>
				<tr>
					<td><?php echo esc_html( $row->id ); ?></td>
					<td><code><?php echo esc_html( $row->action ); ?></code></td>
					<td><?php echo esc_html( $row->message ); ?></td>
					<td><?php echo esc_html( $row->actor_id ? get_userdata( $row->actor_id )->display_name ?? $row->actor_id : '—' ); ?></td>
					<td><?php echo esc_html( $row->created_at ); ?></td>
				</tr>
			<?php endforeach; ?>
		<?php endif; ?>
		</tbody>
	</table>
</div>
