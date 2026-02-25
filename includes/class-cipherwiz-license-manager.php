<?php
/**
 * License Manager
 *
 * Handles all license operations with the LemonSqueezy API:
 * - Activation / deactivation / validation
 * - 24-hour transient caching (Task 6.2)
 * - Feature gating per tier via has_feature() (Task 6.3)
 *
 * @package CipherWiz
 */

declare( strict_types=1 );

namespace CipherWiz; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use CipherWiz\Utils\CipherWiz_Logger;

/**
 * Class CipherWiz_License_Manager
 */
class CipherWiz_License_Manager {

	/**
	 * LemonSqueezy Licenses API base URL.
	 *
	 * @var string
	 */
	private const API_BASE = 'https://api.lemonsqueezy.com/v1/licenses';

	/**
	 * Transient TTL — 24 hours.
	 *
	 * @var int
	 */
	private const CACHE_TTL = DAY_IN_SECONDS;

	/**
	 * Transient key prefix (appended with md5 of license key).
	 *
	 * @var string
	 */
	private const CACHE_PREFIX = 'cipherwiz_license_cache_';

	/**
	 * Features available per tier.
	 *
	 * Entries are cumulative — each tier includes all features below it.
	 *
	 * @var array<string, string[]>
	 */
	private const TIER_FEATURES = array(
		'starter' => array(
			'health_score',
			'basic_login_protection',
			'activity_log',
			'file_integrity',
		),
		'growth'  => array(
			'health_score',
			'basic_login_protection',
			'activity_log',
			'file_integrity',
			'hardening_advanced_policy',
			'malware_scanner',
			'waf',
			'vulnerability_scanner',
			'country_blocking',
			'2fa',
			'reports',
			'multisite_dashboard',
			'priority_support',
		),
		'scale'   => array(
			'health_score',
			'basic_login_protection',
			'activity_log',
			'file_integrity',
			'hardening_advanced_policy',
			'malware_scanner',
			'waf',
			'vulnerability_scanner',
			'country_blocking',
			'2fa',
			'reports',
			'white_label',
			'multisite_dashboard',
			'priority_support',
		),
	);

	/**
	 * Supported multisite subsite limits per tier.
	 *
	 * @var array<string, int>
	 */
	private const MULTISITE_LIMITS = array(
		'starter' => 0,
		'growth'  => 5,
		'scale'   => 25,
	);

	// =========================================================================
	// Public API
	// =========================================================================

