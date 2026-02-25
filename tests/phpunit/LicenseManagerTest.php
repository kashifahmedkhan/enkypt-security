<?php
/**
 * Tests for CipherWiz_License_Manager.
 */

declare( strict_types=1 );

namespace CipherWiz\Tests\PHPUnit; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

use CipherWiz\CipherWiz_License_Manager;

final class LicenseManagerTest extends CipherWiz_Test_Case {
	public function test_activate_persists_license_data_and_enables_features(): void {
		$GLOBALS['cipherwiz_test_remote_post'] = static function ( string $url, array $args ): array {
			return array(
				'response' => array( 'code' => 200 ),
				'body'     => wp_json_encode(
					array(
						'activated'   => true,
						'license_key' => array(
							'status'           => 'active',
							'expires_at'       => '2027-01-01 00:00:00',
							'activation_usage' => 1,
							'activation_limit' => 3,
						),
						'instance'    => array( 'id' => 'instance_123' ),
						'meta'        => array( 'variant_name' => 'Growth Plan' ),
					)
				),
			);
		};

		$manager = new CipherWiz_License_Manager();
		$result  = $manager->activate( ' ABCD-EFGH-IJKL-MNOP ' );

		$this->assertTrue( $result['success'] );
		$this->assertSame( 'growth', $result['data']['tier'] );
		$this->assertSame( 'growth', get_option( 'cipherwiz_license_tier' ) );
		$this->assertSame( 'active', get_option( 'cipherwiz_license_status' ) );
		$this->assertTrue( $manager->has_feature( 'waf' ) );
	}

	public function test_validate_returns_cached_result_without_remote_call(): void {
		update_option( 'cipherwiz_license_key', 'AAAA-BBBB-CCCC-DDDD' );
		update_option( 'cipherwiz_license_instance_id', 'inst_1' );

		$cache_key = 'cipherwiz_license_cache_' . md5( 'AAAA-BBBB-CCCC-DDDD' );
		$cached    = array(
			'valid'      => true,
			'tier'       => 'scale',
			'status'     => 'active',
			'expires_at' => '2028-01-01 00:00:00',
		);
		set_transient( $cache_key, $cached, DAY_IN_SECONDS );

		$remote_calls                         = 0;
		$GLOBALS['cipherwiz_test_remote_post'] = static function () use ( &$remote_calls ): array {
			++$remote_calls;
			return array(
				'response' => array( 'code' => 200 ),
				'body'     => '{}',
			);
		};

		$manager = new CipherWiz_License_Manager();
		$result  = $manager->validate();

		$this->assertSame( $cached, $result );
		$this->assertSame( 0, $remote_calls );
	}

	public function test_check_multisite_limit_fails_when_subsite_limit_exceeded(): void {
		update_option( 'cipherwiz_license_tier', 'growth' );
		update_option( 'cipherwiz_license_status', 'active' );
		update_option( 'cipherwiz_license_key', 'AAAA-BBBB-CCCC-DDDD' );

		$GLOBALS['cipherwiz_test_is_multisite'] = true;
		$GLOBALS['cipherwiz_test_sites']        = array( 1, 2, 3, 4, 5, 6 );

		$manager = new CipherWiz_License_Manager();
		$result  = $manager->check_multisite_limit();

		$this->assertWpError( $result, 'cipherwiz_multisite_limit_exceeded' );
	}

	public function test_advanced_hardening_policy_feature_is_growth_and_scale_only(): void {
		$manager = new CipherWiz_License_Manager();

		update_option( 'cipherwiz_license_tier', 'starter' );
		update_option( 'cipherwiz_license_status', 'inactive' );
		update_option( 'cipherwiz_license_key', '' );
		$this->assertFalse( $manager->has_feature( 'hardening_advanced_policy' ) );

		update_option( 'cipherwiz_license_tier', 'growth' );
		update_option( 'cipherwiz_license_status', 'active' );
		update_option( 'cipherwiz_license_key', 'AAAA-BBBB-CCCC-DDDD' );
		$this->assertTrue( $manager->has_feature( 'hardening_advanced_policy' ) );

		update_option( 'cipherwiz_license_tier', 'scale' );
		$this->assertTrue( $manager->has_feature( 'hardening_advanced_policy' ) );
	}

	public function test_priority_support_feature_is_growth_and_scale_only(): void {
		$manager = new CipherWiz_License_Manager();

		update_option( 'cipherwiz_license_tier', 'starter' );
		update_option( 'cipherwiz_license_status', 'inactive' );
		update_option( 'cipherwiz_license_key', '' );
		$this->assertFalse( $manager->has_feature( 'priority_support' ) );

		update_option( 'cipherwiz_license_tier', 'growth' );
		update_option( 'cipherwiz_license_status', 'active' );
		update_option( 'cipherwiz_license_key', 'AAAA-BBBB-CCCC-DDDD' );
		$this->assertTrue( $manager->has_feature( 'priority_support' ) );

		update_option( 'cipherwiz_license_tier', 'scale' );
		$this->assertTrue( $manager->has_feature( 'priority_support' ) );
	}
}
