<?php
/**
 * Performance baseline tests for Week 14.
 */

declare( strict_types=1 );

namespace CipherWiz\Tests\PHPUnit; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

use CipherWiz\Modules\CipherWiz_Health_Score;
use CipherWiz\Modules\CipherWiz_Malware_Scanner;

final class PerformanceBaselineTest extends CipherWiz_Test_Case {
	public function test_malware_scan_processes_100_files_under_five_seconds(): void {
		$plugin_dir = WP_CONTENT_DIR . '/plugins/perf-fixtures';
		if ( ! is_dir( $plugin_dir ) ) {
			wp_mkdir_p( $plugin_dir );
		}

		for ( $i = 0; $i < 100; $i++ ) {
			file_put_contents( $plugin_dir . '/file-' . $i . '.php', "<?php echo 'ok';\n" );
		}

		$start   = microtime( true );
		$scan_id = 'perf-scan-100';
		$result  = CipherWiz_Malware_Scanner::start_scan( $scan_id, 'quick' );

		$iterations = 0;
		while ( 'running' === ( $result['status'] ?? '' ) && $iterations < 10 ) {
			CipherWiz_Malware_Scanner::run_scan_chunk( $scan_id );
			$result = CipherWiz_Malware_Scanner::get_scan_progress( $scan_id );
			++$iterations;
		}

		$elapsed = microtime( true ) - $start;

		$this->assertSame( 'complete', $result['status'] );
		$this->assertLessThan( 5.0, $elapsed, sprintf( 'Scan took %.3f seconds', $elapsed ) );
	}

	public function test_health_score_calculation_finishes_under_one_second(): void {
		set_site_transient( 'update_core', (object) array( 'updates' => array() ) );
		set_site_transient( 'update_plugins', (object) array( 'response' => array() ) );
		set_site_transient( 'update_themes', (object) array( 'response' => array() ) );
		update_option( 'active_plugins', array( 'updraftplus/updraftplus.php' ) );

		$module  = new CipherWiz_Health_Score();
		$start   = microtime( true );
		$result  = $module->calculate_score();
		$elapsed = microtime( true ) - $start;

		$this->assertGreaterThan( 0, $result['score'] );
		$this->assertLessThan( 1.0, $elapsed, sprintf( 'Health score took %.3f seconds', $elapsed ) );
	}
}
