<?php
namespace EM\LicenseBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Drop-in client for distributed plugins/themes that talk to this store's REST API.
 *
 * Usage inside a product:
 *   \EM\LicenseBridge\Client::instance([
 *     'api_home' => 'https://elementor-market.ir/',
 *     'slug'     => 'my-plugin-slug',
 *     'version'  => '1.0.0',
 *     'file'     => __FILE__,
 *     'option'   => 'my_plugin_license_key',
 *   ]);
 *
 * For products shipped outside this theme, copy this class (or a thin fork) into the product.
 */
class Client {
	/** @var self|null */
	private static $instance = null;

	/** @var array */
	private $config;

	public static function instance( array $config = array() ) {
		if ( null === self::$instance ) {
			self::$instance = new self( $config );
		} elseif ( $config ) {
			self::$instance->config = array_merge( self::$instance->config, $config );
		}
		return self::$instance;
	}

	private function __construct( array $config ) {
		$this->config = wp_parse_args(
			$config,
			array(
				'api_home' => home_url( '/' ),
				'slug'     => '',
				'version'  => '1.0.0',
				'file'     => '',
				'option'   => 'em_license_key',
			)
		);

		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'check_plugin_update' ) );
		add_filter( 'pre_set_site_transient_update_themes', array( $this, 'check_theme_update' ) );
	}

	public function api_url( $path = '' ) {
		return trailingslashit( $this->config['api_home'] ) . 'wp-json/em/v1/' . ltrim( $path, '/' );
	}

	public function current_domain() {
		$host = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		return is_string( $host ) ? preg_replace( '#^www\.#', '', strtolower( $host ) ) : '';
	}

	public function get_license_key() {
		return strtoupper( trim( (string) get_option( $this->config['option'], '' ) ) );
	}

	/**
	 * @return array|\WP_Error
	 */
	public function request( $method, $path, array $body = array() ) {
		$url  = $this->api_url( $path );
		$args = array(
			'timeout' => 20,
			'headers' => array( 'Accept' => 'application/json' ),
		);

		if ( 'GET' === strtoupper( $method ) ) {
			$url      = add_query_arg( $body, $url );
			$response = wp_remote_get( $url, $args );
		} else {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = wp_json_encode( $body );
			$response                        = wp_remote_post( $url, $args );
		}

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) ) {
			return new \WP_Error( 'bad_response', __( 'پاسخ سرور لایسنس نامعتبر است.', 'em-license-bridge' ) );
		}
		if ( $code >= 400 || ( isset( $data['success'] ) && false === $data['success'] ) ) {
			return new \WP_Error(
				$data['code'] ?? 'api_error',
				$data['message'] ?? __( 'خطا در ارتباط با سرور لایسنس.', 'em-license-bridge' )
			);
		}
		return $data;
	}

	public function activate( $license_key = '' ) {
		$license_key = strtoupper( trim( $license_key ?: $this->get_license_key() ) );
		if ( ! $license_key ) {
			return new \WP_Error( 'empty_license', __( 'کلید لایسنس خالی است.', 'em-license-bridge' ) );
		}
		$result = $this->request(
			'POST',
			'license/activate',
			array(
				'license' => $license_key,
				'domain'  => $this->current_domain(),
				'slug'    => $this->config['slug'],
			)
		);
		if ( ! is_wp_error( $result ) ) {
			update_option( $this->config['option'], $license_key );
		}
		return $result;
	}

	public function deactivate( $license_key = '' ) {
		$license_key = strtoupper( trim( $license_key ?: $this->get_license_key() ) );
		return $this->request(
			'POST',
			'license/deactivate',
			array(
				'license' => $license_key,
				'domain'  => $this->current_domain(),
				'slug'    => $this->config['slug'],
			)
		);
	}

	public function status( $license_key = '' ) {
		$license_key = strtoupper( trim( $license_key ?: $this->get_license_key() ) );
		return $this->request(
			'GET',
			'license/status',
			array(
				'license' => $license_key,
				'domain'  => $this->current_domain(),
				'slug'    => $this->config['slug'],
			)
		);
	}

	public function is_active() {
		$status = $this->status();
		return ! is_wp_error( $status ) && ! empty( $status['valid'] ) && ! empty( $status['domain_activated'] );
	}

	public function check_plugin_update( $transient ) {
		return $transient;
	}

	public function check_theme_update( $transient ) {
		return $transient;
	}
}
