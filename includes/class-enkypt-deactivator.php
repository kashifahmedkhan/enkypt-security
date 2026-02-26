<?php
/**
 * Plugin deactivation logic
 *
 * @package Enkypt Security
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Enkypt; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Enkypt_Deactivator
 *
 * Handles plugin deactivation tasks including scheduled event cleanup.
 *
 * @since 1.0.0
 */
class Enkypt_Deactivator {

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
			'enkypt_malware_scan',
			\Enkypt\Modules\Enkypt_Malware_Scanner::CRON_HOOK,
			\Enkypt\Modules\Enkypt_Malware_Scanner::MULTISITE_RUNNER_HOOK,
			'enkypt_scheduled_malware_scan',
			'enkypt_file_integrity_check',
			'enkypt_vulnerability_scan',
			'enkypt_log_cleanup',
			'enkypt_generate_report',
			\Enkypt\Modules\Enkypt_Reports::CRON_HOOK,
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
