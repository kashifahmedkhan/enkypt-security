<?php
/**
 * Tests for WP_Cipher_2FA.
 */

declare( strict_types=1 );

namespace WP_Cipher\Tests\PHPUnit; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

use OTPHP\TOTP;
use WP_Cipher\Modules\WP_Cipher_2FA;

final class TwoFactorTest extends WP_Cipher_Test_Case {
	/**
	 * @return array{setup: array{secret: string, provisioning_uri: string}, confirm: array{success: bool, backup_codes: array<int, string>}}
	 */
	private function setup_and_confirm( int $user_id ): array {
		$GLOBALS['wpcipher_test_users_by_id'][ $user_id ]    = new \WP_User( $user_id, 'user' . $user_id, 'user' . $user_id . '@example.test', array( 'subscriber' ) );
		$GLOBALS['wpcipher_test_users_by_login']['user' . $user_id] = $GLOBALS['wpcipher_test_users_by_id'][ $user_id ];

		$setup = WP_Cipher_2FA::setup( $user_id );
		$totp  = TOTP::createFromSecret( $setup['secret'] );
		$code  = $totp->now();

		$confirm = WP_Cipher_2FA::confirm( $user_id, $code );

		return array(
			'setup'   => $setup,
			'confirm' => $confirm,
		);
	}

	public function test_setup_and_confirm_enable_two_factor_authentication(): void {
		$flow = $this->setup_and_confirm( 7 );

		$this->assertTrue( $flow['confirm']['success'] );
		$this->assertCount( 8, $flow['confirm']['backup_codes'] );
		$this->assertTrue( WP_Cipher_2FA::is_enabled( 7 ) );

		$status = WP_Cipher_2FA::get_status( 7 );
		$this->assertTrue( $status['enabled'] );
		$this->assertFalse( $status['has_setup_pending'] );
	}

	public function test_disable_returns_false_for_invalid_code(): void {
		$this->setup_and_confirm( 11 );

		$this->assertFalse( WP_Cipher_2FA::disable( 11, '000000' ) );
		$this->assertTrue( WP_Cipher_2FA::is_enabled( 11 ) );
	}

	public function test_backup_code_is_single_use(): void {
		$flow        = $this->setup_and_confirm( 15 );
		$backup_code = $flow['confirm']['backup_codes'][0];

		$verify_method = new \ReflectionMethod( WP_Cipher_2FA::class, 'verify_code' );

		$this->assertTrue( $verify_method->invoke( null, 15, $backup_code ) );
		$this->assertFalse( $verify_method->invoke( null, 15, $backup_code ) );
	}
}
