<?php
/**
 * Tests for Enkypt_License_Manager.
 */

declare( strict_types=1 );

namespace Enkypt\Tests\PHPUnit; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

use Enkypt\Enkypt_License_Manager;

final class LicenseManagerTest extends Enkypt_Test_Case {
	public function test_check_multisite_limit_fails_for_growth_tier(): void {
		update_option( 'enkypt_license_tier', 'growth' );

		$GLOBALS['enkypt_test_is_multisite'] = true;
		$GLOBALS['enkypt_test_sites']        = array( 1, 2, 3 );

		$manager = new Enkypt_License_Manager();
		$result  = $manager->check_multisite_limit();

		$this->assertWpError( $result, 'enkypt_multisite_not_available' );
	}

	public function test_check_multisite_limit_passes_for_scale_tier_within_limit(): void {
		update_option( 'enkypt_license_tier', 'scale' );

		$GLOBALS['enkypt_test_is_multisite'] = true;
		$GLOBALS['enkypt_test_sites']        = array( 1, 2, 3, 4, 5 );

		$manager = new Enkypt_License_Manager();
		$result  = $manager->check_multisite_limit();

		$this->assertTrue( $result );
	}

	public function test_check_multisite_limit_fails_for_scale_tier_when_exceeding_limit(): void {
		update_option( 'enkypt_license_tier', 'scale' );

		$GLOBALS['enkypt_test_is_multisite'] = true;
		$GLOBALS['enkypt_test_sites']        = array( 1, 2, 3, 4, 5, 6 );

		$manager = new Enkypt_License_Manager();
		$result  = $manager->check_multisite_limit();

		$this->assertWpError( $result, 'enkypt_multisite_limit_exceeded' );
	}

	public function test_advanced_hardening_policy_feature_is_growth_and_scale_only(): void {
		$manager = new Enkypt_License_Manager();

		update_option( 'enkypt_license_tier', 'starter' );
		$this->assertFalse( $manager->has_feature( 'hardening_advanced_policy' ) );

		update_option( 'enkypt_license_tier', 'growth' );
		$this->assertTrue( $manager->has_feature( 'hardening_advanced_policy' ) );

		update_option( 'enkypt_license_tier', 'scale' );
		$this->assertTrue( $manager->has_feature( 'hardening_advanced_policy' ) );
	}

	public function test_priority_support_feature_is_growth_and_scale_only(): void {
		$manager = new Enkypt_License_Manager();

		update_option( 'enkypt_license_tier', 'starter' );
		$this->assertFalse( $manager->has_feature( 'priority_support' ) );

		update_option( 'enkypt_license_tier', 'growth' );
		$this->assertTrue( $manager->has_feature( 'priority_support' ) );

		update_option( 'enkypt_license_tier', 'scale' );
		$this->assertTrue( $manager->has_feature( 'priority_support' ) );
	}

	public function test_get_tier_returns_starter_for_invalid_tier(): void {
		$manager = new Enkypt_License_Manager();

		update_option( 'enkypt_license_tier', 'enterprise' );
		$this->assertSame( 'starter', $manager->get_tier() );
	}

	public function test_get_status_returns_tier(): void {
		$manager = new Enkypt_License_Manager();

		update_option( 'enkypt_license_tier', 'scale' );
		$status = $manager->get_status();
		$this->assertSame( 'scale', $status['tier'] );
	}
}
