<?php
/**
 * Settings management
 *
 * @package CipherWiz
 * @subpackage Admin
 * @since 1.0.0
 */

declare( strict_types=1 );

namespace CipherWiz\Admin; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CipherWiz_Settings
 *
 * Manages plugin settings via the WordPress Options API.
 *
 * @since 1.0.0
 */
class CipherWiz_Settings {

	/**
	 * Option name for site-level settings.
	 *
	 * @var string
	 */
	private string $site_option_name = 'cipherwiz_settings';

	/**
	 * Option name for network-level settings.
	 *
	 * @var string
	 */
	private string $network_option_name = 'cipherwiz_network_settings';

	/**
	 * Get all settings with defaults applied.
	 *
	 * @param string $scope Settings scope ('site' or 'network').
	 * @return array<string, mixed> Plugin settings.
	 */
	public function get_all( string $scope = 'site' ): array {
		$saved = $this->read_settings( $scope );

		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return wp_parse_args( $saved, $this->get_defaults() );
	}

	/**
	 * Get a single setting value.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default_value Default value if not set.
	 * @param string $scope   Settings scope ('site' or 'network').
	 * @return mixed Setting value.
	 */
	public function get( string $key, $default_value = null, string $scope = 'site' ) {
		$settings = $this->get_all( $scope );

		if ( array_key_exists( $key, $settings ) ) {
			return $settings[ $key ];
		}

		return $default_value;
	}

	/**
	 * Update a single setting.
	 *
	 * @param string $key   Setting key.
	 * @param mixed  $value Setting value.
	 * @param string $scope Settings scope ('site' or 'network').
	 * @return bool True on success.
	 */
	public function update( string $key, $value, string $scope = 'site' ): bool {
		$settings         = $this->get_all( $scope );
		$settings[ $key ] = $value;

		return $this->write_settings( $settings, $scope );
	}

	/**
	 * Update multiple settings at once.
	 *
	 * @param array<string, mixed> $values Key-value pairs to update.
	 * @param string               $scope  Settings scope ('site' or 'network').
	 * @return bool True on success.
	 */
	public function update_many( array $values, string $scope = 'site' ): bool {
		$settings = $this->get_all( $scope );

		foreach ( $values as $key => $value ) {
			$settings[ $key ] = $value;
		}

		return $this->write_settings( $settings, $scope );
	}

	/**
	 * Get default settings.
	 *
	 * @return array<string, mixed> Default settings.
	 */
	public function get_defaults(): array {
		return \CipherWiz\CipherWiz_Activator::get_default_settings();
	}

	/**
	 * Resolve and sanitize a settings scope string.
	 *
	 * @param string $scope Requested scope.
	 * @return string 'site' or 'network'.
	 */
	public function normalize_scope( string $scope ): string {
		if ( 'network' === $scope && is_multisite() ) {
			return 'network';
		}

		return 'site';
	}

	/**
	 * Read settings for the requested scope.
	 *
	 * @param string $scope Settings scope.
	 * @return array<string, mixed>|mixed
	 */
	private function read_settings( string $scope ) {
		$scope = $this->normalize_scope( $scope );

		if ( 'network' === $scope ) {
			return get_site_option( $this->network_option_name, array() );
		}

		return get_option( $this->site_option_name, array() );
	}

	/**
	 * Persist settings for the requested scope.
	 *
	 * @param array<string, mixed> $settings Settings payload.
	 * @param string               $scope    Settings scope.
	 * @return bool True on success.
	 */
	private function write_settings( array $settings, string $scope ): bool {
		$scope = $this->normalize_scope( $scope );

		if ( 'network' === $scope ) {
			return update_site_option( $this->network_option_name, $settings );
		}

		return update_option( $this->site_option_name, $settings );
	}
}
