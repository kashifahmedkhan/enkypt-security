<?php
/**
 * WAF REST API endpoint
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
use WP_Cipher\Modules\WP_Cipher_WAF;

/**
 * Class WAF_Endpoint
 *
 * Routes:
 *   GET  /waf/logs              — paginated event log
 *   GET  /waf/stats             — aggregate statistics
 *   POST /waf/mode              — toggle block / monitor mode
 *   POST /waf/toggle            — enable / disable WAF
 *   GET  /waf/ip-list           — whitelist + blacklist
 *   POST /waf/ip-list/add       — add IP to a list
 *   POST /waf/ip-list/remove    — remove IP from a list
 *
 * @since 2.0.0
 */
class WAF_Endpoint {

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		// GET /waf/logs.
		register_rest_route(
			WP_Cipher_API::NAMESPACE,
			'/waf/logs',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_logs' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'limit'       => array(
						'type'    => 'integer',
						'default' => 50,
						'minimum' => 1,
						'maximum' => 200,
					),
					'offset'      => array(
						'type'    => 'integer',
						'default' => 0,
						'minimum' => 0,
					),
					'attack_type' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'severity'    => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		// GET /waf/stats.
		register_rest_route(
			WP_Cipher_API::NAMESPACE,
			'/waf/stats',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_stats' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);

		// POST /waf/mode.
		register_rest_route(
			WP_Cipher_API::NAMESPACE,
			'/waf/mode',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'update_mode' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'mode' => array(
						'type'     => 'string',
						'required' => true,
						'enum'     => array( 'block', 'monitor' ),
					),
				),
			)
		);

		// POST /waf/toggle.
		register_rest_route(
			WP_Cipher_API::NAMESPACE,
			'/waf/toggle',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'toggle_waf' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'enabled' => array(
						'type'     => 'boolean',
						'required' => true,
					),
				),
			)
		);

		// GET /waf/ip-list.
		register_rest_route(
			WP_Cipher_API::NAMESPACE,
			'/waf/ip-list',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_ip_list' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);

		// POST /waf/ip-list/add.
		register_rest_route(
			WP_Cipher_API::NAMESPACE,
			'/waf/ip-list/add',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'add_ip' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'ip'   => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'list' => array(
						'type'    => 'string',
						'default' => 'blacklist',
						'enum'    => array( 'whitelist', 'blacklist' ),
					),
				),
			)
		);

		// POST /waf/ip-list/remove.
		register_rest_route(
			WP_Cipher_API::NAMESPACE,
			'/waf/ip-list/remove',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'remove_ip' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'ip'   => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'list' => array(
						'type'    => 'string',
						'default' => 'blacklist',
						'enum'    => array( 'whitelist', 'blacklist' ),
					),
				),
			)
		);
	}

	/**
	 * Get paginated WAF event logs.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Logs response.
	 */
	public function get_logs( \WP_REST_Request $request ): \WP_REST_Response {
		$result = WP_Cipher_WAF::get_logs(
			array(
				'limit'       => (int) $request->get_param( 'limit' ),
				'offset'      => (int) $request->get_param( 'offset' ),
				'attack_type' => (string) $request->get_param( 'attack_type' ),
				'severity'    => (string) $request->get_param( 'severity' ),
			)
		);

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array(
					'logs'   => $result['logs'],
					'total'  => $result['total'],
					'limit'  => (int) $request->get_param( 'limit' ),
					'offset' => (int) $request->get_param( 'offset' ),
				),
			)
		);
	}

	/**
	 * Get aggregate WAF statistics.
	 *
	 * @return \WP_REST_Response Stats response.
	 */
	public function get_stats(): \WP_REST_Response {
		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => WP_Cipher_WAF::get_stats(),
			)
		);
	}

	/**
	 * Update WAF operating mode.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Mode response.
	 */
	public function update_mode( \WP_REST_Request $request ): \WP_REST_Response {
		$mode    = (string) $request->get_param( 'mode' );
		$updated = WP_Cipher_WAF::update_mode( $mode );

		return rest_ensure_response(
			array(
				'success' => $updated,
				'data'    => array( 'mode' => $mode ),
			)
		);
	}

	/**
	 * Enable or disable the WAF.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Toggle response.
	 */
	public function toggle_waf( \WP_REST_Request $request ): \WP_REST_Response {
		$enabled = (bool) $request->get_param( 'enabled' );
		$updated = WP_Cipher_WAF::set_enabled( $enabled );

		return rest_ensure_response(
			array(
				'success' => $updated,
				'data'    => array( 'enabled' => $enabled ),
			)
		);
	}

	/**
	 * Return whitelist and blacklist.
	 *
	 * @return \WP_REST_Response IP list response.
	 */
	public function get_ip_list(): \WP_REST_Response {
		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array(
					'whitelist' => WP_Cipher_WAF::get_ip_list( 'whitelist' ),
					'blacklist' => WP_Cipher_WAF::get_ip_list( 'blacklist' ),
				),
			)
		);
	}

	/**
	 * Add an IP to a list.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Result response.
	 */
	public function add_ip( \WP_REST_Request $request ): \WP_REST_Response {
		$ip   = (string) $request->get_param( 'ip' );
		$list = (string) $request->get_param( 'list' );

		$added = WP_Cipher_WAF::add_ip( $ip, $list );

		if ( ! $added ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => 'IP is invalid or already in the list.',
				),
				400
			);
		}

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array(
					'added' => true,
					'ip'    => $ip,
					'list'  => $list,
				),
			)
		);
	}

	/**
	 * Remove an IP from a list.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Result response.
	 */
	public function remove_ip( \WP_REST_Request $request ): \WP_REST_Response {
		$ip   = (string) $request->get_param( 'ip' );
		$list = (string) $request->get_param( 'list' );

		$removed = WP_Cipher_WAF::remove_ip( $ip, $list );

		return rest_ensure_response(
			array(
				'success' => $removed,
				'data'    => array(
					'removed' => $removed,
					'ip'      => $ip,
					'list'    => $list,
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
