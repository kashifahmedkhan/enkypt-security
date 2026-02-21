<?php
/**
 * Security hardening module
 *
 * @package CipherWiz
 * @subpackage Modules
 * @since 1.0.0
 */

declare( strict_types=1 );

namespace CipherWiz\Modules; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CipherWiz_Hardening
 *
 * Provides hardening controls:
 * - One-click baseline mode (all tiers)
 * - Advanced policy mode (Growth/Scale)
 *
 * @since 1.0.0
 */
class CipherWiz_Hardening {

	/**
	 * Settings keys.
	 */
	public const SETTING_ENABLED                    = 'hardening_enabled';
	public const SETTING_PROFILE                    = 'hardening_profile';
	public const SETTING_DISABLE_XMLRPC             = 'hardening_disable_xmlrpc';
	public const SETTING_HIDE_WP_VERSION            = 'hardening_hide_wp_version';
	public const SETTING_BLOCK_USER_ENUM            = 'hardening_block_user_enumeration';
	public const SETTING_XMLRPC_POLICY              = 'hardening_xmlrpc_policy';
	public const SETTING_ENUM_BLOCK_QUERY_PARAM     = 'hardening_enum_block_query_param';
	public const SETTING_ENUM_BLOCK_AUTHOR_ARCHIVE  = 'hardening_enum_block_author_archive';
	public const SETTING_ENUM_REST_USERS_POLICY     = 'hardening_enum_rest_users_policy';
	public const SETTING_EXCEPTION_IP_ALLOWLIST     = 'hardening_exception_ip_allowlist';
	public const SETTING_EXCEPTION_ROUTE_ALLOWLIST  = 'hardening_exception_route_allowlist';
	public const SETTING_EXCEPTION_PLUGIN_ALLOWLIST = 'hardening_exception_plugin_allowlist';
	public const SETTING_EXCEPTION_BYPASS_UNTIL     = 'hardening_exception_bypass_until';
	public const SETTING_ADVANCED_OVERRIDE          = 'hardening_advanced_override';

	/**
	 * XML-RPC policy values.
	 */
	private const XMLRPC_POLICY_DISABLED       = 'disabled';
	private const XMLRPC_POLICY_ALLOW_JETPACK  = 'allow_jetpack';
	private const XMLRPC_POLICY_ALLOWLIST_ONLY = 'allowlist_only';
	private const XMLRPC_POLICY_ALLOW          = 'allow';

	/**
	 * REST users policy values.
	 */
	private const REST_USERS_POLICY_HIDE_ALL       = 'hide_all';
	private const REST_USERS_POLICY_HIDE_DIRECTORY = 'hide_directory';
	private const REST_USERS_POLICY_ALLOW          = 'allow';

	/**
	 * Cached settings.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $cached_settings = null;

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
	 * Enforce XML-RPC policy.
	 *
	 * @param bool $enabled Existing XML-RPC enabled state.
	 * @return bool Filtered XML-RPC enabled state.
	 */
	public function filter_xmlrpc_enabled( bool $enabled ): bool {
		$decision = $this->resolve_xmlrpc_access_decision();
		return $decision['allow'] ? $enabled : false;
	}

	/**
	 * Remove XML-RPC methods when policy blocks access.
	 *
	 * @param array<string, mixed> $methods XML-RPC methods.
	 * @return array<string, mixed> Filtered XML-RPC methods.
	 */
	public function filter_xmlrpc_methods( array $methods ): array {
		$decision = $this->resolve_xmlrpc_access_decision();
		return $decision['allow'] ? $methods : array();
	}

