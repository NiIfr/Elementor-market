<?php
namespace EM\Core\Database;

defined( 'ABSPATH' ) || exit;

class Schema {
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$prefix  = $wpdb->prefix;

		$sql = array();

		// Invite + Ultra columns (PR #7) must stay in the canonical schema so sites
		// already on 1.1.2 or 1.1.3 still receive them via dbDelta on upgrade to 1.1.4+.
		$sql[] = "CREATE TABLE {$prefix}em_vendor_invites (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			code VARCHAR(64) NOT NULL,
			label VARCHAR(191) NULL,
			invited_email VARCHAR(191) NULL,
			created_by BIGINT UNSIGNED NULL,
			used_by BIGINT UNSIGNED NULL,
			application_id BIGINT UNSIGNED NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'active',
			expires_at DATETIME NULL,
			used_at DATETIME NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY code (code),
			KEY status (status)
		) $charset;";

		$sql[] = "CREATE TABLE {$prefix}em_vendor_applications (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NOT NULL,
			invite_id BIGINT UNSIGNED NULL,
			invite_code VARCHAR(64) NULL,
			shop_name VARCHAR(191) NOT NULL DEFAULT '',
			shop_slug VARCHAR(191) NOT NULL DEFAULT '',
			description TEXT NULL,
			phone VARCHAR(50) NULL,
			sheba VARCHAR(34) NULL,
			national_id VARCHAR(20) NULL,
			documents LONGTEXT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'pending',
			admin_note TEXT NULL,
			reviewed_by BIGINT UNSIGNED NULL,
			reviewed_at DATETIME NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY user_id (user_id),
			KEY status (status),
			KEY invite_id (invite_id)
		) $charset;";

		$sql[] = "CREATE TABLE {$prefix}em_vendors (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NOT NULL,
			shop_name VARCHAR(191) NOT NULL DEFAULT '',
			shop_slug VARCHAR(191) NOT NULL DEFAULT '',
			description TEXT NULL,
			phone VARCHAR(50) NULL,
			sheba VARCHAR(34) NULL,
			avatar_id BIGINT UNSIGNED NULL,
			commission_rate DECIMAL(5,2) NULL,
			is_ultra TINYINT(1) NOT NULL DEFAULT 0,
			status VARCHAR(20) NOT NULL DEFAULT 'active',
			total_sales DECIMAL(18,2) NOT NULL DEFAULT 0,
			total_orders INT UNSIGNED NOT NULL DEFAULT 0,
			rating_avg DECIMAL(3,2) NOT NULL DEFAULT 0,
			rating_count INT UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY user_id (user_id),
			UNIQUE KEY shop_slug (shop_slug),
			KEY status (status),
			KEY is_ultra (is_ultra)
		) $charset;";

		$sql[] = "CREATE TABLE {$prefix}em_wallets (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NOT NULL,
			available DECIMAL(18,2) NOT NULL DEFAULT 0,
			pending DECIMAL(18,2) NOT NULL DEFAULT 0,
			lifetime_earned DECIMAL(18,2) NOT NULL DEFAULT 0,
			lifetime_paid DECIMAL(18,2) NOT NULL DEFAULT 0,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY user_id (user_id)
		) $charset;";

		$sql[] = "CREATE TABLE {$prefix}em_wallet_transactions (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			wallet_id BIGINT UNSIGNED NOT NULL,
			user_id BIGINT UNSIGNED NOT NULL,
			type VARCHAR(40) NOT NULL,
			amount DECIMAL(18,2) NOT NULL,
			balance_after DECIMAL(18,2) NOT NULL DEFAULT 0,
			reference_type VARCHAR(40) NULL,
			reference_id BIGINT UNSIGNED NULL,
			order_id BIGINT UNSIGNED NULL,
			product_id BIGINT UNSIGNED NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'completed',
			available_at DATETIME NULL,
			meta LONGTEXT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY uniq_type_ref (type, reference_type, reference_id),
			KEY wallet_id (wallet_id),
			KEY user_id (user_id),
			KEY type (type),
			KEY status (status),
			KEY available_at (available_at),
			KEY order_id (order_id)
		) $charset;";

		$sql[] = "CREATE TABLE {$prefix}em_payout_requests (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NOT NULL,
			amount DECIMAL(18,2) NOT NULL,
			sheba VARCHAR(34) NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'pending',
			admin_note TEXT NULL,
			transaction_code VARCHAR(191) NULL,
			deposit_id VARCHAR(191) NULL,
			processor VARCHAR(80) NULL,
			processed_by BIGINT UNSIGNED NULL,
			processed_at DATETIME NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY user_id (user_id),
			KEY status (status)
		) $charset;";

		$sql[] = "CREATE TABLE {$prefix}em_wallet_discrepancies (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NOT NULL,
			order_id BIGINT UNSIGNED NULL,
			product_id BIGINT UNSIGNED NULL,
			payout_id BIGINT UNSIGNED NULL,
			amount DECIMAL(18,2) NOT NULL,
			reason VARCHAR(80) NOT NULL,
			reference_type VARCHAR(40) NULL,
			reference_id BIGINT UNSIGNED NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'open',
			meta LONGTEXT NULL,
			created_at DATETIME NOT NULL,
			resolved_at DATETIME NULL,
			resolved_by BIGINT UNSIGNED NULL,
			PRIMARY KEY (id),
			UNIQUE KEY uniq_disc_ref (reason, reference_type, reference_id),
			KEY status (status),
			KEY user_id (user_id),
			KEY order_id (order_id)
		) $charset;";

		$sql[] = "CREATE TABLE {$prefix}em_free_grants (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NOT NULL,
			product_id BIGINT UNSIGNED NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY uniq_user_product (user_id, product_id),
			KEY product_id (product_id)
		) $charset;";

		$sql[] = "CREATE TABLE {$prefix}em_support_renewals (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NOT NULL,
			order_id BIGINT UNSIGNED NOT NULL,
			order_item_id BIGINT UNSIGNED NULL,
			product_id BIGINT UNSIGNED NOT NULL,
			payment_event_id VARCHAR(64) NOT NULL,
			months INT UNSIGNED NOT NULL DEFAULT 6,
			support_until DATETIME NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY uniq_payment_event (payment_event_id),
			KEY user_id (user_id),
			KEY product_id (product_id),
			KEY order_id (order_id)
		) $charset;";

		$sql[] = "CREATE TABLE {$prefix}em_download_logs (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NOT NULL,
			product_id BIGINT UNSIGNED NOT NULL,
			order_id BIGINT UNSIGNED NULL,
			version VARCHAR(50) NULL,
			ip VARCHAR(45) NULL,
			user_agent VARCHAR(255) NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY user_id (user_id),
			KEY product_id (product_id)
		) $charset;";

		$sql[] = "CREATE TABLE {$prefix}em_product_versions (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			product_id BIGINT UNSIGNED NOT NULL,
			version VARCHAR(50) NOT NULL,
			changelog TEXT NULL,
			file_id BIGINT UNSIGNED NULL,
			file_url TEXT NULL,
			wp_min VARCHAR(20) NULL,
			elementor_min VARCHAR(20) NULL,
			php_min VARCHAR(20) NULL,
			is_current TINYINT(1) NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY product_id (product_id),
			KEY is_current (is_current)
		) $charset;";

		$sql[] = "CREATE TABLE {$prefix}em_ticket_departments (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			name VARCHAR(191) NOT NULL,
			slug VARCHAR(191) NOT NULL,
			description TEXT NULL,
			is_active TINYINT(1) NOT NULL DEFAULT 1,
			sort_order INT NOT NULL DEFAULT 0,
			PRIMARY KEY (id),
			UNIQUE KEY slug (slug)
		) $charset;";

		$sql[] = "CREATE TABLE {$prefix}em_tickets (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NOT NULL,
			department_id BIGINT UNSIGNED NOT NULL,
			product_id BIGINT UNSIGNED NULL,
			order_id BIGINT UNSIGNED NULL,
			vendor_id BIGINT UNSIGNED NULL,
			subject VARCHAR(255) NOT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'open',
			priority VARCHAR(20) NOT NULL DEFAULT 'normal',
			assigned_to BIGINT UNSIGNED NULL,
			last_reply_at DATETIME NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY user_id (user_id),
			KEY department_id (department_id),
			KEY status (status),
			KEY vendor_id (vendor_id)
		) $charset;";

		$sql[] = "CREATE TABLE {$prefix}em_ticket_replies (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			ticket_id BIGINT UNSIGNED NOT NULL,
			user_id BIGINT UNSIGNED NOT NULL,
			message LONGTEXT NOT NULL,
			attachments LONGTEXT NULL,
			is_staff TINYINT(1) NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY ticket_id (ticket_id)
		) $charset;";

		$sql[] = "CREATE TABLE {$prefix}em_audit_log (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			actor_id BIGINT UNSIGNED NULL,
			action VARCHAR(80) NOT NULL,
			object_type VARCHAR(40) NULL,
			object_id BIGINT UNSIGNED NULL,
			message TEXT NULL,
			meta LONGTEXT NULL,
			ip VARCHAR(45) NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY action (action),
			KEY object_type (object_type),
			KEY created_at (created_at)
		) $charset;";

		// One license key per purchased plugin/theme order item (DB 1.1.5+).
		$sql[] = "CREATE TABLE {$prefix}em_licenses (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NOT NULL,
			product_id BIGINT UNSIGNED NOT NULL,
			order_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			order_item_id BIGINT UNSIGNED NOT NULL,
			license_key VARCHAR(64) NOT NULL,
			product_slug VARCHAR(191) NULL,
			max_activations SMALLINT UNSIGNED NOT NULL DEFAULT 1,
			activations LONGTEXT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'active',
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY license_key (license_key),
			UNIQUE KEY uniq_order_item (order_item_id),
			KEY user_id (user_id),
			KEY product_id (product_id),
			KEY status (status)
		) $charset;";

		foreach ( $sql as $statement ) {
			dbDelta( $statement );
		}

		self::seed_departments();
	}

	private static function seed_departments() {
		global $wpdb;
		$table = $wpdb->prefix . 'em_ticket_departments';
		$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
		if ( $count > 0 ) {
			return;
		}

		$now_departments = array(
			array( 'فروش و سفارش', 'sales', 'سوالات مربوط به خرید و سفارش', 1 ),
			array( 'فنی و نصب', 'technical', 'مشکلات نصب، ایمپورت و سازگاری', 2 ),
			array( 'مالی و تسویه', 'finance', 'کیف پول، تسویه و صورتحساب', 3 ),
			array( 'لایسنس', 'license', 'فعال‌سازی و لایسنس محصولات', 4 ),
			array( 'پشتیبانی فروشنده', 'vendor', 'ارتباط خریدار با فروشنده محصول', 5 ),
		);

		foreach ( $now_departments as $dep ) {
			$wpdb->insert(
				$table,
				array(
					'name'        => $dep[0],
					'slug'        => $dep[1],
					'description' => $dep[2],
					'is_active'   => 1,
					'sort_order'  => $dep[3],
				),
				array( '%s', '%s', '%s', '%d', '%d' )
			);
		}
	}
}
