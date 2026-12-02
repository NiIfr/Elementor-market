<?php
namespace EM\Core\Notifications;

use EM\Core\Helpers;

defined( 'ABSPATH' ) || exit;

class Notifier {
	public static function init() {
		add_action( 'em_notify', array( __CLASS__, 'handle' ), 10, 3 );
	}

	/**
	 * @param string $event Event key.
	 * @param int    $user_id Target user.
	 * @param array  $data Context.
	 */
	public static function handle( $event, $user_id, $data = array() ) {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return;
		}

		$subject = self::subject( $event, $data );
		$body    = self::body( $event, $data );

		if ( $subject && $body ) {
			wp_mail( $user->user_email, $subject, $body );
		}

		if ( (int) Helpers::option( 'sms_enabled', 0 ) ) {
			$phone = get_user_meta( $user_id, 'billing_phone', true );
			if ( ! $phone ) {
				$phone = get_user_meta( $user_id, 'em_phone', true );
			}
			/**
			 * Fire SMS gateway integration.
			 *
			 * @param string $phone Phone number.
			 * @param string $event Event key.
			 * @param array  $data  Context.
			 */
			do_action( 'em_send_sms', $phone, $event, $data );
		}
	}

	private static function subject( $event, $data ) {
		$map = array(
			'vendor_approved'   => __( 'درخواست فروشندگی شما تأیید شد', 'em-core' ),
			'vendor_rejected'   => __( 'درخواست فروشندگی شما رد شد', 'em-core' ),
			'payout_requested'  => __( 'درخواست تسویه جدید', 'em-core' ),
			'payout_completed'  => __( 'تسویه حساب انجام شد', 'em-core' ),
			'ticket_reply'      => __( 'پاسخ جدید به تیکت شما', 'em-core' ),
			'product_updated'   => __( 'نسخه جدید محصول خریداری‌شده', 'em-core' ),
		);
		return $map[ $event ] ?? '';
	}

	private static function body( $event, $data ) {
		$site = Helpers::option( 'site_name', 'المنتور مارکت' );
		switch ( $event ) {
			case 'vendor_approved':
				return sprintf( __( "سلام،\nدرخواست فروشندگی شما در %s تأیید شد. اکنون می‌توانید محصول ثبت کنید.\n", 'em-core' ), $site );
			case 'vendor_rejected':
				$note = isset( $data['note'] ) ? $data['note'] : '';
				return sprintf( __( "سلام،\nمتأسفانه درخواست فروشندگی شما رد شد.\nتوضیح: %s\n", 'em-core' ), $note );
			case 'payout_completed':
				$code = isset( $data['transaction_code'] ) ? $data['transaction_code'] : '';
				$amount = isset( $data['amount'] ) ? Helpers::money( $data['amount'] ) : '';
				return sprintf( __( "سلام،\nتسویه به مبلغ %s انجام شد.\nکد تراکنش: %s\n", 'em-core' ), $amount, $code );
			case 'ticket_reply':
				return __( "سلام،\nپاسخ جدیدی به تیکت پشتیبانی شما ثبت شده است. وارد پنل شوید.\n", 'em-core' );
			case 'product_updated':
				$title = isset( $data['product_title'] ) ? $data['product_title'] : '';
				$ver   = isset( $data['version'] ) ? $data['version'] : '';
				return sprintf( __( "سلام،\nمحصول «%s» به نسخه %s به‌روزرسانی شد. از پنل دانلود کنید.\n", 'em-core' ), $title, $ver );
			default:
				return '';
		}
	}

	public static function send( $event, $user_id, $data = array() ) {
		do_action( 'em_notify', $event, $user_id, $data );
	}
}
