<?php
/**
 * Settings management
 *
 * @package WP_Cipher
 * @subpackage Admin
 * @since 2.0.0
 */

declare( strict_types=1 );

namespace WP_Cipher\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WP_Cipher_Settings
 *
 * Manages plugin settings via the WordPress Options API.
 *
 * @since 2.0.0
 */
class WP_Cipher_Settings {

	/**
	 * Option name for all plugin settings.
	 *
	 * @var string
	 */
	private string $option_name = 'wpcipher_settings';

	/**
	 * Get all settings with defaults applied.
	 *
	 * @return array<string, mixed> Plugin settings.
	 */
	public function get_all(): array {
		$saved = get_option( $this->option_name, array() );

		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return wp_parse_args( $saved, $this->get_defaults() );
	}

	/**
	 * Get a single setting value.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Default value if not set.
	 * @return mixed Setting value.
	 */
	public function get( string $key, $default = null ) {
		$settings = $this->get_all();

		if ( array_key_exists( $key, $settings ) ) {
			return $settings[ $key ];
		}

		return $default;
	}

	/**
	 * Update a single setting.
	 *
	 * @param string $key   Setting key.
	 * @param mixed  $value Setting value.
	 * @return bool True on success.
	 */
	public function update( string $key, $value ): bool {
		$settings         = $this->get_all();
		$settings[ $key ] = $value;

		return update_option( $this->option_name, $settings );
	}

	/**
	 * Update multiple settings at once.
	 *
	 * @param array<string, mixed> $values Key-value pairs to update.
	 * @return bool True on success.
	 */
	public function update_many( array $values ): bool {
		$settings = $this->get_all();

		foreach ( $values as $key => $value ) {
			$settings[ $key ] = $value;
		}

		return update_option( $this->option_name, $settings );
	}

	/**
	 * Get default settings.
	 *
	 * @return array<string, mixed> Default settings.
	 */
	public function get_defaults(): array {
		return \WP_Cipher\WP_Cipher_Activator::get_default_settings();
	}
}
