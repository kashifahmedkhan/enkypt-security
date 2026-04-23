<?php
/**
 * License Manager
 *
 * Compatibility shim for legacy licensing calls.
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
	 * Check whether a feature is enabled.
	 *
	 * @param string $feature Feature slug.
	 * @return bool
	 */
	public function has_feature( string $feature ): bool {
		unset( $feature );
		return true;
	}

	/**
	 * Check whether premium code paths should run for the current site context.
	 *
	 * @return bool Always true.
	 */
	public function can_use_premium_code(): bool {
		return true;
	}

	/**
	 * Get the current product tier label for compatibility.
	 *
	 * @return string
	 */
	public function get_tier(): string {
		return 'free';
	}

	/**
	 * Get the maximum number of subsites supported for the current tier.
	 *
	 * @return int Unlimited multisite support.
	 */
	public function get_multisite_limit(): int {
		return PHP_INT_MAX;
	}

	/**
	 * Validate whether the current tier supports multisite management.
	 *
	 * @return true Always true.
	 */
	public function check_multisite_limit() {
		return true;
	}
}
