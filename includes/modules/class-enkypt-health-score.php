<?php
/**
 * Security Health Score calculator
 *
 * @package Enkypt Security
 * @subpackage Modules
 * @since 1.0.0
 */

declare( strict_types=1 );

namespace Enkypt\Modules; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Enkypt\Enkypt_License_Manager;
use Enkypt\Utils\Enkypt_File_Handler;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Health score needs lightweight direct aggregates.

/**
 * Class Enkypt_Health_Score
 *
 * Calculates a security health score (0-100) based on 10 checks
 * and converts it to a letter grade (A+ through F).
 *
 * @since 1.0.0
 */
class Enkypt_Health_Score {

	/**
	 * Calculate the complete security health score.
	 *
	 * @return array{
	 *     score: int,
	 *     grade: string,
	 *     checks: array
	 * }
	 */
	public function calculate_score(): array {
		$checks = array(
			$this->check_wordpress_version(),
			$this->check_php_version(),
			$this->check_ssl(),
			$this->check_file_permissions(),
			$this->check_database_prefix(),
			$this->check_admin_username(),
			$this->check_plugin_updates(),
			$this->check_theme_updates(),
			$this->check_recent_backups(),
			$this->check_malware_status(),
		);

		$total_score = array_sum( array_column( $checks, 'score' ) );
		$grade       = $this->get_grade( $total_score );

		return array(
			'score'  => $total_score,
			'grade'  => $grade,
			'checks' => $checks,
		);
	}

	/**
	 * Convert numeric score to letter grade.
	 *
	 * @param int $score Numeric score (0-100).
	 * @return string Letter grade.
	 */
	private function get_grade( int $score ): string {
		if ( $score >= 97 ) {
			return 'A+';
		} elseif ( $score >= 93 ) {
			return 'A';
		} elseif ( $score >= 90 ) {
			return 'A-';
		} elseif ( $score >= 87 ) {
			return 'B+';
		} elseif ( $score >= 83 ) {
			return 'B';
		} elseif ( $score >= 80 ) {
			return 'B-';
		} elseif ( $score >= 77 ) {
			return 'C+';
		} elseif ( $score >= 73 ) {
			return 'C';
		} elseif ( $score >= 70 ) {
			return 'C-';
		} elseif ( $score >= 67 ) {
			return 'D+';
		} elseif ( $score >= 63 ) {
			return 'D';
		} elseif ( $score >= 60 ) {
			return 'D-';
		}

		return 'F';
	}

	/**
	 * Check 1: WordPress version is up to date.
	 * Worth 15 points.
	 *
	 * @return array Check result.
	 */
	private function check_wordpress_version(): array {
		global $wp_version;

		$update_data = get_site_transient( 'update_core' );
		$is_current  = true;

		if ( is_object( $update_data ) && ! empty( $update_data->updates ) ) {
			foreach ( $update_data->updates as $update ) {
				if ( 'upgrade' === ( $update->response ?? '' ) ) {
					$is_current = false;
					break;
				}
			}
		}

		return array(
			'name'       => __( 'WordPress Version', 'enkypt-security' ),
			'score'      => $is_current ? 15 : 0,
			'max_score'  => 15,
			'status'     => $is_current ? 'pass' : 'fail',
			'message'    => $is_current
				? sprintf(
					/* translators: %s: WordPress version */
					__( 'WordPress %s is up to date', 'enkypt-security' ),
					$wp_version
				)
				: __( 'A WordPress update is available', 'enkypt-security' ),
			'action_url' => $is_current ? null : admin_url( 'update-core.php' ),
		);
	}

	/**
	 * Check 2: PHP version meets recommendations.
	 * Worth 10 points.
	 *
	 * @return array Check result.
	 */
	private function check_php_version(): array {
		$php_version  = PHP_VERSION;
		$is_recommend = version_compare( $php_version, '8.0', '>=' );
		$is_minimum   = version_compare( $php_version, '7.4', '>=' );

		if ( $is_recommend ) {
			$score  = 10;
			$status = 'pass';
			/* translators: %s: PHP version */
			$message = sprintf( __( 'PHP %s meets recommended version', 'enkypt-security' ), $php_version );
		} elseif ( $is_minimum ) {
			$score  = 5;
			$status = 'warning';
			/* translators: %s: PHP version */
			$message = sprintf( __( 'PHP %s is supported but upgrading to 8.0+ is recommended', 'enkypt-security' ), $php_version );
		} else {
			$score  = 0;
			$status = 'fail';
			/* translators: %s: PHP version */
			$message = sprintf( __( 'PHP %s is outdated and unsupported', 'enkypt-security' ), $php_version );
		}

		return array(
			'name'       => __( 'PHP Version', 'enkypt-security' ),
			'score'      => $score,
			'max_score'  => 10,
			'status'     => $status,
			'message'    => $message,
			'action_url' => null,
		);
	}

