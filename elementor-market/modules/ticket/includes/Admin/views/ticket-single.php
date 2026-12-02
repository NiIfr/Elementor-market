<?php
defined( 'ABSPATH' ) || exit;
if ( ! $ticket ) {
	echo '<div class="wrap"><p>' . esc_html__( 'تیکت یافت نشد.', 'em-ticket' ) . '</p></div>';
	return;
}
$user = get_userdata( $ticket->user_id );
$dep  = null;
foreach ( $deps as $d ) {
	if ( (int) $d->id === (int) $ticket->department_id ) {
		$dep = $d;
		break;
	}
}
?>
<div class="wrap em-admin-wrap">
	<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=em-tickets' ) ); ?>">&larr; <?php esc_html_e( 'بازگشت', 'em-ticket' ); ?></a></p>
	<h1><?php echo esc_html( $ticket->subject ); ?></h1>
	<p>
		<?php esc_html_e( 'کاربر:', 'em-ticket' ); ?> <?php echo esc_html( $user ? $user->display_name : $ticket->user_id ); ?> |
		<?php esc_html_e( 'دپارتمان:', 'em-ticket' ); ?> <?php echo esc_html( $dep->name ?? '' ); ?> |
		<?php esc_html_e( 'وضعیت:', 'em-ticket' ); ?> <?php echo esc_html( $ticket->status ); ?>
	</p>

	<div class="em-panel" style="background:#fff;padding:16px;border:1px solid #ddd;margin-bottom:16px;">
		<?php foreach ( $replies as $reply ) :
			$ru = get_userdata( $reply->user_id );
			?>
			<div style="border-bottom:1px solid #eee;padding:10px 0;">
				<strong><?php echo esc_html( $ru ? $ru->display_name : $reply->user_id ); ?></strong>
				<?php if ( $reply->is_staff ) : ?><span class="em-badge is-active"><?php esc_html_e( 'پشتیبان', 'em-ticket' ); ?></span><?php endif; ?>
				<span style="color:#666;font-size:12px;"><?php echo esc_html( $reply->created_at ); ?></span>
				<div><?php echo wp_kses_post( wpautop( $reply->message ) ); ?></div>
			</div>
		<?php endforeach; ?>
	</div>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'em_admin_ticket' ); ?>
		<input type="hidden" name="ticket_id" value="<?php echo esc_attr( $ticket->id ); ?>" />
		<textarea name="message" rows="5" class="large-text" required></textarea>
		<p>
			<button class="button button-primary" name="action" value="em_admin_ticket_reply"><?php esc_html_e( 'ارسال پاسخ', 'em-ticket' ); ?></button>
		</p>
	</form>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:12px;">
		<?php wp_nonce_field( 'em_admin_ticket' ); ?>
		<input type="hidden" name="ticket_id" value="<?php echo esc_attr( $ticket->id ); ?>" />
		<select name="status">
			<?php foreach ( array( 'open', 'answered', 'waiting', 'closed' ) as $st ) : ?>
				<option value="<?php echo esc_attr( $st ); ?>" <?php selected( $ticket->status, $st ); ?>><?php echo esc_html( $st ); ?></option>
			<?php endforeach; ?>
		</select>
		<button class="button" name="action" value="em_admin_ticket_status"><?php esc_html_e( 'تغییر وضعیت', 'em-ticket' ); ?></button>
	</form>
</div>
