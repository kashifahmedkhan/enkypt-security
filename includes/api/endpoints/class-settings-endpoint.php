<?php
/**
 * Settings REST API endpoint
 *
 * @package WP_Cipher
 * @subpackage API\Endpoints
 * @since 2.0.0
 */

declare( strict_types=1 );

namespace WP_Cipher\API\Endpoints;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Cipher\API\WP_Cipher_API;
use WP_Cipher\Admin\WP_Cipher_Settings;
use WP_Cipher\WP_Cipher_Core;

/**
 * Class Settings_Endpoint
 *
 * Handles reading and updating plugin settings.
 *
 * @since 2.0.0
 */
class Settings_Endpoint {

	/**
	 * Settings instance.
	 *
	 * @var WP_Cipher_Settings
	 */
	private WP_Cipher_Settings $settings;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->settings = new WP_Cipher_Settings();
	}

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			WP_Cipher_API::NAMESPACE,
			'/settings',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_settings' ),
					'permission_callback' => array( $this, 'check_permissions' ),
					'args'                => array(
						'scope' => array(
							'type'    => 'string',
							'default' => 'site',
							'enum'    => array( 'site', 'network' ),
						),
					),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'update_settings' ),
					'permission_callback' => array( $this, 'check_permissions' ),
					'args'                => array(
						'scope' => array(
							'type'    => 'string',
							'default' => 'site',
							'enum'    => array( 'site', 'network' ),
						),
					),
				),
			)
		);
	}

	/**
	 * Get all settings.
	 *
	 * @return \WP_REST_Response Settings response.
	 */
	public function get_settings( \WP_REST_Request $request ): \WP_REST_Response {
		$scope = $this->resolve_scope( $request );

		return new \WP_REST_Response(
			array(
				'success' => true,
				'data'    => $this->settings->get_all( $scope ),
				'scope'   => $scope,
			),
			200
		);
	}

	/**
	 * Update settings.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Update response.
	 */
	public function update_settings( \WP_REST_Request $request ): \WP_REST_Response {
		$params = $request->get_json_params();

		if ( empty( $params ) ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'No settings provided', 'wp-cipher' ),
				),
				400
			);
		}

		$scope    = $this->resolve_scope( $request );
		$sanitized = $this->sanitize_settings( $params );
		$this->settings->update_many( $sanitized, $scope );
		$updated_settings = $this->settings->get_all( $scope );

		// Keep the reports cron schedule synchronized after settings changes.
		if ( 'site' === $scope ) {
			WP_Cipher_Core::sync_report_schedule( $updated_settings );
		}

		return new \WP_REST_Response(
			array(
				'success' => true,
				'data'    => $updated_settings,
				'scope'   => $scope,
			),
			200
		);
	}

	/**
	 * Sanitize settings input.
	 *
	 * @param array<string, mixed> $params Raw settings.
	 * @return array<string, mixed> Sanitized settings.
	 */
	private function sanitize_settings( array $params ): array {
		$sanitized = array();
		$defaults  = $this->settings->get_defaults();

		foreach ( $params as $key => $value ) {
			if ( ! array_key_exists( $key, $defaults ) ) {
				continue;
			}

			if ( is_bool( $defaults[ $key ] ) ) {
				$sanitized[ $key ] = (bool) $value;
			} elseif ( is_int( $defaults[ $key ] ) ) {
				$sanitized[ $key ] = absint( $value );
			} elseif ( is_array( $defaults[ $key ] ) ) {
				$sanitized[ $key ] = is_array( $value )
					? array_map( 'sanitize_text_field', $value )
					: array();
			} else {
				$sanitized[ $key ] = sanitize_text_field( (string) $value );
			}
		}

		return $sanitized;
	}

	/**
	 * Check permissions.
	 *
	 * @return bool True if user has permission.
	 */
	public function check_permissions(): bool {
		return current_user_can( 'manage_options' ) || current_user_can( 'manage_network_options' );
	}

	/**
	 * Resolve effective settings scope from request and user capabilities.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return string 'site' or 'network'.
	 */
	private function resolve_scope( \WP_REST_Request $request ): string {
		$scope = (string) $request->get_param( 'scope' );
		$scope = $this->settings->normalize_scope( $scope );

		if ( 'network' === $scope && ! current_user_can( 'manage_network_options' ) ) {
			return 'site';
		}

		return $scope;
	}
}