	/**
	 * Check 3: SSL/HTTPS is enabled.
	 * Worth 10 points.
	 *
	 * @return array Check result.
	 */
	private function check_ssl(): array {
		$is_ssl = is_ssl() || ( 0 === strpos( get_option( 'siteurl' ), 'https://' ) );

		return array(
			'name'       => __( 'SSL Certificate', 'enkypt-security' ),
			'score'      => $is_ssl ? 10 : 0,
			'max_score'  => 10,
			'status'     => $is_ssl ? 'pass' : 'fail',
			'message'    => $is_ssl
				? __( 'Site is using HTTPS', 'enkypt-security' )
				: __( 'Site is not using HTTPS — SSL certificate required', 'enkypt-security' ),
			'action_url' => null,
		);
	}

	/**
	 * Check 4: Critical file permissions are secure.
	 * Worth 10 points.
	 *
	 * @return array Check result.
	 */
	private function check_file_permissions(): array {
		$permission_checks = Enkypt_File_Handler::check_critical_permissions();
		$issues            = array_filter( $permission_checks, fn( $check ) => ! $check['ok'] );
		$issue_count       = count( $issues );

		if ( 0 === $issue_count ) {
			$score   = 10;
			$status  = 'pass';
			$message = __( 'All critical file permissions are secure', 'enkypt-security' );
		} elseif ( 1 === $issue_count ) {
			$score   = 5;
			$status  = 'warning';
			$message = __( '1 file has insecure permissions', 'enkypt-security' );
		} else {
			$score  = 0;
			$status = 'fail';
			/* translators: %d: Number of files with issues */
			$message = sprintf( __( '%d files have insecure permissions', 'enkypt-security' ), $issue_count );
		}

		return array(
			'name'       => __( 'File Permissions', 'enkypt-security' ),
			'score'      => $score,
			'max_score'  => 10,
			'status'     => $status,
			'message'    => $message,
			'action_url' => null,
		);
	}

	/**
	 * Check 5: Database prefix is not the default 'wp_'.
	 * Worth 5 points.
	 *
	 * @return array Check result.
	 */
	private function check_database_prefix(): array {
		global $wpdb;

		$is_custom = 'wp_' !== $wpdb->prefix;

		return array(
			'name'       => __( 'Database Prefix', 'enkypt-security' ),
			'score'      => $is_custom ? 5 : 0,
			'max_score'  => 5,
			'status'     => $is_custom ? 'pass' : 'fail',
			'message'    => $is_custom
				? __( 'Custom database prefix is set', 'enkypt-security' )
				: __( 'Default database prefix "wp_" is in use', 'enkypt-security' ),
			'action_url' => null,
		);
	}

	/**
	 * Check 6: No user with the 'admin' username exists as administrator.
	 * Worth 5 points.
	 *
	 * @return array Check result.
	 */
	private function check_admin_username(): array {
		$admin_user = get_user_by( 'login', 'admin' );
		$is_safe    = false === $admin_user || ! in_array( 'administrator', $admin_user->roles, true );

		return array(
			'name'       => __( 'Admin Username', 'enkypt-security' ),
			'score'      => $is_safe ? 5 : 0,
			'max_score'  => 5,
			'status'     => $is_safe ? 'pass' : 'fail',
			'message'    => $is_safe
				? __( 'No administrator account uses the "admin" username', 'enkypt-security' )
				: __( 'An administrator account uses the default "admin" username', 'enkypt-security' ),
			'action_url' => $is_safe ? null : admin_url( 'users.php' ),
		);
	}

	/**
	 * Check 7: All plugins are up to date.
	 * Worth 15 points.
	 *
	 * @return array Check result.
	 */
	private function check_plugin_updates(): array {
		$update_data    = get_site_transient( 'update_plugins' );
		$updates_needed = 0;

		if ( is_object( $update_data ) && ! empty( $update_data->response ) ) {
			$updates_needed = count( $update_data->response );
		}

		if ( 0 === $updates_needed ) {
			$score   = 15;
			$status  = 'pass';
			$message = __( 'All plugins are up to date', 'enkypt-security' );
		} elseif ( $updates_needed <= 2 ) {
			$score  = 10;
			$status = 'warning';
			/* translators: %d: Number of plugin updates */
			$message = sprintf( __( '%d plugin update(s) available', 'enkypt-security' ), $updates_needed );
		} else {
			$score  = 0;
			$status = 'fail';
			/* translators: %d: Number of plugin updates */
			$message = sprintf( __( '%d plugin updates available — update immediately', 'enkypt-security' ), $updates_needed );
		}

		return array(
			'name'       => __( 'Plugin Updates', 'enkypt-security' ),
			'score'      => $score,
			'max_score'  => 15,
			'status'     => $status,
			'message'    => $message,
			'action_url' => 0 === $updates_needed ? null : admin_url( 'plugins.php?plugin_status=upgrade' ),
		);
	}

