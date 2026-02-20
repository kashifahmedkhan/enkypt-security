<?php
/**
 * Logs REST API endpoint
 *
 * @package WP_Cipher
 * @subpackage API\Endpoints
 * @since 2.0.0
 */

declare( strict_types=1 );

namespace WP_Cipher\API\Endpoints; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Cipher\API\WP_Cipher_API;
use WP_Cipher\Utils\WP_Cipher_Logger;

/**
 * Class Logs_Endpoint
 *
 * Handles activity log retrieval, filtering, pagination, and clearing.
 *
 * @since 2.0.0
 */
class Logs_Endpoint {

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			WP_Cipher_API::NAMESPACE,
			'/logs',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_logs' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'limit'      => array(
						'type'              => 'integer',
						'default'           => 50,
						'minimum'           => 1,
						'maximum'           => 200,
						'sanitize_callback' => 'absint',
					),
					'offset'     => array(
						'type'              => 'integer',
						'default'           => 0,
						'minimum'           => 0,
						'sanitize_callback' => 'absint',
					),
					'event_type' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'severity'   => array(
						'type'              => 'string',
						'default'           => '',
						'enum'              => array( '', 'info', 'warning', 'critical' ),
						'sanitize_callback' => 'sanitize_text_field',
					),
					'date_from'  => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'date_to'    => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		register_rest_route(
			WP_Cipher_API::NAMESPACE,
			'/logs/clear',
			array(
				'methods'             => 'DELETE',
				'callback'            => array( $this, 'clear_logs' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);
	}

	/**
	 * Get paginated, filtered activity logs.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Logs response.
	 */
	public function get_logs( \WP_REST_Request $request ): \WP_REST_Response {
		$result = WP_Cipher_Logger::get_logs(
			array(
				'limit'      => (int) $request->get_param( 'limit' ),
				'offset'     => (int) $request->get_param( 'offset' ),
				'event_type' => (string) $request->get_param( 'event_type' ),
				'severity'   => (string) $request->get_param( 'severity' ),
				'date_from'  => (string) $request->get_param( 'date_from' ),
				'date_to'    => (string) $request->get_param( 'date_to' ),
			)
		);

		return new \WP_REST_Response(
			array(
				'success' => true,
				'data'    => array(
					'logs'   => $result['logs'],
					'total'  => $result['total'],
					'limit'  => (int) $request->get_param( 'limit' ),
					'offset' => (int) $request->get_param( 'offset' ),
				),
			),
			200
		);
	}

	/**
	 * Clear all activity logs.
	 *
	 * @return \WP_REST_Response Clear response.
	 */
	public function clear_logs(): \WP_REST_Response {
		$cleared = WP_Cipher_Logger::clear_logs();

		if ( ! $cleared ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'Failed to clear logs.', 'wp-cipher' ),
				),
				500
			);
		}

		WP_Cipher_Logger::log(
			'logs_cleared',
			'Activity logs manually cleared by admin.',
			'info'
		);

		return new \WP_REST_Response(
			array(
				'success' => true,
				'data'    => array( 'cleared' => true ),
			),
			200
		);
	}

	/**
	 * Check permissions — manage_options capability required.
	 *
	 * @return bool True if user has permission.
	 */
	public function check_permissions(): bool {
		return current_user_can( 'manage_options' );
	}
}
