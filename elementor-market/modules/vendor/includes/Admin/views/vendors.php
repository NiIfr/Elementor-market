<?php
defined( 'ABSPATH' ) || exit;
if ( isset( $_GET['em_notice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$type = isset( $_GET['em_type'] ) ? sanitize_key( wp_unslash( $_GET['em_type'] ) ) : 'success'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( rawurldecode( wp_unslash( $_GET['em_notice'] ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}
?>
<div class="wrap em-admin-wrap">
	<h1><?php esc_html_e( 'مدیریت فروشندگان', 'em-vendor' ); ?></h1>

	<h2><?php esc_html_e( 'دعوت فروشندگی', 'em-vendor' ); ?></h2>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-bottom:16px;display:flex;gap:8px;flex-wrap:wrap;align-items:end;">
		<?php wp_nonce_field( 'em_vendor_invite' ); ?>
		<input type="hidden" name="action" value="em_vendor_invite_create" />
		<p>
			<label><?php esc_html_e( 'برچسب', 'em-vendor' ); ?><br/>
				<input type="text" name="label" class="regular-text" />
			</label>
		</p>
		<p>
			<label><?php esc_html_e( 'ایمیل دعوت‌شده (اختیاری)', 'em-vendor' ); ?><br/>
				<input type="email" name="invited_email" class="regular-text" />
			</label>
		</p>
		<p><button class="button button-primary"><?php esc_html_e( 'صدور کد دعوت', 'em-vendor' ); ?></button></p>
	</form>
	<table class="widefat striped">
		<thead>
			<tr>
				<th><?php esc_html_e( 'کد', 'em-vendor' ); ?></th>
				<th><?php esc_html_e( 'برچسب', 'em-vendor' ); ?></th>
				<th><?php esc_html_e( 'وضعیت', 'em-vendor' ); ?></th>
				<th><?php esc_html_e( 'لینک', 'em-vendor' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php if ( empty( $invites ) ) : ?>
			<tr><td colspan="4"><?php esc_html_e( 'دعوتی صادر نشده.', 'em-vendor' ); ?></td></tr>
		<?php else : foreach ( $invites as $inv ) : ?>
			<tr>
				<td><code><?php echo esc_html( $inv->code ); ?></code></td>
				<td><?php echo esc_html( $inv->label ); ?></td>
				<td><?php echo esc_html( $inv->status ); ?></td>
				<td>
					<?php if ( 'active' === $inv->status ) : ?>
						<code><?php echo esc_html( add_query_arg( 'invite', $inv->code, home_url( '/become-vendor/' ) ) ); ?></code>
					<?php else : ?>—<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; endif; ?>
		</tbody>
	</table>

	<h2 style="margin-top:32px;"><?php esc_html_e( 'درخواست‌ها', 'em-vendor' ); ?></h2>
	<table class="widefat striped">
		<thead>
			<tr>
				<th>#</th>
				<th><?php esc_html_e( 'کاربر', 'em-vendor' ); ?></th>
				<th><?php esc_html_e( 'فروشگاه', 'em-vendor' ); ?></th>
				<th><?php esc_html_e( 'دعوت', 'em-vendor' ); ?></th>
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
				<td><code><?php echo esc_html( $app->invite_code ?? '—' ); ?></code></td>
				<td><span class="em-badge is-<?php echo esc_attr( $app->status ); ?>"><?php echo esc_html( $app->status ); ?></span></td>
				<td>
					<?php if ( 'pending' === $app->status ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-bottom:6px;">
							<?php wp_nonce_field( 'em_vendor_review' ); ?>
							<input type="hidden" name="application_id" value="<?php echo esc_attr( $app->id ); ?>" />
							<input type="text" name="admin_note" placeholder="<?php esc_attr_e( 'یادداشت', 'em-vendor' ); ?>" />
							<button class="button button-primary" name="action" value="em_vendor_approve"><?php esc_html_e( 'تأیید', 'em-vendor' ); ?></button>
							<button class="button" name="action" value="em_vendor_reject"><?php esc_html_e( 'رد', 'em-vendor' ); ?></button>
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
				<th><?php esc_html_e( 'اولترا', 'em-vendor' ); ?></th>
				<th><?php esc_html_e( 'وضعیت', 'em-vendor' ); ?></th>
				<th><?php esc_html_e( 'اقدام', 'em-vendor' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php if ( empty( $vendors ) ) : ?>
			<tr><td colspan="7"><?php esc_html_e( 'فروشنده‌ای نیست.', 'em-vendor' ); ?></td></tr>
		<?php else : foreach ( $vendors as $v ) :
			$user = get_userdata( $v->user_id );
			$ultra = ! empty( $v->is_ultra );
			?>
			<tr>
				<td><?php echo esc_html( $v->id ); ?></td>
				<td><a href="<?php echo esc_url( home_url( '/vendor/' . $v->shop_slug . '/' ) ); ?>"><?php echo esc_html( $v->shop_name ); ?></a></td>
				<td><?php echo esc_html( $user ? $user->display_name : $v->user_id ); ?></td>
				<td><?php echo esc_html( number_format_i18n( (float) $v->total_sales ) ); ?></td>
				<td><?php echo $ultra ? esc_html__( 'بله', 'em-vendor' ) : '—'; ?></td>
				<td><span class="em-badge is-<?php echo esc_attr( $v->status ); ?>"><?php echo esc_html( $v->status ); ?></span></td>
				<td>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'em_vendor_ultra' ); ?>
						<input type="hidden" name="action" value="em_vendor_ultra_toggle" />
						<input type="hidden" name="vendor_user_id" value="<?php echo esc_attr( $v->user_id ); ?>" />
						<input type="hidden" name="enable" value="<?php echo $ultra ? '0' : '1'; ?>" />
						<button class="button"><?php echo $ultra ? esc_html__( 'غیرفعال‌سازی اولترا', 'em-vendor' ) : esc_html__( 'فعال‌سازی اولترا', 'em-vendor' ); ?></button>
					</form>
				</td>
			</tr>
		<?php endforeach; endif; ?>
		</tbody>
	</table>
</div>
