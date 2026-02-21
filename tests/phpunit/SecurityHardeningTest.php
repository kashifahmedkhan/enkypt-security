<?php
/**
 * Security hardening regression tests for Week 14.
 */

declare( strict_types=1 );

namespace CipherWiz\Tests\PHPUnit; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

use CipherWiz\Modules\CipherWiz_Country_Blocker;
use CipherWiz\Modules\CipherWiz_WAF;
use CipherWiz\Utils\CipherWiz_Logger;

final class SecurityHardeningTest extends CipherWiz_Test_Case {
	/**
	 * @return mixed
	 */
	private function invoke_private_method( object $instance, string $method, array $args = array() ) {
		$reflection = new \ReflectionMethod( $instance, $method );
		return $reflection->invokeArgs( $instance, $args );
	}

	/**
	 * @return mixed
	 */
	private function invoke_private_static( string $class_name, string $method, array $args = array() ) {
		$reflection = new \ReflectionMethod( $class_name, $method );
		return $reflection->invokeArgs( null, $args );
	}

	public function test_logger_ignores_spoofed_forwarded_header_on_public_remote_address(): void {
		$_SERVER['REMOTE_ADDR']         = '198.51.100.15';
		$_SERVER['HTTP_X_FORWARDED_FOR'] = '203.0.113.99';

		$this->assertSame( '198.51.100.15', CipherWiz_Logger::get_client_ip() );
	}

	public function test_logger_trusts_forwarded_header_when_behind_private_proxy(): void {
		$_SERVER['REMOTE_ADDR']         = '10.0.0.2';
		$_SERVER['HTTP_X_FORWARDED_FOR'] = '203.0.113.99';

		$this->assertSame( '203.0.113.99', CipherWiz_Logger::get_client_ip() );
	}

	public function test_waf_ip_resolution_follows_proxy_trust_rules(): void {
		$_SERVER['REMOTE_ADDR']          = '198.51.100.10';
		$_SERVER['HTTP_CF_CONNECTING_IP'] = '203.0.113.7';

		$public_result = $this->invoke_private_static( CipherWiz_WAF::class, 'get_client_ip' );
		$this->assertSame( '198.51.100.10', $public_result );

		$_SERVER['REMOTE_ADDR'] = '172.16.0.1';
		$private_result         = $this->invoke_private_static( CipherWiz_WAF::class, 'get_client_ip' );
		$this->assertSame( '203.0.113.7', $private_result );
	}

	public function test_country_blocker_ip_resolution_follows_proxy_trust_rules(): void {
		$blocker = new CipherWiz_Country_Blocker();

		$_SERVER['REMOTE_ADDR']          = '198.51.100.20';
		$_SERVER['HTTP_X_FORWARDED_FOR'] = '203.0.113.44';
		$public_result                   = $this->invoke_private_method( $blocker, 'get_client_ip' );
		$this->assertSame( '198.51.100.20', $public_result );

		$_SERVER['REMOTE_ADDR'] = '192.168.1.1';
		$private_result         = $this->invoke_private_method( $blocker, 'get_client_ip' );
		$this->assertSame( '203.0.113.44', $private_result );
	}
}
