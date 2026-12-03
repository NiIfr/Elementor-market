<?php
namespace EM\Core\Commerce;

use EM\Core\Helpers;

defined( 'ABSPATH' ) || exit;

class ProductTypes {
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_box' ) );
		add_action( 'save_post_product', array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'woo_fields' ) );
		add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save_woo_fields' ) );
		add_filter( 'manage_edit-product_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_product_posts_custom_column', array( __CLASS__, 'column_content' ), 10, 2 );
	}

	public static function meta_box() {
		add_meta_box(
			'em_product_market',
			__( 'اطلاعات مارکت', 'em-core' ),
			array( __CLASS__, 'render_meta_box' ),
			'product',
			'side',
			'high'
		);
	}

	public static function render_meta_box( $post ) {
		wp_nonce_field( 'em_product_market', 'em_product_market_nonce' );
		$type    = get_post_meta( $post->ID, '_em_product_type', true ) ?: 'plugin';
		$demo    = get_post_meta( $post->ID, '_em_demo_url', true );
		$vendor  = (int) get_post_meta( $post->ID, '_em_vendor_id', true );
		$types   = Helpers::product_types();
		?>
		<p>
			<label for="em_product_type"><strong><?php esc_html_e( 'نوع محصول', 'em-core' ); ?></strong></label>
			<select name="em_product_type" id="em_product_type" class="widefat">
				<?php foreach ( $types as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $type, $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p>
			<label for="em_demo_url"><strong><?php esc_html_e( 'لینک دمو', 'em-core' ); ?></strong></label>
			<input type="url" class="widefat" name="em_demo_url" id="em_demo_url" value="<?php echo esc_attr( $demo ); ?>" />
		</p>
		<p>
			<label for="em_vendor_id"><strong><?php esc_html_e( 'شناسه کاربر فروشنده', 'em-core' ); ?></strong></label>
			<input type="number" class="widefat" name="em_vendor_id" id="em_vendor_id" value="<?php echo esc_attr( $vendor ?: $post->post_author ); ?>" />
		</p>
		<?php
	}

	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['em_product_market_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['em_product_market_nonce'] ) ), 'em_product_market' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_product', $post_id ) ) {
			return;
		}

		$type = isset( $_POST['em_product_type'] ) ? sanitize_key( wp_unslash( $_POST['em_product_type'] ) ) : 'plugin';
		$demo = isset( $_POST['em_demo_url'] ) ? esc_url_raw( wp_unslash( $_POST['em_demo_url'] ) ) : '';
		$vid  = isset( $_POST['em_vendor_id'] ) ? absint( $_POST['em_vendor_id'] ) : (int) $post->post_author;

		update_post_meta( $post_id, '_em_product_type', $type );
		update_post_meta( $post_id, '_em_demo_url', $demo );
		update_post_meta( $post_id, '_em_vendor_id', $vid );

		// Plugin/theme products default to license-required when meta was never set.
		if ( in_array( $type, array( 'plugin', 'theme' ), true ) && ! metadata_exists( 'post', $post_id, '_em_license_enabled' ) ) {
			update_post_meta( $post_id, '_em_license_enabled', 1 );
		}
	}

	public static function woo_fields() {
		echo '<div class="options_group">';
		woocommerce_wp_text_input(
			array(
				'id'          => '_em_wp_min',
				'label'       => __( 'حداقل وردپرس', 'em-core' ),
				'desc_tip'    => true,
				'description' => __( 'مثلاً 6.0', 'em-core' ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => '_em_elementor_min',
				'label'       => __( 'حداقل المنتور', 'em-core' ),
				'desc_tip'    => true,
				'description' => __( 'مثلاً 3.16', 'em-core' ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'    => '_em_php_min',
				'label' => __( 'حداقل PHP', 'em-core' ),
			)
		);
		echo '</div>';
	}

	public static function save_woo_fields( $post_id ) {
		foreach ( array( '_em_wp_min', '_em_elementor_min', '_em_php_min' ) as $key ) {
			if ( isset( $_POST[ $key ] ) ) {
				update_post_meta( $post_id, $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
			}
		}
	}

	public static function columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'name' === $key ) {
				$new['em_type'] = __( 'نوع مارکت', 'em-core' );
			}
		}
		return $new;
	}

	public static function column_content( $column, $post_id ) {
		if ( 'em_type' !== $column ) {
			return;
		}
		$type  = get_post_meta( $post_id, '_em_product_type', true );
		$types = Helpers::product_types();
		echo esc_html( $types[ $type ] ?? $type ?: '—' );
	}

	public static function vendor_id_for_product( $product_id ) {
		$vid = (int) get_post_meta( $product_id, '_em_vendor_id', true );
		if ( $vid ) {
			return $vid;
		}
		$post = get_post( $product_id );
		return $post ? (int) $post->post_author : 0;
	}
}
