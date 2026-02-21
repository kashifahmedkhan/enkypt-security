<?php
/**
 * Plugin Name: CipherWiz
 * Plugin URI: https://cipherwiz.com
 * Description: Advanced WordPress security platform with malware scanning, WAF, and vulnerability detection.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: CipherWiz
 * Author URI: https://cipherwiz.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: cipherwiz
 * Domain Path: /languages
 *
 * @package CipherWiz
 */

declare( strict_types=1 );

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Plugin version.
 *
 * @var string
 */
define( 'CIPHERWIZ_VERSION', '1.0.0' );

/**
 * Plugin file path.
 *
 * @var string
 */
define( 'CIPHERWIZ_PLUGIN_FILE', __FILE__ );

/**
 * Plugin directory path.
 *
 * @var string
 */
define( 'CIPHERWIZ_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Plugin directory URL.
 *
 * @var string
 */
define( 'CIPHERWIZ_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Plugin basename.
 *
 * @var string
 */
define( 'CIPHERWIZ_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Minimum PHP version required.
 *
 * @var string
 */
define( 'CIPHERWIZ_MIN_PHP_VERSION', '7.4' );

/**
 * Minimum WordPress version required.
 *
 * @var string
 */
define( 'CIPHERWIZ_MIN_WP_VERSION', '6.0' );

/**
 * Database table prefix for plugin tables.
 *
 * @var string
 */
define( 'CIPHERWIZ_DB_PREFIX', 'cipherwiz_' );

/**
 * Check minimum PHP version.
 *
 * @return bool True if PHP version meets requirement.
 */
function cipherwiz_check_php_version(): bool {
	return version_compare( PHP_VERSION, CIPHERWIZ_MIN_PHP_VERSION, '>=' );
}

/**
 * Check minimum WordPress version.
 *
 * @return bool True if WordPress version meets requirement.
 */
function cipherwiz_check_wp_version(): bool {
	return version_compare( get_bloginfo( 'version' ), CIPHERWIZ_MIN_WP_VERSION, '>=' );
}

/**
 * Display admin notice for version requirements not met.
 *
 * @return void
 */
function cipherwiz_requirements_notice(): void {
	if ( ! cipherwiz_check_php_version() ) {
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: 1: Required PHP version, 2: Current PHP version */
					__( 'CipherWiz requires PHP %1$s or higher. You are running PHP %2$s.', 'cipherwiz' ),
					CIPHERWIZ_MIN_PHP_VERSION,
					PHP_VERSION
				)
			)
		);
	}

	if ( ! cipherwiz_check_wp_version() ) {
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: 1: Required WordPress version, 2: Current WordPress version */
					__( 'CipherWiz requires WordPress %1$s or higher. You are running WordPress %2$s.', 'cipherwiz' ),
					CIPHERWIZ_MIN_WP_VERSION,
					get_bloginfo( 'version' )
				)
			)
		);
	}
}

// Check version requirements before proceeding.
if ( ! cipherwiz_check_php_version() || ! cipherwiz_check_wp_version() ) {
	add_action( 'admin_notices', 'cipherwiz_requirements_notice' );
	return;
}

// Load Composer autoloader.
if ( file_exists( CIPHERWIZ_PLUGIN_DIR . 'vendor/autoload.php' ) ) {
	require_once CIPHERWIZ_PLUGIN_DIR . 'vendor/autoload.php';
}

/**
 * Run activation tasks.
 *
 * @param bool $network_wide Whether the plugin is being activated network-wide.
 * @return void
 */
function cipherwiz_activate( bool $network_wide ): void {
	require_once CIPHERWIZ_PLUGIN_DIR . 'includes/class-cipherwiz-activator.php';

	if ( is_multisite() && $network_wide ) {
		$site_ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);

		foreach ( $site_ids as $site_id ) {
			switch_to_blog( (int) $site_id );
			\CipherWiz\CipherWiz_Activator::activate();
			restore_current_blog();
		}

		return;
	}

	\CipherWiz\CipherWiz_Activator::activate();
}

/**
 * Run deactivation tasks.
 *
 * @param bool $network_wide Whether the plugin is being deactivated network-wide.
 * @return void
 */
function cipherwiz_deactivate( bool $network_wide ): void {
	require_once CIPHERWIZ_PLUGIN_DIR . 'includes/class-cipherwiz-deactivator.php';

	if ( is_multisite() && $network_wide ) {
		$site_ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);

		foreach ( $site_ids as $site_id ) {
			switch_to_blog( (int) $site_id );
			\CipherWiz\CipherWiz_Deactivator::deactivate();
			restore_current_blog();
		}

		return;
	}

	\CipherWiz\CipherWiz_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'cipherwiz_activate' );
register_deactivation_hook( __FILE__, 'cipherwiz_deactivate' );

/**
 * Set up CipherWiz for a newly created site in a multisite network.
 *
 * @param int $blog_id New site ID.
 * @return void
 */
function cipherwiz_activate_new_site( int $blog_id ): void {
	if ( ! is_multisite() ) {
		return;
	}

	if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	if ( ! is_plugin_active_for_network( CIPHERWIZ_PLUGIN_BASENAME ) ) {
		return;
	}

	require_once CIPHERWIZ_PLUGIN_DIR . 'includes/class-cipherwiz-activator.php';

	switch_to_blog( $blog_id );
	\CipherWiz\CipherWiz_Activator::activate();
	restore_current_blog();
}
add_action( 'wpmu_new_blog', 'cipherwiz_activate_new_site', 10, 1 );

/**
 * Initialize the plugin.
 *
 * @return void
 */
function cipherwiz_init(): void {
	$core = \CipherWiz\CipherWiz_Core::get_instance();
	$core->init();
}
add_action( 'plugins_loaded', 'cipherwiz_init' );
