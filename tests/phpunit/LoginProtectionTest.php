<?php
/**
 * Tests for WP_Cipher_Login_Protection.
 */

declare( strict_types=1 );

namespace WP_Cipher\Tests\PHPUnit; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

use WP_Cipher\Modules\WP_Cipher_Login_Protection;

final class LoginProtectionTest extends WP_Cipher_Test_Case {
	public function test_record_failed_attempt_creates_lockout_when_threshold_is_reached(): void {
		$_SERVER['REMOTE_ADDR'] = '198.51.100.25';
		update_option(
			'wpcipher_settings',
			array(
				'login_attempts_max'     => 2,
				'login_lockout_duration' => 120,
			)
		);

		$module = new WP_Cipher_Login_Protection();
		$module->record_failed_attempt( 'editor_user' );
		$module->record_failed_attempt( 'editor_user' );

		$this->assertSame( 2, WP_Cipher_Login_Protection::get_attempt_count( '198.51.100.25' ) );
		$this->assertTrue( WP_Cipher_Login_Protection::is_locked_out( '198.51.100.25' ) );
	}

	public function test_check_lockout_returns_wp_error_when_ip_is_locked(): void {
		$_SERVER['REMOTE_ADDR'] = '198.51.100.40';
		set_transient(
			WP_Cipher_Login_Protection::LOCKOUT_KEY_PREFIX . md5( '198.51.100.40' ),
			array( 'locked_at' => current_time( 'mysql' ) ),
			HOUR_IN_SECONDS
		);

		$module = new WP_Cipher_Login_Protection();
		$result = $module->check_lockout( null, 'admin', 'password' );

		$this->assertWpError( $result, 'wpcipher_lockout' );
	}

	public function test_clear_attempts_on_success_removes_attempt_counter(): void {
		$_SERVER['REMOTE_ADDR'] = '203.0.113.200';
		set_transient(
			WP_Cipher_Login_Protection::ATTEMPTS_KEY_PREFIX . md5( '203.0.113.200' ),
			3,
			HOUR_IN_SECONDS
		);

		$module = new WP_Cipher_Login_Protection();
		$module->clear_attempts_on_success( 'admin' );

		$this->assertSame( 0, WP_Cipher_Login_Protection::get_attempt_count( '203.0.113.200' ) );
	}
}
