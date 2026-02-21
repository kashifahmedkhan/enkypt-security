<?php
/**
 * Two-Factor Authentication REST API endpoint
 *
 * @package WP_Cipher
 * @subpackage API\Endpoints
 * @since 1.0.0
 */

declare( strict_types=1 );

namespace WP_Cipher\API\Endpoints; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Cipher\API\WP_Cipher_API;
use WP_Cipher\Modules\WP_Cipher_2FA;

/**
 * Class TwoFA_Endpoint
 *
 * Routes (all scoped to the currently authenticated WP user):
 *   GET  /2fa/status        — is 2FA enabled / setup pending?
 *   POST /2fa/setup         — begin setup; returns secret + provisioning URI
 *   POST /2fa/confirm       — verify first code; saves secret, returns backup codes
 *   POST /2fa/disable       — verify code then disable 2FA
 *   POST /2fa/backup-codes  — regenerate backup codes
 *
 * @since 1.0.0
 */
class TwoFA_Endpoint {

	/**
	 * Register REST routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		// GET /2fa/status.
		register_rest_route(
			WP_Cipher_API::NAMESPACE,
			'/2fa/status',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_status' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);

		// POST /2fa/setup.
		register_rest_route(
			WP_Cipher_API::NAMESPACE,
			'/2fa/setup',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'setup' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);

		// POST /2fa/confirm.
		register_rest_route(
			WP_Cipher_API::NAMESPACE,
			'/2fa/confirm',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'confirm' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'code' => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		// POST /2fa/disable.
		register_rest_route(
			WP_Cipher_API::NAMESPACE,
			'/2fa/disable',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'disable' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'code' => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		// POST /2fa/backup-codes.
		register_rest_route(
			WP_Cipher_API::NAMESPACE,
			'/2fa/backup-codes',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'regenerate_backup_codes' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);
	}

	/**
	 * Return the 2FA status for the current user.
	 *
	 * @return \WP_REST_Response Status response.
	 */
	public function get_status(): \WP_REST_Response {
		$user_id = get_current_user_id();

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => WP_Cipher_2FA::get_status( $user_id ),
			)
		);
	}

	/**
	 * Begin 2FA setup for the current user.
	 *
	 * Generates a new TOTP secret. The secret is not activated until
	 * the user calls confirm() with a valid first code.
	 *
	 * @return \WP_REST_Response Setup data including secret and provisioning URI.
	 */
	public function setup(): \WP_REST_Response {
		$user_id = get_current_user_id();
		$data    = WP_Cipher_2FA::setup( $user_id );

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => $data,
			)
		);
	}

	/**
	 * Confirm 2FA setup with the first code.
	 *
	 * @param \WP_REST_Request $request Request containing 'code'.
	 * @return \WP_REST_Response Result including backup codes on success.
	 */
	public function confirm( \WP_REST_Request $request ): \WP_REST_Response {
		$user_id = get_current_user_id();
		$code    = (string) $request->get_param( 'code' );

		$result = WP_Cipher_2FA::confirm( $user_id, $code );

		if ( ! $result['success'] ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Invalid code. Please ensure your authenticator app clock is correct and try again.',
				),
				400
			);
		}

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array(
					'backup_codes' => $result['backup_codes'],
				),
			)
		);
	}

	/**
	 * Disable 2FA for the current user after verifying their code.
	 *
	 * @param \WP_REST_Request $request Request containing 'code'.
	 * @return \WP_REST_Response Result.
	 */
	public function disable( \WP_REST_Request $request ): \WP_REST_Response {
		$user_id = get_current_user_id();
		$code    = (string) $request->get_param( 'code' );

		$disabled = WP_Cipher_2FA::disable( $user_id, $code );

		if ( ! $disabled ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Invalid code. 2FA could not be disabled.',
				),
				400
			);
		}

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array( 'disabled' => true ),
			)
		);
	}

	/**
	 * Regenerate backup codes for the current user.
	 *
	 * @return \WP_REST_Response New backup codes or error.
	 */
	public function regenerate_backup_codes(): \WP_REST_Response {
		$user_id = get_current_user_id();
		$codes   = WP_Cipher_2FA::regenerate_backup_codes( $user_id );

		if ( false === $codes ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => '2FA is not enabled for your account.',
				),
				400
			);
		}

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array( 'backup_codes' => $codes ),
			)
		);
	}

	/**
	 * Check permissions — user must be logged in.
	 *
	 * @return bool True if a user is logged in.
	 */
	public function check_permissions(): bool {
		return is_user_logged_in();
	}
}
