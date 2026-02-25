<?php
/**
 * Tests for CipherWiz_License_Manager.
 */

declare( strict_types=1 );

namespace CipherWiz\Tests\PHPUnit; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

use CipherWiz\CipherWiz_License_Manager;

final class LicenseManagerTest extends CipherWiz_Test_Case {
	public function test_check_multisite_limit_fails_when_subsite_limit_exceeded(): void {
		update_option( 'cipherwiz_license_tier', 'growth' );

		$GLOBALS['cipherwiz_test_is_multisite'] = true;
		$GLOBALS['cipherwiz_test_sites']        = array( 1, 2, 3, 4, 5, 6 );

		$manager = new CipherWiz_License_Manager();
		$result  = $manager->check_multisite_limit();

		$this->assertWpError( $result, 'cipherwiz_multisite_limit_exceeded' );
	}

	public function test_advanced_hardening_policy_feature_is_growth_and_scale_only(): void {
		$manager = new CipherWiz_License_Manager();

		update_option( 'cipherwiz_license_tier', 'starter' );
		$this->assertFalse( $manager->has_feature( 'hardening_advanced_policy' ) );

		update_option( 'cipherwiz_license_tier', 'growth' );
		$this->assertTrue( $manager->has_feature( 'hardening_advanced_policy' ) );

		update_option( 'cipherwiz_license_tier', 'scale' );
		$this->assertTrue( $manager->has_feature( 'hardening_advanced_policy' ) );
	}

	public function test_priority_support_feature_is_growth_and_scale_only(): void {
		$manager = new CipherWiz_License_Manager();

		update_option( 'cipherwiz_license_tier', 'starter' );
		$this->assertFalse( $manager->has_feature( 'priority_support' ) );

		update_option( 'cipherwiz_license_tier', 'growth' );
		$this->assertTrue( $manager->has_feature( 'priority_support' ) );

		update_option( 'cipherwiz_license_tier', 'scale' );
		$this->assertTrue( $manager->has_feature( 'priority_support' ) );
	}

	public function test_get_tier_returns_starter_for_invalid_tier(): void {
		$manager = new CipherWiz_License_Manager();

		update_option( 'cipherwiz_license_tier', 'enterprise' );
		$this->assertSame( 'starter', $manager->get_tier() );
	}

	public function test_get_status_returns_tier(): void {
		$manager = new CipherWiz_License_Manager();

		update_option( 'cipherwiz_license_tier', 'scale' );
		$status = $manager->get_status();
		$this->assertSame( 'scale', $status['tier'] );
	}
}