	/**
	 * Hard-stop XML-RPC endpoint requests when policy blocks access.
	 *
	 * @return void
	 */
	public function maybe_block_xmlrpc_request(): void {
		if ( ! defined( 'XMLRPC_REQUEST' ) || ! XMLRPC_REQUEST ) {
			return;
		}

		$decision = $this->resolve_xmlrpc_access_decision();
		if ( $decision['allow'] ) {
			if ( ! empty( $decision['override'] ) ) {
				$this->log_policy_event(
					'hardening_policy_override',
					__( 'XML-RPC policy bypassed by advanced exception.', 'cipherwiz' ),
					'info',
					array(
						'policy'   => $decision['policy'],
						'override' => $decision['reason'],
					)
				);
			}
			return;
		}

		$this->log_policy_event(
			'hardening_policy_block',
			__( 'XML-RPC request blocked by hardening policy.', 'cipherwiz' ),
			'warning',
			array(
				'policy' => $decision['policy'],
				'reason' => $decision['reason'],
			)
		);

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
	 * Block user enumeration vectors based on configured policy.
	 *
	 * @param array<string, mixed> $query_vars Request query vars.
	 * @return array<string, mixed> Filtered query vars.
	 */
	public function filter_author_enumeration_request( array $query_vars ): array {
		$settings = $this->get_settings();
		if ( empty( $settings[ self::SETTING_ENABLED ] ) ) {
			return $query_vars;
		}

		if ( $this->is_backend_request() || $this->is_authenticated_request() ) {
			return $query_vars;
		}

		if ( ! $this->is_user_enumeration_protection_enabled( $settings ) ) {
			return $query_vars;
		}

		$override_reason = '';
		if ( $this->is_request_bypassed( $settings, $override_reason ) ) {
			$this->log_policy_event(
				'hardening_policy_override',
				__( 'User-enumeration policy bypassed by advanced exception.', 'cipherwiz' ),
				'info',
				array(
					'vector'   => 'author_request',
					'override' => $override_reason,
				)
			);
			return $query_vars;
		}

		$block_query_param    = $this->is_query_param_block_enabled( $settings );
		$block_author_archive = $this->is_author_archive_block_enabled( $settings );

		$blocked = false;
		$vector  = '';

		$author = $query_vars['author'] ?? null;
		if ( $block_query_param && null !== $author && absint( (string) $author ) > 0 ) {
			unset( $query_vars['author'] );
			$blocked = true;
			$vector  = 'query_param';
		}

		$author_name = isset( $query_vars['author_name'] ) ? (string) $query_vars['author_name'] : '';
		if ( ! $blocked && $block_author_archive && '' !== trim( $author_name ) ) {
			unset( $query_vars['author_name'] );
			$blocked = true;
			$vector  = 'author_archive';
		}

		if ( ! $blocked ) {
			return $query_vars;
		}

		$query_vars['error'] = '404';

		$this->log_policy_event(
			'hardening_policy_block',
			__( 'User-enumeration request blocked by hardening policy.', 'cipherwiz' ),
			'warning',
			array(
				'vector' => $vector,
			)
		);

		return $query_vars;
	}

	/**
	 * Hide public REST user endpoints to reduce user enumeration.
	 *
	 * @param array<string, mixed> $endpoints Registered REST endpoints.
	 * @return array<string, mixed> Filtered endpoints.
	 */
	public function filter_rest_endpoints( array $endpoints ): array {
		$settings = $this->get_settings();
		if ( empty( $settings[ self::SETTING_ENABLED ] ) ) {
			return $endpoints;
		}

		if ( $this->is_authenticated_request() ) {
			return $endpoints;
		}

		$policy = $this->get_rest_users_policy( $settings );
		if ( self::REST_USERS_POLICY_ALLOW === $policy ) {
			return $endpoints;
		}

		$override_reason = '';
		if ( $this->is_request_bypassed( $settings, $override_reason ) ) {
			$this->log_policy_event(
				'hardening_policy_override',
				__( 'REST user-enumeration policy bypassed by advanced exception.', 'cipherwiz' ),
				'info',
				array(
					'vector'   => 'rest_users',
					'override' => $override_reason,
				)
			);
			return $endpoints;
		}

		unset( $endpoints['/wp/v2/users'] );

		if ( self::REST_USERS_POLICY_HIDE_ALL === $policy ) {
			unset( $endpoints['/wp/v2/users/(?P<id>[\\d]+)'] );
			unset( $endpoints['/wp/v2/users/me'] );
		}

		return $endpoints;
	}

	/**
	 * Return default hardening settings.
	 *
	 * @return array<string, mixed> Hardening defaults.
	 */
	public static function get_default_settings(): array {
		return array(
			self::SETTING_ENABLED                    => false,
			self::SETTING_PROFILE                    => 'baseline',
			self::SETTING_DISABLE_XMLRPC             => true,
			self::SETTING_HIDE_WP_VERSION            => true,
			self::SETTING_BLOCK_USER_ENUM            => true,
			self::SETTING_XMLRPC_POLICY              => self::XMLRPC_POLICY_DISABLED,
			self::SETTING_ENUM_BLOCK_QUERY_PARAM     => true,
			self::SETTING_ENUM_BLOCK_AUTHOR_ARCHIVE  => false,
			self::SETTING_ENUM_REST_USERS_POLICY     => self::REST_USERS_POLICY_HIDE_ALL,
			self::SETTING_EXCEPTION_IP_ALLOWLIST     => array(),
			self::SETTING_EXCEPTION_ROUTE_ALLOWLIST  => array(),
			self::SETTING_EXCEPTION_PLUGIN_ALLOWLIST => array(),
			self::SETTING_EXCEPTION_BYPASS_UNTIL     => '',
			self::SETTING_ADVANCED_OVERRIDE          => false,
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

		if ( ! isset( $settings[ self::SETTING_XMLRPC_POLICY ] ) ) {
			$settings[ self::SETTING_XMLRPC_POLICY ] = self::XMLRPC_POLICY_DISABLED;
		}
		if ( ! isset( $settings[ self::SETTING_ENUM_BLOCK_QUERY_PARAM ] ) ) {
			$settings[ self::SETTING_ENUM_BLOCK_QUERY_PARAM ] = true;
		}
		if ( ! isset( $settings[ self::SETTING_ENUM_BLOCK_AUTHOR_ARCHIVE ] ) ) {
			$settings[ self::SETTING_ENUM_BLOCK_AUTHOR_ARCHIVE ] = false;
		}
		if ( ! isset( $settings[ self::SETTING_ENUM_REST_USERS_POLICY ] ) ) {
			$settings[ self::SETTING_ENUM_REST_USERS_POLICY ] = self::REST_USERS_POLICY_HIDE_ALL;
		}
		if ( ! isset( $settings[ self::SETTING_EXCEPTION_IP_ALLOWLIST ] ) || ! is_array( $settings[ self::SETTING_EXCEPTION_IP_ALLOWLIST ] ) ) {
			$settings[ self::SETTING_EXCEPTION_IP_ALLOWLIST ] = array();
		}
		if ( ! isset( $settings[ self::SETTING_EXCEPTION_ROUTE_ALLOWLIST ] ) || ! is_array( $settings[ self::SETTING_EXCEPTION_ROUTE_ALLOWLIST ] ) ) {
			$settings[ self::SETTING_EXCEPTION_ROUTE_ALLOWLIST ] = array();
		}
		if ( ! isset( $settings[ self::SETTING_EXCEPTION_PLUGIN_ALLOWLIST ] ) || ! is_array( $settings[ self::SETTING_EXCEPTION_PLUGIN_ALLOWLIST ] ) ) {
			$settings[ self::SETTING_EXCEPTION_PLUGIN_ALLOWLIST ] = array();
		}
		if ( ! isset( $settings[ self::SETTING_EXCEPTION_BYPASS_UNTIL ] ) ) {
			$settings[ self::SETTING_EXCEPTION_BYPASS_UNTIL ] = '';
		}
		if ( ! isset( $settings[ self::SETTING_ADVANCED_OVERRIDE ] ) ) {
			$settings[ self::SETTING_ADVANCED_OVERRIDE ] = false;
		}

		return $settings;
	}

	/**
	 * Resolve XML-RPC access decision with deterministic precedence.
	 *
	 * Precedence:
	 * 1) Global hardening disabled => allow.
	 * 2) Temporary bypass / allowlists => allow.
	 * 3) XML-RPC policy mode => allow/deny.
	 *
	 * @return array{allow: bool, reason: string, policy: string, override: bool}
	 */
	private function resolve_xmlrpc_access_decision(): array {
		$settings = $this->get_settings();
		if ( empty( $settings[ self::SETTING_ENABLED ] ) ) {
			return array(
				'allow'    => true,
				'reason'   => 'hardening_disabled',
				'policy'   => self::XMLRPC_POLICY_ALLOW,
				'override' => false,
			);
		}

		$override_reason = '';
		if ( $this->is_request_bypassed( $settings, $override_reason ) ) {
			return array(
				'allow'    => true,
				'reason'   => $override_reason,
				'policy'   => $this->get_xmlrpc_policy( $settings ),
				'override' => true,
			);
		}

		$policy = $this->get_xmlrpc_policy( $settings );

		if ( self::XMLRPC_POLICY_ALLOW === $policy ) {
			return array(
				'allow'    => true,
				'reason'   => 'policy_allows_xmlrpc',
				'policy'   => $policy,
				'override' => false,
			);
		}

		if ( self::XMLRPC_POLICY_ALLOW_JETPACK === $policy ) {
			$jetpack_allowed = $this->is_jetpack_xmlrpc_request();
			return array(
				'allow'    => $jetpack_allowed,
				'reason'   => $jetpack_allowed ? 'jetpack_request' : 'jetpack_required',
				'policy'   => $policy,
				'override' => false,
			);
		}

		if ( self::XMLRPC_POLICY_ALLOWLIST_ONLY === $policy ) {
			return array(
				'allow'    => false,
				'reason'   => 'allowlist_required',
				'policy'   => $policy,
				'override' => false,
			);
		}

		return array(
			'allow'    => false,
			'reason'   => 'policy_disabled',
			'policy'   => self::XMLRPC_POLICY_DISABLED,
			'override' => false,
		);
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
	 * Read effective hardening settings (site/network aware).
	 *
	 * In multisite:
	 * - Network hardening acts as default.
	 * - Scale tier can opt into per-site advanced overrides.
	 *
	 * @return array<string, mixed> Effective settings array.
	 */
	private function get_settings(): array {
		if ( null !== $this->cached_settings ) {
			return $this->cached_settings;
		}

		$site_settings = get_option( 'cipherwiz_settings', array() );
		if ( ! is_array( $site_settings ) ) {
			$site_settings = array();
		}

		if ( ! is_multisite() ) {
			$this->cached_settings = $site_settings;
			return $this->cached_settings;
		}

		$network_settings = get_site_option( 'cipherwiz_network_settings', array() );
		if ( ! is_array( $network_settings ) ) {
			$network_settings = array();
		}

		$effective_settings = $site_settings;
		$site_enabled       = ! empty( $site_settings[ self::SETTING_ENABLED ] );
		$network_enabled    = ! empty( $network_settings[ self::SETTING_ENABLED ] );

		if ( ! $network_enabled ) {
			$this->cached_settings = $effective_settings;
			return $this->cached_settings;
		}

		$effective_settings[ self::SETTING_ENABLED ] = $site_enabled || $network_enabled;

		$baseline_keys = array(
			self::SETTING_DISABLE_XMLRPC,
			self::SETTING_HIDE_WP_VERSION,
			self::SETTING_BLOCK_USER_ENUM,
		);

		foreach ( $baseline_keys as $baseline_key ) {
			$effective_settings[ $baseline_key ] = ! empty( $site_settings[ $baseline_key ] ) || ! empty( $network_settings[ $baseline_key ] );
		}

		$license_manager = new \CipherWiz\CipherWiz_License_Manager();
		$can_advanced    = $license_manager->has_feature( 'hardening_advanced_policy' );
		$is_scale        = 'scale' === $license_manager->get_tier();
		$site_override   = $is_scale && ! empty( $site_settings[ self::SETTING_ADVANCED_OVERRIDE ] );

		if ( $can_advanced && ! $site_override ) {
			foreach ( $this->get_advanced_setting_keys() as $setting_key ) {
				if ( array_key_exists( $setting_key, $network_settings ) ) {
					$effective_settings[ $setting_key ] = $network_settings[ $setting_key ];
				}
			}
		}

		if ( empty( $effective_settings[ self::SETTING_PROFILE ] ) && ! empty( $network_settings[ self::SETTING_PROFILE ] ) ) {
			$effective_settings[ self::SETTING_PROFILE ] = sanitize_key( (string) $network_settings[ self::SETTING_PROFILE ] );
		}

		$this->cached_settings = $effective_settings;
		return $this->cached_settings;
	}

	/**
	 * Get advanced setting keys that can be inherited from network scope.
	 *
	 * @return string[]
	 */
	private function get_advanced_setting_keys(): array {
		return array(
			self::SETTING_XMLRPC_POLICY,
			self::SETTING_ENUM_BLOCK_QUERY_PARAM,
			self::SETTING_ENUM_BLOCK_AUTHOR_ARCHIVE,
			self::SETTING_ENUM_REST_USERS_POLICY,
			self::SETTING_EXCEPTION_IP_ALLOWLIST,
			self::SETTING_EXCEPTION_ROUTE_ALLOWLIST,
			self::SETTING_EXCEPTION_PLUGIN_ALLOWLIST,
			self::SETTING_EXCEPTION_BYPASS_UNTIL,
		);
	}

	/**
	 * Determine if advanced policy mode is available for this site.
	 *
	 * @return bool True when current tier includes advanced policy controls.
	 */
	private function has_advanced_policy_feature(): bool {
		$license_manager = new \CipherWiz\CipherWiz_License_Manager();
		return $license_manager->has_feature( 'hardening_advanced_policy' );
	}

	/**
	 * Resolve XML-RPC policy.
	 *
	 * @param array<string, mixed> $settings Effective settings.
	 * @return string XML-RPC policy value.
	 */
	private function get_xmlrpc_policy( array $settings ): string {
		if ( ! $this->has_advanced_policy_feature() ) {
			return ! empty( $settings[ self::SETTING_DISABLE_XMLRPC ] )
				? self::XMLRPC_POLICY_DISABLED
				: self::XMLRPC_POLICY_ALLOW;
		}

		$policy = sanitize_key( (string) ( $settings[ self::SETTING_XMLRPC_POLICY ] ?? '' ) );
		if ( in_array( $policy, array( self::XMLRPC_POLICY_DISABLED, self::XMLRPC_POLICY_ALLOW_JETPACK, self::XMLRPC_POLICY_ALLOWLIST_ONLY ), true ) ) {
			return $policy;
		}

		return self::XMLRPC_POLICY_DISABLED;
	}

	/**
	 * Determine if user-enumeration controls should run.
	 *
	 * @param array<string, mixed> $settings Effective settings.
	 * @return bool
	 */
	private function is_user_enumeration_protection_enabled( array $settings ): bool {
		if ( $this->has_advanced_policy_feature() ) {
			$rest_policy = $this->get_rest_users_policy( $settings );
			return ! empty( $settings[ self::SETTING_ENUM_BLOCK_QUERY_PARAM ] )
				|| ! empty( $settings[ self::SETTING_ENUM_BLOCK_AUTHOR_ARCHIVE ] )
				|| self::REST_USERS_POLICY_ALLOW !== $rest_policy;
		}

		return ! empty( $settings[ self::SETTING_BLOCK_USER_ENUM ] );
	}

	/**
	 * Determine if query-string author enumeration blocking is enabled.
	 *
	 * @param array<string, mixed> $settings Effective settings.
	 * @return bool
	 */
	private function is_query_param_block_enabled( array $settings ): bool {
		if ( $this->has_advanced_policy_feature() ) {
			return ! empty( $settings[ self::SETTING_ENUM_BLOCK_QUERY_PARAM ] );
		}

		return ! empty( $settings[ self::SETTING_BLOCK_USER_ENUM ] );
	}

	/**
	 * Determine if author archive enumeration blocking is enabled.
	 *
	 * @param array<string, mixed> $settings Effective settings.
	 * @return bool
	 */
	private function is_author_archive_block_enabled( array $settings ): bool {
		if ( $this->has_advanced_policy_feature() ) {
			return ! empty( $settings[ self::SETTING_ENUM_BLOCK_AUTHOR_ARCHIVE ] );
		}

		return false;
	}

	/**
	 * Resolve REST users policy.
	 *
	 * @param array<string, mixed> $settings Effective settings.
	 * @return string REST policy.
	 */
	private function get_rest_users_policy( array $settings ): string {
		if ( ! $this->has_advanced_policy_feature() ) {
			return ! empty( $settings[ self::SETTING_BLOCK_USER_ENUM ] )
				? self::REST_USERS_POLICY_HIDE_ALL
				: self::REST_USERS_POLICY_ALLOW;
		}

		$policy = sanitize_key( (string) ( $settings[ self::SETTING_ENUM_REST_USERS_POLICY ] ?? '' ) );
		if ( in_array( $policy, array( self::REST_USERS_POLICY_HIDE_ALL, self::REST_USERS_POLICY_HIDE_DIRECTORY, self::REST_USERS_POLICY_ALLOW ), true ) ) {
			return $policy;
		}

		return self::REST_USERS_POLICY_HIDE_ALL;
	}

	/**
	 * Determine whether current request matches a hardening bypass rule.
	 *
	 * @param array<string, mixed> $settings        Effective settings.
	 * @param string               $override_reason Output override reason.
	 * @return bool
	 */
	private function is_request_bypassed( array $settings, string &$override_reason = '' ): bool {
		if ( $this->is_temporary_bypass_active( $settings ) ) {
			$override_reason = 'temporary_window';
			return true;
		}

		if ( $this->is_request_route_allowlisted( $settings ) ) {
			$override_reason = 'route_allowlist';
			return true;
		}

		if ( $this->is_request_ip_allowlisted( $settings ) ) {
			$override_reason = 'ip_allowlist';
			return true;
		}

		if ( $this->is_allowlisted_plugin_active( $settings ) ) {
			$override_reason = 'plugin_allowlist';
			return true;
		}

		return false;
	}

	/**
	 * Check temporary bypass window.
	 *
	 * @param array<string, mixed> $settings Effective settings.
	 * @return bool True when bypass is currently active.
	 */
	private function is_temporary_bypass_active( array $settings ): bool {
		$raw = trim( (string) ( $settings[ self::SETTING_EXCEPTION_BYPASS_UNTIL ] ?? '' ) );
		if ( '' === $raw ) {
			return false;
		}

		$until_timestamp = strtotime( $raw );
		if ( false === $until_timestamp ) {
			return false;
		}

		return $until_timestamp > time();
	}

	/**
	 * Check route allowlist match.
	 *
	 * @param array<string, mixed> $settings Effective settings.
	 * @return bool
	 */
	private function is_request_route_allowlisted( array $settings ): bool {
		$patterns = $settings[ self::SETTING_EXCEPTION_ROUTE_ALLOWLIST ] ?? array();
		if ( ! is_array( $patterns ) || empty( $patterns ) ) {
			return false;
		}

		$request_uri = $this->get_request_uri();
		if ( '' === $request_uri ) {
			return false;
		}

		foreach ( $patterns as $pattern ) {
			$pattern = trim( sanitize_text_field( (string) $pattern ) );
			if ( '' === $pattern ) {
				continue;
			}

			if ( $this->route_pattern_matches( $request_uri, $pattern ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check IP allowlist match.
	 *
	 * Supports exact IP or CIDR notation.
	 *
	 * @param array<string, mixed> $settings Effective settings.
	 * @return bool
	 */
	private function is_request_ip_allowlisted( array $settings ): bool {
		$allowlist = $settings[ self::SETTING_EXCEPTION_IP_ALLOWLIST ] ?? array();
		if ( ! is_array( $allowlist ) || empty( $allowlist ) ) {
			return false;
		}

		$request_ip = \CipherWiz\Utils\CipherWiz_Logger::get_client_ip();
		if ( ! filter_var( $request_ip, FILTER_VALIDATE_IP ) ) {
			return false;
		}

		foreach ( $allowlist as $entry ) {
			$entry = trim( sanitize_text_field( (string) $entry ) );
			if ( '' === $entry ) {
				continue;
			}

			if ( false !== strpos( $entry, '/' ) ) {
				if ( $this->is_ip_in_cidr( $request_ip, $entry ) ) {
					return true;
				}
				continue;
			}

			if ( hash_equals( $entry, $request_ip ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check whether an allowlisted plugin slug is active.
	 *
	 * @param array<string, mixed> $settings Effective settings.
	 * @return bool
	 */
	private function is_allowlisted_plugin_active( array $settings ): bool {
		$allowlisted_plugins = $settings[ self::SETTING_EXCEPTION_PLUGIN_ALLOWLIST ] ?? array();
		if ( ! is_array( $allowlisted_plugins ) || empty( $allowlisted_plugins ) ) {
			return false;
		}

		$allowlisted_plugins = array_map(
			static function ( string $slug ): string {
				return sanitize_key( trim( $slug ) );
			},
			array_map( 'strval', $allowlisted_plugins )
		);

		$active_slugs = array();

		$active_plugins = get_option( 'active_plugins', array() );
		if ( is_array( $active_plugins ) ) {
			foreach ( $active_plugins as $plugin_basename ) {
				$active_slugs[] = sanitize_key( dirname( (string) $plugin_basename ) );
			}
		}

		$network_active_plugins = get_site_option( 'active_sitewide_plugins', array() );
		if ( is_array( $network_active_plugins ) ) {
			foreach ( array_keys( $network_active_plugins ) as $plugin_basename ) {
				$active_slugs[] = sanitize_key( dirname( (string) $plugin_basename ) );
			}
		}

		foreach ( $allowlisted_plugins as $allowlisted_slug ) {
			if ( '' === $allowlisted_slug ) {
				continue;
			}
			if ( in_array( $allowlisted_slug, $active_slugs, true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Determine if request likely comes from Jetpack/WordPress.com bridge.
	 *
	 * @return bool
	 */
	private function is_jetpack_xmlrpc_request(): bool {
		$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] )
			? strtolower( sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_USER_AGENT'] ) ) )
			: '';

		if ( '' === $user_agent ) {
			return false;
		}

		return false !== strpos( $user_agent, 'jetpack' ) || false !== strpos( $user_agent, 'wordpress.com' );
	}

	/**
	 * Determine whether route pattern matches request URI.
	 *
	 * Supports wildcard suffix via *.
	 *
	 * @param string $request_uri Request URI.
	 * @param string $pattern     Allowlist pattern.
	 * @return bool
	 */
	private function route_pattern_matches( string $request_uri, string $pattern ): bool {
		if ( false !== strpos( $pattern, '*' ) ) {
			$regex = '/^' . str_replace( '\*', '.*', preg_quote( $pattern, '/' ) ) . '$/';
			return 1 === preg_match( $regex, $request_uri );
		}

		return 0 === strpos( $request_uri, $pattern );
	}

	/**
	 * Check whether an IP is inside CIDR range.
	 *
	 * @param string $ip   IP address.
	 * @param string $cidr CIDR expression (IPv4).
	 * @return bool
	 */
	private function is_ip_in_cidr( string $ip, string $cidr ): bool {
		$parts = explode( '/', $cidr );
		if ( 2 !== count( $parts ) ) {
			return false;
		}

		$subnet = trim( $parts[0] );
		$mask   = (int) trim( $parts[1] );

		$ip_long     = ip2long( $ip );
		$subnet_long = ip2long( $subnet );
		if ( false === $ip_long || false === $subnet_long ) {
			return false;
		}

		if ( $mask < 0 || $mask > 32 ) {
			return false;
		}

		$mask_long = 0 === $mask ? 0 : ~ ( ( 1 << ( 32 - $mask ) ) - 1 );

		return ( $ip_long & $mask_long ) === ( $subnet_long & $mask_long );
	}

	/**
	 * Get current request URI in a sanitized form.
	 *
	 * @return string
	 */
	private function get_request_uri(): string {
		if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
			return '';
		}

		return sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_URI'] ) );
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
	 * Record policy block/override events for auditability.
	 *
	 * @param string               $event_type  Event type.
	 * @param string               $description Event description.
	 * @param string               $severity    Event severity.
	 * @param array<string, mixed> $metadata    Optional metadata.
	 * @return void
	 */
	private function log_policy_event( string $event_type, string $description, string $severity, array $metadata = array() ): void {
		\CipherWiz\Utils\CipherWiz_Logger::log( $event_type, $description, $severity, $metadata );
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
