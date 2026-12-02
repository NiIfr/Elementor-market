<?php
defined( 'ABSPATH' ) || exit;
?><!DOCTYPE html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#content"><?php esc_html_e( 'پرش به محتوا', 'elementor-market' ); ?></a>

<header class="em-site-header">
	<div class="em-container em-header-inner">
		<div class="em-brand">
			<?php if ( has_custom_logo() ) : ?>
				<?php the_custom_logo(); ?>
			<?php else : ?>
				<a class="em-brand-name" href="<?php echo esc_url( home_url( '/' ) ); ?>">المنتور مارکت</a>
			<?php endif; ?>
		</div>

		<nav class="em-nav" aria-label="<?php esc_attr_e( 'منوی اصلی', 'elementor-market' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'em-menu',
					'fallback_cb'    => 'em_fallback_menu',
				)
			);
			?>
		</nav>

		<div class="em-header-actions">
			<?php if ( function_exists( 'WC' ) ) : ?>
				<a class="em-header-link" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'فروشگاه', 'elementor-market' ); ?></a>
				<a class="em-header-link" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'سبد', 'elementor-market' ); ?></a>
			<?php endif; ?>
			<?php if ( is_user_logged_in() ) : ?>
				<a class="em-btn em-btn-primary" href="<?php echo esc_url( home_url( '/my-downloads/' ) ); ?>"><?php esc_html_e( 'حساب من', 'elementor-market' ); ?></a>
			<?php else : ?>
				<a class="em-btn em-btn-primary" href="<?php echo esc_url( wp_login_url() ); ?>"><?php esc_html_e( 'ورود', 'elementor-market' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</header>

<main id="content" class="em-main">

<?php
function em_fallback_menu() {
	echo '<ul class="em-menu">';
	echo '<li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'خانه', 'elementor-market' ) . '</a></li>';
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		echo '<li><a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'فروشگاه', 'elementor-market' ) . '</a></li>';
	}
	echo '<li><a href="' . esc_url( home_url( '/become-vendor/' ) ) . '">' . esc_html__( 'فروشنده شوید', 'elementor-market' ) . '</a></li>';
	echo '<li><a href="' . esc_url( home_url( '/support/' ) ) . '">' . esc_html__( 'پشتیبانی', 'elementor-market' ) . '</a></li>';
	echo '</ul>';
}
