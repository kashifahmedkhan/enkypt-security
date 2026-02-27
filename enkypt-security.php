<?php
/**
 * Plugin Name: Enkypt Security
 * Plugin URI: https://enkypt.com
 * Description: Advanced WordPress security platform with malware scanning, WAF, and vulnerability detection.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Enkypt Security
 * Author URI: https://enkypt.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: enkypt-security
 * Domain Path: /languages
 *
 * @package Enkypt Security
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
define( 'ENKYPT_VERSION', '1.0.0' );

/**
 * Plugin file path.
 *
 * @var string
 */
define( 'ENKYPT_PLUGIN_FILE', __FILE__ );

/**
 * Plugin directory path.
 *
 * @var string
 */
define( 'ENKYPT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Plugin directory URL.
 *
 * @var string
 */
define( 'ENKYPT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Plugin basename.
 *
 * @var string
 */
define( 'ENKYPT_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Minimum PHP version required.
 *
 * @var string
 */
define( 'ENKYPT_MIN_PHP_VERSION', '7.4' );

/**
 * Minimum WordPress version required.
 *
 * @var string
 */
define( 'ENKYPT_MIN_WP_VERSION', '6.0' );

/**
 * Database table prefix for plugin tables.
 *
 * @var string
 */
define( 'ENKYPT_DB_PREFIX', 'enkypt_' );

/**
 * Check minimum PHP version.
 *
 * @return bool True if PHP version meets requirement.
 */
function enkypt_check_php_version(): bool {
	return version_compare( PHP_VERSION, ENKYPT_MIN_PHP_VERSION, '>=' );
}

/**
 * Check minimum WordPress version.
 *
 * @return bool True if WordPress version meets requirement.
 */
function enkypt_check_wp_version(): bool {
	return version_compare( get_bloginfo( 'version' ), ENKYPT_MIN_WP_VERSION, '>=' );
}

/**
 * Display admin notice for version requirements not met.
 *
 * @return void
 */
function enkypt_requirements_notice(): void {
	if ( ! enkypt_check_php_version() ) {
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: 1: Required PHP version, 2: Current PHP version */
					__( 'Enkypt Security requires PHP %1$s or higher. You are running PHP %2$s.', 'enkypt-security' ),
					ENKYPT_MIN_PHP_VERSION,
					PHP_VERSION
				)
			)
		);
	}

	if ( ! enkypt_check_wp_version() ) {
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: 1: Required WordPress version, 2: Current WordPress version */
					__( 'Enkypt Security requires WordPress %1$s or higher. You are running WordPress %2$s.', 'enkypt-security' ),
					ENKYPT_MIN_WP_VERSION,
					get_bloginfo( 'version' )
				)
			)
		);
	}
}

// Check version requirements before proceeding.
if ( ! enkypt_check_php_version() || ! enkypt_check_wp_version() ) {
	add_action( 'admin_notices', 'enkypt_requirements_notice' );
	return;
}

// Load Composer autoloader.
if ( file_exists( ENKYPT_PLUGIN_DIR . 'vendor/autoload.php' ) ) {
	require_once ENKYPT_PLUGIN_DIR . 'vendor/autoload.php';
}

// Freemius SDK — licensing, checkout, account management.
if ( function_exists( 'enkypt_security_fs' ) ) {
	enkypt_security_fs()->set_basename( true, __FILE__ );
} else {
	/**
	 * Get the Freemius SDK instance for Enkypt Security.
	 *
	 * @return \Freemius
	 */
	function enkypt_security_fs() {
		global $enkypt_security_fs;

		if ( ! isset( $enkypt_security_fs ) ) {
			if ( ! defined( 'WP_FS__PRODUCT_24995_MULTISITE' ) ) {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Freemius SDK constant format is fixed.
				define( 'WP_FS__PRODUCT_24995_MULTISITE', true );
			}

			// Preload Freemius entity classes used in serialized options to avoid
			// __PHP_Incomplete_Class warnings during SDK bootstrap.
			$fs_entities = array(
				'/vendor/freemius/includes/entities/class-fs-entity.php',
				'/vendor/freemius/includes/entities/class-fs-scope-entity.php',
				'/vendor/freemius/includes/entities/class-fs-plugin-info.php',
				'/vendor/freemius/includes/entities/class-fs-plugin.php',
			);
			foreach ( $fs_entities as $fs_entity_relative_path ) {
				$fs_entity_file = __DIR__ . $fs_entity_relative_path;
				if ( file_exists( $fs_entity_file ) ) {
					require_once $fs_entity_file;
				}
			}

			require_once __DIR__ . '/vendor/freemius/start.php';

			$enkypt_security_fs = fs_dynamic_init(
				array(
					'id'                  => '24995',
					'slug'                => 'enkypt-security',
					'premium_slug'        => 'enkypt-security-premium',
					'type'                => 'plugin',
					'public_key'          => 'pk_7db43b0129fe0d29efaa763ddad85',
					'is_premium'          => true,
					'has_premium_version' => true,
					'has_addons'          => false,
					'has_paid_plans'      => true,
					'is_org_compliant'    => true,
					'trial'               => array(
						'days'               => 30,
						'is_require_payment' => false,
					),
					'menu'                => array(
						'slug'       => 'enkypt-security',
						'first-path' => 'admin.php?page=enkypt-security',
						'network'    => true,
						'support'    => false,
						'account'    => true,
						'contact'    => true,
						'pricing'    => true,
					),
				)
			);
		}

		return $enkypt_security_fs;
	}

	enkypt_security_fs();

	do_action( 'enkypt_security_fs_loaded' );
}

