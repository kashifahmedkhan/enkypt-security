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

		// Ensure top-level menu clicks always resolve to the dashboard route.
		add_submenu_page(
			'enkypt-security',
			__( 'Dashboard', 'enkypt-security' ),
			__( 'Dashboard', 'enkypt-security' ),
			$capability,
			'enkypt-security',
			array( $this->dashboard, 'render' )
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
	}

	/**
	 * Enqueue admin scripts and styles.
	 *
	 * @param string $hook_suffix The current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		$this->enqueue_notice_styles();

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
	 * Enqueue Freemius notice overrides globally in wp-admin.
	 *
	 * @return void
	 */
	private function enqueue_notice_styles(): void {
		$handle = 'enkypt-security-admin-notice-overrides';

		if ( wp_style_is( $handle, 'enqueued' ) ) {
			return;
		}

		wp_register_style( $handle, false, array(), ENKYPT_VERSION );
		wp_enqueue_style( $handle );
		wp_add_inline_style( $handle, $this->get_admin_notice_styles() );
	}

	/**
	 * Styles for Freemius notices and pages in white-theme admin context.
	 *
	 * @return string
	 */
	private function get_admin_notice_styles(): string {
		return "
		.fs-notice.updated.success.fs-slug-enkypt-security,
		.fs-notice.fs-slug-enkypt-security {
			border: 1px solid rgba(148, 163, 184, 0.35) !important;
			border-left: 4px solid #22c55e !important;
			border-radius: 12px !important;
			background: #ffffff !important;
			color: #0f172a !important;
			padding: 12px 14px !important;
		}
		.fs-notice.updated.success.fs-slug-enkypt-security .fs-plugin-title,
		.fs-notice.fs-slug-enkypt-security .fs-plugin-title,
		.fs-notice.updated.success.fs-slug-enkypt-security .fs-notice-body strong,
		.fs-notice.fs-slug-enkypt-security .fs-notice-body strong {
			color: #0f172a !important;
		}
		.fs-notice.updated.success.fs-slug-enkypt-security .fs-plugin-title,
		.fs-notice.fs-slug-enkypt-security .fs-plugin-title {
			background: transparent !important;
			border: 0 !important;
			border-radius: 0 !important;
			padding: 0 !important;
			margin: 0 0 6px 0 !important;
			font-size: 13px !important;
			font-weight: 600 !important;
			letter-spacing: -0.01em;
		}
		.fs-notice.updated.success.fs-slug-enkypt-security .fs-notice-body,
		.fs-notice.fs-slug-enkypt-security .fs-notice-body {
			color: #334155 !important;
			font-size: 13px;
			line-height: 1.6;
		}
		.fs-notice.updated.success.fs-slug-enkypt-security a,
		.fs-notice.fs-slug-enkypt-security a {
			color: #1d4ed8 !important;
		}
		.fs-notice.updated.success.fs-slug-enkypt-security .fs-close,
		.fs-notice.fs-slug-enkypt-security .fs-close {
			color: #64748b !important;
		}
		.fs-notice.updated.success.fs-slug-enkypt-security .fs-close:hover,
		.fs-notice.fs-slug-enkypt-security .fs-close:hover {
			color: #0f172a !important;
		}

		/* Freemius account / pricing / contact screens */
		body[class*='enkypt-security-account'] .fs-section,
		body[class*='enkypt-security-pricing'] .fs-section,
		body[class*='enkypt-security-contact'] .fs-section {
			background: #ffffff !important;
		}
		body[class*='enkypt-security-account'] .fs-section,
		body[class*='enkypt-security-pricing'] .fs-section,
		body[class*='enkypt-security-contact'] .fs-section,
		body[class*='enkypt-security-account'] .fs-section *,
		body[class*='enkypt-security-pricing'] .fs-section *,
		body[class*='enkypt-security-contact'] .fs-section * {
			font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
		}
		body[class*='enkypt-security-account'] .fs-section h1,
		body[class*='enkypt-security-account'] .fs-section h2,
		body[class*='enkypt-security-account'] .fs-section h3,
		body[class*='enkypt-security-pricing'] .fs-section h1,
		body[class*='enkypt-security-pricing'] .fs-section h2,
		body[class*='enkypt-security-pricing'] .fs-section h3,
		body[class*='enkypt-security-contact'] .fs-section h1,
		body[class*='enkypt-security-contact'] .fs-section h2,
		body[class*='enkypt-security-contact'] .fs-section h3 {
			color: #0f172a !important;
			font-weight: 600 !important;
			letter-spacing: -0.01em;
		}
		body[class*='enkypt-security-account'] .fs-section p,
		body[class*='enkypt-security-account'] .fs-section label,
		body[class*='enkypt-security-account'] .fs-section td,
		body[class*='enkypt-security-account'] .fs-section th,
		body[class*='enkypt-security-pricing'] .fs-section p,
		body[class*='enkypt-security-pricing'] .fs-section label,
		body[class*='enkypt-security-pricing'] .fs-section td,
		body[class*='enkypt-security-pricing'] .fs-section th,
		body[class*='enkypt-security-contact'] .fs-section p,
		body[class*='enkypt-security-contact'] .fs-section label,
		body[class*='enkypt-security-contact'] .fs-section td,
		body[class*='enkypt-security-contact'] .fs-section th {
			color: #334155 !important;
			font-size: 13px;
			line-height: 1.6;
		}
		body[class*='enkypt-security-account'] .fs-section .button,
		body[class*='enkypt-security-account'] .fs-section .button-primary,
		body[class*='enkypt-security-account'] .fs-section .button-secondary,
		body[class*='enkypt-security-account'] .fs-section .nav-tab,
		body[class*='enkypt-security-account'] .fs-section .fs-key-value-table,
		body[class*='enkypt-security-account'] .fs-section table.wp-list-table,
		body[class*='enkypt-security-account'] .fs-section .fs-scrollable-table,
		body[class*='enkypt-security-account'] .fs-section input[type='text'],
		body[class*='enkypt-security-account'] .fs-section input[type='email'],
		body[class*='enkypt-security-account'] .fs-section input[type='search'],
		body[class*='enkypt-security-account'] .fs-section input[type='password'],
		body[class*='enkypt-security-account'] .fs-section textarea,
		body[class*='enkypt-security-account'] .fs-section select,
		body[class*='enkypt-security-pricing'] .fs-section .button,
		body[class*='enkypt-security-pricing'] .fs-section .button-primary,
		body[class*='enkypt-security-pricing'] .fs-section .button-secondary,
		body[class*='enkypt-security-pricing'] .fs-section .nav-tab,
		body[class*='enkypt-security-pricing'] .fs-section .fs-key-value-table,
		body[class*='enkypt-security-pricing'] .fs-section table.wp-list-table,
		body[class*='enkypt-security-pricing'] .fs-section .fs-scrollable-table,
		body[class*='enkypt-security-pricing'] .fs-section input[type='text'],
		body[class*='enkypt-security-pricing'] .fs-section input[type='email'],
		body[class*='enkypt-security-pricing'] .fs-section input[type='search'],
		body[class*='enkypt-security-pricing'] .fs-section input[type='password'],
		body[class*='enkypt-security-pricing'] .fs-section textarea,
		body[class*='enkypt-security-pricing'] .fs-section select,
		body[class*='enkypt-security-contact'] .fs-section .button,
		body[class*='enkypt-security-contact'] .fs-section .button-primary,
		body[class*='enkypt-security-contact'] .fs-section .button-secondary,
		body[class*='enkypt-security-contact'] .fs-section .nav-tab,
		body[class*='enkypt-security-contact'] .fs-section .fs-key-value-table,
		body[class*='enkypt-security-contact'] .fs-section table.wp-list-table,
		body[class*='enkypt-security-contact'] .fs-section .fs-scrollable-table,
		body[class*='enkypt-security-contact'] .fs-section input[type='text'],
		body[class*='enkypt-security-contact'] .fs-section input[type='email'],
		body[class*='enkypt-security-contact'] .fs-section input[type='search'],
		body[class*='enkypt-security-contact'] .fs-section input[type='password'],
		body[class*='enkypt-security-contact'] .fs-section textarea,
		body[class*='enkypt-security-contact'] .fs-section select {
			border-radius: 10px !important;
		}
		";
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
		);

		if ( in_array( $hook_suffix, $plugin_pages, true ) ) {
			return true;
		}
		return false;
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
		$freemius     = $this->get_freemius_data();

		return array(
			'restRoot'    => rest_url(),
			'apiUrl'      => rest_url( 'enkypt/v1' ),
			'nonce'       => wp_create_nonce( 'wp_rest' ),
			'pluginUrl'   => ENKYPT_PLUGIN_URL,
			'version'     => ENKYPT_VERSION,
			'adminUrl'    => $admin_url,
			'licenseTier' => $license_tier,
			'upgradeUrl'  => $freemius['upgradeUrl'],
			'isTrial'     => $freemius['isTrial'],
			'accountUrl'  => $freemius['accountUrl'],
			'freemius'    => $freemius,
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
	 * Resolve Freemius URLs and state for the admin UI.
	 *
	 * @return array<string, bool|string>
	 */
	private function get_freemius_data(): array {
		$fallback_upgrade_url = is_network_admin()
			? network_admin_url( 'admin.php?page=enkypt-security-pricing' )
			: admin_url( 'admin.php?page=enkypt-security-pricing' );

		$data = array(
			'available'            => false,
			'isRegistered'         => false,
			'isAnonymous'          => false,
			'isConnected'          => false,
			'isActivationMode'     => false,
			'isNetworkRegistered'  => false,
			'isTrial'              => false,
			'connectUrl'           => '',
			'upgradeUrl'           => $fallback_upgrade_url,
			'accountUrl'           => '',
			'licenseActivationUrl' => '',
		);

		if ( ! function_exists( '\enkypt_security_fs' ) ) {
			return $data;
		}

		try {
			$fs                     = \enkypt_security_fs();
			$is_registered          = (bool) $fs->is_registered();
			$is_anonymous           = (bool) $fs->is_anonymous();
			$is_connected           = $is_registered && ! $is_anonymous;
			$is_network_registered  = is_multisite() && (bool) $fs->is_network_registered();
			$account_url            = $is_registered ? (string) $fs->get_account_url() : '';
			$license_activation_url = $is_registered ? (string) $fs->get_account_url( false, array( 'activate_license' => 'true' ) ) : '';
			$connect_url            = $fs->get_activation_url();
			$upgrade_url            = $fs->get_upgrade_url();

			$connect_url = is_string( $connect_url ) ? trim( $connect_url ) : '';
			$upgrade_url = is_string( $upgrade_url ) ? trim( $upgrade_url ) : '';

			if ( '' === $upgrade_url ) {
				$upgrade_url = $fallback_upgrade_url;
			}

			if ( '' === $connect_url ) {
				$connect_url = $upgrade_url;
			}

			$data = array(
				'available'            => true,
				'isRegistered'         => $is_registered,
				'isAnonymous'          => $is_anonymous,
				'isConnected'          => $is_connected,
				'isActivationMode'     => (bool) $fs->is_activation_mode( false ),
				'isNetworkRegistered'  => $is_network_registered,
				'isTrial'              => (bool) $fs->is_trial(),
				'connectUrl'           => $connect_url,
				'upgradeUrl'           => $upgrade_url,
				'accountUrl'           => $account_url,
				'licenseActivationUrl' => $license_activation_url,
			);
		} catch ( \Throwable $exception ) {
			unset( $exception );
		}

		return $data;
	}

	/**
	 * Resolve branding data for the current admin context.
	 *
	 * @return array{enabled: bool, plugin_name: string, logo_url: string, support_email: string}
	 */
	private function get_branding_data(): array {
		return array(
			'enabled'       => false,
			'plugin_name'   => 'Enkypt Security',
			'logo_url'      => '',
			'support_email' => '',
		);
	}
}
