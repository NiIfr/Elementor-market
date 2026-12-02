<?php
namespace EM\Digital\Admin;

use EM\Core\Helpers;
use EM\Core\Notifications\Notifier;
use EM\Core\Reviews\Reviews;

defined( 'ABSPATH' ) || exit;

class Versions {
	/**
	 * Standalone form id (outside #post) for version submission.
	 */
	const FORM_ID = 'em-add-product-version-form';

	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'box' ) );
		add_action( 'admin_post_em_add_product_version', array( __CLASS__, 'add_version' ) );
		// Print the version form outside WordPress's main #post form to avoid nested <form>.
		add_action( 'admin_footer-post.php', array( __CLASS__, 'render_standalone_form' ) );
		add_action( 'admin_footer-post-new.php', array( __CLASS__, 'render_standalone_form' ) );
	}

	public static function table() {
		return Helpers::table( 'product_versions' );
	}

	public static function box() {
		add_meta_box( 'em_versions', __( 'نسخه‌های محصول', 'em-digital' ), array( __CLASS__, 'render' ), 'product', 'normal', 'default' );
	}

	public static function current( $product_id ) {
		global $wpdb;
		return $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE product_id = %d AND is_current = 1 LIMIT 1', $product_id )
		);
	}

	public static function list_versions( $product_id ) {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE product_id = %d ORDER BY id DESC', $product_id )
		);
	}

	/**
	 * Hidden form outside #post. Metabox controls associate via the HTML form attribute.
	 */
	public static function render_standalone_form() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'product' !== $screen->post_type ) {
			return;
		}

		global $post;
		$product_id = ( $post && isset( $post->ID ) ) ? (int) $post->ID : 0;
		?>
		<form
			id="<?php echo esc_attr( self::FORM_ID ); ?>"
			method="post"
			action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
		>
			<input type="hidden" name="action" value="em_add_product_version" />
			<input type="hidden" name="product_id" value="<?php echo esc_attr( $product_id ); ?>" />
			<?php wp_nonce_field( 'em_add_product_version' ); ?>
		</form>
		<?php
	}

	public static function render( $post ) {
		$versions = self::list_versions( $post->ID );
		$form_id  = self::FORM_ID;
		?>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'نسخه', 'em-digital' ); ?></th>
					<th><?php esc_html_e( 'Changelog', 'em-digital' ); ?></th>
					<th><?php esc_html_e( 'سازگاری', 'em-digital' ); ?></th>
					<th><?php esc_html_e( 'فعلی', 'em-digital' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php if ( empty( $versions ) ) : ?>
				<tr><td colspan="4"><?php esc_html_e( 'نسخه‌ای ثبت نشده.', 'em-digital' ); ?></td></tr>
			<?php else : foreach ( $versions as $v ) : ?>
				<tr>
					<td><?php echo esc_html( $v->version ); ?></td>
					<td><?php echo esc_html( wp_trim_words( (string) $v->changelog, 20 ) ); ?></td>
					<td>
						WP <?php echo esc_html( $v->wp_min ?: '—' ); ?> /
						Elementor <?php echo esc_html( $v->elementor_min ?: '—' ); ?> /
						PHP <?php echo esc_html( $v->php_min ?: '—' ); ?>
					</td>
					<td><?php echo $v->is_current ? '✓' : ''; ?></td>
				</tr>
			<?php endforeach; endif; ?>
			</tbody>
		</table>

		<hr/>
		<p>
			<label><?php esc_html_e( 'نسخه', 'em-digital' ); ?>
				<input type="text" name="version" required placeholder="1.0.0" form="<?php echo esc_attr( $form_id ); ?>" />
			</label>
		</p>
		<p>
			<label><?php esc_html_e( 'شناسه فایل رسانه (Attachment ID)', 'em-digital' ); ?>
				<input type="number" name="file_id" form="<?php echo esc_attr( $form_id ); ?>" />
			</label>
		</p>
		<p>
			<label><?php esc_html_e( 'یا URL فایل', 'em-digital' ); ?>
				<input type="url" name="file_url" class="regular-text" form="<?php echo esc_attr( $form_id ); ?>" />
			</label>
		</p>
		<p>
			<label><?php esc_html_e( 'Changelog', 'em-digital' ); ?></label><br/>
			<textarea name="changelog" rows="4" class="large-text" form="<?php echo esc_attr( $form_id ); ?>"></textarea>
		</p>
		<p>
			<input type="text" name="wp_min" placeholder="WP min" form="<?php echo esc_attr( $form_id ); ?>" />
			<input type="text" name="elementor_min" placeholder="Elementor min" form="<?php echo esc_attr( $form_id ); ?>" />
			<input type="text" name="php_min" placeholder="PHP min" form="<?php echo esc_attr( $form_id ); ?>" />
		</p>
		<p>
			<button type="submit" class="button" form="<?php echo esc_attr( $form_id ); ?>">
				<?php esc_html_e( 'ثبت نسخه جدید', 'em-digital' ); ?>
			</button>
		</p>
		<?php
	}

	public static function add_version() {
		if ( ! current_user_can( 'edit_products' ) ) {
			wp_die( esc_html__( 'دسترسی ندارید.', 'em-digital' ) );
		}
		check_admin_referer( 'em_add_product_version' );
		$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		if ( ! $product_id || ! current_user_can( 'edit_product', $product_id ) ) {
			wp_die( esc_html__( 'محصول نامعتبر.', 'em-digital' ) );
		}

		global $wpdb;
		$wpdb->update( self::table(), array( 'is_current' => 0 ), array( 'product_id' => $product_id ) );

		$version = sanitize_text_field( wp_unslash( $_POST['version'] ?? '' ) );
		$wpdb->insert(
			self::table(),
			array(
				'product_id'    => $product_id,
				'version'       => $version,
				'changelog'     => sanitize_textarea_field( wp_unslash( $_POST['changelog'] ?? '' ) ),
				'file_id'       => absint( $_POST['file_id'] ?? 0 ) ?: null,
				'file_url'      => esc_url_raw( wp_unslash( $_POST['file_url'] ?? '' ) ),
				'wp_min'        => sanitize_text_field( wp_unslash( $_POST['wp_min'] ?? '' ) ),
				'elementor_min' => sanitize_text_field( wp_unslash( $_POST['elementor_min'] ?? '' ) ),
				'php_min'       => sanitize_text_field( wp_unslash( $_POST['php_min'] ?? '' ) ),
				'is_current'    => 1,
				'created_at'    => Helpers::now(),
			)
		);

		update_post_meta( $product_id, '_em_current_version', $version );

		// Notify recent buyers.
		self::notify_buyers( $product_id, $version );

		wp_safe_redirect( get_edit_post_link( $product_id, 'raw' ) );
		exit;
	}

	private static function notify_buyers( $product_id, $version ) {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return;
		}
		$orders = wc_get_orders(
			array(
				'limit'      => 100,
				'status'     => array( 'wc-completed', 'wc-processing' ),
				'return'     => 'ids',
			)
		);
		$title = get_the_title( $product_id );
		$notified = array();
		foreach ( $orders as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				continue;
			}
			foreach ( $order->get_items() as $item ) {
				if ( (int) $item->get_product_id() !== (int) $product_id ) {
					continue;
				}
				$uid = $order->get_user_id();
				if ( $uid && empty( $notified[ $uid ] ) ) {
					Notifier::send(
						'product_updated',
						$uid,
						array(
							'product_title' => $title,
							'version'       => $version,
						)
					);
					$notified[ $uid ] = true;
				}
			}
		}
	}
}
