<?php
/**
 * Settings REST API endpoint
 *
 * @package Enkypt Security
 * @subpackage API\Endpoints
 * @since 1.0.0
 */

declare( strict_types=1 );

namespace Enkypt\API\Endpoints; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Enkypt\API\Enkypt_API;
use Enkypt\Admin\Enkypt_Settings;
use Enkypt\Modules\Enkypt_Hardening;
use Enkypt\Utils\Enkypt_Logger;
use Enkypt\Enkypt_Core;
use Enkypt\Enkypt_License_Manager;

/**
 * Class Settings_Endpoint
 *
 * Handles reading and updating plugin settings.
 *
 * @since 1.0.0
 */
class Settings_Endpoint {

	/**
	 * Settings instance.
	 *
	 * @var Enkypt_Settings
	 */
	private Enkypt_Settings $settings;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->settings = new Enkypt_Settings();
	}

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			Enkypt_API::NAMESPACE,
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

		register_rest_route(
			Enkypt_API::NAMESPACE,
			'/settings/export',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'export_settings' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'scope' => array(
						'type'    => 'string',
						'default' => 'site',
						'enum'    => array( 'site', 'network' ),
					),
				),
			)
		);

		register_rest_route(
			Enkypt_API::NAMESPACE,
			'/settings/import',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'import_settings' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'scope' => array(
						'type'    => 'string',
						'default' => 'site',
						'enum'    => array( 'site', 'network' ),
					),
				),
			)
		);
	}

	/**
	 * Get all settings.
	 *
	 * @param \WP_REST_Request $request Request object.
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
					'message' => __( 'No settings provided', 'enkypt-security' ),
				),
				400
			);
		}

		$scope            = $this->resolve_scope( $request );
		$current_settings = $this->settings->get_all( $scope );
		$sanitized        = $this->sanitize_settings( $params );
		$validation_error = $this->validate_settings( $params, $sanitized, $current_settings );
		if ( is_wp_error( $validation_error ) ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => $validation_error->get_error_message(),
				),
				400
			);
		}

		$sanitized        = $this->apply_one_click_hardening_profile( $sanitized, $current_settings );
		$this->settings->update_many( $sanitized, $scope );
		$updated_settings = $this->settings->get_all( $scope );
		$this->log_hardening_toggle( $current_settings, $updated_settings, $scope );

		// Keep cron schedules synchronized after settings changes.
		if ( 'site' === $scope ) {
			Enkypt_Core::sync_cron_schedules( $updated_settings );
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
	 * Export settings for the requested scope.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Export payload response.
	 */
	public function export_settings( \WP_REST_Request $request ): \WP_REST_Response {
		$scope = $this->resolve_scope( $request );

		return new \WP_REST_Response(
			array(
				'success' => true,
				'data'    => array(
					'version'     => ENKYPT_VERSION,
					'scope'       => $scope,
					'exported_at' => current_time( 'mysql' ),
					'settings'    => $this->settings->get_all( $scope ),
				),
			),
			200
		);
	}

	/**
	 * Import settings for the requested scope.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Import result response.
	 */
	public function import_settings( \WP_REST_Request $request ): \WP_REST_Response {
		$scope  = $this->resolve_scope( $request );
		$params = $request->get_json_params();

		if ( ! is_array( $params ) ) {
			$params = array();
		}

		$incoming = array();
		if ( isset( $params['settings'] ) && is_array( $params['settings'] ) ) {
			$incoming = $params['settings'];
		} elseif ( ! empty( $params ) ) {
			$incoming = $params;
		}

		if ( empty( $incoming ) ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'No settings found in import payload.', 'enkypt-security' ),
				),
				400
			);
		}

		$current_settings = $this->settings->get_all( $scope );
		$sanitized        = $this->sanitize_settings( $incoming );
		$sanitized        = $this->apply_one_click_hardening_profile( $sanitized, $current_settings );
		if ( empty( $sanitized ) ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'No valid settings could be imported.', 'enkypt-security' ),
				),
				400
			);
		}

		$this->settings->update_many( $sanitized, $scope );
		$updated_settings = $this->settings->get_all( $scope );
		$this->log_hardening_toggle( $current_settings, $updated_settings, $scope );

		if ( 'site' === $scope ) {
			Enkypt_Core::sync_cron_schedules( $updated_settings );
		}

		return new \WP_REST_Response(
			array(
				'success' => true,
				'data'    => $updated_settings,
				'scope'   => $scope,
				'message' => __( 'Settings imported successfully.', 'enkypt-security' ),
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
		$sanitized              = array();
		$defaults               = $this->settings->get_defaults();
		$license                = new Enkypt_License_Manager();
		$can_advanced_hardening = $license->has_feature( 'hardening_advanced_policy' );
		$is_scale_tier          = 'scale' === $license->get_tier();
		$advanced_policy_keys   = array(
			'hardening_xmlrpc_policy',
			'hardening_enum_block_query_param',
			'hardening_enum_block_author_archive',
			'hardening_enum_rest_users_policy',
			'hardening_exception_ip_allowlist',
			'hardening_exception_route_allowlist',
			'hardening_exception_plugin_allowlist',
			'hardening_exception_bypass_until',
		);
		$scale_only_keys        = array(
			'hardening_advanced_override',
		);

		foreach ( $params as $key => $value ) {
			if ( ! array_key_exists( $key, $defaults ) ) {
				continue;
			}

			if ( in_array( $key, $advanced_policy_keys, true ) && ! $can_advanced_hardening ) {
				continue;
			}

			if ( in_array( $key, $scale_only_keys, true ) && ! $is_scale_tier ) {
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
			} elseif ( 'reports_email' === $key ) {
				$sanitized[ $key ] = sanitize_email( trim( (string) $value ) );
			} elseif ( 'hardening_profile' === $key ) {
				$profile           = sanitize_key( (string) $value );
				$sanitized[ $key ] = in_array( $profile, array( 'baseline' ), true ) ? $profile : 'baseline';
			} elseif ( 'hardening_xmlrpc_policy' === $key ) {
				$policy            = sanitize_key( (string) $value );
				$sanitized[ $key ] = in_array( $policy, array( 'disabled', 'allow_jetpack', 'allowlist_only' ), true ) ? $policy : 'disabled';
			} elseif ( 'hardening_enum_rest_users_policy' === $key ) {
				$policy            = sanitize_key( (string) $value );
				$sanitized[ $key ] = in_array( $policy, array( 'hide_all', 'hide_directory', 'allow' ), true ) ? $policy : 'hide_all';
			} elseif ( 'hardening_exception_bypass_until' === $key ) {
				$raw               = trim( (string) $value );
				$sanitized[ $key ] = '' === $raw ? '' : sanitize_text_field( $raw );
			} elseif ( in_array( $key, array( 'malware_scan_schedule', 'file_check_schedule', 'reports_schedule', 'log_cleanup_schedule' ), true ) ) {
				$schedule = sanitize_key( (string) $value );
				if ( in_array( $schedule, array( 'hourly', 'daily', 'weekly' ), true ) ) {
					$sanitized[ $key ] = $schedule;
				} else {
					$sanitized[ $key ] = 'reports_schedule' === $key ? 'weekly' : 'daily';
				}
			} else {
				$sanitized[ $key ] = sanitize_text_field( (string) $value );
			}
		}

		return $sanitized;
	}

	/**
	 * Validate security-sensitive notification settings.
	 *
	 * @param array<string, mixed> $raw_params Raw request params.
	 * @param array<string, mixed> $sanitized  Sanitized params.
	 * @param array<string, mixed> $current    Current persisted settings.
	 * @return \WP_Error|null Validation error, or null when valid.
	 */
	private function validate_settings( array $raw_params, array $sanitized, array $current ): ?\WP_Error {
		$raw_email = array_key_exists( 'reports_email', $raw_params )
			? trim( (string) $raw_params['reports_email'] )
			: trim( (string) ( $current['reports_email'] ?? '' ) );

		$reports_enabled = array_key_exists( 'reports_enabled', $sanitized )
			? (bool) $sanitized['reports_enabled']
			: ! empty( $current['reports_enabled'] );

		if ( $reports_enabled && '' === $raw_email ) {
			return new \WP_Error(
				'enkypt_reports_email_required',
				__( 'A valid notification email is required when email alerts are enabled.', 'enkypt-security' )
			);
		}

		if ( '' === $raw_email ) {
			return null;
		}

		if ( strlen( $raw_email ) > 254 || preg_match( '/[\r\n]/', $raw_email ) || ! is_email( $raw_email ) ) {
			return new \WP_Error(
				'enkypt_reports_email_invalid',
				__( 'Please enter a valid notification email address.', 'enkypt-security' )
			);
		}

		return null;
	}

	/**
	 * Apply one-click hardening profile updates when the hardening toggle is present.
	 *
	 * @param array<string, mixed> $sanitized Sanitized incoming values.
	 * @param array<string, mixed> $current   Current persisted settings.
	 * @return array<string, mixed> Updated settings payload.
	 */
	private function apply_one_click_hardening_profile( array $sanitized, array $current ): array {
		if ( ! array_key_exists( Enkypt_Hardening::SETTING_ENABLED, $sanitized ) ) {
			return $sanitized;
		}

		$enabled = (bool) $sanitized[ Enkypt_Hardening::SETTING_ENABLED ];
		$merged  = array_merge( $current, $sanitized );

		return Enkypt_Hardening::apply_one_click_profile( $merged, $enabled );
	}

	/**
	 * Log hardening toggle changes for auditability.
	 *
	 * @param array<string, mixed> $before Settings before update.
	 * @param array<string, mixed> $after  Settings after update.
	 * @param string               $scope  Setting scope.
	 * @return void
	 */
	private function log_hardening_toggle( array $before, array $after, string $scope ): void {
		$before_enabled = ! empty( $before[ Enkypt_Hardening::SETTING_ENABLED ] );
		$after_enabled  = ! empty( $after[ Enkypt_Hardening::SETTING_ENABLED ] );
		if ( $before_enabled === $after_enabled ) {
			return;
		}

		Enkypt_Logger::log(
			'hardening_toggle',
			$after_enabled
				? __( 'One-click security hardening enabled.', 'enkypt-security' )
				: __( 'One-click security hardening disabled.', 'enkypt-security' ),
			'info',
			array(
				'scope'   => $scope,
				'profile' => (string) ( $after[ Enkypt_Hardening::SETTING_PROFILE ] ?? 'baseline' ),
			)
		);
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
