<?php
/**
 * Tests for Enkypt_Health_Score.
 */

declare( strict_types=1 );

namespace Enkypt\Tests\PHPUnit; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

use Enkypt\Modules\Enkypt_Malware_Scanner;
use Enkypt\Modules\Enkypt_Health_Score;

final class HealthScoreTest extends Enkypt_Test_Case {
	/**
	 * @param array<int, array<string, mixed>> $checks
	 * @return array<string, mixed>
	 */
	private function get_check_by_name( array $checks, string $name ): array {
		foreach ( $checks as $check ) {
			if ( ( $check['name'] ?? '' ) === $name ) {
				return $check;
			}
		}

		return array();
	}

	public function test_calculate_score_returns_healthy_result_with_completed_scan(): void {
		global $wpdb;

		$wpdb->prefix = 'custom_';

		$GLOBALS['enkypt_test_users_by_login'] = array();
		update_option( 'siteurl', 'https://example.test' );
		update_option( 'active_plugins', array( 'updraftplus/updraftplus.php' ) );
		update_option(
			Enkypt_Malware_Scanner::LAST_SCAN_OPTION,
			array(
				'scanned_at' => gmdate( 'Y-m-d H:i:s' ),
				'scan_id'    => 'healthy-scan',
				'status'     => 'complete',
			)
		);

		set_site_transient( 'update_core', (object) array( 'updates' => array() ) );
		set_site_transient( 'update_plugins', (object) array( 'response' => array() ) );
		set_site_transient( 'update_themes', (object) array( 'response' => array() ) );

		$module = new Enkypt_Health_Score();
		$result = $module->calculate_score();

		$this->assertSame( 10, count( $result['checks'] ) );
		$this->assertSame( 100, $result['score'] );
		$this->assertSame( 'A+', $result['grade'] );

		$malware_check = $this->get_check_by_name( $result['checks'], 'Malware Scan' );
		$this->assertSame( 'pass', $malware_check['status'] );
		$this->assertSame( 10, $malware_check['score'] );
	}

	public function test_calculate_score_drops_when_multiple_security_checks_fail(): void {
		global $wpdb;

		$wpdb->prefix = 'wp_';

		$GLOBALS['enkypt_test_is_ssl']         = false;
		$GLOBALS['enkypt_test_users_by_login'] = array(
			'admin' => new \WP_User( 1, 'admin', 'admin@example.test', array( 'administrator' ) ),
		);

		update_option( 'siteurl', 'http://example.test' );
		update_option( 'active_plugins', array() );

		set_site_transient(
			'update_core',
			(object) array(
				'updates' => array(
					(object) array( 'response' => 'upgrade' ),
				),
			)
		);
		set_site_transient(
			'update_plugins',
			(object) array(
				'response' => array( 'plugin-a' => array(), 'plugin-b' => array(), 'plugin-c' => array() ),
			)
		);
		set_site_transient(
			'update_themes',
			(object) array(
				'response' => array( 'theme-a' => array(), 'theme-b' => array() ),
			)
		);

		$module = new Enkypt_Health_Score();
		$result = $module->calculate_score();

		$this->assertLessThan( 70, $result['score'] );

		$ssl_check = $this->get_check_by_name( $result['checks'], 'SSL Certificate' );
		$this->assertSame( 'fail', $ssl_check['status'] );
		$this->assertSame( 0, $ssl_check['score'] );

		$backup_check = $this->get_check_by_name( $result['checks'], 'Backup Solution' );
		$this->assertSame( 'fail', $backup_check['status'] );
	}
}
