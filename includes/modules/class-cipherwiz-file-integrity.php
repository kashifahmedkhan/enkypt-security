<?php
/**
 * File Integrity Monitor module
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
use CipherWiz\Utils\CipherWiz_File_Handler;

/**
 * Class CipherWiz_File_Integrity
 *
 * Monitors core WordPress files for unexpected changes. Stores a SHA-256
 * hash baseline and compares it on each scheduled or manual check.
 * Sends an email alert when changes are detected.
 *
 * Monitored scope (free tier):
 *   - Root-level WP PHP files (wp-login.php, wp-settings.php, etc.)
 *   - wp-includes/ — all PHP files recursively
 *   - wp-admin/    — all PHP files recursively
 *
 * @since 1.0.0
 */
class CipherWiz_File_Integrity {

	/**
	 * Option key for the stored baseline.
	 */
	const BASELINE_OPTION = 'cipherwiz_fim_baseline';

	/**
	 * Option key for the last check result.
	 */
	const RESULTS_OPTION = 'cipherwiz_fim_last_result';

	/**
	 * Root-level files (relative to ABSPATH) always included in monitoring.
	 *
	 * @var string[]
	 */
	private static array $root_files = array(
		'index.php',
		'wp-activate.php',
		'wp-blog-header.php',
		'wp-config.php',
		'wp-cron.php',
		'wp-links-opml.php',
		'wp-load.php',
		'wp-login.php',
		'wp-mail.php',
		'wp-settings.php',
		'wp-signup.php',
		'wp-trackback.php',
		'xmlrpc.php',
	);

	/**
	 * Subdirectories of ABSPATH to scan recursively for PHP files.
	 *
	 * @var string[]
	 */
	private static array $monitored_dirs = array(
		'wp-includes',
		'wp-admin',
	);

	// -------------------------------------------------------------------------
	// Public API
	// -------------------------------------------------------------------------

	/**
	 * Set the file integrity baseline by SHA-256-hashing all monitored files.
	 *
	 * Replaces any existing baseline. Call this after a fresh WordPress install
	 * or after a core update to reset the "known good" state.
	 *
	 * @return array{file_count: int, set_at: string} Baseline summary.
	 */
	public function set_baseline(): array {
		global $wp_version;

		$files  = $this->collect_monitored_files();
		$hashes = array();

		foreach ( $files as $file ) {
			$hash = $this->hash_file( $file );
			if ( false !== $hash ) {
				$hashes[ $file ] = $hash;
			}
		}

		$baseline = array(
			'hashes'     => $hashes,
			'set_at'     => current_time( 'mysql' ),
			'wp_version' => $wp_version ?? get_bloginfo( 'version' ),
			'file_count' => count( $hashes ),
		);

		update_option( self::BASELINE_OPTION, $baseline );

		// Clear any stale check result so the UI shows "not checked" state.
		delete_option( self::RESULTS_OPTION );

		CipherWiz_Logger::log(
			'file_integrity_baseline',
			sprintf(
				/* translators: 1: number of files, 2: WordPress version */
				'File integrity baseline set for %1$d files (WP %2$s)',
				count( $hashes ),
				$baseline['wp_version']
			),
			'info',
			array( 'file_count' => count( $hashes ) )
		);

		return array(
			'file_count' => count( $hashes ),
			'set_at'     => $baseline['set_at'],
		);
	}

