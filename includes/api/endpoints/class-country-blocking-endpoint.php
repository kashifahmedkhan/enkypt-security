<?php
/**
 * Country Blocking REST API endpoint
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
use WP_Cipher\Modules\WP_Cipher_Country_Blocker;

/**
 * Class Country_Blocking_Endpoint
 *
 * Routes:
 *   GET  /country-blocking         — current config, stats, country list
 *   POST /country-blocking         — update blocking config
 *
 * @since 2.0.0
 */
class Country_Blocking_Endpoint {

	/**
	 * Register REST routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			WP_Cipher_API::NAMESPACE,
			'/country-blocking',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_config' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'update_config' ),
					'permission_callback' => array( $this, 'check_permissions' ),
					'args'                => array(
						'enabled'   => array(
							'type' => 'boolean',
						),
						'mode'      => array(
							'type' => 'string',
							'enum' => array( 'block', 'allow' ),
						),
						'countries' => array(
							'type'  => 'array',
							'items' => array( 'type' => 'string' ),
						),
					),
				),
			)
		);
	}

	/**
	 * Get current country blocking configuration and statistics.
	 *
	 * @return \WP_REST_Response Config response.
	 */
	public function get_config(): \WP_REST_Response {
		$settings = get_option( 'wpcipher_settings', array() );

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array(
					'enabled'           => (bool) ( $settings['country_blocking_enabled'] ?? false ),
					'mode'              => $settings['country_blocking_mode'] ?? 'block',
					'blocked_countries' => (array) ( $settings['blocked_countries'] ?? array() ),
					'allowed_countries' => (array) ( $settings['allowed_countries'] ?? array() ),
					'has_database'      => WP_Cipher_Country_Blocker::has_database(),
					'stats'             => WP_Cipher_Country_Blocker::get_stats(),
					'countries'         => WP_Cipher_Country_Blocker::get_countries(),
				),
			)
		);
	}

	/**
	 * Update country blocking configuration.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Update response.
	 */
	public function update_config( \WP_REST_Request $request ): \WP_REST_Response {
		$settings = get_option( 'wpcipher_settings', array() );

		if ( $request->has_param( 'enabled' ) ) {
			$settings['country_blocking_enabled'] = (bool) $request->get_param( 'enabled' );
		}

		if ( $request->has_param( 'mode' ) ) {
			$mode = (string) $request->get_param( 'mode' );
			if ( in_array( $mode, array( 'block', 'allow' ), true ) ) {
				$settings['country_blocking_mode'] = $mode;
			}
		}

		if ( $request->has_param( 'countries' ) ) {
			$countries = (array) $request->get_param( 'countries' );
			$countries = array_filter( array_map( 'sanitize_text_field', $countries ) );
			$mode      = $settings['country_blocking_mode'] ?? 'block';

			if ( 'block' === $mode ) {
				$settings['blocked_countries'] = array_values( $countries );
			} else {
				$settings['allowed_countries'] = array_values( $countries );
			}
		}

		update_option( 'wpcipher_settings', $settings );

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array(
					'enabled'           => (bool) ( $settings['country_blocking_enabled'] ?? false ),
					'mode'              => $settings['country_blocking_mode'] ?? 'block',
					'blocked_countries' => (array) ( $settings['blocked_countries'] ?? array() ),
					'allowed_countries' => (array) ( $settings['allowed_countries'] ?? array() ),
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
