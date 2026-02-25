<?php
/**
 * Login Protection module
 *
 * @package CipherWiz
 * @subpackage Modules
 * @since 1.0.0
 */

declare( strict_types=1 );

namespace CipherWiz\Modules; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use CipherWiz\Utils\CipherWiz_Logger;

/**
 * Class CipherWiz_Login_Protection
 *
 * Rate-limits login attempts per IP address. Once an IP exceeds the
 * configured threshold it is locked out for the configured duration.
 * All significant events are recorded via CipherWiz_Logger.
 *
 * @since 1.0.0
 */
class CipherWiz_Login_Protection {

	/**
	 * Transient key prefix for per-IP failed attempt counts.
	 * IPs are stored as MD5 hashes so plain-text addresses never sit in the options table.
	 */
	const ATTEMPTS_KEY_PREFIX = 'cipherwiz_lattempts_';

	/**
	 * Transient key prefix for locked-out IPs.
	 */
	const LOCKOUT_KEY_PREFIX = 'cipherwiz_llockout_';

	/**
	 * Register all WordPress hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		// Priority 1 — run before WP's own authentication chain.
		add_filter( 'authenticate', array( $this, 'check_lockout' ), 1, 3 );
		add_action( 'wp_login_failed', array( $this, 'record_failed_attempt' ) );
		add_action( 'wp_login', array( $this, 'clear_attempts_on_success' ), 10, 1 );
	}

	// -------------------------------------------------------------------------
	// Hook callbacks
	// -------------------------------------------------------------------------

	/**
	 * Gate authentication: reject immediately if the requesting IP is locked out.
	 *
	 * Runs on the `authenticate` filter (priority 1). Returning a WP_Error here
	 * short-circuits all further authentication processing.
	 *
	 * @param \WP_User|\WP_Error|null $user      User object from a previous filter (may be null).
	 * @param string                  $username  Username being attempted.
	 * @param string                  $_password Password being attempted (required by filter signature; not used here).
	 * @return \WP_User|\WP_Error|null WP_Error if the IP is locked; original $user otherwise.
	 */
	public function check_lockout( $user, string $username, string $_password ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		// Nothing to check if no username was provided.
		if ( empty( $username ) ) {
			return $user;
		}

		$ip          = CipherWiz_Logger::get_client_ip();
		$lockout_key = self::LOCKOUT_KEY_PREFIX . md5( $ip );

		if ( false !== get_transient( $lockout_key ) ) {
			$settings         = get_option( 'cipherwiz_settings', array() );
			$lockout_duration = (int) ( $settings['login_lockout_duration'] ?? 900 );
			$minutes          = (int) ceil( $lockout_duration / 60 );

			return new \WP_Error(
				'cipherwiz_lockout',
				sprintf(
					/* translators: %d: lock duration in minutes */
					__( 'Too many failed login attempts. Your IP has been temporarily blocked for %d minutes.', 'cipherwiz' ),
					$minutes
				)
			);
		}

		return $user;
	}

	/**
	 * Record a failed login attempt for the requesting IP.
	 *
	 * Increments a transient counter. When the counter reaches or exceeds
	 * the configured maximum, a lockout transient is created.
	 *
	 * @param string $username The username that was attempted.
	 * @return void
	 */
	public function record_failed_attempt( string $username ): void {
		$ip = CipherWiz_Logger::get_client_ip();

		$settings         = get_option( 'cipherwiz_settings', array() );
		$max_attempts     = (int) ( $settings['login_attempts_max'] ?? 5 );
		$lockout_duration = (int) ( $settings['login_lockout_duration'] ?? 900 );

		$attempts_key = self::ATTEMPTS_KEY_PREFIX . md5( $ip );
		$lockout_key  = self::LOCKOUT_KEY_PREFIX . md5( $ip );

		// Increment; keep the attempt window open for 1 hour.
		$attempts = (int) get_transient( $attempts_key );
		++$attempts;
		set_transient( $attempts_key, $attempts, HOUR_IN_SECONDS );

		CipherWiz_Logger::log(
			'login_failed',
			sprintf(
				/* translators: 1: username, 2: attempt number, 3: max attempts */
				__( 'Failed login for "%1$s" — attempt %2$d of %3$d', 'cipherwiz' ),
				sanitize_user( $username ),
				$attempts,
				$max_attempts
			),
			'warning',
			array(
				'username' => sanitize_user( $username ),
				'attempts' => $attempts,
				'max'      => $max_attempts,
			)
		);

		if ( $attempts >= $max_attempts ) {
			set_transient(
				$lockout_key,
				array(
					'ip'        => $ip,
					'locked_at' => current_time( 'mysql' ),
					'attempts'  => $attempts,
				),
				$lockout_duration
			);

			CipherWiz_Logger::log(
				'login_lockout',
				sprintf(
					/* translators: 1: IP address, 2: attempt count, 3: lockout duration in minutes */
					__( 'IP %1$s locked out after %2$d failed attempts (%3$d min lockout)', 'cipherwiz' ),
					$ip,
					$attempts,
					(int) ceil( $lockout_duration / 60 )
				),
				'critical',
				array(
					'attempts' => $attempts,
					'duration' => $lockout_duration,
				)
			);
		}
	}

	/**
	 * Clear the failed-attempt counter for an IP after a successful login.
	 *
	 * @param string $user_login The username that logged in successfully.
	 * @return void
	 */
	public function clear_attempts_on_success( string $user_login ): void {
		$ip           = CipherWiz_Logger::get_client_ip();
		$attempts_key = self::ATTEMPTS_KEY_PREFIX . md5( $ip );

		delete_transient( $attempts_key );

		CipherWiz_Logger::log(
			'login_success',
			sprintf(
				/* translators: %s: username */
				__( 'Successful login for "%s"', 'cipherwiz' ),
				sanitize_user( $user_login )
			),
			'info',
			array( 'username' => sanitize_user( $user_login ) )
		);
	}

	// -------------------------------------------------------------------------
	// Static helpers (for admin use / future unlock UI)
	// -------------------------------------------------------------------------

	/**
	 * Return the current failed-attempt count for an IP.
	 *
	 * @param string $ip IP address to check.
	 * @return int Number of recorded failed attempts.
	 */
	public static function get_attempt_count( string $ip ): int {
		return (int) get_transient( self::ATTEMPTS_KEY_PREFIX . md5( $ip ) );
	}

	/**
	 * Check whether an IP is currently locked out.
	 *
	 * @param string $ip IP address to check.
	 * @return bool True if the IP is locked out.
	 */
	public static function is_locked_out( string $ip ): bool {
		return false !== get_transient( self::LOCKOUT_KEY_PREFIX . md5( $ip ) );
	}

	/**
	 * Manually remove a lockout for the given IP.
	 *
	 * @param string $ip IP address to unlock.
	 * @return void
	 */
	public static function unlock_ip( string $ip ): void {
		delete_transient( self::ATTEMPTS_KEY_PREFIX . md5( $ip ) );
		delete_transient( self::LOCKOUT_KEY_PREFIX . md5( $ip ) );

		CipherWiz_Logger::log(
			'login_unlocked',
			sprintf(
				/* translators: %s: IP address */
				__( 'IP %s manually unlocked.', 'cipherwiz' ),
				$ip
			),
			'info',
			array( 'ip' => $ip )
		);
	}
}
