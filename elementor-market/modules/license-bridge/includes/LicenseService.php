<?php
namespace EM\LicenseBridge;

use EM\Core\Helpers;

defined( 'ABSPATH' ) || exit;

/**
 * Per-purchase license keys with per-product domain activation limits.
 */
class LicenseService {
	public static function table() {
		return Helpers::table( 'licenses' );
	}

	public static function default_slots() {
		return max( 1, (int) apply_filters( 'em_license_default_slots', 1 ) );
	}

	/**
	 * Plugin/theme products require a license by default; others only if meta enabled.
	 */
	public static function product_requires_license( $product_id ) {
		$product_id = absint( $product_id );
		if ( ! $product_id ) {
			return false;
		}

		$type = get_post_meta( $product_id, '_em_product_type', true );
		if ( in_array( $type, array( 'plugin', 'theme' ), true ) ) {
			return true;
		}

		return (bool) get_post_meta( $product_id, '_em_license_enabled', true );
	}

	public static function product_slug( $product_id ) {
		$slug = get_post_meta( $product_id, '_em_product_slug', true );
		if ( ! $slug ) {
			$slug = get_post_field( 'post_name', $product_id );
		}
		return sanitize_title( (string) $slug );
	}

	public static function generate_key() {
		$alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
		$chunks   = array();
		for ( $i = 0; $i < 4; $i++ ) {
			$chunk = '';
			for ( $j = 0; $j < 4; $j++ ) {
				$chunk .= $alphabet[ random_int( 0, strlen( $alphabet ) - 1 ) ];
			}
			$chunks[] = $chunk;
		}
		return implode( '-', $chunks );
	}

	public static function normalize_domain( $domain ) {
		$domain = strtolower( trim( (string) $domain ) );
		$domain = preg_replace( '#^https?://#', '', $domain );
		$domain = preg_replace( '#/.*$#', '', $domain );
		$domain = preg_replace( '#:\d+$#', '', $domain );
		$domain = preg_replace( '#^www\.#', '', $domain );
		return $domain ?: '';
	}