	/**
	 * Check 8: All themes are up to date.
	 * Worth 10 points.
	 *
	 * @return array Check result.
	 */
	private function check_theme_updates(): array {
		$update_data    = get_site_transient( 'update_themes' );
		$updates_needed = 0;

		if ( is_object( $update_data ) && ! empty( $update_data->response ) ) {
			$updates_needed = count( $update_data->response );
		}

		if ( 0 === $updates_needed ) {
			$score   = 10;
			$status  = 'pass';
			$message = __( 'All themes are up to date', 'enkypt-security' );
		} elseif ( 1 === $updates_needed ) {
			$score   = 5;
			$status  = 'warning';
			$message = __( '1 theme update available', 'enkypt-security' );
		} else {
			$score  = 0;
			$status = 'fail';
			/* translators: %d: Number of theme updates */
			$message = sprintf( __( '%d theme updates available', 'enkypt-security' ), $updates_needed );
		}

		return array(
			'name'       => __( 'Theme Updates', 'enkypt-security' ),
			'score'      => $score,
			'max_score'  => 10,
			'status'     => $status,
			'message'    => $message,
			'action_url' => 0 === $updates_needed ? null : admin_url( 'update-core.php' ),
		);
	}

	/**
	 * Check 9: A backup plugin is active.
	 * Worth 10 points.
	 *
	 * @return array Check result.
	 */
	private function check_recent_backups(): array {
		$backup_plugins = array(
			'updraftplus/updraftplus.php',
			'backwpup/backwpup.php',
			'duplicator/duplicator.php',
			'duplicator-pro/duplicator-pro.php',
			'jetpack/jetpack.php',
			'blogvault-real-time-backup/developer_developer.php',
			'all-in-one-wp-migration/all-in-one-wp-migration.php',
			'backup-backup/backup-backup.php',
			'backuply/backuply.php',
			'wpvivid-backuprestore/wpvivid-backuprestore.php',
		);

		$active_plugins = (array) get_option( 'active_plugins', array() );
		$has_backup     = false;

		foreach ( $backup_plugins as $plugin ) {
			if ( in_array( $plugin, $active_plugins, true ) ) {
				$has_backup = true;
				break;
			}
		}

		return array(
			'name'       => __( 'Backup Solution', 'enkypt-security' ),
			'score'      => $has_backup ? 10 : 0,
			'max_score'  => 10,
			'status'     => $has_backup ? 'pass' : 'fail',
			'message'    => $has_backup
				? __( 'A backup plugin is active', 'enkypt-security' )
				: __( 'No backup plugin detected — install a backup solution', 'enkypt-security' ),
			'action_url' => $has_backup ? null : admin_url( 'plugin-install.php?s=backup&tab=search&type=term' ),
		);
	}

	/**
	 * Check 10: Malware scan status.
	 * Worth 10 points. Free tier gets full credit (not penalized).
	 *
	 * @return array Check result.
	 */
	private function check_malware_status(): array {
		$license_tier = ( new Enkypt_License_Manager() )->get_tier();

		if ( 'starter' === $license_tier ) {
			return array(
				'name'       => __( 'Malware Scan', 'enkypt-security' ),
				'score'      => 10,
				'max_score'  => 10,
				'status'     => 'skipped',
				'message'    => __( 'Upgrade to Growth tier for malware scanning', 'enkypt-security' ),
				'action_url' => null,
			);
		}

		global $wpdb;

		$table        = $wpdb->prefix . ENKYPT_DB_PREFIX . 'scan_results';
		$scan_meta    = get_option( Enkypt_Malware_Scanner::LAST_SCAN_OPTION, array() );
		$last_scan    = is_array( $scan_meta ) ? (string) ( $scan_meta['scanned_at'] ?? '' ) : '';
		$last_scan_id = is_array( $scan_meta ) ? (string) ( $scan_meta['scan_id'] ?? '' ) : '';
		$last_state   = is_array( $scan_meta ) ? (string) ( $scan_meta['status'] ?? '' ) : '';

		if ( '' === $last_scan ) {
			$score   = 0;
			$status  = 'fail';
			$message = __( 'No malware scan has been run yet', 'enkypt-security' );
		} elseif ( 'failed' === $last_state ) {
			$score   = 0;
			$status  = 'fail';
			$message = __( 'Last malware scan failed — run a new scan', 'enkypt-security' );
		} else {
			// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared -- Plugin table names are static/trusted.
			if ( '' !== $last_scan_id ) {
				$infected_count = (int) $wpdb->get_var(
					$wpdb->prepare(
						'SELECT COUNT(*) FROM ' . $table . ' WHERE scan_id = %s AND status = %s',
						$last_scan_id,
						'infected'
					)
				);
			} else {
				$infected_count = (int) $wpdb->get_var(
					$wpdb->prepare(
						'SELECT COUNT(*) FROM ' . $table . ' WHERE status = %s',
						'infected'
					)
				);
			}
			// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared

			if ( $infected_count > 0 ) {
				$score   = 5;
				$status  = 'warning';
				$message = __( 'Active threats detected — quarantine or remove them', 'enkypt-security' );
			} else {
				$score   = 10;
				$status  = 'pass';
				$message = __( 'No malware detected in last scan', 'enkypt-security' );
			}
		}

		return array(
			'name'       => __( 'Malware Scan', 'enkypt-security' ),
			'score'      => $score,
			'max_score'  => 10,
			'status'     => $status,
			'message'    => $message,
			'action_url' => null,
		);
	}
}
