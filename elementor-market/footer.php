<?php
defined( 'ABSPATH' ) || exit;
$panel = em_is_panel_layout();
?>
		</main>

		<footer class="em-site-footer">
			<div class="em-footer-grid">
				<div>
					<strong>المنتور مارکت</strong>
					<p><?php esc_html_e( 'مرجع تخصصی قالب، کیت المنتور، پلاگین، فایل و پک — Weblabs', 'elementor-market' ); ?></p>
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
					<p><a href="<?php echo esc_url( home_url( '/become-vendor/' ) ); ?>"><?php esc_html_e( 'ثبت‌نام فروشنده', 'elementor-market' ); ?></a></p>
				</div>
			</div>
			<div class="em-footer-bottom">
				<span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> Elementor Market — Weblabs</span>
			</div>
		</footer>

<?php if ( $panel ) : ?>
	</div><!-- .em-main-col -->
</div><!-- .em-app -->
<?php else : ?>
</div><!-- .em-store -->
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
