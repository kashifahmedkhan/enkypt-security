<?php
/**
 * Tests for CipherWiz_WAF.
 */

declare( strict_types=1 );

namespace CipherWiz\Tests\PHPUnit; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

use CipherWiz\Modules\CipherWiz_WAF;

final class WafTest extends CipherWiz_Test_Case {
	private function reset_rules_cache(): void {
		$property = new \ReflectionProperty( CipherWiz_WAF::class, 'rules_cache' );
		$property->setValue( null, null );
	}

	/**
	 * @return mixed
	 */
	private function call_private_static( string $method, ...$args ) {
		$reflection = new \ReflectionMethod( CipherWiz_WAF::class, $method );
		return $reflection->invokeArgs( null, $args );
	}

	public function test_add_ip_adds_unique_valid_ip_only_once(): void {
		$this->assertTrue( CipherWiz_WAF::add_ip( '203.0.113.10', 'blacklist' ) );
		$this->assertFalse( CipherWiz_WAF::add_ip( '203.0.113.10', 'blacklist' ) );
		$this->assertContains( '203.0.113.10', CipherWiz_WAF::get_ip_list( 'blacklist' ) );
	}

	public function test_update_mode_accepts_supported_values(): void {
		$this->assertTrue( CipherWiz_WAF::update_mode( 'block' ) );
		$this->assertFalse( CipherWiz_WAF::update_mode( 'invalid-mode' ) );

		$settings = get_option( 'cipherwiz_settings', array() );
		$this->assertSame( 'block', $settings['waf_mode'] );
	}

	public function test_match_rules_detects_xss_payload(): void {
		$this->reset_rules_cache();

		$match = $this->call_private_static( 'match_rules', '<script>alert(1)</script>', 'Mozilla/5.0' );

		$this->assertIsArray( $match );
		$this->assertSame( 'xss', $match['type'] );
	}

	public function test_inspect_request_logs_matched_request_in_monitor_mode(): void {
		update_option(
			'cipherwiz_settings',
			array(
				'waf_enabled' => true,
				'waf_mode'    => 'monitor',
			)
		);

		$_SERVER['REQUEST_URI']     = '/?q=%3Cscript%3Ealert(1)%3C/script%3E';
		$_SERVER['REQUEST_METHOD']  = 'GET';
		$_SERVER['HTTP_USER_AGENT'] = 'PHPUnit';
		$_GET                       = array( 'q' => '<script>alert(1)</script>' );

		$waf = new CipherWiz_WAF();
		$waf->inspect_request();

		global $wpdb;
		$table = $wpdb->prefix . CIPHERWIZ_DB_PREFIX . 'waf_logs';
		$logs  = $wpdb->tables[ $table ] ?? array();

		$this->assertNotEmpty( $logs );
		$this->assertSame( 'xss', $logs[0]['attack_type'] );
	}
}
