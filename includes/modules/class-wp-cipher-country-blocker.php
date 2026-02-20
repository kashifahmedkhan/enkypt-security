<?php
/**
 * Country Blocking module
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

use GeoIp2\Database\Reader;
use WP_Cipher\Utils\WP_Cipher_Logger;

/**
 * Class WP_Cipher_Country_Blocker
 *
 * Blocks or allows requests based on the visitor's country using the
 * MaxMind GeoLite2-Country database (MMDB format).
 *
 * Two modes:
 *  - 'block'  — deny access from countries in the `blocked_countries` list.
 *  - 'allow'  — deny access from every country NOT in `allowed_countries`.
 *
 * Requires the GeoLite2-Country.mmdb file to be placed at:
 *   {plugin_dir}/data/geoip/GeoLite2-Country.mmdb
 *
 * Download free from: https://dev.maxmind.com/geoip/geolite2-free-geolocation-data
 *
 * @since 2.0.0
 */
class WP_Cipher_Country_Blocker {

	/**
	 * Path to the MaxMind GeoLite2-Country database.
	 */
	const DB_PATH = WPCIPHER_PLUGIN_DIR . 'data/geoip/GeoLite2-Country.mmdb';

	/**
	 * Option key for block-stats counter.
	 */
	const STATS_OPTION = 'wpcipher_country_block_stats';

	// -------------------------------------------------------------------------
	// Hooks
	// -------------------------------------------------------------------------

	/**
	 * Register WordPress hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		$this->ensure_geoip_dir();
		add_action( 'init', array( $this, 'inspect_request' ), 2 );
	}

	/**
	 * Ensure the GeoIP data directory exists with protective files.
	 *
	 * @return void
	 */
	private function ensure_geoip_dir(): void {
		$dir = WPCIPHER_PLUGIN_DIR . 'data/geoip/';

		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}

		if ( ! file_exists( $dir . 'index.php' ) ) {
			file_put_contents( $dir . 'index.php', '<?php // Silence is golden.' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
	}

	/**
	 * Inspect the current request and block if the visitor's country is restricted.
	 *
	 * @return void
	 */
	public function inspect_request(): void {
		$settings = get_option( 'wpcipher_settings', array() );

		if ( empty( $settings['country_blocking_enabled'] ) ) {
			return;
		}

		// Skip REST API / admin AJAX for admins.
		if ( ( defined( 'DOING_AJAX' ) && DOING_AJAX && current_user_can( 'manage_options' ) )
			|| ( defined( 'REST_REQUEST' ) && REST_REQUEST && current_user_can( 'manage_options' ) )
		) {
			return;
		}

		// Skip WP-CLI.
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return;
		}

		$ip           = $this->get_client_ip();
		$country_code = $this->get_country_code( $ip );

		if ( null === $country_code ) {
			return; // DB unavailable or IP unresolvable — fail open.
		}

		$mode = $settings['country_blocking_mode'] ?? 'block';

		if ( 'block' === $mode ) {
			$blocked = (array) ( $settings['blocked_countries'] ?? array() );
			if ( in_array( $country_code, $blocked, true ) ) {
				$this->block_request( $ip, $country_code );
			}
		} else {
			// 'allow' mode — block everything not in the allow list.
			$allowed = (array) ( $settings['allowed_countries'] ?? array() );
			if ( ! empty( $allowed ) && ! in_array( $country_code, $allowed, true ) ) {
				$this->block_request( $ip, $country_code );
			}
		}
	}

	// -------------------------------------------------------------------------
	// Public static API
	// -------------------------------------------------------------------------

	/**
	 * Check whether the GeoIP database file exists.
	 *
	 * @return bool True if the database is present and readable.
	 */
	public static function has_database(): bool {
		return file_exists( self::DB_PATH ) && is_readable( self::DB_PATH );
	}

