<?php
/**
 * License Manager
 *
 * Handles tier-based feature gating. License activation/deactivation
 * will be handled by Keygen in a future release.
 *
 * @package Enkypt Security
 */

declare( strict_types=1 );

namespace Enkypt; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Enkypt_License_Manager
 */
class Enkypt_License_Manager {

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
			'notifications',
			'scheduler',
			'data_management',
			'settings_export_import',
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
			'notifications',
			'scheduler',
			'data_management',
			'settings_export_import',
			'white_label',
			'multisite_support',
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
		'growth'  => 0,
		'scale'   => 0,
	);

	// =========================================================================
	// Public API
	// =========================================================================

	/**
	 * Get the current license status from stored WordPress options.
	 *
	 * @return array{tier: string}
	 */
	public function get_status(): array {
		return array(
			'tier' => $this->get_tier(),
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
		$tier = (string) get_option( 'enkypt_license_tier', 'starter' );
		if ( ! in_array( $tier, array( 'starter', 'growth', 'scale' ), true ) ) {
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
	 * Validate whether the current tier supports multisite management.
	 *
	 * @return true|\WP_Error True when allowed, WP_Error when multisite is not available.
	 */
	public function check_multisite_limit() {
		if ( ! is_multisite() ) {
			return true;
		}

		if ( ! $this->has_feature( 'multisite_support' ) ) {
			return new \WP_Error(
				'enkypt_multisite_not_available',
				__( 'Multi-site management requires a Scale plan.', 'enkypt-security' )
			);
		}

		return true;
	}
}
