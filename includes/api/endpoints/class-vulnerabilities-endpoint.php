<?php
/**
 * Vulnerabilities REST API endpoint
 *
 * @package CipherWiz
 * @subpackage API\Endpoints
 * @since 1.0.0
 */

declare( strict_types=1 );

namespace CipherWiz\API\Endpoints; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use CipherWiz\API\CipherWiz_API;
use CipherWiz\Modules\CipherWiz_Vulnerability_Scanner;

/**
 * Class Vulnerabilities_Endpoint
 *
 * Routes:
 *   GET  /vulnerabilities              — paginated vulnerability list
 *   POST /vulnerabilities/scan         — trigger a fresh scan
 *   GET  /vulnerabilities/status       — scan metadata + summary counts
 *   POST /vulnerabilities/(?P<id>\d+)/ignore — mark a record as ignored
 *
 * @since 1.0.0
 */
class Vulnerabilities_Endpoint {

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		// GET /vulnerabilities.
		register_rest_route(
			CipherWiz_API::NAMESPACE,
			'/vulnerabilities',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_vulnerabilities' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'limit'  => array(
						'type'    => 'integer',
						'default' => 50,
						'minimum' => 1,
						'maximum' => 200,
					),
					'offset' => array(
						'type'    => 'integer',
						'default' => 0,
						'minimum' => 0,
					),
					'status' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		// POST /vulnerabilities/scan.
		register_rest_route(
			CipherWiz_API::NAMESPACE,
			'/vulnerabilities/scan',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'run_scan' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);

		// GET /vulnerabilities/status.
		register_rest_route(
			CipherWiz_API::NAMESPACE,
			'/vulnerabilities/status',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_status' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);

		// POST /vulnerabilities/{id}/ignore.
		register_rest_route(
			CipherWiz_API::NAMESPACE,
			'/vulnerabilities/(?P<id>[\d]+)/ignore',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'ignore_vulnerability' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'id' => array(
						'type'     => 'integer',
						'required' => true,
						'minimum'  => 1,
					),
				),
			)
		);
	}

	/**
	 * Get paginated vulnerability records.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Vulnerabilities response.
	 */
	public function get_vulnerabilities( \WP_REST_Request $request ): \WP_REST_Response {
		$args   = array(
			'limit'  => (int) $request->get_param( 'limit' ),
			'offset' => (int) $request->get_param( 'offset' ),
		);
		$status = (string) $request->get_param( 'status' );
		if ( ! empty( $status ) ) {
			$args['status'] = $status;
		}

		$result = CipherWiz_Vulnerability_Scanner::get_vulnerabilities( $args );

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array(
					'vulnerabilities' => $result['vulnerabilities'],
					'total'           => $result['total'],
					'limit'           => $args['limit'],
					'offset'          => $args['offset'],
				),
			)
		);
	}

	/**
	 * Trigger a fresh vulnerability scan.
	 *
	 * @return \WP_REST_Response Scan summary.
	 */
	public function run_scan(): \WP_REST_Response {
		$result = CipherWiz_Vulnerability_Scanner::run_scan();

		return rest_ensure_response(
			array(
				'success' => null === $result['error'],
				'data'    => $result,
				'message' => $result['error'],
			)
		);
	}

	/**
	 * Return vulnerability scan status metadata.
	 *
	 * @return \WP_REST_Response Status response.
	 */
	public function get_status(): \WP_REST_Response {
		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => CipherWiz_Vulnerability_Scanner::get_scan_status(),
			)
		);
	}

	/**
	 * Mark a vulnerability record as ignored.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Result response.
	 */
	public function ignore_vulnerability( \WP_REST_Request $request ): \WP_REST_Response {
		$id      = (int) $request->get_param( 'id' );
		$updated = CipherWiz_Vulnerability_Scanner::ignore_vulnerability( $id );

		return rest_ensure_response(
			array(
				'success' => $updated,
				'data'    => array(
					'ignored' => $updated,
					'id'      => $id,
				),
			)
		);
	}

	/**
	 * Check permissions.
	 *
	 * @return bool True if user has manage_options capability.
	 */
	public function check_permissions(): bool {
		return current_user_can( 'manage_options' );
	}
}
