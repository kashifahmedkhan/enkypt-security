<?php
/**
 * Tests for Enkypt_License_Manager.
 */

declare( strict_types=1 );

namespace Enkypt\Tests\PHPUnit; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

use Enkypt\Enkypt_License_Manager;

final class LicenseManagerTest extends Enkypt_Test_Case {
	public function test_check_multisite_limit_always_passes(): void {
		$GLOBALS['enkypt_test_is_multisite'] = true;
		$GLOBALS['enkypt_test_sites']        = array( 1, 2, 3, 4, 5, 6 );

		$manager = new Enkypt_License_Manager();

		$this->assertTrue( $manager->check_multisite_limit() );
	}

	public function test_has_feature_always_returns_true(): void {
		$manager = new Enkypt_License_Manager();

		$this->assertTrue( $manager->has_feature( 'hardening_advanced_policy' ) );
	}

	public function test_can_use_premium_code_is_always_true(): void {
		$manager = new Enkypt_License_Manager();

		$this->assertTrue( $manager->can_use_premium_code() );
	}

	public function test_get_tier_returns_free(): void {
		$manager = new Enkypt_License_Manager();

		$this->assertSame( 'free', $manager->get_tier() );
	}

	public function test_get_status_returns_free_tier(): void {
		$manager = new Enkypt_License_Manager();

		$status = $manager->get_status();
		$this->assertSame( 'free', $status['tier'] );
	}

	public function test_multisite_limit_is_unlimited(): void {
		$manager = new Enkypt_License_Manager();

		$this->assertSame( PHP_INT_MAX, $manager->get_multisite_limit() );
	}
}
