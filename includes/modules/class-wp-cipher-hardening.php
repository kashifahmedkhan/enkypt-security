<?php
/**
 * Security hardening module
 *
 * @package WP_Cipher
 * @subpackage Modules
 * @since 2.0.0
 */

declare( strict_types=1 );

namespace WP_Cipher\Modules; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WP_Cipher_Hardening
 *
 * Provides one-click baseline hardening controls:
 * - Disable XML-RPC
 * - Hide WordPress version leakage
 * - Block common user enumeration vectors
 *
 * @since 2.0.0
 */
class WP_Cipher_Hardening {

	/**
	 * Settings keys.
	 */
	public const SETTING_ENABLED         = 'hardening_enabled';
	public const SETTING_PROFILE         = 'hardening_profile';
	public const SETTING_DISABLE_XMLRPC  = 'hardening_disable_xmlrpc';
	public const SETTING_HIDE_WP_VERSION = 'hardening_hide_wp_version';
	public const SETTING_BLOCK_USER_ENUM = 'hardening_block_user_enumeration';

	/**
	 * Register hardening hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'init', array( $this, 'maybe_block_xmlrpc_request' ), 1 );
		add_filter( 'xmlrpc_enabled', array( $this, 'filter_xmlrpc_enabled' ), PHP_INT_MAX );
		add_filter( 'xmlrpc_methods', array( $this, 'filter_xmlrpc_methods' ), PHP_INT_MAX );
		add_filter( 'the_generator', array( $this, 'filter_the_generator' ), 10, 2 );
		add_filter( 'script_loader_src', array( $this, 'filter_asset_source' ), 10, 2 );
		add_filter( 'style_loader_src', array( $this, 'filter_asset_source' ), 10, 2 );
		add_filter( 'request', array( $this, 'filter_author_enumeration_request' ) );
		add_filter( 'rest_endpoints', array( $this, 'filter_rest_endpoints' ) );
	}

	/**
	 * Enforce XML-RPC disable policy when hardening is enabled.
	 *
	 * @param bool $enabled Existing XML-RPC enabled state.
	 * @return bool Filtered XML-RPC enabled state.
	 */
	public function filter_xmlrpc_enabled( bool $enabled ): bool {
		if ( ! $this->is_control_enabled( self::SETTING_DISABLE_XMLRPC, true ) ) {
			return $enabled;
		}

		return false;
	}

	/**
	 * Remove XML-RPC methods when XML-RPC hardening is enabled.
	 *
	 * @param array<string, mixed> $methods XML-RPC methods.
	 * @return array<string, mixed> Filtered XML-RPC methods.
	 */
	public function filter_xmlrpc_methods( array $methods ): array {
		if ( ! $this->is_control_enabled( self::SETTING_DISABLE_XMLRPC, true ) ) {
			return $methods;
		}

		return array();
	}

	/**
	 * Hard-stop XML-RPC endpoint requests when XML-RPC hardening is enabled.
	 *
	 * @return void
	 */
	public function maybe_block_xmlrpc_request(): void {
		if ( ! defined( 'XMLRPC_REQUEST' ) || ! XMLRPC_REQUEST ) {
			return;
		}

		if ( ! $this->is_control_enabled( self::SETTING_DISABLE_XMLRPC, true ) ) {
			return;
		}

		if ( function_exists( 'status_header' ) ) {
			status_header( 403 );
		}

		exit;
	}

	/**
	 * Hide generator output when version hardening is enabled.
	 *
	 * @param string $generator Existing generator HTML/text.
	 * @param string $type      Generator context type.
	 * @return string Filtered generator output.
	 */
	public function filter_the_generator( string $generator, string $type = '' ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( ! $this->is_control_enabled( self::SETTING_HIDE_WP_VERSION, true ) ) {
			return $generator;
		}

		return '';
	}

	/**
	 * Strip WordPress version query parameter from script/style URLs.
	 *
	 * @param string $src    Script/style URL.
	 * @param string $handle Asset handle.
	 * @return string Filtered URL.
	 */
	public function filter_asset_source( string $src, string $handle = '' ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( '' === $src || ! $this->is_control_enabled( self::SETTING_HIDE_WP_VERSION, true ) ) {
			return $src;
		}

		return $this->remove_query_arg_compat( 'ver', $src );
	}

	/**
	 * Block common author query-var enumeration for unauthenticated frontend requests.
	 *
	 * @param array<string, mixed> $query_vars Request query vars.
	 * @return array<string, mixed> Filtered query vars.
	 */
	public function filter_author_enumeration_request( array $query_vars ): array {
		if ( ! $this->is_control_enabled( self::SETTING_BLOCK_USER_ENUM, true ) ) {
			return $query_vars;
		}

		if ( $this->is_backend_request() || $this->is_authenticated_request() ) {
			return $query_vars;
		}

		$author = $query_vars['author'] ?? null;
		if ( null === $author || absint( $author ) <= 0 ) {
			return $query_vars;
		}

		unset( $query_vars['author'] );
		$query_vars['error'] = '404';

		return $query_vars;
	}

	/**
	 * Hide public REST user endpoints to reduce user enumeration.
	 *
	 * @param array<string, mixed> $endpoints Registered REST endpoints.
	 * @return array<string, mixed> Filtered endpoints.
	 */
	public function filter_rest_endpoints( array $endpoints ): array {
		if ( ! $this->is_control_enabled( self::SETTING_BLOCK_USER_ENUM, true ) ) {
			return $endpoints;
		}

		if ( $this->is_authenticated_request() ) {
			return $endpoints;
		}

		unset( $endpoints['/wp/v2/users'] );
		unset( $endpoints['/wp/v2/users/(?P<id>[\\d]+)'] );
		unset( $endpoints['/wp/v2/users/me'] );

		return $endpoints;
	}

