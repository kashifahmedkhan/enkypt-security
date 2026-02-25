<?php
/**
 * Core plugin class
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
 * Class CipherWiz_Core
 *
 * Main plugin class that initializes all modules and hooks.
 *
 * @since 1.0.0
 */
class CipherWiz_Core {

	/**
	 * Singleton instance.
	 *
	 * @var CipherWiz_Core|null
	 */
	private static ?CipherWiz_Core $instance = null;

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	private string $version;

	/**
	 * Get singleton instance.
	 *
	 * @return CipherWiz_Core
	 */
	public static function get_instance(): CipherWiz_Core {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor.
	 */
	private function __construct() {
		$this->version = CIPHERWIZ_VERSION;
	}

	/**
	 * Initialize the plugin.
	 *
	 * @return void
	 */
	public function init(): void {
		$this->check_version();
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		$this->load_modules();
		$this->load_admin();
		$this->load_api();
		add_action( 'init', array( $this, 'register_cron' ) );
	}

	/**
	 * Load the plugin text domain for translations.
	 *
	 * @return void
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain(
			'cipherwiz',
			false,
			dirname( plugin_basename( CIPHERWIZ_PLUGIN_FILE ) ) . '/languages'
		);
	}

	/**
	 * Load and initialise front-end security modules.
	 *
	 * Modules run on every request (not just admin), so they are bootstrapped
	 * here rather than inside load_admin().
	 *
	 * @return void
	 */
	private function load_modules(): void {
		$settings = $this->get_settings();

		// Login Protection — always active (free tier feature).
		$login_protection = new \CipherWiz\Modules\CipherWiz_Login_Protection();
		$login_protection->init();

		// Security Hardening — one-click baseline hardening controls.
		$hardening = new \CipherWiz\Modules\CipherWiz_Hardening();
		$hardening->init();

		// Malware Scanner — Growth tier feature; module registers its cron hook.
		new \CipherWiz\Modules\CipherWiz_Malware_Scanner();

		// Web Application Firewall — Growth tier feature.
		$waf = new \CipherWiz\Modules\CipherWiz_WAF();
		$waf->init();

		// Two-Factor Authentication — Growth tier feature.
		$twofa = new \CipherWiz\Modules\CipherWiz_2FA();
		$twofa->init();

		// Vulnerability Scanner — Growth tier feature (no hooks, API-driven).
		new \CipherWiz\Modules\CipherWiz_Vulnerability_Scanner();

		// Country Blocker — Growth tier feature.
		$country_blocker = new \CipherWiz\Modules\CipherWiz_Country_Blocker();
		$country_blocker->init();

		// Security Reports — Growth tier feature; registers cron hook.
		$reports = new \CipherWiz\Modules\CipherWiz_Reports();
		$reports->init();
	}

	/**
	 * Register cron events for periodic maintenance tasks.
	 *
	 * @return void
	 */
	public function register_cron(): void {
		// Add a 'weekly' recurrence if WordPress doesn't already provide one.
		add_filter( 'cron_schedules', array( $this, 'add_weekly_schedule' ) );

		// Log cleanup.
		add_action( 'cipherwiz_log_cleanup', array( $this, 'cleanup_logs' ) );
		if ( ! wp_next_scheduled( 'cipherwiz_log_cleanup' ) ) {
			$settings   = $this->get_settings();
			$recurrence = self::sanitize_recurrence( (string) ( $settings['log_cleanup_schedule'] ?? 'daily' ), 'daily' );
			wp_schedule_event( time(), $recurrence, 'cipherwiz_log_cleanup' );
		}

		// File integrity check.
		add_action( 'cipherwiz_file_integrity_check', array( $this, 'run_file_integrity_check' ) );
		if ( ! wp_next_scheduled( 'cipherwiz_file_integrity_check' ) ) {
			$settings   = $this->get_settings();
			$recurrence = self::sanitize_recurrence( (string) ( $settings['file_check_schedule'] ?? 'daily' ), 'daily' );
			wp_schedule_event( time(), $recurrence, 'cipherwiz_file_integrity_check' );
		}

		// Malware scanner — chunked background scan processing.
		add_action(
			\CipherWiz\Modules\CipherWiz_Malware_Scanner::CRON_HOOK,
			array( 'CipherWiz\Modules\CipherWiz_Malware_Scanner', 'run_scan_chunk' )
		);
		add_action(
			\CipherWiz\Modules\CipherWiz_Malware_Scanner::MULTISITE_RUNNER_HOOK,
			array( 'CipherWiz\Modules\CipherWiz_Malware_Scanner', 'process_multisite_scan_queue' )
		);

		// Scheduled malware scan.
		add_action( 'cipherwiz_scheduled_malware_scan', array( $this, 'run_scheduled_malware_scan' ) );
		if ( ! wp_next_scheduled( 'cipherwiz_scheduled_malware_scan' ) ) {
			$settings = $this->get_settings();
			if ( ! empty( $settings['malware_scan_enabled'] ) ) {
				$recurrence = self::sanitize_recurrence( (string) ( $settings['malware_scan_schedule'] ?? 'daily' ), 'daily' );
				wp_schedule_event( time(), $recurrence, 'cipherwiz_scheduled_malware_scan' );
			}
		}

		// Scheduled security reports.
		if ( ! wp_next_scheduled( \CipherWiz\Modules\CipherWiz_Reports::CRON_HOOK ) ) {
			$settings   = $this->get_settings();
			$recurrence = self::sanitize_recurrence( (string) ( $settings['reports_schedule'] ?? 'weekly' ), 'weekly' );
			if ( ! empty( $settings['reports_enabled'] ) ) {
				wp_schedule_event( time(), $recurrence, \CipherWiz\Modules\CipherWiz_Reports::CRON_HOOK );
			}
		}
	}

	/**
	 * Synchronize all recurring CipherWiz cron schedules from settings.
	 *
	 * @param array<string, mixed> $settings Current plugin settings.
	 * @return void
	 */
	public static function sync_cron_schedules( array $settings ): void {
		self::sync_log_cleanup_schedule( $settings );
		self::sync_file_integrity_schedule( $settings );
		self::sync_malware_scan_schedule( $settings );
		self::sync_report_schedule( $settings );
	}

	/**
	 * Synchronize the log cleanup cron schedule from settings.
	 *
	 * @param array<string, mixed> $settings Current plugin settings.
	 * @return void
	 */
	public static function sync_log_cleanup_schedule( array $settings ): void {
		$recurrence = self::sanitize_recurrence( (string) ( $settings['log_cleanup_schedule'] ?? 'daily' ), 'daily' );
		self::sync_event( 'cipherwiz_log_cleanup', $recurrence, true );
	}

	/**
	 * Synchronize the file integrity cron schedule from settings.
	 *
	 * @param array<string, mixed> $settings Current plugin settings.
	 * @return void
	 */
	public static function sync_file_integrity_schedule( array $settings ): void {
		$recurrence = self::sanitize_recurrence( (string) ( $settings['file_check_schedule'] ?? 'daily' ), 'daily' );
		self::sync_event( 'cipherwiz_file_integrity_check', $recurrence, true );
	}

	/**
	 * Synchronize the scheduled report cron event with current settings.
	 *
	 * @param array<string, mixed> $settings Current plugin settings.
	 * @return void
	 */
	public static function sync_report_schedule( array $settings ): void {
		$hook       = \CipherWiz\Modules\CipherWiz_Reports::CRON_HOOK;
		$recurrence = self::sanitize_recurrence( (string) ( $settings['reports_schedule'] ?? 'weekly' ), 'weekly' );
		self::sync_event( $hook, $recurrence, ! empty( $settings['reports_enabled'] ) );
	}

	/**
	 * Synchronize the scheduled malware scan recurrence from settings.
	 *
	 * @param array<string, mixed> $settings Current plugin settings.
	 * @return void
	 */
	public static function sync_malware_scan_schedule( array $settings ): void {
		$recurrence = self::sanitize_recurrence( (string) ( $settings['malware_scan_schedule'] ?? 'daily' ), 'daily' );
		self::sync_event( 'cipherwiz_scheduled_malware_scan', $recurrence, ! empty( $settings['malware_scan_enabled'] ) );
	}

	/**
	 * Remove and recreate a recurring cron event.
	 *
	 * @param string $hook       Event hook name.
	 * @param string $recurrence Recurrence slug.
	 * @param bool   $enabled    Whether this event should be scheduled.
	 * @return void
	 */
	private static function sync_event( string $hook, string $recurrence, bool $enabled ): void {
		$timestamp = wp_next_scheduled( $hook );

		while ( false !== $timestamp ) {
			wp_unschedule_event( $timestamp, $hook );
			$timestamp = wp_next_scheduled( $hook );
		}

		if ( ! $enabled ) {
			return;
		}

		wp_schedule_event( time(), $recurrence, $hook );
	}

	/**
	 * Ensure a recurrence value maps to a known, supported schedule.
	 *
	 * @param string $recurrence Raw recurrence slug.
	 * @param string $fallback   Fallback recurrence slug.
	 * @return string Sanitized recurrence.
	 */
	private static function sanitize_recurrence( string $recurrence, string $fallback ): string {
		return in_array( $recurrence, array( 'hourly', 'daily', 'weekly' ), true )
			? $recurrence
			: $fallback;
	}

	/**
	 * Register a 'weekly' cron recurrence if WordPress does not provide one.
	 *
	 * @param array<string, array<string, mixed>> $schedules Existing cron schedules.
	 * @return array<string, array<string, mixed>> Schedules with 'weekly' added.
	 */
	public function add_weekly_schedule( array $schedules ): array {
		if ( ! isset( $schedules['weekly'] ) ) {
			$schedules['weekly'] = array(
				'interval' => WEEK_IN_SECONDS,
				'display'  => __( 'Once Weekly', 'cipherwiz' ),
			);
		}
		return $schedules;
	}

	/**
	 * Delete activity log rows that exceed the configured retention period.
	 *
	 * Called by the cipherwiz_log_cleanup cron event.
	 *
	 * @return void
	 */
	public function cleanup_logs(): void {
		$settings  = $this->get_settings();
		$retention = (int) ( $settings['activity_log_retention'] ?? 30 );

		\CipherWiz\Utils\CipherWiz_Logger::cleanup_old_logs( $retention );
	}

	/**
	 * Run a scheduled file integrity check.
	 *
	 * Called by the cipherwiz_file_integrity_check cron event.
	 *
	 * @return void
	 */
	public function run_file_integrity_check(): void {
		$module = new \CipherWiz\Modules\CipherWiz_File_Integrity();
		$module->run_check();
	}

	/**
	 * Run the scheduled malware scan event.
	 *
	 * @return void
	 */
	public function run_scheduled_malware_scan(): void {
		$license_manager = new CipherWiz_License_Manager();
		if ( ! $license_manager->has_feature( 'malware_scanner' ) ) {
			return;
		}

		$settings = $this->get_settings();
		if ( empty( $settings['malware_scan_enabled'] ) ) {
			return;
		}

		$scan_id = md5( wp_generate_uuid4() );
		\CipherWiz\Modules\CipherWiz_Malware_Scanner::start_scan( $scan_id, 'quick' );
	}

	/**
	 * Load admin functionality.
	 *
	 * @return void
	 */
	private function load_admin(): void {
		if ( is_admin() ) {
			$admin = new \CipherWiz\Admin\CipherWiz_Admin();
			$admin->init();
		}
	}

	/**
	 * Load REST API.
	 *
	 * @return void
	 */
	private function load_api(): void {
		$api = new \CipherWiz\API\CipherWiz_API();
		$api->init();
	}

	/**
	 * Check if the plugin version has changed and run upgrades if needed.
	 *
	 * @return void
	 */
	private function check_version(): void {
		$stored_version = get_option( 'cipherwiz_version', '' );

		if ( version_compare( $stored_version, $this->version, '<' ) ) {
			$this->run_upgrade( $stored_version );
			update_option( 'cipherwiz_version', $this->version );
		}
	}

	/**
	 * Run upgrade routines when version changes.
	 *
	 * @param string $_from_version Previous plugin version (unused, reserved for future migrations).
	 * @return void
	 */
	private function run_upgrade( string $_from_version ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Reserved for version-specific migrations.
		// Ensure database tables exist and are up to date.
		require_once CIPHERWIZ_PLUGIN_DIR . 'includes/class-cipherwiz-activator.php';
		CipherWiz_Activator::create_tables();
		CipherWiz_Activator::set_default_settings();
	}

	/**
	 * Get plugin version.
	 *
	 * @return string
	 */
	public function get_version(): string {
		return $this->version;
	}

	/**
	 * Get plugin settings.
	 *
	 * @return array<string, mixed>
	 */
	public function get_settings(): array {
		$defaults = CipherWiz_Activator::get_default_settings();
		$settings = get_option( 'cipherwiz_settings', array() );

		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		return wp_parse_args( $settings, $defaults );
	}

	/**
	 * Update a single plugin setting.
	 *
	 * @param string $key   Setting key.
	 * @param mixed  $value Setting value.
	 * @return bool True if updated, false otherwise.
	 */
	public function update_setting( string $key, $value ): bool {
		$settings         = $this->get_settings();
		$settings[ $key ] = $value;
		return update_option( 'cipherwiz_settings', $settings );
	}

	/**
	 * Prevent cloning of the singleton.
	 *
	 * @return void
	 */
	private function __clone() {
	}

	/**
	 * Prevent unserializing of the singleton.
	 *
	 * @throws \Exception Always thrown to prevent unserialization.
	 * @return void
	 */
	public function __wakeup() {
		throw new \Exception( 'Cannot unserialize singleton' );
	}
}
