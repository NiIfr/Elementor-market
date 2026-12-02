<?php
/**
 * Template for vendor public profile rewrite.
 *
 * @package ElementorMarket
 */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="em-container em-content">
	<?php echo do_shortcode( '[em_vendor_profile]' ); ?>
</div>
<?php
get_footer();
