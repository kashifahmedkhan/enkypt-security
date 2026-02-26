<?php
/**
 * Admin functionality
 *
 * @package Enkypt Security
 * @subpackage Admin
 * @since 1.0.0
 */

declare( strict_types=1 );

namespace Enkypt\Admin; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Enkypt\Enkypt_License_Manager;

/**
 * Class Enkypt_Admin
 *
 * Handles admin menu registration, script enqueueing,
 * and admin page rendering.
 *
 * @since 1.0.0
 */
class Enkypt_Admin {

	/**
	 * Dashboard instance.
	 *
	 * @var Enkypt_Dashboard
	 */
	private Enkypt_Dashboard $dashboard;

	/**
	 * Settings instance.
	 *
	 * @var Enkypt_Settings
	 */
	private Enkypt_Settings $settings;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->dashboard = new Enkypt_Dashboard();
		$this->settings  = new Enkypt_Settings();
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
		$license_tier       = ( new Enkypt_License_Manager() )->get_tier();
		$branding           = $this->get_branding_data();
		$plugin_name        = $branding['plugin_name'];

		add_menu_page(
			$plugin_name,
			$plugin_name,
			$capability,
			'enkypt-security',
			array( $this->dashboard, 'render' ),
			'dashicons-shield',
			65
		);

		add_submenu_page(
			null,
			__( 'Protection', 'enkypt-security' ),
			__( 'Protection', 'enkypt-security' ),
			$capability,
			'enkypt-security-protection',
			array( $this->dashboard, 'render' )
		);

		add_submenu_page(
			null,
			__( 'Reports', 'enkypt-security' ),
			__( 'Reports', 'enkypt-security' ),
			$capability,
			'enkypt-security-reports',
			array( $this->dashboard, 'render' )
		);

		add_submenu_page(
			null,
			__( 'Settings', 'enkypt-security' ),
			__( 'Settings', 'enkypt-security' ),
			$capability,
			'enkypt-security-settings',
			array( $this->dashboard, 'render' )
		);

		if ( is_multisite() && $is_network_context && 'scale' === $license_tier ) {
			add_submenu_page(
				'enkypt-security',
				__( 'Multi-Site', 'enkypt-security' ),
				__( 'Multi-Site', 'enkypt-security' ),
				$capability,
				'enkypt-security-multisite',
				array( $this->dashboard, 'render' )
			);
		}

		if ( 'scale' !== $license_tier ) {
			add_submenu_page(
				'enkypt-security',
				__( 'Upgrade', 'enkypt-security' ),
				'<span style="color:#00d1b2">' . esc_html__( 'Upgrade', 'enkypt-security' ) . '</span>',
				$capability,
				'enkypt-security-upgrade',
				array( $this->dashboard, 'render' )
			);
		}

		// Hide the default duplicate Dashboard submenu entry while keeping the top-level menu.
		remove_submenu_page( 'enkypt-security', 'enkypt-security' );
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

		$asset_dir = ENKYPT_PLUGIN_DIR . 'admin/dist/';
		$asset_url = ENKYPT_PLUGIN_URL . 'admin/dist/';
		$script    = $asset_dir . 'dashboard.js';

		if ( file_exists( $script ) ) {
			wp_enqueue_script(
				'enkypt-security-dashboard',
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
				'enkypt-security-dashboard-styles',
				$asset_url . 'assets/' . $css_file,
				array(),
				(string) filemtime( $css_path )
			);
		}

		wp_localize_script(
			'enkypt-security-dashboard',
			'enkyptData',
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
			'toplevel_page_enkypt-security',
			'admin_page_enkypt-security-protection',
			'admin_page_enkypt-security-reports',
			'admin_page_enkypt-security-settings',
			'enkypt-security_page_enkypt-security-multisite',
			'enkypt-security_page_enkypt-security-upgrade',
		);

		if ( in_array( $hook_suffix, $plugin_pages, true ) ) {
			return true;
		}

		if ( 0 === strpos( $hook_suffix, 'toplevel_page_enkypt-security' )
			|| false !== strpos( $hook_suffix, 'enkypt-security_page_enkypt-security-' )
			|| false !== strpos( $hook_suffix, 'admin_page_enkypt-security-' )
		) {
			return true;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only page slug check for asset enqueue.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		return 0 === strpos( $page, 'enkypt-security' );
	}

	/**
	 * Get data to pass to the React app via wp_localize_script.
	 *
	 * @return array<string, mixed> Localized data.
	 */
	private function get_localized_data(): array {
		$current_user = wp_get_current_user();
		$license_tier = ( new Enkypt_License_Manager() )->get_tier();
		$admin_url    = is_network_admin() ? network_admin_url() : admin_url();
		$branding     = $this->get_branding_data();

		return array(
			'restRoot'    => rest_url(),
			'apiUrl'      => rest_url( 'enkypt/v1' ),
			'nonce'       => wp_create_nonce( 'wp_rest' ),
			'pluginUrl'   => ENKYPT_PLUGIN_URL,
			'version'     => ENKYPT_VERSION,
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
			'currentPage' => isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : 'enkypt-security',
			'user'        => array(
				'id'          => $current_user->ID,
				'displayName' => $current_user->display_name,
				'email'       => $current_user->user_email,
			),
			'l10n'        => array(
				'scanComplete'  => __( 'Scan complete', 'enkypt-security' ),
				/* translators: %d: number of threats detected */
				'threatsFound'  => __( 'Threats found: %d', 'enkypt-security' ),
				'noThreats'     => __( 'No threats detected', 'enkypt-security' ),
				'confirmDelete' => __( 'Are you sure you want to delete?', 'enkypt-security' ),
				'error'         => __( 'An error occurred', 'enkypt-security' ),
				'saving'        => __( 'Saving...', 'enkypt-security' ),
				'saved'         => __( 'Settings saved', 'enkypt-security' ),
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
		$license_manager = new Enkypt_License_Manager();
		$can_white_label = $license_manager->has_feature( 'white_label' );
		$enabled         = ! empty( $settings['white_label_enabled'] ) && $can_white_label;
		$plugin_name     = 'Enkypt Security';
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
