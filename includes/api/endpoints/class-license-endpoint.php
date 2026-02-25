<?php
/**
 * License API Endpoint
 *
 * Handles REST routes for license management.
 * Delegates all logic to CipherWiz_License_Manager.
 *
 * Routes:
 * - POST /cipherwiz/v1/license/activate
 * - POST /cipherwiz/v1/license/deactivate
 * - GET  /cipherwiz/v1/license/status
 *
 * @package CipherWiz
 */

declare( strict_types=1 );

namespace CipherWiz\API\Endpoints; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use CipherWiz\API\CipherWiz_API;
use CipherWiz\CipherWiz_License_Manager;

/**
 * Class License_Endpoint
 */
class License_Endpoint {

	/**
	 * License manager instance.
	 *
	 * @var CipherWiz_License_Manager
	 */
	private CipherWiz_License_Manager $license_manager;

	/**
	 * Constructor — initialises the license manager.
	 */
	public function __construct() {
		$this->license_manager = new CipherWiz_License_Manager();
	}

	/**
	 * Register all license REST routes.
	 */
	public function register_routes(): void {
		register_rest_route(
			CipherWiz_API::NAMESPACE,
			'/license/activate',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'activate_license' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'license_key' => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		register_rest_route(
			CipherWiz_API::NAMESPACE,
			'/license/deactivate',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'deactivate_license' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);

		register_rest_route(
			CipherWiz_API::NAMESPACE,
			'/license/status',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_license_status' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);
	}

	/**
	 * Activate a license key.
	 *
	 * @param \WP_REST_Request $request Incoming REST request.
	 * @return \WP_REST_Response
	 */
	public function activate_license( \WP_REST_Request $request ): \WP_REST_Response {
		$license_key = (string) $request->get_param( 'license_key' );
		$result      = $this->license_manager->activate( $license_key );

		return new \WP_REST_Response(
			array(
				'success' => $result['success'],
				'message' => $result['message'],
				'data'    => $result['data'],
			),
			$result['success'] ? 200 : 422
		);
	}

	/**
	 * Deactivate the current license.
	 *
	 * @return \WP_REST_Response
	 */
	public function deactivate_license(): \WP_REST_Response {
		$result = $this->license_manager->deactivate();

		return new \WP_REST_Response(
			array(
				'success' => $result['success'],
				'message' => $result['message'],
				'data'    => array( 'deactivated' => $result['success'] ),
			),
			200
		);
	}

	/**
	 * Get the current license status from stored options (no network call).
	 *
	 * @return \WP_REST_Response
	 */
	public function get_license_status(): \WP_REST_Response {
		$status = $this->license_manager->get_status();

		return new \WP_REST_Response(
			array(
				'success' => true,
				'data'    => $status,
			),
			200
		);
	}

	/**
	 * Permission check — requires manage_options capability.
	 *
	 * @return bool
	 */
	public function check_permissions(): bool {
		return current_user_can( 'manage_options' );
	}
}
