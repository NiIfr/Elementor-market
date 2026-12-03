<?php
namespace EM\LicenseBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Built-in provider: one license key per purchased plugin/theme line item.
 */
class LocalProvider implements ProviderInterface {
	public function is_enabled_for_product( $product_id ) {
		return LicenseService::product_requires_license( $product_id );
	}

	public function issue_for_order( $order ) {
		LicenseService::issue_for_order( $order );
	}

	public function get_user_licenses( $user_id ) {
		$out = array();
		foreach ( LicenseService::for_user( $user_id ) as $row ) {
			$out[] = LicenseService::to_list_item( $row );
		}
		return $out;
	}

	public function validate( $key, $context = array() ) {
		$domain = isset( $context['domain'] ) ? (string) $context['domain'] : '';
		$slug   = isset( $context['slug'] ) ? (string) $context['slug'] : '';
		if ( ! $slug && ! empty( $context['product_id'] ) ) {
			$slug = LicenseService::product_slug( (int) $context['product_id'] );
		}
		return LicenseService::status( $key, $domain, $slug );
	}
}
