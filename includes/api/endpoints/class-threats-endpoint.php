<?php
/**
 * Threats REST API endpoint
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
 * Class Threats_Endpoint
 *
 * Handles threat listing, quarantine, delete, and whitelist operations.
 *
 * @since 1.0.0
 */
class Threats_Endpoint {

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		// GET /threats — list threats.
		register_rest_route(
			CipherWiz_API::NAMESPACE,
			'/threats',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_threats' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'limit'  => array(
						'type'    => 'integer',
						'default' => 50,
					),
					'offset' => array(
						'type'    => 'integer',
						'default' => 0,
					),
					'status' => array(
						'type'    => 'string',
						'default' => 'all',
						'enum'    => array( 'all', 'infected', 'quarantined', 'whitelisted' ),
					),
				),
			)
		);

		// DELETE /threats/{id} — delete a threat record.
		register_rest_route(
			CipherWiz_API::NAMESPACE,
			'/threats/(?P<id>[\d]+)',
			array(
				'methods'             => 'DELETE',
				'callback'            => array( $this, 'delete_threat' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);

		// POST /threats/{id}/whitelist — whitelist a file.
		register_rest_route(
			CipherWiz_API::NAMESPACE,
			'/threats/(?P<id>[\d]+)/whitelist',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'whitelist_file' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'file_path' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);

		// POST /quarantine — quarantine a file.
		register_rest_route(
			CipherWiz_API::NAMESPACE,
			'/quarantine',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'quarantine_file' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'file_path' => array(
						'type'     => 'string',
						'required' => true,
					),
					'threat_id' => array(
						'type'     => 'integer',
						'required' => true,
					),
				),
			)
		);

		// POST /threats/clear-old — clear old/resolved threat rows.
		register_rest_route(
			CipherWiz_API::NAMESPACE,
			'/threats/clear-old',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'clear_old_threats' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);
	}

	/**
	 * Get threats list.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Threats response.
	 */
	public function get_threats( \WP_REST_Request $request ): \WP_REST_Response {
		$limit  = (int) $request->get_param( 'limit' );
		$offset = (int) $request->get_param( 'offset' );
		$status = (string) $request->get_param( 'status' );

		$result  = CipherWiz_Malware_Scanner::get_threats( $limit, $offset, $status );
		$threats = array_map(
			static function ( array $row ): array {
				return array(
					'id'          => (string) ( $row['id'] ?? '' ),
					'file'        => (string) ( $row['file_path'] ?? '' ),
					'type'        => (string) ( $row['threat_type'] ?? '' ),
					'severity'    => (string) ( $row['threat_severity'] ?? 'medium' ),
					'description' => (string) ( $row['pattern_matched'] ?? '' ),
					'detected_at' => (string) ( $row['scan_date'] ?? '' ),
					'status'      => (string) ( $row['status'] ?? 'infected' ),
				);
			},
			$result['threats']
		);

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array(
					'threats' => $threats,
					'total'   => $result['total'],
					'limit'   => $limit,
					'offset'  => $offset,
				),
			)
		);
	}

	/**
	 * Quarantine a file.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Quarantine response.
	 */
	public function quarantine_file( \WP_REST_Request $request ): \WP_REST_Response {
		$file_path = $request->get_param( 'file_path' );
		$threat_id = (int) $request->get_param( 'threat_id' );

		$result = CipherWiz_Malware_Scanner::quarantine_file( $file_path, $threat_id );

		return rest_ensure_response(
			array(
				'success' => $result['quarantined'],
				'data'    => $result,
			)
		);
	}

	/**
	 * Delete a threat record.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Delete response.
	 */
	public function delete_threat( \WP_REST_Request $request ): \WP_REST_Response {
		$threat_id = (int) $request['id'];
		$deleted   = CipherWiz_Malware_Scanner::delete_threat( $threat_id );

		return rest_ensure_response(
			array(
				'success' => $deleted,
				'data'    => array( 'deleted' => $deleted ),
			)
		);
	}

	/**
	 * Whitelist a file.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Whitelist response.
	 */
	public function whitelist_file( \WP_REST_Request $request ): \WP_REST_Response {
		$threat_id = (int) $request['id'];
		$file_path = (string) $request->get_param( 'file_path' );

		$whitelisted = CipherWiz_Malware_Scanner::whitelist_file( $file_path, $threat_id );

		return rest_ensure_response(
			array(
				'success' => $whitelisted,
				'data'    => array( 'whitelisted' => $whitelisted ),
			)
		);
	}

	/**
	 * Clear old/resolved threat records.
	 *
	 * @return \WP_REST_Response Clear response.
	 */
	public function clear_old_threats(): \WP_REST_Response {
		$deleted = CipherWiz_Malware_Scanner::clear_old_threats();

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array(
					'deleted' => $deleted,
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
