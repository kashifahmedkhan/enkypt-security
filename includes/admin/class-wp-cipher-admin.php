<?php
/**
 * Admin functionality
 *
 * @package WP_Cipher
 * @subpackage Admin
 * @since 1.0.0
 */

declare( strict_types=1 );

namespace WP_Cipher\Admin; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Cipher\WP_Cipher_License_Manager;

/**
 * Class WP_Cipher_Admin
 *
 * Handles admin menu registration, script enqueueing,
 * and admin page rendering.
 *
 * @since 1.0.0
 */
class WP_Cipher_Admin {

	/**
	 * Dashboard instance.
	 *
	 * @var WP_Cipher_Dashboard
	 */
	private WP_Cipher_Dashboard $dashboard;

	/**
	 * Settings instance.
	 *
	 * @var WP_Cipher_Settings
	 */
	private WP_Cipher_Settings $settings;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->dashboard = new WP_Cipher_Dashboard();
		$this->settings  = new WP_Cipher_Settings();
	}

	/**
	 * Initialize admin hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'network_admin_menu', array( $this, 'register_network_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ), 100 );
	}

	/**
	 * Register admin menu pages.
	 *
	 * @return void
	 */
	public function register_menu(): void {
		if ( is_network_admin() ) {
			return;
		}

		$this->register_plugin_menu( 'manage_options' );
	}

	/**
	 * Register network admin menu pages.
	 *
	 * @return void
	 */
	public function register_network_menu(): void {
		if ( ! is_multisite() ) {
			return;
		}

		$this->register_plugin_menu( 'manage_network_options' );
	}

	/**
	 * Register plugin menu pages.
	 *
	 * @param string $capability Required capability.
	 * @return void
	 */
	private function register_plugin_menu( string $capability ): void {
		$is_network_context = is_network_admin();
		$license_tier       = ( new WP_Cipher_License_Manager() )->get_tier();
		$branding           = $this->get_branding_data();
		$plugin_name        = $branding['plugin_name'];

		add_menu_page(
			$plugin_name,
			$plugin_name,
			$capability,
			'wp-cipher',
			array( $this->dashboard, 'render' ),
			'dashicons-shield',
			65
		);

		add_submenu_page(
			'wp-cipher',
			__( 'Dashboard', 'wp-cipher' ),
			__( 'Dashboard', 'wp-cipher' ),
			$capability,
			'wp-cipher',
			array( $this->dashboard, 'render' )
		);

		add_submenu_page(
			'wp-cipher',
			__( 'Protection', 'wp-cipher' ),
			__( 'Protection', 'wp-cipher' ),
			$capability,
			'wp-cipher-protection',
			array( $this->dashboard, 'render' )
		);

		add_submenu_page(
			'wp-cipher',
			__( 'Reports', 'wp-cipher' ),
			__( 'Reports', 'wp-cipher' ),
			$capability,
			'wp-cipher-reports',
			array( $this->dashboard, 'render' )
		);

		add_submenu_page(
			'wp-cipher',
			__( 'Settings', 'wp-cipher' ),
			__( 'Settings', 'wp-cipher' ),
			$capability,
			'wp-cipher-settings',
			array( $this->dashboard, 'render' )
		);

		if ( is_multisite() && $is_network_context && 'starter' !== $license_tier ) {
			add_submenu_page(
				'wp-cipher',
				__( 'Multi-Site', 'wp-cipher' ),
				__( 'Multi-Site', 'wp-cipher' ),
				$capability,
				'wp-cipher-multisite',
				array( $this->dashboard, 'render' )
			);
		}

		if ( 'scale' !== $license_tier ) {
			add_submenu_page(
				'wp-cipher',
				__( 'Upgrade', 'wp-cipher' ),
				'<span style="color:#00d1b2">' . esc_html__( 'Upgrade', 'wp-cipher' ) . '</span>',
				$capability,
				'wp-cipher-upgrade',
				array( $this->dashboard, 'render' )
			);
		}

		// Keep submenu pages registered for direct page slugs, but hide them from
		// the WordPress admin menu because the React app handles in-app navigation.
		remove_submenu_page( 'wp-cipher', 'wp-cipher' );
		remove_submenu_page( 'wp-cipher', 'wp-cipher-protection' );
		remove_submenu_page( 'wp-cipher', 'wp-cipher-reports' );
		remove_submenu_page( 'wp-cipher', 'wp-cipher-settings' );
		remove_submenu_page( 'wp-cipher', 'wp-cipher-multisite' );
		remove_submenu_page( 'wp-cipher', 'wp-cipher-upgrade' );
	}

	/**
	 * Enqueue admin scripts and styles.
	 *
	 * @param string $hook_suffix The current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if ( ! $this->is_plugin_page( $hook_suffix ) ) {
			return;
		}

		$asset_dir = WPCIPHER_PLUGIN_DIR . 'admin/dist/';
		$asset_url = WPCIPHER_PLUGIN_URL . 'admin/dist/';
		$script    = $asset_dir . 'dashboard.js';

		if ( file_exists( $script ) ) {
			wp_enqueue_script(
				'wpcipher-dashboard',
				$asset_url . 'dashboard.js',
				array(),
				(string) filemtime( $script ),
				true
			);
		}

		$css_files = glob( $asset_dir . 'assets/*.css' );
		if ( ! empty( $css_files ) ) {
			$css_path = $css_files[0];
			$css_file = basename( $css_path );
			wp_enqueue_style(
				'wpcipher-dashboard-styles',
				$asset_url . 'assets/' . $css_file,
				array(),
				(string) filemtime( $css_path )
			);
		}

		wp_localize_script(
			'wpcipher-dashboard',
			'wpcipherData',
			$this->get_localized_data()
		);
	}

	/**
	 * Check if the current page belongs to this plugin.
	 *
	 * @param string $hook_suffix The current admin page hook suffix.
	 * @return bool True if this is a plugin page.
	 */
	private function is_plugin_page( string $hook_suffix ): bool {
		$plugin_pages = array(
			'toplevel_page_wp-cipher',
			'wp-cipher_page_wp-cipher-protection',
			'wp-cipher_page_wp-cipher-reports',
			'wp-cipher_page_wp-cipher-settings',
			'wp-cipher_page_wp-cipher-multisite',
			'wp-cipher_page_wp-cipher-upgrade',
		);

		if ( in_array( $hook_suffix, $plugin_pages, true ) ) {
			return true;
		}

		if ( 0 === strpos( $hook_suffix, 'toplevel_page_wp-cipher' ) || false !== strpos( $hook_suffix, 'wp-cipher_page_wp-cipher-' ) ) {
			return true;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only page slug check for asset enqueue.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		return 0 === strpos( $page, 'wp-cipher' );
	}

	/**
	 * Get data to pass to the React app via wp_localize_script.
	 *
	 * @return array<string, mixed> Localized data.
	 */
	private function get_localized_data(): array {
		$current_user = wp_get_current_user();
		$license_tier = ( new WP_Cipher_License_Manager() )->get_tier();
		$admin_url    = is_network_admin() ? network_admin_url() : admin_url();
		$branding     = $this->get_branding_data();

		return array(
			'restRoot'    => rest_url(),
			'apiUrl'      => rest_url( 'wp-cipher/v1' ),
			'nonce'       => wp_create_nonce( 'wp_rest' ),
			'pluginUrl'   => WPCIPHER_PLUGIN_URL,
			'version'     => WPCIPHER_VERSION,
			'adminUrl'    => $admin_url,
			'licenseTier' => $license_tier,
			'isMultisite' => is_multisite(),
			'isNetwork'   => is_network_admin(),
			'branding'    => array(
				'enabled'      => $branding['enabled'],
				'pluginName'   => $branding['plugin_name'],
				'logoUrl'      => $branding['logo_url'],
				'supportEmail' => $branding['support_email'],
			),
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading menu slug for page routing only, no form data processed.
			'currentPage' => isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : 'wp-cipher',
			'user'        => array(
				'id'          => $current_user->ID,
				'displayName' => $current_user->display_name,
				'email'       => $current_user->user_email,
			),
			'l10n'        => array(
				'scanComplete'  => __( 'Scan complete', 'wp-cipher' ),
				/* translators: %d: number of threats detected */
				'threatsFound'  => __( 'Threats found: %d', 'wp-cipher' ),
				'noThreats'     => __( 'No threats detected', 'wp-cipher' ),
				'confirmDelete' => __( 'Are you sure you want to delete?', 'wp-cipher' ),
				'error'         => __( 'An error occurred', 'wp-cipher' ),
				'saving'        => __( 'Saving...', 'wp-cipher' ),
				'saved'         => __( 'Settings saved', 'wp-cipher' ),
			),
		);
	}

	/**
	 * Resolve branding data for the current admin context.
	 *
	 * @return array{enabled: bool, plugin_name: string, logo_url: string, support_email: string}
	 */
	private function get_branding_data(): array {
		$scope           = is_network_admin() ? 'network' : 'site';
		$settings        = $this->settings->get_all( $scope );
		$license_manager = new WP_Cipher_License_Manager();
		$can_white_label = $license_manager->has_feature( 'white_label' );
		$enabled         = ! empty( $settings['white_label_enabled'] ) && $can_white_label;
		$plugin_name     = 'WP Cipher';
		$logo_url        = '';
		$support_email   = '';

		if ( $enabled ) {
			$configured_name = sanitize_text_field( (string) ( $settings['white_label_plugin_name'] ?? '' ) );
			$plugin_name     = '' !== $configured_name ? $configured_name : $plugin_name;
			$logo_url        = esc_url_raw( (string) ( $settings['white_label_logo_url'] ?? '' ) );
			$support_email   = sanitize_email( (string) ( $settings['white_label_support_email'] ?? '' ) );
		}

		return array(
			'enabled'       => $enabled,
			'plugin_name'   => $plugin_name,
			'logo_url'      => $logo_url,
			'support_email' => $support_email,
		);
	}
}
