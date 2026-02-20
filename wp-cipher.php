<?php
/**
 * Plugin Name: Cipher Security
 * Plugin URI: https://wpcipher.com
 * Description: Advanced WordPress security platform with malware scanning, WAF, and vulnerability detection.
 * Version: 2.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Cipher Security
 * Author URI: https://wpcipher.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wp-cipher
 * Domain Path: /languages
 *
 * @package WP_Cipher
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
define( 'WPCIPHER_VERSION', '2.0.0' );

/**
 * Plugin file path.
 *
 * @var string
 */
define( 'WPCIPHER_PLUGIN_FILE', __FILE__ );

/**
 * Plugin directory path.
 *
 * @var string
 */
define( 'WPCIPHER_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Plugin directory URL.
 *
 * @var string
 */
define( 'WPCIPHER_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Plugin basename.
 *
 * @var string
 */
define( 'WPCIPHER_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Minimum PHP version required.
 *
 * @var string
 */
define( 'WPCIPHER_MIN_PHP_VERSION', '7.4' );

/**
 * Minimum WordPress version required.
 *
 * @var string
 */
define( 'WPCIPHER_MIN_WP_VERSION', '6.0' );

/**
 * Database table prefix for plugin tables.
 *
 * @var string
 */
define( 'WPCIPHER_DB_PREFIX', 'wpcipher_security_' );

/**
 * Check minimum PHP version.
 *
 * @return bool True if PHP version meets requirement.
 */
function wpcipher_check_php_version(): bool {
	return version_compare( PHP_VERSION, WPCIPHER_MIN_PHP_VERSION, '>=' );
}

/**
 * Check minimum WordPress version.
 *
 * @return bool True if WordPress version meets requirement.
 */
function wpcipher_check_wp_version(): bool {
	return version_compare( get_bloginfo( 'version' ), WPCIPHER_MIN_WP_VERSION, '>=' );
}

/**
 * Display admin notice for version requirements not met.
 *
 * @return void
 */
function wpcipher_requirements_notice(): void {
	if ( ! wpcipher_check_php_version() ) {
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: 1: Required PHP version, 2: Current PHP version */
					__( 'WP Cipher requires PHP %1$s or higher. You are running PHP %2$s.', 'wp-cipher' ),
					WPCIPHER_MIN_PHP_VERSION,
					PHP_VERSION
				)
			)
		);
	}

	if ( ! wpcipher_check_wp_version() ) {
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: 1: Required WordPress version, 2: Current WordPress version */
					__( 'WP Cipher requires WordPress %1$s or higher. You are running WordPress %2$s.', 'wp-cipher' ),
					WPCIPHER_MIN_WP_VERSION,
					get_bloginfo( 'version' )
				)
			)
		);
	}
}

// Check version requirements before proceeding.
if ( ! wpcipher_check_php_version() || ! wpcipher_check_wp_version() ) {
	add_action( 'admin_notices', 'wpcipher_requirements_notice' );
	return;
}

// Load Composer autoloader.
if ( file_exists( WPCIPHER_PLUGIN_DIR . 'vendor/autoload.php' ) ) {
	require_once WPCIPHER_PLUGIN_DIR . 'vendor/autoload.php';
}

/**
 * Determine whether XML-RPC hardening should currently be enforced.
 *
 * @return bool True when XML-RPC hardening is enabled.
 */
function wpcipher_is_xmlrpc_hardening_enabled(): bool {
	$site_settings = get_option( 'wpcipher_settings', array() );
	if ( ! is_array( $site_settings ) ) {
		$site_settings = array();
	}

	$site_enabled = ! empty( $site_settings['hardening_enabled'] ) && ! empty( $site_settings['hardening_disable_xmlrpc'] );
	if ( ! is_multisite() ) {
		return $site_enabled;
	}

	$network_settings = get_site_option( 'wpcipher_network_settings', array() );
	if ( ! is_array( $network_settings ) ) {
		$network_settings = array();
	}

	$network_enabled = ! empty( $network_settings['hardening_enabled'] ) && ! empty( $network_settings['hardening_disable_xmlrpc'] );
	return $site_enabled || $network_enabled;
}

/**
 * Apply an early XML-RPC hard block when hardening is enabled.
 *
 * @return void
 */
function wpcipher_maybe_block_xmlrpc_early(): void {
	$request_uri = '';
	if ( isset( $_SERVER['REQUEST_URI'] ) ) {
		$request_uri = sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_URI'] ) );
	}

	$is_xmlrpc_request = ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST )
		|| false !== strpos( $request_uri, 'xmlrpc.php' );

	if ( ! $is_xmlrpc_request ) {
		return;
	}

	if ( ! wpcipher_is_xmlrpc_hardening_enabled() ) {
		return;
	}

	if ( function_exists( 'status_header' ) ) {
		status_header( 403 );
	} else {
		header( 'HTTP/1.1 403 Forbidden' );
	}

	exit;
}
wpcipher_maybe_block_xmlrpc_early();

/**
 * Run activation tasks.
 *
 * @param bool $network_wide Whether the plugin is being activated network-wide.
 * @return void
 */
function wpcipher_activate( bool $network_wide ): void {
	require_once WPCIPHER_PLUGIN_DIR . 'includes/class-wp-cipher-activator.php';

	if ( is_multisite() && $network_wide ) {
		$site_ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);

		foreach ( $site_ids as $site_id ) {
			switch_to_blog( (int) $site_id );
			\WP_Cipher\WP_Cipher_Activator::activate();
			restore_current_blog();
		}

		return;
	}

	\WP_Cipher\WP_Cipher_Activator::activate();
}

/**
 * Run deactivation tasks.
 *
 * @param bool $network_wide Whether the plugin is being deactivated network-wide.
 * @return void
 */
function wpcipher_deactivate( bool $network_wide ): void {
	require_once WPCIPHER_PLUGIN_DIR . 'includes/class-wp-cipher-deactivator.php';

	if ( is_multisite() && $network_wide ) {
		$site_ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);

		foreach ( $site_ids as $site_id ) {
			switch_to_blog( (int) $site_id );
			\WP_Cipher\WP_Cipher_Deactivator::deactivate();
			restore_current_blog();
		}

		return;
	}

	\WP_Cipher\WP_Cipher_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'wpcipher_activate' );
register_deactivation_hook( __FILE__, 'wpcipher_deactivate' );

/**
 * Set up WP Cipher for a newly created site in a multisite network.
 *
 * @param int $blog_id New site ID.
 * @return void
 */
function wpcipher_activate_new_site( int $blog_id ): void {
	if ( ! is_multisite() ) {
		return;
	}

	if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	if ( ! is_plugin_active_for_network( WPCIPHER_PLUGIN_BASENAME ) ) {
		return;
	}

	require_once WPCIPHER_PLUGIN_DIR . 'includes/class-wp-cipher-activator.php';

	switch_to_blog( $blog_id );
	\WP_Cipher\WP_Cipher_Activator::activate();
	restore_current_blog();
}
add_action( 'wpmu_new_blog', 'wpcipher_activate_new_site', 10, 1 );

/**
 * Initialize the plugin.
 *
 * @return void
 */
function wpcipher_init(): void {
	$core = \WP_Cipher\WP_Cipher_Core::get_instance();
	$core->init();
}
add_action( 'plugins_loaded', 'wpcipher_init' );
