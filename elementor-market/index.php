<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="em-container em-content">
	<?php if ( have_posts() ) : ?>
		<?php while ( have_posts() ) : the_post(); ?>
			<article <?php post_class( 'em-panel' ); ?>>
				<h1 class="em-entry-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h1>
				<div class="em-entry-content"><?php the_excerpt(); ?></div>
			</article>
		<?php endwhile; ?>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'محتوایی یافت نشد.', 'elementor-market' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
