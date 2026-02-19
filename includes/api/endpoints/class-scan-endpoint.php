<?php
/**
 * Scan REST API endpoint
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
use WP_Cipher\Modules\WP_Cipher_Malware_Scanner;

/**
 * Class Scan_Endpoint
 *
 * Handles scan trigger, progress, and result endpoints.
 *
 * @since 2.0.0
 */
class Scan_Endpoint {

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			WP_Cipher_API::NAMESPACE,
			'/scan',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'trigger_scan' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'deep_scan' => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'scan_type' => array(
						'type'    => 'string',
						'default' => 'quick',
						'enum'    => array( 'quick', 'full', 'deep' ),
					),
				),
			)
		);

		register_rest_route(
			WP_Cipher_API::NAMESPACE,
			'/scan/(?P<scan_id>[a-zA-Z0-9-]+)/progress',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_progress' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);
	}

	/**
	 * Trigger a security scan.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Scan response.
	 */
	public function trigger_scan( \WP_REST_Request $request ): \WP_REST_Response {
		$scan_id   = md5( wp_generate_uuid4() );
		$scan_type = $request->get_param( 'scan_type' ) ?? 'quick';

		$result = WP_Cipher_Malware_Scanner::start_scan( $scan_id, $scan_type );

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => $result,
			)
		);
	}

	/**
	 * Get scan progress.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Progress response.
	 */
	public function get_progress( \WP_REST_Request $request ): \WP_REST_Response {
		$scan_id = $request->get_param( 'scan_id' );
		$state   = WP_Cipher_Malware_Scanner::get_scan_progress( $scan_id );

		if ( empty( $state ) ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Scan not found.',
				),
				404
			);
		}

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => $state,
			)
		);
	}

	/**
	 * Check permissions.
	 *
	 * @return bool True if user has permission.
	 */
	public function check_permissions(): bool {
		return current_user_can( 'manage_options' );
	}
}