/**
 * Resolve custom Freemius pricing app script path.
 *
 * @param string $default_path Freemius default script path.
 * @return string
 */
function enkypt_freemius_pricing_js_path( string $default_path ): string {
	$custom_path = ENKYPT_PLUGIN_DIR . 'freemius-pricing/freemius-pricing.js';
	return file_exists( $custom_path ) ? $custom_path : $default_path;
}

/**
 * Resolve custom Freemius pricing app stylesheet path.
 *
 * @param string|null $default_path Freemius default pricing stylesheet path.
 * @return string|null
 */
function enkypt_freemius_pricing_css_path( ?string $default_path ): ?string {
	$custom_path = ENKYPT_PLUGIN_DIR . 'freemius-pricing/freemius-pricing.css';
	return file_exists( $custom_path ) ? $custom_path : $default_path;
}

if ( function_exists( 'enkypt_security_fs' ) ) {
	enkypt_security_fs()->add_filter( 'freemius_pricing_js_path', 'enkypt_freemius_pricing_js_path' );
	enkypt_security_fs()->add_filter( 'pricing/css_path', 'enkypt_freemius_pricing_css_path' );
}

/**
 * Run activation tasks.
 *
 * @param bool $network_wide Whether the plugin is being activated network-wide.
 * @return void
 */
function enkypt_activate( bool $network_wide ): void {
	require_once ENKYPT_PLUGIN_DIR . 'includes/class-enkypt-activator.php';

	if ( is_multisite() && $network_wide ) {
		$site_ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);

		foreach ( $site_ids as $site_id ) {
			switch_to_blog( (int) $site_id );
			\Enkypt\Enkypt_Activator::activate();
			restore_current_blog();
		}

		return;
	}

	\Enkypt\Enkypt_Activator::activate();
}

/**
 * Run deactivation tasks.
 *
 * @param bool $network_wide Whether the plugin is being deactivated network-wide.
 * @return void
 */
function enkypt_deactivate( bool $network_wide ): void {
	require_once ENKYPT_PLUGIN_DIR . 'includes/class-enkypt-deactivator.php';

	if ( is_multisite() && $network_wide ) {
		$site_ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);

		foreach ( $site_ids as $site_id ) {
			switch_to_blog( (int) $site_id );
			\Enkypt\Enkypt_Deactivator::deactivate();
			restore_current_blog();
		}

		return;
	}

	\Enkypt\Enkypt_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'enkypt_activate' );
register_deactivation_hook( __FILE__, 'enkypt_deactivate' );

/**
 * Set up Enkypt Security for a newly created site in a multisite network.
 *
 * @param int $blog_id New site ID.
 * @return void
 */
function enkypt_activate_new_site( int $blog_id ): void {
	if ( ! is_multisite() ) {
		return;
	}

	if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	if ( ! is_plugin_active_for_network( ENKYPT_PLUGIN_BASENAME ) ) {
		return;
	}

	require_once ENKYPT_PLUGIN_DIR . 'includes/class-enkypt-activator.php';

	switch_to_blog( $blog_id );
	\Enkypt\Enkypt_Activator::activate();
	restore_current_blog();
}
add_action( 'wpmu_new_blog', 'enkypt_activate_new_site', 10, 1 );

/**
 * Initialize the plugin.
 *
 * @return void
 */
function enkypt_init(): void {
	$core = \Enkypt\Enkypt_Core::get_instance();
	$core->init();
}
add_action( 'plugins_loaded', 'enkypt_init' );
