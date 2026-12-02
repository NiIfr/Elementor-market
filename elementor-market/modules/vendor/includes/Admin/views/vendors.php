<?php
defined( 'ABSPATH' ) || exit;
if ( isset( $_GET['em_notice'] ) ) {
	$type = isset( $_GET['em_type'] ) ? sanitize_key( wp_unslash( $_GET['em_type'] ) ) : 'success';
	echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( rawurldecode( wp_unslash( $_GET['em_notice'] ) ) ) . '</p></div>';
}
?>
<div class="wrap em-admin-wrap">
	<h1><?php esc_html_e( 'مدیریت فروشندگان', 'em-vendor' ); ?></h1>

	<h2><?php esc_html_e( 'درخواست‌ها', 'em-vendor' ); ?></h2>
	<table class="widefat striped">
		<thead>
			<tr>
				<th>#</th>
				<th><?php esc_html_e( 'کاربر', 'em-vendor' ); ?></th>
				<th><?php esc_html_e( 'فروشگاه', 'em-vendor' ); ?></th>
				<th><?php esc_html_e( 'تلفن', 'em-vendor' ); ?></th>
				<th><?php esc_html_e( 'وضعیت', 'em-vendor' ); ?></th>
				<th><?php esc_html_e( 'اقدام', 'em-vendor' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php if ( empty( $apps ) ) : ?>
			<tr><td colspan="6"><?php esc_html_e( 'درخواستی نیست.', 'em-vendor' ); ?></td></tr>
		<?php else : foreach ( $apps as $app ) :
			$user = get_userdata( $app->user_id );
			?>
			<tr>
				<td><?php echo esc_html( $app->id ); ?></td>
				<td><?php echo esc_html( $user ? $user->display_name : $app->user_id ); ?></td>
				<td>
					<strong><?php echo esc_html( $app->shop_name ); ?></strong>
					<div class="description"><?php echo esc_html( wp_trim_words( (string) $app->description, 18 ) ); ?></div>
				</td>
				<td><?php echo esc_html( $app->phone ); ?></td>
				<td><span class="em-badge is-<?php echo esc_attr( $app->status ); ?>"><?php echo esc_html( $app->status ); ?></span></td>
				<td>
					<?php if ( 'pending' === $app->status ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-bottom:6px;">
							<?php wp_nonce_field( 'em_vendor_review' ); ?>
							<input type="hidden" name="application_id" value="<?php echo esc_attr( $app->id ); ?>" />
							<input type="text" name="admin_note" placeholder="<?php esc_attr_e( 'یادداشت', 'em-vendor' ); ?>" />
							<button class="button button-primary" name="action" value="em_vendor_approve"><?php esc_html_e( 'تأیید', 'em-vendor' ); ?></button>
							<button class="button em-confirm" data-confirm="<?php esc_attr_e( 'رد شود؟', 'em-vendor' ); ?>" name="action" value="em_vendor_reject"><?php esc_html_e( 'رد', 'em-vendor' ); ?></button>
						</form>
					<?php else : ?>
						—
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; endif; ?>
		</tbody>
	</table>

	<h2 style="margin-top:32px;"><?php esc_html_e( 'فروشندگان فعال', 'em-vendor' ); ?></h2>
	<table class="widefat striped">
		<thead>
			<tr>
				<th>#</th>
				<th><?php esc_html_e( 'فروشگاه', 'em-vendor' ); ?></th>
				<th><?php esc_html_e( 'کاربر', 'em-vendor' ); ?></th>
				<th><?php esc_html_e( 'فروش', 'em-vendor' ); ?></th>
				<th><?php esc_html_e( 'امتیاز', 'em-vendor' ); ?></th>
				<th><?php esc_html_e( 'وضعیت', 'em-vendor' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php if ( empty( $vendors ) ) : ?>
			<tr><td colspan="6"><?php esc_html_e( 'فروشنده‌ای نیست.', 'em-vendor' ); ?></td></tr>
		<?php else : foreach ( $vendors as $v ) :
			$user = get_userdata( $v->user_id );
			?>
			<tr>
				<td><?php echo esc_html( $v->id ); ?></td>
				<td><a href="<?php echo esc_url( home_url( '/vendor/' . $v->shop_slug . '/' ) ); ?>"><?php echo esc_html( $v->shop_name ); ?></a></td>
				<td><?php echo esc_html( $user ? $user->display_name : $v->user_id ); ?></td>
				<td><?php echo esc_html( number_format_i18n( (float) $v->total_sales ) ); ?></td>
				<td><?php echo esc_html( $v->rating_avg . ' (' . $v->rating_count . ')' ); ?></td>
				<td><span class="em-badge is-<?php echo esc_attr( $v->status ); ?>"><?php echo esc_html( $v->status ); ?></span></td>
			</tr>
		<?php endforeach; endif; ?>
		</tbody>
	</table>
</div>
