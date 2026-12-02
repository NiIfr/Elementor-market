<?php
namespace EM\Ticket\Frontend;

use EM\Ticket\TicketService;
use EM\Ticket\Departments\Repository as Departments;
use EM\Core\Helpers;
use EM\Core\Roles\Roles;

defined( 'ABSPATH' ) || exit;

class Shortcodes {
	public static function init() {
		add_shortcode( 'em_tickets', array( __CLASS__, 'render' ) );
		add_action( 'admin_post_em_create_ticket', array( __CLASS__, 'create' ) );
		add_action( 'admin_post_em_reply_ticket', array( __CLASS__, 'reply' ) );
	}

	public static function render() {
		if ( ! is_user_logged_in() ) {
			return '<div class="em-notice is-info">' . esc_html__( 'برای پشتیبانی وارد شوید.', 'em-ticket' ) . '</div>';
		}

		$user_id   = get_current_user_id();
		$ticket_id = isset( $_GET['ticket_id'] ) ? absint( $_GET['ticket_id'] ) : 0;

		ob_start();
		if ( isset( $_GET['em_notice'] ) ) {
			$type = isset( $_GET['em_type'] ) ? sanitize_key( wp_unslash( $_GET['em_type'] ) ) : 'info';
			echo '<div class="em-notice is-' . esc_attr( $type ) . '">' . esc_html( rawurldecode( wp_unslash( $_GET['em_notice'] ) ) ) . '</div>';
		}

		if ( $ticket_id ) {
			echo self::single( $ticket_id, $user_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			return ob_get_clean();
		}

		$tickets = TicketService::for_user( $user_id );
		if ( Roles::is_vendor( $user_id ) ) {
			$vendor_tickets = TicketService::for_vendor( $user_id );
		} else {
			$vendor_tickets = array();
		}
		$departments = Departments::all_active();
		?>
		<div class="em-tickets">
			<div class="em-panel">
				<h2><?php esc_html_e( 'ثبت تیکت جدید', 'em-ticket' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="em_create_ticket" />
					<?php wp_nonce_field( 'em_create_ticket' ); ?>
					<div class="em-form-row">
						<label><?php esc_html_e( 'دپارتمان', 'em-ticket' ); ?></label>
						<select name="department_id" required>
							<option value=""><?php esc_html_e( 'انتخاب کنید', 'em-ticket' ); ?></option>
							<?php foreach ( $departments as $dep ) : ?>
								<option value="<?php echo esc_attr( $dep->id ); ?>"><?php echo esc_html( $dep->name ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="em-form-row">
						<label><?php esc_html_e( 'موضوع', 'em-ticket' ); ?></label>
						<input type="text" name="subject" required />
					</div>
					<div class="em-form-row">
						<label><?php esc_html_e( 'شناسه محصول (اختیاری)', 'em-ticket' ); ?></label>
						<input type="number" name="product_id" />
					</div>
					<div class="em-form-row">
						<label><?php esc_html_e( 'شناسه سفارش (اختیاری)', 'em-ticket' ); ?></label>
						<input type="number" name="order_id" />
					</div>
					<div class="em-form-row">
						<label><?php esc_html_e( 'اولویت', 'em-ticket' ); ?></label>
						<select name="priority">
							<option value="low"><?php esc_html_e( 'کم', 'em-ticket' ); ?></option>
							<option value="normal" selected><?php esc_html_e( 'عادی', 'em-ticket' ); ?></option>
							<option value="high"><?php esc_html_e( 'بالا', 'em-ticket' ); ?></option>
							<option value="urgent"><?php esc_html_e( 'فوری', 'em-ticket' ); ?></option>
						</select>
					</div>
					<div class="em-form-row">
						<label><?php esc_html_e( 'پیام', 'em-ticket' ); ?></label>
						<textarea name="message" rows="5" required></textarea>
					</div>
					<button class="em-btn em-btn-primary" type="submit"><?php esc_html_e( 'ارسال تیکت', 'em-ticket' ); ?></button>
				</form>
			</div>

			<div class="em-panel">
				<h3><?php esc_html_e( 'تیکت‌های من', 'em-ticket' ); ?></h3>
				<?php echo self::list_html( $tickets ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>

			<?php if ( ! empty( $vendor_tickets ) ) : ?>
				<div class="em-panel">
					<h3><?php esc_html_e( 'تیکت‌های محصولات من', 'em-ticket' ); ?></h3>
					<?php echo self::list_html( $vendor_tickets ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	private static function list_html( $tickets ) {
		if ( empty( $tickets ) ) {
			return '<p>' . esc_html__( 'موردی نیست.', 'em-ticket' ) . '</p>';
		}
		$base = get_permalink();
		$html = '<ul>';
		foreach ( $tickets as $t ) {
			$url   = add_query_arg( 'ticket_id', $t->id, $base );
			$html .= '<li><a href="' . esc_url( $url ) . '">' . esc_html( $t->subject ) . '</a> — <span class="em-badge is-' . esc_attr( $t->status ) . '">' . esc_html( $t->status ) . '</span></li>';
		}
		$html .= '</ul>';
		return $html;
	}

	private static function single( $ticket_id, $user_id ) {
		$ticket = TicketService::get( $ticket_id );
		if ( ! TicketService::user_can_view( $ticket, $user_id ) ) {
			return '<div class="em-notice is-error">' . esc_html__( 'دسترسی ندارید.', 'em-ticket' ) . '</div>';
		}
		$replies = TicketService::replies( $ticket_id );
		$is_staff = current_user_can( 'em_manage_tickets' ) || ( Roles::is_vendor( $user_id ) && (int) $ticket->vendor_id === (int) $user_id );
		ob_start();
		?>
		<div class="em-panel">
			<p><a href="<?php echo esc_url( remove_query_arg( 'ticket_id' ) ); ?>">&larr; <?php esc_html_e( 'بازگشت', 'em-ticket' ); ?></a></p>
			<h2><?php echo esc_html( $ticket->subject ); ?></h2>
			<p><?php esc_html_e( 'وضعیت:', 'em-ticket' ); ?> <?php echo esc_html( $ticket->status ); ?></p>
			<?php foreach ( $replies as $reply ) :
				$ru = get_userdata( $reply->user_id );
				?>
				<div style="border-top:1px solid #eee;padding:12px 0;">
					<strong><?php echo esc_html( $ru ? $ru->display_name : $reply->user_id ); ?></strong>
					<small><?php echo esc_html( $reply->created_at ); ?></small>
					<div><?php echo wp_kses_post( wpautop( $reply->message ) ); ?></div>
				</div>
			<?php endforeach; ?>

			<?php if ( 'closed' !== $ticket->status ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:16px;">
					<input type="hidden" name="action" value="em_reply_ticket" />
					<input type="hidden" name="ticket_id" value="<?php echo esc_attr( $ticket_id ); ?>" />
					<?php wp_nonce_field( 'em_reply_ticket' ); ?>
					<textarea name="message" rows="4" required></textarea>
					<button class="em-btn em-btn-primary" type="submit"><?php esc_html_e( 'ارسال پاسخ', 'em-ticket' ); ?></button>
				</form>
			<?php endif; ?>
		</div>
		<?php
		unset( $is_staff );
		return ob_get_clean();
	}

	public static function create() {
		if ( ! is_user_logged_in() ) {
			auth_redirect();
			exit;
		}
		check_admin_referer( 'em_create_ticket' );
		$result = TicketService::create(
			get_current_user_id(),
			array(
				'department_id' => absint( $_POST['department_id'] ?? 0 ),
				'subject'       => wp_unslash( $_POST['subject'] ?? '' ),
				'message'       => wp_unslash( $_POST['message'] ?? '' ),
				'product_id'    => absint( $_POST['product_id'] ?? 0 ),
				'order_id'      => absint( $_POST['order_id'] ?? 0 ),
				'priority'      => sanitize_key( $_POST['priority'] ?? 'normal' ),
			)
		);
		$redirect = wp_get_referer() ?: home_url( '/' );
		if ( is_wp_error( $result ) ) {
			Helpers::redirect_with_notice( $redirect, 'error', $result->get_error_message() );
		}
		Helpers::redirect_with_notice( add_query_arg( 'ticket_id', $result, $redirect ), 'success', __( 'تیکت ثبت شد.', 'em-ticket' ) );
	}

	public static function reply() {
		if ( ! is_user_logged_in() ) {
			auth_redirect();
			exit;
		}
		check_admin_referer( 'em_reply_ticket' );
		$ticket_id = absint( $_POST['ticket_id'] ?? 0 );
		$ticket    = TicketService::get( $ticket_id );
		$user_id   = get_current_user_id();
		if ( ! TicketService::user_can_view( $ticket, $user_id ) ) {
			wp_die( esc_html__( 'دسترسی ندارید.', 'em-ticket' ) );
		}
		$is_staff = current_user_can( 'em_manage_tickets' ) || ( Roles::is_vendor( $user_id ) && (int) $ticket->vendor_id === (int) $user_id );
		TicketService::add_reply( $ticket_id, $user_id, wp_unslash( $_POST['message'] ?? '' ), $is_staff );
		$redirect = wp_get_referer() ?: home_url( '/' );
		Helpers::redirect_with_notice( $redirect, 'success', __( 'پاسخ ارسال شد.', 'em-ticket' ) );
	}
}
