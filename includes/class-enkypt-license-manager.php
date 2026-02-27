<?php
/**
 * License Manager
 *
 * Handles tier-based feature gating. Queries Freemius SDK when available,
 * falls back to the enkypt_license_tier WP option for CLI/cron/tests.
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
		'scale'   => 5,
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
	 * Check whether premium code paths should run for the current site context.
	 *
	 * @return bool True for trial/paying installs, false for free plan installs.
	 */
	public function can_use_premium_code(): bool {
		if ( function_exists( '\enkypt_security_fs' ) ) {
			return (bool) \enkypt_security_fs()->can_use_premium_code();
		}

		return 'starter' !== $this->get_tier();
	}

	/**
	 * Get the current resolved license tier.
	 *
	 * @return string 'starter' | 'growth' | 'scale'
	 */
	public function get_tier(): string {
		if ( function_exists( '\enkypt_security_fs' ) ) {
			$fs = \enkypt_security_fs();
			if ( $fs->is_trial() ) {
				return 'growth';
			}
			if ( $fs->is_free_plan() ) {
				return 'starter';
			}
			if ( $fs->is_plan( 'scale' ) ) {
				return 'scale';
			}
			if ( $fs->is_plan( 'growth' ) || $fs->is_paying() ) {
				return 'growth';
			}
			return 'starter';
		}
		// Fallback for CLI, cron, tests.
		$tier = (string) get_option( 'enkypt_license_tier', 'starter' );
		return in_array( $tier, array( 'starter', 'growth', 'scale' ), true ) ? $tier : 'starter';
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

		$site_limit = $this->get_multisite_limit();
		if ( $site_limit > 0 ) {
			$network_site_count = count(
				get_sites(
					array(
						'fields' => 'ids',
						'number' => 0,
					)
				)
			);

			if ( $network_site_count > $site_limit ) {
				return new \WP_Error(
					'enkypt_multisite_limit_exceeded',
					sprintf(
						/* translators: 1: subsite limit, 2: current subsite count */
						__( 'Your plan supports up to %1$d multisite sites. Current network has %2$d sites.', 'enkypt-security' ),
						$site_limit,
						$network_site_count
					)
				);
			}
		}

		return true;
	}
}
