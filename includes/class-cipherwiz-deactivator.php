<?php
/**
 * Plugin deactivation logic
 *
 * @package CipherWiz
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace CipherWiz; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CipherWiz_Deactivator
 *
 * Handles plugin deactivation tasks including scheduled event cleanup.
 *
 * @since 1.0.0
 */
class CipherWiz_Deactivator {

	/**
	 * Run deactivation tasks.
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		self::clear_scheduled_events();
	}

	/**
	 * Clear all scheduled cron events.
	 *
	 * @return void
	 */
	private static function clear_scheduled_events(): void {
		$events = array(
			'cipherwiz_malware_scan',
			\CipherWiz\Modules\CipherWiz_Malware_Scanner::CRON_HOOK,
			\CipherWiz\Modules\CipherWiz_Malware_Scanner::MULTISITE_RUNNER_HOOK,
			'cipherwiz_scheduled_malware_scan',
			'cipherwiz_file_integrity_check',
			'cipherwiz_vulnerability_scan',
			'cipherwiz_log_cleanup',
			'cipherwiz_generate_report',
			\CipherWiz\Modules\CipherWiz_Reports::CRON_HOOK,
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
