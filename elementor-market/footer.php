<?php
defined( 'ABSPATH' ) || exit;
?>
</main>

<footer class="em-site-footer">
	<div class="em-container em-footer-grid">
		<div>
			<strong class="em-brand-name">المنتور مارکت</strong>
			<p><?php esc_html_e( 'مارکت تخصصی پلاگین، کیت المنتور، قالب، فایل و پک — توسط Weblabs', 'elementor-market' ); ?></p>
		</div>
		<div>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'footer',
					'container'      => false,
					'menu_class'     => 'em-footer-menu',
					'fallback_cb'    => false,
					'depth'          => 1,
				)
			);
			?>
		</div>
		<div>
			<p><a href="https://weblabs.ir" rel="noopener">weblabs.ir</a></p>
		</div>
	</div>
	<div class="em-container em-footer-bottom">
		<span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> Elementor Market — Weblabs</span>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
