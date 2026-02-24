<?php
/**
 * License Manager
 *
 * Simplified — all features are free. Keeps has_feature() / get_tier()
 * so callers don't break.
 *
 * @package CipherWiz
 */

declare( strict_types=1 );

namespace CipherWiz; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CipherWiz_License_Manager
 */
class CipherWiz_License_Manager {

	/**
	 * All available features (white_label removed).
	 *
	 * @var string[]
	 */
	private const FEATURES = array(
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
	);

	/**
	 * Maximum number of subsites supported.
	 *
	 * @var int
	 */
	private const MULTISITE_LIMIT = 5;

	/**
	 * Check whether a specific feature is available.
	 *
	 * All features are free — always returns true for known features.
	 *
	 * @param string $feature Feature slug.
	 * @return bool
	 */
	public function has_feature( string $feature ): bool {
		return in_array( $feature, self::FEATURES, true );
	}

	/**
	 * Get the current license tier.
	 *
	 * Always returns 'growth' so existing comparisons (e.g. !== 'starter') work.
	 *
	 * @return string
	 */
	public function get_tier(): string {
		return 'growth';
	}

	/**
	 * Get the maximum number of subsites supported.
	 *
	 * @return int
	 */
	public function get_multisite_limit(): int {
		return self::MULTISITE_LIMIT;
	}

	/**
	 * Validate whether the current network is within the subsite limit.
	 *
	 * @return true|\WP_Error True when allowed, WP_Error when the limit is exceeded.
	 */
	public function check_multisite_limit() {
		if ( ! is_multisite() ) {
			return true;
		}

		$limit = self::MULTISITE_LIMIT;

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
					/* translators: 1: site limit, 2: current subsite count */
					__(
						'CipherWiz supports up to %1$d subsites. You currently have %2$d subsites.',
						'cipherwiz'
					),
					$limit,
					$subsite_count
				)
			);
		}

		return true;
	}

	/**
	 * Get the current license status.
	 *
	 * Returns a minimal response — no license required.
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
		return array(
			'has_license'      => false,
			'tier'             => 'growth',
			'status'           => 'free',
			'key_masked'       => '',
			'expires_at'       => null,
			'activations'      => 0,
			'activation_limit' => 0,
		);
	}
}
