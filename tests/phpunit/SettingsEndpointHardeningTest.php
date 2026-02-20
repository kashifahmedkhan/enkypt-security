<?php
/**
 * Tests hardening toggle behavior in settings endpoint.
 */

declare( strict_types=1 );

namespace WP_Cipher\Tests\PHPUnit; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Cipher\API\Endpoints\Settings_Endpoint;

final class SettingsEndpointHardeningTest extends WP_Cipher_Test_Case {
	public function test_enabling_hardening_applies_baseline_profile_atomically(): void {
		$endpoint = new Settings_Endpoint();
		$request  = new \WP_REST_Request( 'POST', '/wp-cipher/v1/settings' );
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
			'wpcipher_settings',
			array(
				'hardening_enabled'                => true,
				'hardening_profile'                => 'baseline',
				'hardening_disable_xmlrpc'         => true,
				'hardening_hide_wp_version'        => true,
				'hardening_block_user_enumeration' => true,
			)
		);

		$endpoint = new Settings_Endpoint();
		$request  = new \WP_REST_Request( 'POST', '/wp-cipher/v1/settings' );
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
}