	/**
	 * Run a file integrity check against the stored baseline.
	 *
	 * Hashes all monitored files, diffs against baseline, persists results,
	 * logs the outcome, and fires an email alert if any changes are found.
	 *
	 * @return array{
	 *     status: string,
	 *     changed: array,
	 *     last_check: string|null,
	 *     total_monitored: int,
	 *     baseline_set_at: string|null,
	 *     baseline_file_count: int,
	 *     baseline_wp_version: string|null
	 * } Check result.
	 */
	public function run_check(): array {
		$baseline = get_option( self::BASELINE_OPTION, null );

		if ( ! $baseline || empty( $baseline['hashes'] ) ) {
			return $this->no_baseline_result();
		}

		$baseline_hashes = $baseline['hashes'];
		$current_hashes  = array();

		foreach ( $this->collect_monitored_files() as $file ) {
			$hash = $this->hash_file( $file );
			if ( false !== $hash ) {
				$current_hashes[ $file ] = $hash;
			}
		}

		$changed = array();

		// Detect modified and deleted files.
		foreach ( $baseline_hashes as $file => $hash ) {
			if ( ! array_key_exists( $file, $current_hashes ) ) {
				$changed[] = array(
					'file' => $this->relative_path( $file ),
					'type' => 'deleted',
				);
			} elseif ( $current_hashes[ $file ] !== $hash ) {
				$changed[] = array(
					'file' => $this->relative_path( $file ),
					'type' => 'modified',
				);
			}
		}

		// Detect new files not present in the baseline.
		foreach ( $current_hashes as $file => $hash ) {
			if ( ! array_key_exists( $file, $baseline_hashes ) ) {
				$changed[] = array(
					'file' => $this->relative_path( $file ),
					'type' => 'added',
				);
			}
		}

		$status = empty( $changed ) ? 'clean' : 'changed';

		$result = array(
			'status'              => $status,
			'changed'             => $changed,
			'last_check'          => current_time( 'mysql' ),
			'total_monitored'     => count( $current_hashes ),
			'baseline_set_at'     => $baseline['set_at'],
			'baseline_file_count' => (int) $baseline['file_count'],
			'baseline_wp_version' => $baseline['wp_version'] ?? null,
		);

		update_option( self::RESULTS_OPTION, $result );

		if ( 'changed' === $status ) {
			CipherWiz_Logger::log(
				'file_integrity_changed',
				sprintf(
					/* translators: %d: number of changed files */
					'%d core file(s) changed since baseline',
					count( $changed )
				),
				'critical',
				array( 'changed_count' => count( $changed ) )
			);
			$this->send_alert_email( $changed );
		} else {
			CipherWiz_Logger::log(
				'file_integrity_clean',
				'File integrity check passed — no changes detected',
				'info',
				array( 'total_monitored' => count( $current_hashes ) )
			);
		}

		return $result;
	}

	/**
	 * Return stored results from the most recent check without re-scanning.
	 *
	 * @return array Check result (or placeholder if no check has been run yet).
	 */
	public function get_status(): array {
		$result   = get_option( self::RESULTS_OPTION, null );
		$baseline = get_option( self::BASELINE_OPTION, null );

		if ( null === $result ) {
			if ( null === $baseline ) {
				return $this->no_baseline_result();
			}

			// Baseline exists but no check has run yet.
			return array(
				'status'              => 'not_checked',
				'changed'             => array(),
				'last_check'          => null,
				'total_monitored'     => 0,
				'baseline_set_at'     => $baseline['set_at'] ?? null,
				'baseline_file_count' => (int) ( $baseline['file_count'] ?? 0 ),
				'baseline_wp_version' => $baseline['wp_version'] ?? null,
			);
		}

		return $result;
	}

	// -------------------------------------------------------------------------
	// Private helpers
	// -------------------------------------------------------------------------

	/**
	 * Collect all file paths that should be monitored.
	 *
	 * @return string[] Absolute file paths.
	 */
	private function collect_monitored_files(): array {
		$files = array();

		// Root-level PHP files.
		foreach ( self::$root_files as $filename ) {
			$path = ABSPATH . $filename;
			if ( file_exists( $path ) ) {
				$files[] = $path;
			}
		}

		// Subdirectories — PHP files only, recursive.
		foreach ( self::$monitored_dirs as $dir ) {
			$dir_path = ABSPATH . $dir;
			if ( is_dir( $dir_path ) ) {
				$dir_files = CipherWiz_File_Handler::get_file_list(
					$dir_path,
					array( 'php' ),
					true
				);
				$files     = array_merge( $files, $dir_files );
			}
		}

		return $files;
	}

	/**
	 * Compute a SHA-256 hash of a file.
	 *
	 * @param string $path Absolute file path.
	 * @return string|false Hash string on success, false if unreadable.
	 */
	private function hash_file( string $path ) {
		if ( ! is_readable( $path ) ) {
			return false;
		}

		return hash_file( 'sha256', $path );
	}

