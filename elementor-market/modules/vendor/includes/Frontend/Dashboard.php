<?php
namespace EM\Vendor\Frontend;

use EM\Core\Roles\Roles;
use EM\Core\Helpers;
use EM\Vendor\Application\Repository;

defined( 'ABSPATH' ) || exit;

class Dashboard {
	public static function init() {
		add_shortcode( 'em_vendor_dashboard', array( __CLASS__, 'render' ) );
		add_action( 'admin_post_em_vendor_submit_product', array( __CLASS__, 'handle_submit_product' ) );
		add_action( 'admin_post_em_vendor_add_version', array( __CLASS__, 'handle_add_version' ) );
	}

	public static function render() {
		if ( ! is_user_logged_in() || ! Roles::is_vendor() ) {
			return '<div class="em-notice is-error">' . esc_html__( 'فقط فروشندگان تأییدشده به این بخش دسترسی دارند.', 'em-vendor' ) . '</div>';
		}

		$user_id = get_current_user_id();
		$vendor  = Repository::get_vendor_by_user( $user_id );
		$wallet  = class_exists( 'EM\\Wallet\\WalletService' ) ? \EM\Wallet\WalletService::get( $user_id ) : null;
		$types   = Helpers::product_types();

		$products = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => array( 'publish', 'pending', 'draft' ),
				'posts_per_page' => 50,
				'meta_key'       => '_em_vendor_id',
				'meta_value'     => $user_id,
			)
		);

		ob_start();
		if ( isset( $_GET['em_notice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$type = isset( $_GET['em_type'] ) ? sanitize_key( wp_unslash( $_GET['em_type'] ) ) : 'info'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="em-notice is-' . esc_attr( $type ) . '">' . esc_html( rawurldecode( wp_unslash( $_GET['em_notice'] ) ) ) . '</div>'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		?>
		<div class="em-dash-layout em-vendor-panel em-vendor-dashboard">
			<header class="em-dash-head">
				<div>
					<p class="em-dash-kicker"><?php esc_html_e( 'فروشنده / طراح', 'em-vendor' ); ?></p>
					<h1><?php esc_html_e( 'پنل فروشنده', 'em-vendor' ); ?></h1>
					<p class="em-dash-lead">
						<?php echo esc_html( $vendor ? $vendor->shop_name : __( 'پنل فروشنده', 'em-vendor' ) ); ?>
						<?php if ( $vendor ) : ?>
							· <span class="em-status is-published"><?php esc_html_e( 'فروشنده تایید شده', 'em-vendor' ); ?></span>
						<?php endif; ?>
						<?php if ( $vendor && ! empty( $vendor->is_ultra ) ) : ?>
							· <span class="em-ultra-badge"><?php esc_html_e( 'طراح اولترا', 'em-vendor' ); ?></span>
						<?php endif; ?>
					</p>
				</div>
				<div class="em-dash-head__actions">
					<a class="em-btn em-btn-primary" href="#em-vendor-submit-product"><?php esc_html_e( 'افزودن محصول', 'em-vendor' ); ?></a>
					<a class="em-btn em-btn-ghost" href="<?php echo esc_url( home_url( '/wallet/' ) ); ?>"><?php esc_html_e( 'درخواست تسویه', 'em-vendor' ); ?></a>
				</div>
			</header>

			<div class="em-stat-grid em-stat-grid--4">
				<div class="em-stat-card is-dark">
					<span class="label"><?php esc_html_e( 'فروش کل', 'em-vendor' ); ?></span>
					<span class="value"><?php echo esc_html( Helpers::money( $vendor->total_sales ?? 0 ) ); ?></span>
				</div>
				<div class="em-stat-card">
					<span class="label"><?php esc_html_e( 'سفارش‌های موفق', 'em-vendor' ); ?></span>
					<span class="value"><?php echo esc_html( (string) ( $vendor->total_orders ?? 0 ) ); ?></span>
				</div>
				<div class="em-stat-card">
					<span class="label"><?php esc_html_e( 'موجودی قابل برداشت', 'em-vendor' ); ?></span>
					<span class="value"><?php echo esc_html( Helpers::money( $wallet->available ?? 0 ) ); ?></span>
					<span class="em-stat-card__hint"><?php esc_html_e( 'آماده ثبت درخواست تسویه', 'em-vendor' ); ?></span>
				</div>
				<div class="em-stat-card">
					<span class="label"><?php esc_html_e( 'رضایت خریداران', 'em-vendor' ); ?></span>
					<span class="value"><?php echo esc_html( (string) ( $vendor->rating_avg ?? 0 ) ); ?> ★</span>
				</div>
			</div>

			<?php if ( $vendor && ! empty( $vendor->is_ultra ) ) : ?>
				<div class="em-panel em-ultra-callout" role="note">
					<span class="em-verified" aria-hidden="true">✓</span>
					<div>
						<strong><?php esc_html_e( 'طراح اولترا', 'em-vendor' ); ?></strong>
						<p><?php esc_html_e( 'نشان تأیید روی پروفایل و صفحات محصول شما نمایش داده می‌شود.', 'em-vendor' ); ?></p>
					</div>
				</div>
			<?php endif; ?>

			<div class="em-panel" id="em-vendor-submit-product">
				<h2 class="em-panel__title"><?php esc_html_e( 'ارسال محصول جدید', 'em-vendor' ); ?></h2>
				<p class="em-panel__lead"><?php esc_html_e( 'محصول پس از ارسال در صف بررسی مدیر قرار می‌گیرد.', 'em-vendor' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
					<input type="hidden" name="action" value="em_vendor_submit_product" />
					<?php wp_nonce_field( 'em_vendor_submit_product' ); ?>
					<div class="em-form-row">
						<label for="em-product-title"><?php esc_html_e( 'عنوان محصول', 'em-vendor' ); ?></label>
						<input id="em-product-title" type="text" name="product_title" required />
					</div>
					<div class="em-form-grid-2">
						<div class="em-form-row">
							<label for="em-product-type"><?php esc_html_e( 'نوع', 'em-vendor' ); ?></label>
							<select id="em-product-type" name="product_type" required>
								<?php foreach ( $types as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="em-form-row">
							<label for="em-product-price"><?php esc_html_e( 'قیمت (تومان) — ۰ = رایگان', 'em-vendor' ); ?></label>
							<input id="em-product-price" type="number" name="product_price" min="0" step="1000" value="0" required />
						</div>
					</div>
					<div class="em-form-row">
						<label for="em-product-content"><?php esc_html_e( 'توضیحات', 'em-vendor' ); ?></label>
						<textarea id="em-product-content" name="product_content" rows="5" required></textarea>
					</div>
					<div class="em-form-grid-2">
						<div class="em-form-row">
							<label for="em-demo-url"><?php esc_html_e( 'لینک دمو (اختیاری)', 'em-vendor' ); ?></label>
							<input id="em-demo-url" type="url" name="demo_url" />
						</div>
						<div class="em-form-row">
							<label for="em-product-version"><?php esc_html_e( 'نسخه اولیه', 'em-vendor' ); ?></label>
							<input id="em-product-version" type="text" name="version" placeholder="1.0.0" value="1.0.0" />
						</div>
					</div>
					<div class="em-form-row">
						<label for="em-product-file"><?php esc_html_e( 'فایل محصول (اختیاری)', 'em-vendor' ); ?></label>
						<input id="em-product-file" type="file" name="product_file" />
					</div>
					<button type="submit" class="em-btn em-btn-primary"><?php esc_html_e( 'ارسال برای بررسی', 'em-vendor' ); ?></button>
				</form>
			</div>

			<div class="em-panel">
				<div class="em-panel__head-row">
					<h2 class="em-panel__title"><?php esc_html_e( 'محصولات من', 'em-vendor' ); ?></h2>
					<span class="em-chip"><?php echo esc_html( (string) count( $products ) ); ?></span>
				</div>
				<?php if ( empty( $products ) ) : ?>
					<p><?php esc_html_e( 'هنوز محصولی ثبت نکرده‌اید.', 'em-vendor' ); ?></p>
				<?php else : ?>
					<div class="em-vendor-product-list">
					<?php foreach ( $products as $p ) :
						$status = get_post_status( $p );
						$badge  = 'publish' === $status ? 'is-published' : ( 'pending' === $status ? 'is-pending' : 'is-accent' );
						$labels = array(
							'publish' => __( 'منتشر شده', 'em-vendor' ),
							'pending' => __( 'در صف بررسی', 'em-vendor' ),
							'draft'   => __( 'پیش‌نویس', 'em-vendor' ),
						);
						$label  = $labels[ $status ] ?? $status;
						$type   = get_post_meta( $p->ID, '_em_product_type', true );
						$reason = get_post_meta( $p->ID, '_em_revision_reason', true );
						$price  = get_post_meta( $p->ID, '_price', true );
						$thumb  = get_the_post_thumbnail( $p->ID, 'thumbnail', array( 'class' => 'em-vendor-product__img' ) );
						?>
						<article class="em-vendor-product">
							<div class="em-vendor-product__media" aria-hidden="true">
								<?php
								if ( $thumb ) {
									echo $thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								} else {
									echo '<span class="em-media-placeholder em-vendor-product__ph"></span>';
								}
								?>
							</div>
							<div class="em-vendor-product__body">
								<div class="em-vendor-product__title-row">
									<strong><?php echo esc_html( get_the_title( $p ) ); ?></strong>
									<span class="em-status <?php echo esc_attr( $badge ); ?>"><?php echo esc_html( $label ); ?></span>
								</div>
								<div class="em-vendor-product__meta">
									<span><?php echo esc_html( $types[ $type ] ?? $type ); ?></span>
									<?php if ( '' !== $price && null !== $price ) : ?>
										<span><?php echo esc_html( Helpers::money( $price ) ); ?></span>
									<?php endif; ?>
								</div>
								<?php if ( $reason ) : ?>
									<div class="em-notice is-info" style="margin-top:8px;">
										<strong><?php esc_html_e( 'دلیل درخواست اصلاح:', 'em-vendor' ); ?></strong>
										<?php echo esc_html( $reason ); ?>
									</div>
								<?php endif; ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="em-vendor-version-form">
									<input type="hidden" name="action" value="em_vendor_add_version" />
									<input type="hidden" name="product_id" value="<?php echo esc_attr( $p->ID ); ?>" />
									<?php wp_nonce_field( 'em_vendor_add_version_' . $p->ID ); ?>
									<label class="screen-reader-text" for="em-ver-<?php echo esc_attr( $p->ID ); ?>"><?php esc_html_e( 'نسخه جدید', 'em-vendor' ); ?></label>
									<input id="em-ver-<?php echo esc_attr( $p->ID ); ?>" type="text" name="version" placeholder="<?php esc_attr_e( 'نسخه جدید مثلاً 1.1.0', 'em-vendor' ); ?>" required />
									<label class="screen-reader-text" for="em-chg-<?php echo esc_attr( $p->ID ); ?>"><?php esc_html_e( 'تغییرات نسخه', 'em-vendor' ); ?></label>
									<textarea id="em-chg-<?php echo esc_attr( $p->ID ); ?>" name="changelog" rows="2" placeholder="<?php esc_attr_e( 'تغییرات نسخه', 'em-vendor' ); ?>"></textarea>
									<label class="screen-reader-text" for="em-file-<?php echo esc_attr( $p->ID ); ?>"><?php esc_html_e( 'فایل نسخه', 'em-vendor' ); ?></label>
									<input id="em-file-<?php echo esc_attr( $p->ID ); ?>" type="file" name="version_file" />
									<button type="submit" class="em-btn em-btn-soft em-btn-sm"><?php esc_html_e( 'ثبت نسخه جدید', 'em-vendor' ); ?></button>
								</form>
							</div>
						</article>
					<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>

			<div class="em-dash-foot-actions">
				<a class="em-btn em-btn-ghost" href="<?php echo esc_url( home_url( '/my-downloads/' ) ); ?>"><?php esc_html_e( 'سوییچ به پنل خریدار', 'em-vendor' ); ?></a>
				<a class="em-btn em-btn-ghost" href="<?php echo esc_url( home_url( '/support/' ) ); ?>"><?php esc_html_e( 'تیکت‌های خریداران', 'em-vendor' ); ?></a>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function handle_submit_product() {
		if ( ! is_user_logged_in() || ! Roles::is_vendor() ) {
			wp_die( esc_html__( 'دسترسی ندارید.', 'em-vendor' ), 403 );
		}
		check_admin_referer( 'em_vendor_submit_product' );

		$user_id = get_current_user_id();
		$title   = sanitize_text_field( wp_unslash( $_POST['product_title'] ?? '' ) );
		$content = wp_kses_post( wp_unslash( $_POST['product_content'] ?? '' ) );
		$type    = sanitize_key( wp_unslash( $_POST['product_type'] ?? 'kit' ) );
		$price   = isset( $_POST['product_price'] ) ? (float) wp_unslash( $_POST['product_price'] ) : 0;
		$demo    = esc_url_raw( wp_unslash( $_POST['demo_url'] ?? '' ) );
		$version = sanitize_text_field( wp_unslash( $_POST['version'] ?? '1.0.0' ) );
		$types   = Helpers::product_types();

		if ( ! $title || ! $content || ! isset( $types[ $type ] ) ) {
			Helpers::redirect_with_notice( home_url( '/vendor-dashboard/' ), 'error', __( 'اطلاعات محصول ناقص است.', 'em-vendor' ) );
		}

		$product_id = wp_insert_post(
			array(
				'post_type'    => 'product',
				'post_status'  => 'pending',
				'post_title'   => $title,
				'post_content' => $content,
				'post_author'  => $user_id,
			),
			true
		);

		if ( is_wp_error( $product_id ) ) {
			Helpers::redirect_with_notice( home_url( '/vendor-dashboard/' ), 'error', $product_id->get_error_message() );
		}

		update_post_meta( $product_id, '_em_vendor_id', $user_id );
		update_post_meta( $product_id, '_em_product_type', $type );
		update_post_meta( $product_id, '_em_demo_url', $demo );
		update_post_meta( $product_id, '_em_current_version', $version );
		update_post_meta( $product_id, '_regular_price', (string) $price );
		update_post_meta( $product_id, '_price', (string) $price );
		if ( $price <= 0 ) {
			update_post_meta( $product_id, '_downloadable', 'yes' );
			update_post_meta( $product_id, '_virtual', 'yes' );
		}

		$file_id = self::handle_upload( 'product_file' );
		if ( $file_id && class_exists( 'EM\\Digital\\Admin\\Versions' ) ) {
			self::insert_version_row( $product_id, $version, $file_id, __( 'نسخه اولیه', 'em-vendor' ) );
		}

		Helpers::redirect_with_notice( home_url( '/vendor-dashboard/' ), 'success', __( 'محصول برای بررسی ارسال شد.', 'em-vendor' ) );
	}

	public static function handle_add_version() {
		if ( ! is_user_logged_in() || ! Roles::is_vendor() ) {
			wp_die( esc_html__( 'دسترسی ندارید.', 'em-vendor' ), 403 );
		}

		$product_id = absint( $_POST['product_id'] ?? 0 );
		check_admin_referer( 'em_vendor_add_version_' . $product_id );

		$user_id = get_current_user_id();
		$owner   = (int) get_post_meta( $product_id, '_em_vendor_id', true );
		if ( $owner !== $user_id && (int) get_post_field( 'post_author', $product_id ) !== $user_id ) {
			wp_die( esc_html__( 'مالکیت این محصول برای شما نیست.', 'em-vendor' ), 403 );
		}

		$version   = sanitize_text_field( wp_unslash( $_POST['version'] ?? '' ) );
		$changelog = sanitize_textarea_field( wp_unslash( $_POST['changelog'] ?? '' ) );
		if ( ! $version ) {
			Helpers::redirect_with_notice( home_url( '/vendor-dashboard/' ), 'error', __( 'نسخه الزامی است.', 'em-vendor' ) );
		}

		$file_id = self::handle_upload( 'version_file' );
		self::insert_version_row( $product_id, $version, $file_id, $changelog );
		update_post_meta( $product_id, '_em_current_version', $version );
		// New version from vendor goes back to review if previously published.
		if ( 'publish' === get_post_status( $product_id ) ) {
			wp_update_post(
				array(
					'ID'          => $product_id,
					'post_status' => 'pending',
				)
			);
			update_post_meta( $product_id, '_em_revision_reason', __( 'نسخه جدید ارسال شد و در صف بررسی است.', 'em-vendor' ) );
		}

		Helpers::redirect_with_notice( home_url( '/vendor-dashboard/' ), 'success', __( 'نسخه جدید ثبت شد.', 'em-vendor' ) );
	}

	private static function handle_upload( $field ) {
		if ( empty( $_FILES[ $field ]['name'] ) ) {
			return 0;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$id = media_handle_upload( $field, 0 );
		return is_wp_error( $id ) ? 0 : (int) $id;
	}

	private static function insert_version_row( $product_id, $version, $file_id, $changelog ) {
		global $wpdb;
		$table = Helpers::table( 'product_versions' );
		$wpdb->update( $table, array( 'is_current' => 0 ), array( 'product_id' => $product_id ) );
		$wpdb->insert(
			$table,
			array(
				'product_id' => $product_id,
				'version'    => $version,
				'changelog'  => $changelog,
				'file_id'    => $file_id ?: null,
				'is_current' => 1,
				'created_at' => Helpers::now(),
			)
		);
	}
}
