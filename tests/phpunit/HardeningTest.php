<?php
/**
 * Tests for the one-click security hardening module.
 */

declare( strict_types=1 );

namespace CipherWiz\Tests\PHPUnit; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use CipherWiz\Modules\CipherWiz_Hardening;

final class HardeningTest extends CipherWiz_Test_Case {
	private function enable_hardening(): void {
		update_option(
			'cipherwiz_settings',
			array(
				'hardening_enabled'                => true,
				'hardening_profile'                => 'baseline',
				'hardening_disable_xmlrpc'         => true,
				'hardening_hide_wp_version'        => true,
				'hardening_block_user_enumeration' => true,
				'hardening_xmlrpc_policy'          => 'disabled',
				'hardening_enum_block_query_param' => true,
				'hardening_enum_block_author_archive' => false,
				'hardening_enum_rest_users_policy' => 'hide_all',
				'hardening_exception_ip_allowlist' => array(),
				'hardening_exception_route_allowlist' => array(),
				'hardening_exception_plugin_allowlist' => array(),
				'hardening_exception_bypass_until' => '',
				'hardening_advanced_override'      => false,
			)
		);
	}

	private function enable_growth_advanced_policy(): void {
		update_option( 'cipherwiz_license_tier', 'growth' );
		update_option( 'cipherwiz_license_status', 'active' );
		update_option( 'cipherwiz_license_key', 'AAAA-BBBB-CCCC-DDDD' );
	}

	public function test_xmlrpc_is_disabled_when_hardening_is_enabled(): void {
		$this->enable_hardening();
		$module = new CipherWiz_Hardening();

		$this->assertFalse( $module->filter_xmlrpc_enabled( true ) );
	}

	public function test_generator_and_asset_version_are_hidden_when_hardening_is_enabled(): void {
		$this->enable_hardening();
		$module = new CipherWiz_Hardening();

		$this->assertSame( '', $module->filter_the_generator( 'WordPress 6.9' ) );

		$script_src = 'https://example.test/wp-includes/js/test.js?ver=6.9.0&foo=1';
		$result     = $module->filter_asset_source( $script_src );

		$this->assertStringNotContainsString( 'ver=', $result );
		$this->assertStringContainsString( 'foo=1', $result );
	}

	public function test_xmlrpc_methods_are_removed_when_hardening_is_enabled(): void {
		$this->enable_hardening();
		$module = new CipherWiz_Hardening();

		$methods = array(
			'system.listMethods' => static function (): array {
				return array();
			},
		);
		$result = $module->filter_xmlrpc_methods( $methods );

		$this->assertSame( array(), $result );
	}

	public function test_allow_jetpack_xmlrpc_policy_blocks_non_jetpack_requests(): void {
		$this->enable_hardening();
		$this->enable_growth_advanced_policy();
		update_option(
			'cipherwiz_settings',
			array_merge(
				get_option( 'cipherwiz_settings', array() ),
				array(
					'hardening_xmlrpc_policy' => 'allow_jetpack',
				)
			)
		);

		$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0';

		$module = new CipherWiz_Hardening();
		$this->assertFalse( $module->filter_xmlrpc_enabled( true ) );
	}

	public function test_allow_jetpack_xmlrpc_policy_allows_jetpack_requests(): void {
		$this->enable_hardening();
		$this->enable_growth_advanced_policy();
		update_option(
			'cipherwiz_settings',
			array_merge(
				get_option( 'cipherwiz_settings', array() ),
				array(
					'hardening_xmlrpc_policy' => 'allow_jetpack',
				)
			)
		);

		$_SERVER['HTTP_USER_AGENT'] = 'Jetpack by WordPress.com';

		$module = new CipherWiz_Hardening();
		$this->assertTrue( $module->filter_xmlrpc_enabled( true ) );
	}

	public function test_allowlist_only_xmlrpc_policy_allows_allowlisted_ip(): void {
		$this->enable_hardening();
		$this->enable_growth_advanced_policy();
		update_option(
			'cipherwiz_settings',
			array_merge(
				get_option( 'cipherwiz_settings', array() ),
				array(
					'hardening_xmlrpc_policy'          => 'allowlist_only',
					'hardening_exception_ip_allowlist' => array( '127.0.0.1' ),
				)
			)
		);

		$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

		$module = new CipherWiz_Hardening();
		$this->assertTrue( $module->filter_xmlrpc_enabled( true ) );
	}

	public function test_temporary_bypass_window_overrides_xmlrpc_block_policy(): void {
		$this->enable_hardening();
		$this->enable_growth_advanced_policy();

		$bypass_until = gmdate( 'Y-m-d H:i:s', time() + 600 );

		update_option(
			'cipherwiz_settings',
			array_merge(
				get_option( 'cipherwiz_settings', array() ),
				array(
					'hardening_xmlrpc_policy'          => 'disabled',
					'hardening_exception_bypass_until' => $bypass_until,
				)
			)
		);

		$module = new CipherWiz_Hardening();
		$this->assertTrue( $module->filter_xmlrpc_enabled( true ) );
	}

	public function test_author_enumeration_query_is_blocked_for_anonymous_requests(): void {
		$this->enable_hardening();
		$module = new CipherWiz_Hardening();

		$GLOBALS['cipherwiz_test_is_user_logged_in'] = false;
		$query_vars = array( 'author' => '2' );
		$result     = $module->filter_author_enumeration_request( $query_vars );

		$this->assertArrayNotHasKey( 'author', $result );
		$this->assertSame( '404', $result['error'] ?? '' );
	}

