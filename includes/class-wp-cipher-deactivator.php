<?php
/**
 * Plugin deactivation logic
 *
 * @package WP_Cipher
 * @since   2.0.0
 */

declare( strict_types=1 );

namespace WP_Cipher; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WP_Cipher_Deactivator
 *
 * Handles plugin deactivation tasks including license deactivation
 * and scheduled event cleanup.
 *
 * @since 2.0.0
 */
class WP_Cipher_Deactivator {

	/**
	 * Run deactivation tasks.
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		self::deactivate_license();
		self::clear_scheduled_events();
	}

	/**
	 * Deactivate license via the License Manager.
	 *
	 * Uses WP_Cipher_License_Manager::deactivate() which handles the
	 * LemonSqueezy API call and clears all stored license options.
	 *
	 * @return void
	 */
	private static function deactivate_license(): void {
		$license_manager = new WP_Cipher_License_Manager();
		$license_manager->deactivate();
	}

	/**
	 * Clear all scheduled cron events.
	 *
	 * @return void
	 */
	private static function clear_scheduled_events(): void {
		$events = array(
			'wpcipher_malware_scan',
			\WP_Cipher\Modules\WP_Cipher_Malware_Scanner::CRON_HOOK,
			\WP_Cipher\Modules\WP_Cipher_Malware_Scanner::MULTISITE_RUNNER_HOOK,
			'wpcipher_scheduled_malware_scan',
			'wpcipher_file_integrity_check',
			'wpcipher_vulnerability_scan',
			'wpcipher_log_cleanup',
			'wpcipher_generate_report',
			\WP_Cipher\Modules\WP_Cipher_Reports::CRON_HOOK,
		);

		foreach ( $events as $event ) {
			$timestamp = wp_next_scheduled( $event );
			while ( false !== $timestamp ) {
				wp_unschedule_event( $timestamp, $event );
				$timestamp = wp_next_scheduled( $event );
			}
		}
	}
}
