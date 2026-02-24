<?php
/**
 * Integration workflow tests for critical security flows.
 */

declare( strict_types=1 );

namespace CipherWiz\Tests\PHPUnit; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use CipherWiz\Modules\CipherWiz_Malware_Scanner;
use CipherWiz\Modules\CipherWiz_WAF;

final class IntegrationWorkflowsTest extends CipherWiz_Test_Case {
	public function test_malware_scan_workflow_detects_and_persists_threats(): void {
		$infected = WP_CONTENT_DIR . '/plugins/infected.php';
		file_put_contents( $infected, '<?php eval(base64_decode("ZXZpbA=="));' );

		$result = CipherWiz_Malware_Scanner::start_scan( 'integration-scan', 'quick' );

		$this->assertSame( 'complete', $result['status'] );
		$this->assertSame( 100, $result['progress'] );
		$this->assertSame( 1, $result['threats_found'] );

		global $wpdb;
		$table   = $wpdb->prefix . CIPHERWIZ_DB_PREFIX . 'scan_results';
		$records = $wpdb->tables[ $table ] ?? array();

		$this->assertCount( 1, $records );
		$this->assertSame( 'integration-scan', $records[0]['scan_id'] );
		$this->assertSame( 'infected', $records[0]['status'] );
	}

	public function test_waf_block_mode_workflow_logs_matching_attack(): void {
		if ( ! defined( 'DOING_AJAX' ) ) {
			define( 'DOING_AJAX', true );
		}

		$GLOBALS['cipherwiz_test_capabilities']['manage_options'] = true;
		update_option(
			'cipherwiz_settings',
			array(
				'waf_enabled' => true,
				'waf_mode'    => 'block',
			)
		);

		$_SERVER['REQUEST_URI']     = '/?q=%3Cscript%3Ealert(1)%3C/script%3E';
		$_SERVER['REQUEST_METHOD']  = 'GET';
		$_SERVER['HTTP_USER_AGENT'] = 'IntegrationTest';
		$_GET                       = array( 'q' => '<script>alert(1)</script>' );

		$module = new CipherWiz_WAF();
		$module->inspect_request();

		global $wpdb;
		$table = $wpdb->prefix . CIPHERWIZ_DB_PREFIX . 'waf_logs';
		$rows  = $wpdb->tables[ $table ] ?? array();

		$this->assertNotEmpty( $rows );
		$this->assertSame( 'xss', $rows[0]['attack_type'] );
	}
}
