<?php
defined( 'ABSPATH' ) || exit;
if ( isset( $_GET['em_notice'] ) ) {
	$type = isset( $_GET['em_type'] ) ? sanitize_key( wp_unslash( $_GET['em_type'] ) ) : 'success';
	echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( rawurldecode( wp_unslash( $_GET['em_notice'] ) ) ) . '</p></div>';
}
?>
<div class="wrap em-admin-wrap">
	<h1><?php esc_html_e( 'تیکت‌های پشتیبانی', 'em-ticket' ); ?></h1>
	<table class="widefat striped">
		<thead>
			<tr>
				<th>#</th>
				<th><?php esc_html_e( 'موضوع', 'em-ticket' ); ?></th>
				<th><?php esc_html_e( 'دپارتمان', 'em-ticket' ); ?></th>
				<th><?php esc_html_e( 'کاربر', 'em-ticket' ); ?></th>
				<th><?php esc_html_e( 'وضعیت', 'em-ticket' ); ?></th>
				<th><?php esc_html_e( 'اولویت', 'em-ticket' ); ?></th>
				<th><?php esc_html_e( 'به‌روزرسانی', 'em-ticket' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php if ( empty( $tickets ) ) : ?>
			<tr><td colspan="7"><?php esc_html_e( 'تیکتی نیست.', 'em-ticket' ); ?></td></tr>
		<?php else : foreach ( $tickets as $t ) :
			$user = get_userdata( $t->user_id );
			?>
			<tr>
				<td><?php echo esc_html( $t->id ); ?></td>
				<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=em-tickets&ticket_id=' . $t->id ) ); ?>"><?php echo esc_html( $t->subject ); ?></a></td>
				<td><?php echo esc_html( $t->department_name ); ?></td>
				<td><?php echo esc_html( $user ? $user->display_name : $t->user_id ); ?></td>
				<td><span class="em-badge is-<?php echo esc_attr( $t->status ); ?>"><?php echo esc_html( $t->status ); ?></span></td>
				<td><?php echo esc_html( $t->priority ); ?></td>
				<td><?php echo esc_html( $t->updated_at ); ?></td>
			</tr>
		<?php endforeach; endif; ?>
		</tbody>
	</table>
</div>
