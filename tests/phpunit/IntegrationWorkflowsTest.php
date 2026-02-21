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
use CipherWiz\CipherWiz_License_Manager;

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

	public function test_license_activation_and_validation_workflow(): void {
		$GLOBALS['cipherwiz_test_remote_post'] = static function ( string $url, array $args ): array {
			if ( false !== strpos( $url, '/activate' ) ) {
				$payload = array(
					'activated'   => true,
					'license_key' => array(
						'status'           => 'active',
						'expires_at'       => '2027-12-31 00:00:00',
						'activation_usage' => 2,
						'activation_limit' => 5,
					),
					'instance'    => array( 'id' => 'instance_live_1' ),
					'meta'        => array( 'variant_name' => 'Growth' ),
				);
			} else {
				$payload = array(
					'valid'       => true,
					'license_key' => array(
						'status'     => 'active',
						'expires_at' => '2027-12-31 00:00:00',
					),
					'meta'        => array( 'variant_name' => 'Growth' ),
				);
			}

			return array(
				'response' => array( 'code' => 200 ),
				'body'     => wp_json_encode( $payload ),
			);
		};

		$manager    = new CipherWiz_License_Manager();
		$activation = $manager->activate( 'WEEK-13IN-TEGR-0001' );
		$validation = $manager->validate();

		$this->assertTrue( $activation['success'] );
		$this->assertTrue( $validation['valid'] );
		$this->assertSame( 'growth', $validation['tier'] );
		$this->assertSame( 'active', get_option( 'cipherwiz_license_status' ) );
		$this->assertTrue( $manager->has_feature( 'waf' ) );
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