	public function test_rest_user_endpoints_are_hidden_for_anonymous_requests(): void {
		$this->enable_hardening();
		$module = new CipherWiz_Hardening();

		$GLOBALS['cipherwiz_test_is_user_logged_in'] = false;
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

	public function test_rest_users_hide_directory_policy_only_hides_list_endpoint(): void {
		$this->enable_hardening();
		$this->enable_growth_advanced_policy();
		update_option(
			'cipherwiz_settings',
			array_merge(
				get_option( 'cipherwiz_settings', array() ),
				array(
					'hardening_enum_rest_users_policy' => 'hide_directory',
				)
			)
		);

		$GLOBALS['cipherwiz_test_is_user_logged_in'] = false;
		$endpoints = array(
			'/wp/v2/users'               => array( 'GET' ),
			'/wp/v2/users/(?P<id>[\\d]+)' => array( 'GET' ),
			'/wp/v2/users/me'            => array( 'GET' ),
		);

		$module = new CipherWiz_Hardening();
		$result = $module->filter_rest_endpoints( $endpoints );

		$this->assertArrayNotHasKey( '/wp/v2/users', $result );
		$this->assertArrayHasKey( '/wp/v2/users/(?P<id>[\\d]+)', $result );
		$this->assertArrayHasKey( '/wp/v2/users/me', $result );
	}

	public function test_author_archive_enumeration_is_blocked_when_advanced_rule_enabled(): void {
		$this->enable_hardening();
		$this->enable_growth_advanced_policy();
		update_option(
			'cipherwiz_settings',
			array_merge(
				get_option( 'cipherwiz_settings', array() ),
				array(
					'hardening_enum_block_query_param'    => false,
					'hardening_enum_block_author_archive' => true,
				)
			)
		);

		$GLOBALS['cipherwiz_test_is_user_logged_in'] = false;
		$module                                     = new CipherWiz_Hardening();
		$result                                     = $module->filter_author_enumeration_request(
			array( 'author_name' => 'admin' )
		);

		$this->assertArrayNotHasKey( 'author_name', $result );
		$this->assertSame( '404', $result['error'] ?? '' );
	}

	public function test_network_hardening_settings_are_applied_in_multisite(): void {
		$GLOBALS['cipherwiz_test_is_multisite'] = true;

		update_option(
			'cipherwiz_settings',
			array(
				'hardening_enabled'                => false,
				'hardening_profile'                => 'baseline',
				'hardening_disable_xmlrpc'         => false,
				'hardening_hide_wp_version'        => false,
				'hardening_block_user_enumeration' => false,
			)
		);

		update_site_option(
			'cipherwiz_network_settings',
			array(
				'hardening_enabled'                => true,
				'hardening_profile'                => 'baseline',
				'hardening_disable_xmlrpc'         => true,
				'hardening_hide_wp_version'        => true,
				'hardening_block_user_enumeration' => true,
			)
		);

		$module = new CipherWiz_Hardening();

		$this->assertFalse( $module->filter_xmlrpc_enabled( true ) );
		$this->assertSame( '', $module->filter_the_generator( 'WordPress 6.9' ) );
	}

	public function test_network_advanced_policy_is_inherited_for_growth_multisite(): void {
		$GLOBALS['cipherwiz_test_is_multisite'] = true;
		$this->enable_growth_advanced_policy();

		update_option(
			'cipherwiz_settings',
			array(
				'hardening_enabled'       => true,
				'hardening_disable_xmlrpc' => true,
				'hardening_xmlrpc_policy' => 'allow_jetpack',
			)
		);

		update_site_option(
			'cipherwiz_network_settings',
			array(
				'hardening_enabled'       => true,
				'hardening_disable_xmlrpc' => true,
				'hardening_xmlrpc_policy' => 'disabled',
			)
		);

		$_SERVER['HTTP_USER_AGENT'] = 'Jetpack by WordPress.com';

		$module = new CipherWiz_Hardening();
		$this->assertFalse( $module->filter_xmlrpc_enabled( true ) );
	}

	public function test_scale_multisite_site_override_can_replace_network_policy(): void {
		$GLOBALS['cipherwiz_test_is_multisite'] = true;

		update_option( 'cipherwiz_license_tier', 'scale' );
		update_option( 'cipherwiz_license_status', 'active' );
		update_option( 'cipherwiz_license_key', 'AAAA-BBBB-CCCC-DDDD' );

		update_option(
			'cipherwiz_settings',
			array(
				'hardening_enabled'            => true,
				'hardening_disable_xmlrpc'     => true,
				'hardening_xmlrpc_policy'      => 'allow_jetpack',
				'hardening_advanced_override'  => true,
			)
		);

		update_site_option(
			'cipherwiz_network_settings',
			array(
				'hardening_enabled'       => true,
				'hardening_disable_xmlrpc' => true,
				'hardening_xmlrpc_policy' => 'disabled',
			)
		);

		$_SERVER['HTTP_USER_AGENT'] = 'Jetpack by WordPress.com';

		$module = new CipherWiz_Hardening();
		$this->assertTrue( $module->filter_xmlrpc_enabled( true ) );
	}
}
