<?php
/**
 * Plugin activation logic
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
 * Class CipherWiz_Activator
 *
 * Handles plugin activation tasks including database table creation
 * and default settings initialization.
 *
 * @since 1.0.0
 */
class CipherWiz_Activator {

	/**
	 * Run activation tasks.
	 *
	 * @return void
	 */
	public static function activate(): void {
		self::create_tables();
		self::set_default_settings();
		self::set_activation_meta();
	}

	/**
	 * Create all plugin database tables.
	 *
	 * @return void
	 */
	public static function create_tables(): void {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		self::create_logs_table( $wpdb, $charset_collate );
		self::create_scan_results_table( $wpdb, $charset_collate );
		self::create_waf_logs_table( $wpdb, $charset_collate );
		self::create_2fa_table( $wpdb, $charset_collate );
		self::create_vulnerabilities_table( $wpdb, $charset_collate );
	}

	/**
	 * Create the activity logs table.
	 *
	 * @param \wpdb  $wpdb            WordPress database object.
	 * @param string $charset_collate Database charset and collation.
	 * @return void
	 */
	private static function create_logs_table( \wpdb $wpdb, string $charset_collate ): void {
		$table_name = $wpdb->prefix . CIPHERWIZ_DB_PREFIX . 'logs';

		$sql = "CREATE TABLE $table_name (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			event_type VARCHAR(50) NOT NULL,
			user_id BIGINT(20) UNSIGNED DEFAULT 0,
			username VARCHAR(60) DEFAULT '',
			ip_address VARCHAR(45) NOT NULL,
			user_agent VARCHAR(255) DEFAULT '',
			description TEXT,
			severity ENUM('info','warning','critical') DEFAULT 'info',
			metadata LONGTEXT,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY event_type (event_type),
			KEY created_at (created_at),
			KEY ip_address (ip_address),
			KEY user_id (user_id),
			KEY severity (severity),
			KEY event_created (event_type, created_at),
			KEY severity_created (severity, created_at)
		) $charset_collate;";

