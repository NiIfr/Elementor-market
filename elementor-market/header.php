<?php
defined( 'ABSPATH' ) || exit;
$panel = em_is_panel_layout();
?><!DOCTYPE html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<?php wp_head(); ?>
</head>
<body <?php body_class( $panel ? 'em-layout-panel' : 'em-layout-store' ); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#content"><?php esc_html_e( 'پرش به محتوا', 'elementor-market' ); ?></a>

<?php if ( $panel ) : ?>
<div class="em-app">
	<?php get_template_part( 'template-parts/sidebar' ); ?>
	<div class="em-main-col">
		<?php get_template_part( 'template-parts/topbar' ); ?>
		<main id="content" class="em-page">
<?php else : ?>
<div class="em-store">
	<?php get_template_part( 'template-parts/site-header' ); ?>
	<main id="content" class="em-store-main">
<?php endif; ?>
