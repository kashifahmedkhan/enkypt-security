<?php
/**
 * Plugin Name: WP Cipher
 * Plugin URI: https://wpcipher.com
 * Description: Advanced WordPress security platform with malware scanning, WAF, and vulnerability detection.
 * Version: 2.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: WP Cipher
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
 * Developer test-license tier.
 *
 * When defined in wp-config.php this bypasses the LemonSqueezy API and
 * activates the specified tier locally. Useful for testing Growth / Scale
 * features on localhost or dev sites without a real license key.
 *
 * Usage (add to wp-config.php only — never commit to version control):
 *   define( 'WPCIPHER_DEV_LICENSE', 'growth' ); // or 'scale'
 *
 * @var string|null  'growth' | 'scale' | not defined (= normal mode)
 */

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
 * Run activation tasks.
 *
 * @return void
 */
function wpcipher_activate(): void {
	require_once WPCIPHER_PLUGIN_DIR . 'includes/class-wp-cipher-activator.php';
	\WP_Cipher\WP_Cipher_Activator::activate();
}

/**
 * Run deactivation tasks.
 *
 * @return void
 */
function wpcipher_deactivate(): void {
	require_once WPCIPHER_PLUGIN_DIR . 'includes/class-wp-cipher-deactivator.php';
	\WP_Cipher\WP_Cipher_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'wpcipher_activate' );
register_deactivation_hook( __FILE__, 'wpcipher_deactivate' );

/**
 * Load plugin text domain for translations.
 *
 * @return void
 */
function wpcipher_load_textdomain(): void {
	load_plugin_textdomain(
		'wp-cipher',
		false,
		dirname( WPCIPHER_PLUGIN_BASENAME ) . '/languages'
	);
}
add_action( 'init', 'wpcipher_load_textdomain' );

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