	/**
	 * Convert an absolute path to a path relative to ABSPATH for display.
	 *
	 * @param string $path Absolute path.
	 * @return string Relative path (e.g. "wp-includes/functions.php").
	 */
	private function relative_path( string $path ): string {
		$abspath = wp_normalize_path( untrailingslashit( ABSPATH ) );
		$path    = wp_normalize_path( $path );

		return ltrim( str_replace( $abspath, '', $path ), '/' );
	}

	/**
	 * Build the placeholder result returned when no baseline exists.
	 *
	 * @return array No-baseline result array.
	 */
	private function no_baseline_result(): array {
		return array(
			'status'              => 'no_baseline',
			'changed'             => array(),
			'last_check'          => null,
			'total_monitored'     => 0,
			'baseline_set_at'     => null,
			'baseline_file_count' => 0,
			'baseline_wp_version' => null,
		);
	}

	/**
	 * Send an HTML email alert listing the changed files.
	 *
	 * Uses the `reports_email` setting when set, otherwise falls back to the
	 * site admin email. Silently returns if no valid address is configured.
	 *
	 * @param array[] $changed List of changed file records.
	 * @return void
	 */
	private function send_alert_email( array $changed ): void {
		$settings = get_option( 'cipherwiz_settings', array() );
		$email    = ! empty( $settings['reports_email'] )
			? $settings['reports_email']
			: get_option( 'admin_email' );

		if ( empty( $email ) || ! is_email( $email ) ) {
			return;
		}

		$site_name = get_bloginfo( 'name' );
		$count     = count( $changed );

		$subject = sprintf(
			/* translators: 1: site name, 2: number of changed files */
			'[%1$s] CipherWiz: %2$d core file(s) changed',
			$site_name,
			$count
		);

		$rows = '';
		foreach ( array_slice( $changed, 0, 30 ) as $item ) {
			$color = 'modified' === $item['type'] ? '#e67e22'
				: ( 'added' === $item['type'] ? '#27ae60' : '#e74c3c' );
			$rows .= sprintf(
				'<tr><td style="padding:5px 10px;font-family:monospace;font-size:12px;border-bottom:1px solid #eee;">%s</td>'
				. '<td style="padding:5px 10px;color:%s;font-weight:bold;border-bottom:1px solid #eee;">%s</td></tr>',
				esc_html( $item['file'] ),
				$color,
				esc_html( ucfirst( $item['type'] ) )
			);
		}

		$more_note = $count > 30
			? '<p style="color:#666;font-size:12px;">…and ' . ( $count - 30 ) . ' more files.</p>'
			: '';

		$body = '<html><body style="font-family:sans-serif;color:#333;max-width:700px;">'
			. '<h2 style="color:#c0392b;">&#9888; File Integrity Alert</h2>'
			. '<p>CipherWiz detected <strong>' . $count . ' change(s)</strong> to core WordPress files on <strong>' . esc_html( $site_name ) . '</strong>.</p>'
			. '<table style="width:100%;border-collapse:collapse;">'
			. '<thead><tr style="background:#f7f7f7;">'
			. '<th style="padding:6px 10px;text-align:left;">File</th>'
			. '<th style="padding:6px 10px;text-align:left;">Change</th>'
			. '</tr></thead>'
			. '<tbody>' . $rows . '</tbody>'
			. '</table>'
			. $more_note
			. '<p style="margin-top:20px;">'
			. '<a href="' . esc_url( admin_url( 'admin.php?page=cipherwiz' ) ) . '" '
			. 'style="background:#2c3e50;color:#fff;padding:8px 16px;text-decoration:none;border-radius:4px;">'
			. 'Open CipherWiz Dashboard</a></p>'
			. '<p style="color:#999;font-size:11px;">Sent by CipherWiz &middot; ' . current_time( 'mysql' ) . '</p>'
			. '</body></html>';

		// Set content type to HTML for this email only.
		$set_html = static function () {
			return 'text/html';
		};
		add_filter( 'wp_mail_content_type', $set_html );
		wp_mail( $email, $subject, $body );
		remove_filter( 'wp_mail_content_type', $set_html );
	}
}