	/**
	 * Return aggregated block statistics stored in the DB stats option.
	 *
	 * @return array{total: int, by_country: array<string, int>} Stats.
	 */
	public static function get_stats(): array {
		$stats = get_option( self::STATS_OPTION, array() );

		return array(
			'total'      => (int) ( $stats['total'] ?? 0 ),
			'by_country' => is_array( $stats['by_country'] ?? null ) ? $stats['by_country'] : array(),
		);
	}

	/**
	 * Load the full countries list from data/countries.json.
	 *
	 * @return array<array{code: string, name: string}> Country list.
	 */
	public static function get_countries(): array {
		$file = WPCIPHER_PLUGIN_DIR . 'data/countries.json';

		if ( ! file_exists( $file ) ) {
			return array();
		}

		$json = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$data = json_decode( $json, true );

		return is_array( $data['countries'] ?? null ) ? $data['countries'] : array();
	}

	// -------------------------------------------------------------------------
	// Private helpers
	// -------------------------------------------------------------------------

	/**
	 * Look up the ISO 3166-1 alpha-2 country code for a given IP.
	 *
	 * Returns null if the database is unavailable or the IP is unresolvable.
	 *
	 * @param string $ip IPv4 or IPv6 address.
	 * @return string|null Two-letter country code, or null on failure.
	 */
	private function get_country_code( string $ip ): ?string {
		if ( ! self::has_database() ) {
			return null;
		}

		// Skip private / loopback addresses.
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) === false ) {
			return null;
		}

		try {
			$reader = new Reader( self::DB_PATH );
			$record = $reader->country( $ip );
			$reader->close();

			if ( empty( $record->country->isoCode ) ) {
				return null;
			}

			return (string) $record->country->isoCode;
		} catch ( \Throwable $e ) {
			return null;
		}
	}

	/**
	 * Get the real client IP, respecting Cloudflare and common proxy headers.
	 *
	 * @return string Client IP address.
	 */
	private function get_client_ip(): string {
		$remote_addr = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );

		if ( $this->should_trust_forwarded_headers( $remote_addr ) ) {
			foreach ( array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP' ) as $header ) {
				if ( empty( $_SERVER[ $header ] ) ) {
					continue;
				}

				$ip = trim( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) ) )[0] );
				if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
					return $ip;
				}
			}
		}

		if ( filter_var( $remote_addr, FILTER_VALIDATE_IP ) ) {
			return $remote_addr;
		}

		return '127.0.0.1';
	}

	/**
	 * Determine whether proxy-forwarded headers should be trusted.
	 *
	 * @param string $remote_addr Direct remote address.
	 * @return bool True when REMOTE_ADDR is private/reserved.
	 */
	private function should_trust_forwarded_headers( string $remote_addr ): bool {
		if ( ! filter_var( $remote_addr, FILTER_VALIDATE_IP ) ) {
			return false;
		}

		return false === filter_var(
			$remote_addr,
			FILTER_VALIDATE_IP,
			FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
		);
	}

	/**
	 * Block the current request with a 403 response and record the event.
	 *
	 * @param string $ip           Visitor IP.
	 * @param string $country_code ISO country code.
	 * @return never
	 */
	private function block_request( string $ip, string $country_code ): void {
		// Update stats.
		$stats = get_option(
			self::STATS_OPTION,
			array(
				'total'      => 0,
				'by_country' => array(),
			)
		);
		++$stats['total'];
		$stats['by_country'][ $country_code ] = ( $stats['by_country'][ $country_code ] ?? 0 ) + 1;
		update_option( self::STATS_OPTION, $stats, false );

		// Log the event.
		WP_Cipher_Logger::log(
			'country_blocked',
			sprintf( 'Request blocked from country %s (IP: %s)', $country_code, $ip ),
			'warning',
			array(
				'country' => $country_code,
				'ip'      => $ip,
			)
		);

		status_header( 403 );
		nocache_headers();
		wp_die(
			esc_html__( 'Access from your country is restricted.', 'wp-cipher' ),
			esc_html__( 'Access Denied', 'wp-cipher' ),
			array( 'response' => 403 )
		);
	}
}
