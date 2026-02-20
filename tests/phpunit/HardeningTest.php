<?php
/**
 * Tests for the one-click security hardening module.
 */

declare( strict_types=1 );

namespace WP_Cipher\Tests\PHPUnit; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Cipher\Modules\WP_Cipher_Hardening;

final class HardeningTest extends WP_Cipher_Test_Case {
	private function enable_hardening(): void {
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
	}

	public function test_xmlrpc_is_disabled_when_hardening_is_enabled(): void {
		$this->enable_hardening();
		$module = new WP_Cipher_Hardening();

		$this->assertFalse( $module->filter_xmlrpc_enabled( true ) );
	}

	public function test_generator_and_asset_version_are_hidden_when_hardening_is_enabled(): void {
		$this->enable_hardening();
		$module = new WP_Cipher_Hardening();

		$this->assertSame( '', $module->filter_the_generator( 'WordPress 6.9' ) );

		$script_src = 'https://example.test/wp-includes/js/test.js?ver=6.9.0&foo=1';
		$result     = $module->filter_asset_source( $script_src );

		$this->assertStringNotContainsString( 'ver=', $result );
		$this->assertStringContainsString( 'foo=1', $result );
	}

	public function test_xmlrpc_methods_are_removed_when_hardening_is_enabled(): void {
		$this->enable_hardening();
		$module = new WP_Cipher_Hardening();

		$methods = array(
			'system.listMethods' => static function (): array {
				return array();
			},
		);
		$result = $module->filter_xmlrpc_methods( $methods );

		$this->assertSame( array(), $result );
	}

	public function test_author_enumeration_query_is_blocked_for_anonymous_requests(): void {
		$this->enable_hardening();
		$module = new WP_Cipher_Hardening();

		$GLOBALS['wpcipher_test_is_user_logged_in'] = false;
		$query_vars = array( 'author' => '2' );
		$result     = $module->filter_author_enumeration_request( $query_vars );

		$this->assertArrayNotHasKey( 'author', $result );
		$this->assertSame( '404', $result['error'] ?? '' );
	}

	public function test_rest_user_endpoints_are_hidden_for_anonymous_requests(): void {
		$this->enable_hardening();
		$module = new WP_Cipher_Hardening();

		$GLOBALS['wpcipher_test_is_user_logged_in'] = false;
		$endpoints = array(
			'/wp/v2/users'               => array( 'GET' ),
			'/wp/v2/users/(?P<id>[\\d]+)' => array( 'GET' ),
			'/wp/v2/users/me'            => array( 'GET' ),
			'/wp/v2/posts'               => array( 'GET' ),
		);
		$result = $module->filter_rest_endpoints( $endpoints );

		$this->assertArrayNotHasKey( '/wp/v2/users', $result );
		$this->assertArrayNotHasKey( '/wp/v2/users/(?P<id>[\\d]+)', $result );
		$this->assertArrayNotHasKey( '/wp/v2/users/me', $result );
		$this->assertArrayHasKey( '/wp/v2/posts', $result );
	}

	public function test_network_hardening_settings_are_applied_in_multisite(): void {
		$GLOBALS['wpcipher_test_is_multisite'] = true;

		update_option(
			'wpcipher_settings',
			array(
				'hardening_enabled'                => false,
				'hardening_profile'                => 'baseline',
				'hardening_disable_xmlrpc'         => false,
				'hardening_hide_wp_version'        => false,
				'hardening_block_user_enumeration' => false,
			)
		);

		update_site_option(
			'wpcipher_network_settings',
			array(
				'hardening_enabled'                => true,
				'hardening_profile'                => 'baseline',
				'hardening_disable_xmlrpc'         => true,
				'hardening_hide_wp_version'        => true,
				'hardening_block_user_enumeration' => true,
			)
		);

		$module = new WP_Cipher_Hardening();

		$this->assertFalse( $module->filter_xmlrpc_enabled( true ) );
		$this->assertSame( '', $module->filter_the_generator( 'WordPress 6.9' ) );
	}
}
