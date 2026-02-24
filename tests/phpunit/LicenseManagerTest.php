<?php
/**
 * Tests for CipherWiz_License_Manager.
 */

declare( strict_types=1 );

namespace CipherWiz\Tests\PHPUnit; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

use CipherWiz\CipherWiz_License_Manager;

final class LicenseManagerTest extends CipherWiz_Test_Case {
	public function test_has_feature_returns_true_for_known_features(): void {
		$manager  = new CipherWiz_License_Manager();
		$features = array(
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

		foreach ( $features as $feature ) {
			$this->assertTrue( $manager->has_feature( $feature ), "Feature '{$feature}' should be available." );
		}
	}

	public function test_has_feature_returns_false_for_unknown_feature(): void {
		$manager = new CipherWiz_License_Manager();
		$this->assertFalse( $manager->has_feature( 'nonexistent_feature' ) );
	}

	public function test_has_feature_returns_false_for_white_label(): void {
		$manager = new CipherWiz_License_Manager();
		$this->assertFalse( $manager->has_feature( 'white_label' ) );
	}

	public function test_get_tier_returns_growth(): void {
		$manager = new CipherWiz_License_Manager();
		$this->assertSame( 'growth', $manager->get_tier() );
	}

	public function test_get_multisite_limit_returns_five(): void {
		$manager = new CipherWiz_License_Manager();
		$this->assertSame( 5, $manager->get_multisite_limit() );
	}

	public function test_get_status_returns_expected_structure(): void {
		$manager = new CipherWiz_License_Manager();
		$status  = $manager->get_status();

		$this->assertFalse( $status['has_license'] );
		$this->assertSame( 'growth', $status['tier'] );
		$this->assertSame( 'free', $status['status'] );
		$this->assertSame( '', $status['key_masked'] );
		$this->assertNull( $status['expires_at'] );
		$this->assertSame( 0, $status['activations'] );
		$this->assertSame( 0, $status['activation_limit'] );
	}

	public function test_check_multisite_limit_passes_when_within_limit(): void {
		$GLOBALS['cipherwiz_test_is_multisite'] = true;
		$GLOBALS['cipherwiz_test_sites']        = array( 1, 2, 3, 4, 5 );

		$manager = new CipherWiz_License_Manager();
		$this->assertTrue( $manager->check_multisite_limit() );
	}

	public function test_check_multisite_limit_fails_when_exceeded(): void {
		$GLOBALS['cipherwiz_test_is_multisite'] = true;
		$GLOBALS['cipherwiz_test_sites']        = array( 1, 2, 3, 4, 5, 6 );

		$manager = new CipherWiz_License_Manager();
		$result  = $manager->check_multisite_limit();

		$this->assertWpError( $result, 'cipherwiz_multisite_limit_exceeded' );
	}

	public function test_check_multisite_limit_passes_on_single_site(): void {
		$GLOBALS['cipherwiz_test_is_multisite'] = false;

		$manager = new CipherWiz_License_Manager();
		$this->assertTrue( $manager->check_multisite_limit() );
	}
}