	/**
	 * Return default hardening settings.
	 *
	 * @return array<string, mixed> Hardening defaults.
	 */
	public static function get_default_settings(): array {
		return array(
			self::SETTING_ENABLED         => false,
			self::SETTING_PROFILE         => 'baseline',
			self::SETTING_DISABLE_XMLRPC  => true,
			self::SETTING_HIDE_WP_VERSION => true,
			self::SETTING_BLOCK_USER_ENUM => true,
		);
	}

	/**
	 * Apply one-click baseline profile values.
	 *
	 * @param array<string, mixed> $settings Existing setting values.
	 * @param bool                 $enabled  Toggle state.
	 * @return array<string, mixed> Updated setting values.
	 */
	public static function apply_one_click_profile( array $settings, bool $enabled ): array {
		$settings[ self::SETTING_ENABLED ]         = $enabled;
		$settings[ self::SETTING_PROFILE ]         = 'baseline';
		$settings[ self::SETTING_DISABLE_XMLRPC ]  = $enabled;
		$settings[ self::SETTING_HIDE_WP_VERSION ] = $enabled;
		$settings[ self::SETTING_BLOCK_USER_ENUM ] = $enabled;

		return $settings;
	}

	/**
	 * Determine whether a specific hardening control is active.
	 *
	 * @param string $setting_key Setting key.
	 * @param bool   $fallback    Fallback value when setting is missing.
	 * @return bool True when the control is active.
	 */
	private function is_control_enabled( string $setting_key, bool $fallback ): bool {
		$settings = $this->get_settings();
		if ( empty( $settings[ self::SETTING_ENABLED ] ) ) {
			return false;
		}

		if ( ! array_key_exists( $setting_key, $settings ) ) {
			return $fallback;
		}

		return (bool) $settings[ $setting_key ];
	}

	/**
	 * Read plugin settings safely.
	 *
	 * @return array<string, mixed> Settings array.
	 */
	private function get_settings(): array {
		$settings = get_option( 'wpcipher_settings', array() );
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		if ( ! is_multisite() ) {
			return $settings;
		}

		$network_settings = get_site_option( 'wpcipher_network_settings', array() );
		if ( ! is_array( $network_settings ) ) {
			$network_settings = array();
		}

		$site_enabled    = ! empty( $settings[ self::SETTING_ENABLED ] );
		$network_enabled = ! empty( $network_settings[ self::SETTING_ENABLED ] );

		if ( ! $network_enabled ) {
			return $settings;
		}

		$settings[ self::SETTING_ENABLED ] = $site_enabled || $network_enabled;

		$control_keys = array(
			self::SETTING_DISABLE_XMLRPC,
			self::SETTING_HIDE_WP_VERSION,
			self::SETTING_BLOCK_USER_ENUM,
		);

		foreach ( $control_keys as $control_key ) {
			$site_control_enabled     = ! empty( $settings[ $control_key ] );
			$network_control_enabled  = ! empty( $network_settings[ $control_key ] );
			$settings[ $control_key ] = $site_control_enabled || $network_control_enabled;
		}

		if ( empty( $settings[ self::SETTING_PROFILE ] ) && ! empty( $network_settings[ self::SETTING_PROFILE ] ) ) {
			$settings[ self::SETTING_PROFILE ] = sanitize_key( (string) $network_settings[ self::SETTING_PROFILE ] );
		}

		return $settings;
	}

	/**
	 * Determine if current request is an authenticated user context.
	 *
	 * @return bool True when user is logged in.
	 */
	private function is_authenticated_request(): bool {
		return function_exists( 'is_user_logged_in' ) && is_user_logged_in();
	}

	/**
	 * Determine if current request is inside wp-admin.
	 *
	 * @return bool True when request is admin.
	 */
	private function is_backend_request(): bool {
		return function_exists( 'is_admin' ) && is_admin();
	}

	/**
	 * Remove a query arg from a URL, with fallback when helper is unavailable.
	 *
	 * @param string $key Query key to remove.
	 * @param string $url URL to mutate.
	 * @return string URL without the query key.
	 */
	private function remove_query_arg_compat( string $key, string $url ): string {
		if ( function_exists( 'remove_query_arg' ) ) {
			return (string) remove_query_arg( $key, $url );
		}

		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || empty( $parts['query'] ) ) {
			return $url;
		}

		parse_str( (string) $parts['query'], $query_params );
		unset( $query_params[ $key ] );

		$rebuilt = '';
		if ( isset( $parts['scheme'] ) ) {
			$rebuilt .= $parts['scheme'] . '://';
		}
		if ( isset( $parts['user'] ) ) {
			$rebuilt .= $parts['user'];
			if ( isset( $parts['pass'] ) ) {
				$rebuilt .= ':' . $parts['pass'];
			}
			$rebuilt .= '@';
		}
		if ( isset( $parts['host'] ) ) {
			$rebuilt .= $parts['host'];
		}
		if ( isset( $parts['port'] ) ) {
			$rebuilt .= ':' . $parts['port'];
		}
		if ( isset( $parts['path'] ) ) {
			$rebuilt .= $parts['path'];
		}

		$query = http_build_query( $query_params );
		if ( '' !== $query ) {
			$rebuilt .= '?' . $query;
		}
		if ( isset( $parts['fragment'] ) ) {
			$rebuilt .= '#' . $parts['fragment'];
		}

		return '' !== $rebuilt ? $rebuilt : $url;
	}
}
