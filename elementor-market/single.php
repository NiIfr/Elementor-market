<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="em-container em-content">
	<?php while ( have_posts() ) : the_post(); ?>
		<article <?php post_class( 'em-panel' ); ?>>
			<h1 class="em-entry-title"><?php the_title(); ?></h1>
			<div class="em-entry-content"><?php the_content(); ?></div>
		</article>
	<?php endwhile; ?>
</div>
<?php
get_footer();
