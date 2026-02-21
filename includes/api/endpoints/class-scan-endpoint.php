<?php
/**
 * Scan REST API endpoint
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
use CipherWiz\Modules\CipherWiz_Malware_Scanner;

/**
 * Class Scan_Endpoint
 *
 * Handles scan trigger, progress, and result endpoints.
 *
 * @since 1.0.0
 */
class Scan_Endpoint {

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			CipherWiz_API::NAMESPACE,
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
			CipherWiz_API::NAMESPACE,
			'/scan/(?P<scan_id>[a-zA-Z0-9-]+)/progress',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_progress' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);

		register_rest_route(
			CipherWiz_API::NAMESPACE,
			'/scan/latest',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_latest_scan' ),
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
		$scan_type = sanitize_key( (string) ( $request->get_param( 'scan_type' ) ?? 'quick' ) );
		if ( ! in_array( $scan_type, array( 'quick', 'full', 'deep' ), true ) ) {
			$scan_type = 'quick';
		}

		$result = CipherWiz_Malware_Scanner::start_scan( $scan_id, $scan_type );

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
		$scan_id = sanitize_text_field( (string) $request->get_param( 'scan_id' ) );
		$state   = CipherWiz_Malware_Scanner::get_scan_progress( $scan_id );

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
	 * Get metadata for the latest malware scan.
	 *
	 * @return \WP_REST_Response Latest scan metadata.
	 */
	public function get_latest_scan(): \WP_REST_Response {
		$latest = get_option( CipherWiz_Malware_Scanner::LAST_SCAN_OPTION, array() );
		if ( ! is_array( $latest ) ) {
			$latest = array();
		}

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array(
					'scan_id'       => (string) ( $latest['scan_id'] ?? '' ),
					'status'        => (string) ( $latest['status'] ?? '' ),
					'scanned_at'    => (string) ( $latest['scanned_at'] ?? '' ),
					'scanned_files' => (int) ( $latest['scanned_files'] ?? 0 ),
					'threats_found' => (int) ( $latest['threats_found'] ?? 0 ),
					'scan_type'     => (string) ( $latest['scan_type'] ?? '' ),
				),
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