		dbDelta( $sql );
	}

	/**
	 * Create the malware scan results table.
	 *
	 * @param \wpdb  $wpdb            WordPress database object.
	 * @param string $charset_collate Database charset and collation.
	 * @return void
	 */
	private static function create_scan_results_table( \wpdb $wpdb, string $charset_collate ): void {
		$table_name = $wpdb->prefix . CIPHERWIZ_DB_PREFIX . 'scan_results';

		$sql = "CREATE TABLE $table_name (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			scan_id VARCHAR(32) NOT NULL,
			file_path VARCHAR(500) NOT NULL,
			file_size BIGINT(20) UNSIGNED,
			file_hash VARCHAR(64),
			threat_type VARCHAR(100),
			threat_severity ENUM('low','medium','high','critical'),
			pattern_matched TEXT,
			status ENUM('clean','infected','quarantined','whitelisted','deleted') DEFAULT 'clean',
			scan_date DATETIME NOT NULL,
			resolved_date DATETIME,
			PRIMARY KEY  (id),
			KEY scan_id (scan_id),
			KEY file_path (file_path(255)),
			KEY status (status),
			KEY scan_date (scan_date),
			KEY threat_severity (threat_severity),
			KEY scan_status (scan_id, status),
			KEY status_scan_date (status, scan_date)
		) $charset_collate;";

		dbDelta( $sql );
	}

	/**
	 * Create the WAF logs table.
	 *
	 * @param \wpdb  $wpdb            WordPress database object.
	 * @param string $charset_collate Database charset and collation.
	 * @return void
	 */
	private static function create_waf_logs_table( \wpdb $wpdb, string $charset_collate ): void {
		$table_name = $wpdb->prefix . CIPHERWIZ_DB_PREFIX . 'waf_logs';

		$sql = "CREATE TABLE $table_name (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			ip_address VARCHAR(45) NOT NULL,
			attack_type VARCHAR(50) NOT NULL,
			blocked_url TEXT NOT NULL,
			request_method VARCHAR(10) DEFAULT 'GET',
			user_agent VARCHAR(255),
			rule_matched VARCHAR(100),
			severity ENUM('low','medium','high','critical') DEFAULT 'medium',
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY ip_address (ip_address),
			KEY attack_type (attack_type),
			KEY created_at (created_at),
			KEY severity (severity),
			KEY attack_severity_created (attack_type, severity, created_at),
			KEY created_attack (created_at, attack_type)
		) $charset_collate;";

		dbDelta( $sql );
	}

	/**
	 * Create the two-factor authentication table.
	 *
	 * @param \wpdb  $wpdb            WordPress database object.
	 * @param string $charset_collate Database charset and collation.
	 * @return void
	 */
	private static function create_2fa_table( \wpdb $wpdb, string $charset_collate ): void {
		$table_name = $wpdb->prefix . CIPHERWIZ_DB_PREFIX . '2fa';

		$sql = "CREATE TABLE $table_name (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT(20) UNSIGNED NOT NULL,
			secret_key VARCHAR(64) NOT NULL,
			recovery_codes TEXT,
			enabled TINYINT(1) DEFAULT 0,
			last_used DATETIME,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY user_id (user_id)
		) $charset_collate;";

		dbDelta( $sql );
	}

	/**
	 * Create the vulnerability scanner results table.
	 *
	 * @param \wpdb  $wpdb            WordPress database object.
	 * @param string $charset_collate Database charset and collation.
	 * @return void
	 */
	private static function create_vulnerabilities_table( \wpdb $wpdb, string $charset_collate ): void {
		$table_name = $wpdb->prefix . CIPHERWIZ_DB_PREFIX . 'vulnerabilities';

		$sql = "CREATE TABLE $table_name (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			plugin_slug VARCHAR(255),
			plugin_version VARCHAR(50),
			vulnerability_id VARCHAR(100),
			cve_id VARCHAR(50),
			severity ENUM('low','medium','high','critical'),
			description TEXT,
			fixed_in VARCHAR(50),
			detected_at DATETIME NOT NULL,
			resolved_at DATETIME,
			status ENUM('open','patched','ignored') DEFAULT 'open',
			PRIMARY KEY  (id),
			KEY plugin_slug (plugin_slug),
			KEY severity (severity),
			KEY status (status),
			KEY detected_at (detected_at),
			KEY status_detected (status, detected_at)
		) $charset_collate;";

		dbDelta( $sql );
	}

	/**
	 * Set default plugin settings if they don't exist.
	 *
	 * @return void
	 */
	public static function set_default_settings(): void {
		$existing = get_option( 'cipherwiz_settings' );

		if ( false === $existing ) {
			update_option( 'cipherwiz_settings', self::get_default_settings() );
		}
	}

	/**
	 * Get default plugin settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_settings(): array {
		return array(
			// General.
			'plugin_version'                       => CIPHERWIZ_VERSION,
			'setup_complete'                       => false,

			// License.
			'license_key'                          => '',
			'license_tier'                         => 'starter',
			'license_expires'                      => null,

			// Security Features.
			'malware_scan_enabled'                 => true,
			'malware_scan_schedule'                => 'daily',
			'waf_enabled'                          => true,
			'waf_mode'                             => 'block',
			'wpscan_api_key'                       => '',
			'country_blocking_enabled'             => false,
			'blocked_countries'                    => array(),
			'allowed_countries'                    => array(),
			'2fa_enforcement'                      => 'optional',
			'hardening_enabled'                    => false,
			'hardening_profile'                    => 'baseline',
			'hardening_disable_xmlrpc'             => true,
			'hardening_hide_wp_version'            => true,
			'hardening_block_user_enumeration'     => true,
			'hardening_xmlrpc_policy'              => 'disabled',
			'hardening_enum_block_query_param'     => true,
			'hardening_enum_block_author_archive'  => false,
			'hardening_enum_rest_users_policy'     => 'hide_all',
			'hardening_exception_ip_allowlist'     => array(),
			'hardening_exception_route_allowlist'  => array(),
			'hardening_exception_plugin_allowlist' => array(),
			'hardening_exception_bypass_until'     => '',
			'hardening_advanced_override'          => false,

			// Login Protection.
			'login_attempts_max'                   => 5,
			'login_lockout_duration'               => 900,
			'login_2fa_enabled'                    => false,

			// File Integrity.
			'file_check_schedule'                  => 'daily',

			// Activity Log.
			'activity_log_enabled'                 => true,
			'activity_log_retention'               => 30,
			'log_cleanup_schedule'                 => 'daily',

			// Debug.
			'debug_mode'                           => false,

			// Reports.
			'reports_enabled'                      => false,
			'reports_schedule'                     => 'weekly',
			'reports_email'                        => '',

			// White-Label (Scale tier only).
			'white_label_enabled'                  => false,
			'white_label_plugin_name'              => 'CipherWiz',
			'white_label_logo_url'                 => '',
			'white_label_support_email'            => '',
		);
	}

	/**
	 * Set activation metadata.
	 *
	 * @return void
	 */
	private static function set_activation_meta(): void {
		if ( ! get_option( 'cipherwiz_first_installed' ) ) {
			update_option( 'cipherwiz_first_installed', current_time( 'mysql' ) );
		}

		update_option( 'cipherwiz_version', CIPHERWIZ_VERSION );
	}
}
