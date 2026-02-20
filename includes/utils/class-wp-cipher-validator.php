<?php
/**
 * Validator utility class
 *
 * @package WP_Cipher
 * @subpackage Utils
 * @since 2.0.0
 */

declare( strict_types=1 );

namespace WP_Cipher\Utils; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WP_Cipher_Validator
 *
 * Provides input validation methods for the plugin.
 *
 * @since 2.0.0
 */
class WP_Cipher_Validator {

	/**
	 * Valid severity levels.
	 *
	 * @var string[]
	 */
	private static array $severity_levels = array( 'info', 'warning', 'critical' );

	/**
	 * Valid threat severity levels.
	 *
	 * @var string[]
	 */
	private static array $threat_severity_levels = array( 'low', 'medium', 'high', 'critical' );

	/**
	 * Validate an IP address.
	 *
	 * @param string $ip IP address to validate.
	 * @return bool True if valid.
	 */
	public static function is_valid_ip( string $ip ): bool {
		return false !== filter_var( $ip, FILTER_VALIDATE_IP );
	}

	/**
	 * Validate an email address.
	 *
	 * @param string $email Email address to validate.
	 * @return bool True if valid.
	 */
	public static function is_valid_email( string $email ): bool {
		return (bool) is_email( $email );
	}

	/**
	 * Validate a license key format.
	 *
	 * @param string $key License key to validate.
	 * @return bool True if valid format (XXXX-XXXX-XXXX-XXXX).
	 */
	public static function is_valid_license_key( string $key ): bool {
		return (bool) preg_match( '/^[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/', strtoupper( $key ) );
	}

	/**
	 * Validate a severity level.
	 *
	 * @param string $severity Severity to validate.
	 * @return bool True if valid.
	 */
	public static function is_valid_severity( string $severity ): bool {
		return in_array( $severity, self::$severity_levels, true );
	}

	/**
	 * Validate a threat severity level.
	 *
	 * @param string $severity Severity to validate.
	 * @return bool True if valid.
	 */
	public static function is_valid_threat_severity( string $severity ): bool {
		return in_array( $severity, self::$threat_severity_levels, true );
	}

	/**
	 * Sanitize a plugin setting value based on its key.
	 *
	 * @param string $key   Setting key.
	 * @param mixed  $value Setting value.
	 * @return mixed Sanitized value.
	 */
	public static function sanitize_setting( string $key, $value ) {
		$boolean_keys = array(
			'setup_complete',
			'malware_scan_enabled',
			'waf_enabled',
			'country_blocking_enabled',
			'login_2fa_enabled',
			'activity_log_enabled',
			'reports_enabled',
			'white_label_enabled',
			'debug_mode',
			'hardening_enabled',
			'hardening_disable_xmlrpc',
			'hardening_hide_wp_version',
			'hardening_block_user_enumeration',
			'hardening_enum_block_query_param',
			'hardening_enum_block_author_archive',
			'hardening_advanced_override',
		);

		$integer_keys = array(
			'login_attempts_max',
			'login_lockout_duration',
			'activity_log_retention',
		);

		$email_keys = array(
			'reports_email',
			'white_label_support_email',
		);

		$array_keys = array(
			'blocked_countries',
			'allowed_countries',
			'hardening_exception_ip_allowlist',
			'hardening_exception_route_allowlist',
			'hardening_exception_plugin_allowlist',
		);

		if ( in_array( $key, $boolean_keys, true ) ) {
			return (bool) $value;
		}

		if ( in_array( $key, $integer_keys, true ) ) {
			return absint( $value );
		}

		if ( in_array( $key, $email_keys, true ) ) {
			return sanitize_email( (string) $value );
		}

		if ( 'white_label_logo_url' === $key ) {
			return esc_url_raw( (string) $value );
		}

		if ( in_array( $key, array( 'malware_scan_schedule', 'file_check_schedule', 'reports_schedule', 'log_cleanup_schedule' ), true ) ) {
			$schedule = sanitize_key( (string) $value );
			if ( in_array( $schedule, array( 'hourly', 'daily', 'weekly' ), true ) ) {
				return $schedule;
			}
			return 'reports_schedule' === $key ? 'weekly' : 'daily';
		}

		if ( in_array( $key, $array_keys, true ) ) {
			return is_array( $value )
				? array_map( 'sanitize_text_field', $value )
				: array();
		}

		if ( 'hardening_profile' === $key ) {
			$profile = sanitize_key( (string) $value );
			return in_array( $profile, array( 'baseline' ), true ) ? $profile : 'baseline';
		}

		if ( 'hardening_xmlrpc_policy' === $key ) {
			$policy = sanitize_key( (string) $value );
			return in_array( $policy, array( 'disabled', 'allow_jetpack', 'allowlist_only' ), true ) ? $policy : 'disabled';
		}

		if ( 'hardening_enum_rest_users_policy' === $key ) {
			$policy = sanitize_key( (string) $value );
			return in_array( $policy, array( 'hide_all', 'hide_directory', 'allow' ), true ) ? $policy : 'hide_all';
		}

		if ( 'hardening_exception_bypass_until' === $key ) {
			$raw = trim( (string) $value );
			return '' === $raw ? '' : sanitize_text_field( $raw );
		}

		return sanitize_text_field( (string) $value );
	}
}
