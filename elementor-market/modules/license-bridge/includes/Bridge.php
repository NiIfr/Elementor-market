<?php
namespace EM\LicenseBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Contract for license providers (built-in LocalProvider or an external plugin).
 *
 * Override via:
 *   add_filter( 'em_license_provider', fn() => new MyProvider() );
 */
interface ProviderInterface {
	/**
	 * Whether licensing is enabled for a product.
	 *
	 * @param int $product_id Product ID.
	 * @return bool
	 */
	public function is_enabled_for_product( $product_id );

	/**
	 * Issue license(s) after purchase.
	 *
	 * @param \WC_Order $order Order.
	 * @return void
	 */
	public function issue_for_order( $order );

	/**
	 * List licenses for a user.
	 *
	 * @param int $user_id User ID.
	 * @return array
	 */
	public function get_user_licenses( $user_id );

	/**
	 * Validate a license key.
	 *
	 * @param string $key License key.
	 * @param array  $context Domain, product, etc.
	 * @return array|\WP_Error
	 */
	public function validate( $key, $context = array() );
}

/**
 * @deprecated Kept for backwards compatibility; LocalProvider is the default.
 */
class NullProvider implements ProviderInterface {
	public function is_enabled_for_product( $product_id ) {
		return LicenseService::product_requires_license( $product_id );
	}

	public function issue_for_order( $order ) {
		// No-op.
	}

	public function get_user_licenses( $user_id ) {
		return array();
	}

	public function validate( $key, $context = array() ) {
		return new \WP_Error( 'no_provider', __( 'پلاگین لایسنس هنوز متصل نشده است.', 'em-license-bridge' ) );
	}
}

class Bridge {
	/** @var ProviderInterface|null */
	private static $provider = null;

	public static function provider() {
		if ( null === self::$provider ) {
			$provided         = apply_filters( 'em_license_provider', null );
			self::$provider = $provided instanceof ProviderInterface ? $provided : new LocalProvider();
		}
		return self::$provider;
	}

	/**
	 * Reset cached provider (tests).
	 */
	public static function reset_provider() {
		self::$provider = null;
	}
}
