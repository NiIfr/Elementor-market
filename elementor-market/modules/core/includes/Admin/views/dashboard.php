<?php
defined( 'ABSPATH' ) || exit;
use EM\Core\Helpers;
?>
<div class="wrap em-admin-wrap">
	<h1><?php echo esc_html__( 'داشبورد المنتور مارکت', 'em-core' ); ?></h1>
	<p class="description"><?php echo esc_html__( 'خلاصه وضعیت مارکت‌پلیس', 'em-core' ); ?></p>

	<div class="em-stat-grid">
		<div class="em-stat-card">
			<span class="em-stat-label"><?php esc_html_e( 'درخواست فروشنده', 'em-core' ); ?></span>
			<strong class="em-stat-value"><?php echo esc_html( $stats['pending_vendors'] ); ?></strong>
		</div>
		<div class="em-stat-card">
			<span class="em-stat-label"><?php esc_html_e( 'تسویه در انتظار', 'em-core' ); ?></span>
			<strong class="em-stat-value"><?php echo esc_html( $stats['pending_payouts'] ); ?></strong>
		</div>
		<div class="em-stat-card">
			<span class="em-stat-label"><?php esc_html_e( 'تیکت باز', 'em-core' ); ?></span>
			<strong class="em-stat-value"><?php echo esc_html( $stats['open_tickets'] ); ?></strong>
		</div>
		<div class="em-stat-card">
			<span class="em-stat-label"><?php esc_html_e( 'فروشنده فعال', 'em-core' ); ?></span>
			<strong class="em-stat-value"><?php echo esc_html( $stats['active_vendors'] ); ?></strong>
		</div>
		<div class="em-stat-card">
			<span class="em-stat-label"><?php esc_html_e( 'حجم فروش فروشندگان', 'em-core' ); ?></span>
			<strong class="em-stat-value"><?php echo esc_html( Helpers::money( $stats['gmv'] ) ); ?></strong>
		</div>
		<div class="em-stat-card">
			<span class="em-stat-label"><?php esc_html_e( 'کمیسیون پیش‌فرض', 'em-core' ); ?></span>
			<strong class="em-stat-value"><?php echo esc_html( $stats['commission_rate'] ); ?>%</strong>
		</div>
	</div>

	<div class="em-admin-links">
		<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=em-vendors' ) ); ?>"><?php esc_html_e( 'مدیریت فروشندگان', 'em-core' ); ?></a>
		<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=em-payouts' ) ); ?>"><?php esc_html_e( 'تسویه‌ها', 'em-core' ); ?></a>
		<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=em-tickets' ) ); ?>"><?php esc_html_e( 'تیکت‌ها', 'em-core' ); ?></a>
		<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=em-settings' ) ); ?>"><?php esc_html_e( 'تنظیمات', 'em-core' ); ?></a>
	</div>
</div>