	public static function get_by_key( $key ) {
		global $wpdb;
		$key = strtoupper( trim( (string) $key ) );
		if ( ! $key ) {
			return null;
		}
		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table() . ' WHERE license_key = %s LIMIT 1',
				$key
			)
		);
		return $row ?: null;
	}

	public static function get_by_order_item( $order_item_id ) {
		global $wpdb;
		$order_item_id = absint( $order_item_id );
		if ( ! $order_item_id ) {
			return null;
		}
		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table() . ' WHERE order_item_id = %d LIMIT 1',
				$order_item_id
			)
		);
		return $row ?: null;
	}

	public static function for_user( $user_id ) {
		global $wpdb;
		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return array();
		}
		return $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table() . ' WHERE user_id = %d ORDER BY id DESC',
				$user_id
			)
		) ?: array();
	}

	public static function activations( $license ) {
		if ( ! $license || empty( $license->activations ) ) {
			return array();
		}
		$decoded = json_decode( $license->activations, true );
		return is_array( $decoded ) ? $decoded : array();
	}

	public static function is_valid( $license ) {
		return $license && 'active' === $license->status;
	}

	/**
	 * Issue one license for a purchased order item (idempotent on order_item_id).
	 *
	 * @return object|null License row.
	 */
	public static function issue_for_item( $user_id, $product_id, $order_id, $order_item_id ) {
		global $wpdb;

		$user_id       = absint( $user_id );
		$product_id    = absint( $product_id );
		$order_id      = absint( $order_id );
		$order_item_id = absint( $order_item_id );

		if ( ! $user_id || ! $product_id || ! $order_item_id ) {
			return null;
		}
		if ( ! self::product_requires_license( $product_id ) ) {
			return null;
		}

		$existing = self::get_by_order_item( $order_item_id );
		if ( $existing ) {
			return $existing;
		}

		$key = self::generate_key();
		for ( $i = 0; $i < 5 && self::get_by_key( $key ); $i++ ) {
			$key = self::generate_key();
		}

		$product_slots = (int) get_post_meta( $product_id, '_em_license_max_activations', true );
		$slots         = $product_slots > 0 ? $product_slots : self::default_slots();

		$wpdb->insert(
			self::table(),
			array(
				'user_id'         => $user_id,
				'product_id'      => $product_id,
				'order_id'        => $order_id,
				'order_item_id'   => $order_item_id,
				'license_key'     => $key,
				'product_slug'    => self::product_slug( $product_id ),
				'max_activations' => $slots,
				'activations'     => wp_json_encode( array() ),
				'status'          => 'active',
				'created_at'      => Helpers::now(),
			),
			array( '%d', '%d', '%d', '%d', '%s', '%s', '%d', '%s', '%s', '%s' )
		);

		return self::get_by_order_item( $order_item_id );
	}

	/**
	 * Issue licenses for all eligible line items (+ bundle grants) on an order.
	 */
	public static function issue_for_order( $order ) {
		if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
			return;
		}

		$user_id = (int) $order->get_user_id();
		if ( ! $user_id ) {
			return;
		}

		foreach ( $order->get_items() as $item ) {
			self::issue_for_item( $user_id, (int) $item->get_product_id(), (int) $order->get_id(), (int) $item->get_id() );
		}

		$granted = $order->get_meta( '_em_bundle_granted' );
		if ( is_array( $granted ) ) {
			foreach ( $granted as $bundle_ids ) {
				foreach ( (array) $bundle_ids as $pid ) {
					$pid = absint( $pid );
					if ( ! $pid || ! self::product_requires_license( $pid ) ) {
						continue;
					}
					// Stable synthetic order_item_id for bundle-granted products (UNSIGNED-safe).
					$synthetic_item = 2000000000 + ( abs( crc32( $order->get_id() . ':' . $pid ) ) % 100000000 );
					self::issue_for_item( $user_id, $pid, (int) $order->get_id(), $synthetic_item );
				}
			}
		}
	}

	/**
	 * @return true|\WP_Error
	 */
	public static function activate( $license_key, $domain, $slug = '' ) {
		global $wpdb;

		$license = self::get_by_key( $license_key );
		if ( ! $license ) {
			return new \WP_Error( 'invalid_license', __( 'لایسنس معتبر نیست.', 'em-license-bridge' ) );
		}
		if ( ! self::is_valid( $license ) ) {
			return new \WP_Error( 'revoked_license', __( 'این لایسنس غیرفعال شده است.', 'em-license-bridge' ) );
		}

		$slug = sanitize_title( $slug ?: $license->product_slug );
		if ( $slug && $license->product_slug && $slug !== $license->product_slug ) {
			return new \WP_Error( 'wrong_product', __( 'این کلید برای محصول دیگری صادر شده است.', 'em-license-bridge' ) );
		}

		$domain = self::normalize_domain( $domain );
		if ( ! $domain ) {
			return new \WP_Error( 'invalid_domain', __( 'دامنه نامعتبر است.', 'em-license-bridge' ) );
		}

		$activations = self::activations( $license );
		foreach ( $activations as $row ) {
			if ( ( $row['domain'] ?? '' ) === $domain ) {
				return true;
			}
		}

		$limit = max( 1, (int) $license->max_activations );
		if ( count( $activations ) >= $limit ) {
			return new \WP_Error(
				'activation_limit',
				sprintf(
					/* translators: %d domain limit */
					__( 'حداکثر %d دامنه برای این لایسنس مجاز است. یک دامنه را آزاد کنید.', 'em-license-bridge' ),
					$limit
				)
			);
		}

		$activations[] = array(
			'domain'       => $domain,
			'activated_at' => gmdate( 'c' ),
		);

		$wpdb->update(
			self::table(),
			array( 'activations' => wp_json_encode( array_values( $activations ) ) ),
			array( 'id' => (int) $license->id ),
			array( '%s' ),
			array( '%d' )
		);

		return true;
	}

	/**
	 * @return true|\WP_Error
	 */
	public static function deactivate( $license_key, $domain ) {
		global $wpdb;

		$license = self::get_by_key( $license_key );
		if ( ! $license ) {
			return new \WP_Error( 'invalid_license', __( 'لایسنس معتبر نیست.', 'em-license-bridge' ) );
		}

		$domain   = self::normalize_domain( $domain );
		$filtered = array_values(
			array_filter(
				self::activations( $license ),
				static function ( $row ) use ( $domain ) {
					return ( $row['domain'] ?? '' ) !== $domain;
				}
			)
		);

		$wpdb->update(
			self::table(),
			array( 'activations' => wp_json_encode( $filtered ) ),
			array( 'id' => (int) $license->id ),
			array( '%s' ),
			array( '%d' )
		);

		return true;
	}

	/**
	 * @return array|\WP_Error
	 */
	public static function status( $license_key, $domain = '', $slug = '' ) {
		$license = self::get_by_key( $license_key );
		if ( ! $license ) {
			return new \WP_Error( 'invalid_license', __( 'لایسنس معتبر نیست.', 'em-license-bridge' ) );
		}

		$domain     = $domain ? self::normalize_domain( $domain ) : '';
		$slug       = sanitize_title( $slug ?: $license->product_slug );
		$rows       = self::activations( $license );
		$limit      = max( 1, (int) $license->max_activations );
		$activated  = false;
		if ( $domain ) {
			foreach ( $rows as $row ) {
				if ( ( $row['domain'] ?? '' ) === $domain ) {
					$activated = true;
					break;
				}
			}
		}

		if ( $slug && $license->product_slug && $slug !== $license->product_slug ) {
			return new \WP_Error( 'wrong_product', __( 'این کلید برای محصول دیگری صادر شده است.', 'em-license-bridge' ) );
		}

		return array(
			'valid'            => self::is_valid( $license ),
			'status'           => $license->status,
			'product_id'       => (int) $license->product_id,
			'slug'             => $license->product_slug,
			'domain'           => $domain ?: null,
			'domain_activated' => $domain ? $activated : null,
			'activations_used' => count( $rows ),
			'max_activations'  => $limit,
			'slots_remaining'  => max( 0, $limit - count( $rows ) ),
			'domains'          => array_values(
				array_filter(
					array_map(
						static function ( $row ) {
							return $row['domain'] ?? '';
						},
						$rows
					)
				)
			),
			'rule'             => __( 'هر خرید قالب/پلاگین یک لایسنس جدا با سقف دامنه محدود دارد.', 'em-license-bridge' ),
		);
	}

	/**
	 * Presentational array for UI / provider contract.
	 */
	public static function to_list_item( $license ) {
		$rows  = self::activations( $license );
		$title = get_the_title( (int) $license->product_id ) ?: (string) $license->product_slug;
		return array(
			'id'               => (int) $license->id,
			'key'              => (string) $license->license_key,
			'label'            => $title,
			'status'           => count( $rows ) > 0 ? 'active' : 'inactive',
			'license_status'   => (string) $license->status,
			'product_id'       => (int) $license->product_id,
			'order_id'         => (int) $license->order_id,
			'order_item_id'    => (int) $license->order_item_id,
			'slug'             => (string) $license->product_slug,
			'max_activations'  => (int) $license->max_activations,
			'activations_used' => count( $rows ),
			'domains'          => array_values(
				array_map(
					static function ( $row ) {
						return array(
							'domain'       => $row['domain'] ?? '',
							'activated_at' => $row['activated_at'] ?? '',
						);
					},
					$rows
				)
			),
		);
	}
}