	/**
	 * Activate a license key with LemonSqueezy.
	 *
	 * Stores key, instance ID, tier, and status in WordPress options.
	 * Busts any existing cache for this key.
	 *
	 * @param string $license_key The license key to activate.
	 * @return array{success: bool, message: string, data: array|null}
	 */
	public function activate( string $license_key ): array {
		$license_key = sanitize_text_field( trim( $license_key ) );

		if ( empty( $license_key ) ) {
			return $this->error( __( 'License key cannot be empty.', 'cipherwiz' ) );
		}

		$response = $this->api_request(
			'activate',
			array(
				'license_key'   => $license_key,
				'instance_name' => home_url(),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $this->error( $response->get_error_message() );
		}

		if ( empty( $response['activated'] ) ) {
			$msg = isset( $response['error'] ) ? (string) $response['error'] : '';
			return $this->error(
				'' !== $msg ? $msg : __( 'License activation failed. Please check your key and try again.', 'cipherwiz' )
			);
		}

		$lk   = isset( $response['license_key'] ) && is_array( $response['license_key'] ) ? $response['license_key'] : array();
		$inst = isset( $response['instance'] ) && is_array( $response['instance'] ) ? $response['instance'] : array();
		$meta = isset( $response['meta'] ) && is_array( $response['meta'] ) ? $response['meta'] : array();

		$tier             = $this->resolve_tier( $meta );
		$status           = isset( $lk['status'] ) ? (string) $lk['status'] : 'active';
		$expires_at       = isset( $lk['expires_at'] ) ? (string) $lk['expires_at'] : null;
		$activations      = isset( $lk['activation_usage'] ) ? (int) $lk['activation_usage'] : 1;
		$activation_limit = isset( $lk['activation_limit'] ) ? (int) $lk['activation_limit'] : 1;
		$instance_id      = isset( $inst['id'] ) ? (string) $inst['id'] : '';

		$this->persist_license(
			array(
				'key'              => $license_key,
				'instance_id'      => $instance_id,
				'tier'             => $tier,
				'status'           => $status,
				'expires_at'       => $expires_at,
				'activations'      => $activations,
				'activation_limit' => $activation_limit,
			)
		);

		CipherWiz_Logger::log(
			'license_activate',
			sprintf(
				/* translators: %s: license tier */
				__( 'License activated successfully. Tier: %s', 'cipherwiz' ),
				$tier
			),
			'info'
		);

		return array(
			'success' => true,
			'message' => __( 'License activated successfully.', 'cipherwiz' ),
			'data'    => array(
				'tier'             => $tier,
				'status'           => $status,
				'expires_at'       => $expires_at,
				'activations'      => $activations,
				'activation_limit' => $activation_limit,
			),
		);
	}

	/**
	 * Deactivate the currently stored license.
	 *
	 * Makes a best-effort API call to LemonSqueezy, then clears all local data
	 * regardless of API outcome.
	 *
	 * @return array{success: bool, message: string}
	 */
	public function deactivate(): array {
		$license_key = (string) get_option( 'cipherwiz_license_key', '' );
		$instance_id = (string) get_option( 'cipherwiz_license_instance_id', '' );

		if ( empty( $license_key ) ) {
			$this->clear_license();
			return array(
				'success' => true,
				'message' => __( 'No active license found.', 'cipherwiz' ),
			);
		}

		// Best-effort API call — we clear local data regardless of outcome.
		if ( ! empty( $instance_id ) ) {
			$this->api_request(
				'deactivate',
				array(
					'license_key' => $license_key,
					'instance_id' => $instance_id,
				)
			);
		}

		$this->clear_license();

		CipherWiz_Logger::log(
			'license_deactivate',
			__( 'License deactivated.', 'cipherwiz' ),
			'info'
		);

		return array(
			'success' => true,
			'message' => __( 'License deactivated successfully.', 'cipherwiz' ),
		);
	}

	/**
	 * Validate the currently stored license against LemonSqueezy.
	 *
	 * Results are cached for 24 hours (Task 6.2).
	 *
	 * @return array{valid: bool, tier: string, status: string, expires_at: string|null}
	 */
	public function validate(): array {
		$license_key = (string) get_option( 'cipherwiz_license_key', '' );
		$instance_id = (string) get_option( 'cipherwiz_license_instance_id', '' );

		if ( empty( $license_key ) || empty( $instance_id ) ) {
			return array(
				'valid'      => false,
				'tier'       => 'starter',
				'status'     => 'inactive',
				'expires_at' => null,
			);
		}

		// Check transient cache (24-hour TTL).
		$cache_key = self::CACHE_PREFIX . md5( $license_key );
		$cached    = get_transient( $cache_key );

		if ( false !== $cached && is_array( $cached ) ) {
			return $cached;
		}

		$response = $this->api_request(
			'validate',
			array(
				'license_key' => $license_key,
				'instance_id' => $instance_id,
			)
		);

		if ( is_wp_error( $response ) || empty( $response['valid'] ) ) {
			$result = array(
				'valid'      => false,
				'tier'       => 'starter',
				'status'     => 'inactive',
				'expires_at' => null,
			);
		} else {
			$lk     = isset( $response['license_key'] ) && is_array( $response['license_key'] ) ? $response['license_key'] : array();
			$meta   = isset( $response['meta'] ) && is_array( $response['meta'] ) ? $response['meta'] : array();
			$result = array(
				'valid'      => true,
				'tier'       => $this->resolve_tier( $meta ),
				'status'     => isset( $lk['status'] ) ? (string) $lk['status'] : 'active',
				'expires_at' => isset( $lk['expires_at'] ) ? (string) $lk['expires_at'] : null,
			);

			// Refresh stored tier if it changed.
			update_option( 'cipherwiz_license_tier', $result['tier'] );
		}

		// Cache for 24 hours.
		set_transient( $cache_key, $result, self::CACHE_TTL );

		return $result;
	}

	/**
	 * Get the current license status from stored WordPress options.
	 *
	 * This does NOT make a network request. Use validate() for a live check.
	 *
	 * @return array{
	 *   has_license: bool,
	 *   tier: string,
	 *   status: string,
	 *   key_masked: string,
	 *   expires_at: string|null,
	 *   activations: int,
	 *   activation_limit: int
	 * }
	 */
	public function get_status(): array {
		$license_key      = (string) get_option( 'cipherwiz_license_key', '' );
		$tier             = $this->get_tier();
		$status           = (string) get_option( 'cipherwiz_license_status', 'inactive' );
		$expires_at       = get_option( 'cipherwiz_license_expires', null );
		$activations      = (int) get_option( 'cipherwiz_license_activations', 0 );
		$activation_limit = (int) get_option( 'cipherwiz_license_activation_limit', 1 );

		$has_license = ! empty( $license_key );

		return array(
			'has_license'      => $has_license,
			'tier'             => $tier,
			'status'           => $status,
			'key_masked'       => $has_license ? $this->mask_key( $license_key ) : '',
			'expires_at'       => ! empty( $expires_at ) ? $expires_at : null,
			'activations'      => $activations,
			'activation_limit' => $activation_limit,
		);
	}

	/**
	 * Check whether the current license tier includes a specific feature.
	 *
	 * @param string $feature Feature slug (e.g. 'malware_scanner', 'waf', '2fa').
	 * @return bool
	 */
	public function has_feature( string $feature ): bool {
		$tier     = $this->get_tier();
		$features = self::TIER_FEATURES[ $tier ] ?? self::TIER_FEATURES['starter'];

		return in_array( $feature, $features, true );
	}

	/**
	 * Get the current resolved license tier.
	 *
	 * @return string 'starter' | 'growth' | 'scale'
	 */
	public function get_tier(): string {
		$tier = (string) get_option( 'cipherwiz_license_tier', 'starter' );
		if ( ! in_array( $tier, array( 'starter', 'growth', 'scale' ), true ) ) {
			return 'starter';
		}

		// Starter tier always remains available.
		if ( 'starter' === $tier ) {
			return 'starter';
		}

		$status      = (string) get_option( 'cipherwiz_license_status', 'inactive' );
		$license_key = (string) get_option( 'cipherwiz_license_key', '' );

		// Harden against option-only tier tampering: paid tiers require active status + key.
		if ( 'active' !== $status || '' === $license_key ) {
			return 'starter';
		}

		return $tier;
	}

	/**
	 * Get the maximum number of subsites supported for the current tier.
	 *
	 * @return int Limit value.
	 */
	public function get_multisite_limit(): int {
		$tier = $this->get_tier();
		return self::MULTISITE_LIMITS[ $tier ] ?? 0;
	}

	/**
	 * Validate whether the current network is within the license subsite limit.
	 *
	 * @return true|\WP_Error True when allowed, WP_Error when the limit is exceeded.
	 */
	public function check_multisite_limit() {
		if ( ! is_multisite() ) {
			return true;
		}

		$tier  = $this->get_tier();
		$limit = $this->get_multisite_limit();

		if ( $limit <= 0 ) {
			return new \WP_Error(
				'cipherwiz_multisite_not_available',
				__( 'Multi-site management requires a Growth or Scale plan.', 'cipherwiz' )
			);
		}

		$subsite_count = count(
			get_sites(
				array(
					'fields' => 'ids',
					'number' => 0,
				)
			)
		);

		if ( $subsite_count > $limit ) {
			return new \WP_Error(
				'cipherwiz_multisite_limit_exceeded',
				sprintf(
					/* translators: 1: plan name, 2: site limit, 3: current subsite count */
					__(
						'Your %1$s plan supports up to %2$d subsites. You currently have %3$d subsites.',
						'cipherwiz'
					),
					ucfirst( $tier ),
					$limit,
					$subsite_count
				)
			);
		}

		return true;
	}

	// =========================================================================
	// Private helpers
	// =========================================================================

	/**
	 * Make a POST request to the LemonSqueezy Licenses API.
	 *
	 * @param string               $action API action: 'activate', 'deactivate', or 'validate'.
	 * @param array<string, mixed> $body   Request body parameters.
	 * @return array|\WP_Error Decoded JSON array or WP_Error on failure.
	 */
	private function api_request( string $action, array $body ) {
		$url = self::API_BASE . '/' . $action;

		$response = wp_remote_post(
			$url,
			array(
				'body'    => $body,
				'timeout' => 15,
				'headers' => array(
					'Accept' => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$http_code   = (int) wp_remote_retrieve_response_code( $response );
		$body_string = wp_remote_retrieve_body( $response );
		$data        = json_decode( $body_string, true );

		if ( ! is_array( $data ) ) {
			return new \WP_Error(
				'cipherwiz_license_invalid_response',
				sprintf(
					/* translators: %d: HTTP status code */
					__( 'Invalid response from license server (HTTP %d).', 'cipherwiz' ),
					$http_code
				)
			);
		}

		return $data;
	}

	/**
	 * Resolve the license tier from LemonSqueezy meta data.
	 *
	 * Checks `variant_name` and `product_name` for 'scale' or 'growth' keywords.
	 * Defaults to 'growth' for any paid license (fallback via filter).
	 *
	 * @param array<string, mixed> $meta The `meta` block from a LS API response.
	 * @return string 'starter' | 'growth' | 'scale'
	 */
	private function resolve_tier( array $meta ): string {
		$variant_name = strtolower( (string) ( $meta['variant_name'] ?? '' ) );
		$product_name = strtolower( (string) ( $meta['product_name'] ?? '' ) );
		$combined     = $variant_name . ' ' . $product_name;

		if ( false !== strpos( $combined, 'scale' ) ) {
			return 'scale';
		}

		if ( false !== strpos( $combined, 'growth' ) ) {
			return 'growth';
		}

		/**
		 * Filter to allow custom tier resolution from LemonSqueezy meta.
		 *
		 * @param string               $tier Default resolved tier ('growth' for any paid license).
		 * @param array<string, mixed> $meta LemonSqueezy meta block.
		 */
		return (string) apply_filters( 'cipherwiz_license_resolve_tier', 'growth', $meta );
	}

	/**
	 * Persist all license fields to WordPress options.
	 *
	 * @param array<string, mixed> $data License data.
	 */
	private function persist_license( array $data ): void {
		update_option( 'cipherwiz_license_key', $data['key'] );
		update_option( 'cipherwiz_license_instance_id', $data['instance_id'] );
		update_option( 'cipherwiz_license_tier', $data['tier'] );
		update_option( 'cipherwiz_license_status', $data['status'] );
		update_option( 'cipherwiz_license_expires', $data['expires_at'] );
		update_option( 'cipherwiz_license_activations', $data['activations'] );
		update_option( 'cipherwiz_license_activation_limit', $data['activation_limit'] );

		// Keep the main settings option in sync.
		$core_settings = get_option( 'cipherwiz_settings', array() );
		if ( is_array( $core_settings ) ) {
			$core_settings['license_tier']    = $data['tier'];
			$core_settings['license_expires'] = $data['expires_at'];
			update_option( 'cipherwiz_settings', $core_settings );
		}

		// Bust any existing cache for this key.
		delete_transient( self::CACHE_PREFIX . md5( (string) $data['key'] ) );
	}

	/**
	 * Remove all stored license options and reset tier to 'starter'.
	 */
	private function clear_license(): void {
		$license_key = (string) get_option( 'cipherwiz_license_key', '' );
		if ( ! empty( $license_key ) ) {
			delete_transient( self::CACHE_PREFIX . md5( $license_key ) );
		}

		delete_option( 'cipherwiz_license_key' );
		delete_option( 'cipherwiz_license_instance_id' );
		delete_option( 'cipherwiz_license_expires' );
		delete_option( 'cipherwiz_license_activations' );
		delete_option( 'cipherwiz_license_activation_limit' );
		update_option( 'cipherwiz_license_tier', 'starter' );
		update_option( 'cipherwiz_license_status', 'inactive' );

		// Keep the main settings option in sync.
		$core_settings = get_option( 'cipherwiz_settings', array() );
		if ( is_array( $core_settings ) ) {
			$core_settings['license_tier']    = 'starter';
			$core_settings['license_expires'] = null;
			update_option( 'cipherwiz_settings', $core_settings );
		}
	}

	/**
	 * Mask a license key for safe display — reveals only the last segment.
	 *
	 * Example: 'AAAA-BBBB-CCCC-DDDD' → '****-****-****-DDDD'
	 *
	 * @param string $key The full license key.
	 * @return string Masked key.
	 */
	private function mask_key( string $key ): string {
		$parts = explode( '-', $key );
		if ( count( $parts ) >= 2 ) {
			$last   = array_pop( $parts );
			$masked = array_fill( 0, count( $parts ), '****' );
			array_push( $masked, $last );
			return implode( '-', $masked );
		}

		// Fallback for non-segmented keys.
		$visible = min( 4, strlen( $key ) );
		return str_repeat( '*', max( 0, strlen( $key ) - $visible ) ) . substr( $key, -$visible );
	}

	/**
	 * Build a standard error response array.
	 *
	 * @param string $message Human-readable error message.
	 * @return array{success: bool, message: string, data: null}
	 */
	private function error( string $message ): array {
		return array(
			'success' => false,
			'message' => $message,
			'data'    => null,
		);
	}
}
