<?php
namespace EM\Core\Reviews;

defined( 'ABSPATH' ) || exit;

class Reviews {
	public static function init() {
		add_filter( 'comments_open', array( __CLASS__, 'only_buyers_can_review' ), 20, 2 );
		add_filter( 'preprocess_comment', array( __CLASS__, 'validate_purchase' ) );
		add_action( 'comment_post', array( __CLASS__, 'update_vendor_rating' ), 20, 2 );
	}

	public static function user_purchased_product( $user_id, $product_id ) {
		if ( ! $user_id || ! function_exists( 'wc_customer_bought_product' ) ) {
			return false;
		}
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return false;
		}
		return wc_customer_bought_product( $user->user_email, $user_id, $product_id );
	}

	public static function only_buyers_can_review( $open, $post_id ) {
		if ( 'product' !== get_post_type( $post_id ) ) {
			return $open;
		}
		if ( ! is_user_logged_in() ) {
			return false;
		}
		return self::user_purchased_product( get_current_user_id(), $post_id );
	}

	public static function validate_purchase( $commentdata ) {
		if ( empty( $commentdata['comment_post_ID'] ) ) {
			return $commentdata;
		}
		$post_id = (int) $commentdata['comment_post_ID'];
		if ( 'product' !== get_post_type( $post_id ) ) {
			return $commentdata;
		}
		if ( ! self::user_purchased_product( get_current_user_id(), $post_id ) ) {
			wp_die( esc_html__( 'فقط خریداران محصول می‌توانند نظر ثبت کنند.', 'em-core' ) );
		}
		return $commentdata;
	}

	public static function update_vendor_rating( $comment_id, $approved ) {
		if ( 1 !== (int) $approved && 'approve' !== $approved ) {
			return;
		}
		$comment = get_comment( $comment_id );
		if ( ! $comment || 'product' !== get_post_type( $comment->comment_post_ID ) ) {
			return;
		}
		$vendor_id = \EM\Core\Commerce\ProductTypes::vendor_id_for_product( $comment->comment_post_ID );
		if ( ! $vendor_id ) {
			return;
		}

		$product_ids = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => '_em_vendor_id',
				'meta_value'     => $vendor_id,
			)
		);

		if ( empty( $product_ids ) ) {
			return;
		}

		$comments = get_comments(
			array(
				'post__in' => $product_ids,
				'status'   => 'approve',
				'type'     => 'review',
			)
		);

		$sum = 0;
		$n   = 0;
		foreach ( $comments as $c ) {
			$rating = (int) get_comment_meta( $c->comment_ID, 'rating', true );
			if ( $rating > 0 ) {
				$sum += $rating;
				$n++;
			}
		}

		global $wpdb;
		$avg = $n ? round( $sum / $n, 2 ) : 0;
		$wpdb->update(
			$wpdb->prefix . 'em_vendors',
			array(
				'rating_avg'   => $avg,
				'rating_count' => $n,
				'updated_at'   => current_time( 'mysql' ),
			),
			array( 'user_id' => $vendor_id ),
			array( '%f', '%d', '%s' ),
			array( '%d' )
		);
	}
}
