<?php
/**
 * Tests hardening toggle behavior in settings endpoint.
 */

declare( strict_types=1 );

namespace CipherWiz\Tests\PHPUnit; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use CipherWiz\API\Endpoints\Settings_Endpoint;

final class SettingsEndpointHardeningTest extends CipherWiz_Test_Case {
	public function test_enabling_hardening_applies_baseline_profile_atomically(): void {
		$endpoint = new Settings_Endpoint();
		$request  = new \WP_REST_Request( 'POST', '/cipherwiz/v1/settings' );
		$request->set_param( 'scope', 'site' );
		$request->set_json_params(
			array(
				'hardening_enabled' => true,
			)
		);

		$response = $endpoint->update_settings( $request );
		$data     = $response->get_data();
		$settings = $data['data'] ?? array();

		$this->assertTrue( (bool) ( $settings['hardening_enabled'] ?? false ) );
		$this->assertSame( 'baseline', (string) ( $settings['hardening_profile'] ?? '' ) );
		$this->assertTrue( (bool) ( $settings['hardening_disable_xmlrpc'] ?? false ) );
		$this->assertTrue( (bool) ( $settings['hardening_hide_wp_version'] ?? false ) );
		$this->assertTrue( (bool) ( $settings['hardening_block_user_enumeration'] ?? false ) );
	}

	public function test_disabling_hardening_reverts_baseline_controls_atomically(): void {
		update_option(
			'cipherwiz_settings',
			array(
				'hardening_enabled'                => true,
				'hardening_profile'                => 'baseline',
				'hardening_disable_xmlrpc'         => true,
				'hardening_hide_wp_version'        => true,
				'hardening_block_user_enumeration' => true,
			)
		);

		$endpoint = new Settings_Endpoint();
		$request  = new \WP_REST_Request( 'POST', '/cipherwiz/v1/settings' );
		$request->set_param( 'scope', 'site' );
		$request->set_json_params(
			array(
				'hardening_enabled' => false,
			)
		);

		$response = $endpoint->update_settings( $request );
		$data     = $response->get_data();
		$settings = $data['data'] ?? array();

		$this->assertFalse( (bool) ( $settings['hardening_enabled'] ?? true ) );
		$this->assertFalse( (bool) ( $settings['hardening_disable_xmlrpc'] ?? true ) );
		$this->assertFalse( (bool) ( $settings['hardening_hide_wp_version'] ?? true ) );
		$this->assertFalse( (bool) ( $settings['hardening_block_user_enumeration'] ?? true ) );
	}

	public function test_starter_tier_cannot_persist_advanced_hardening_policy_settings(): void {
		update_option( 'cipherwiz_license_tier', 'starter' );
		update_option( 'cipherwiz_license_status', 'inactive' );
		update_option( 'cipherwiz_license_key', '' );

		$endpoint = new Settings_Endpoint();
		$request  = new \WP_REST_Request( 'POST', '/cipherwiz/v1/settings' );
		$request->set_param( 'scope', 'site' );
		$request->set_json_params(
			array(
				'hardening_xmlrpc_policy' => 'allow_jetpack',
			)
		);

		$response = $endpoint->update_settings( $request );
		$data     = $response->get_data();
		$settings = $data['data'] ?? array();

		$this->assertSame( 'disabled', (string) ( $settings['hardening_xmlrpc_policy'] ?? 'disabled' ) );
	}

	public function test_growth_tier_can_persist_advanced_hardening_policy_settings(): void {
		update_option( 'cipherwiz_license_tier', 'growth' );
		update_option( 'cipherwiz_license_status', 'active' );
		update_option( 'cipherwiz_license_key', 'AAAA-BBBB-CCCC-DDDD' );

		$endpoint = new Settings_Endpoint();
		$request  = new \WP_REST_Request( 'POST', '/cipherwiz/v1/settings' );
		$request->set_param( 'scope', 'site' );
		$request->set_json_params(
			array(
				'hardening_xmlrpc_policy' => 'allow_jetpack',
			)
		);

		$response = $endpoint->update_settings( $request );
		$data     = $response->get_data();
		$settings = $data['data'] ?? array();

		$this->assertSame( 'allow_jetpack', (string) ( $settings['hardening_xmlrpc_policy'] ?? '' ) );
	}

	public function test_growth_tier_cannot_set_scale_only_site_override_flag(): void {
		update_option( 'cipherwiz_license_tier', 'growth' );
		update_option( 'cipherwiz_license_status', 'active' );
		update_option( 'cipherwiz_license_key', 'AAAA-BBBB-CCCC-DDDD' );

		$endpoint = new Settings_Endpoint();
		$request  = new \WP_REST_Request( 'POST', '/cipherwiz/v1/settings' );
		$request->set_param( 'scope', 'site' );
		$request->set_json_params(
			array(
				'hardening_advanced_override' => true,
			)
		);

		$response = $endpoint->update_settings( $request );
		$data     = $response->get_data();
		$settings = $data['data'] ?? array();

		$this->assertFalse( (bool) ( $settings['hardening_advanced_override'] ?? false ) );
	}
}
