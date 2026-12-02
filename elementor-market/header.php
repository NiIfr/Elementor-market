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

<div class="em-app">
	<?php get_template_part( 'template-parts/sidebar' ); ?>
	<div class="em-main-col">
		<?php get_template_part( 'template-parts/topbar' ); ?>
		<main id="content" class="em-page">
