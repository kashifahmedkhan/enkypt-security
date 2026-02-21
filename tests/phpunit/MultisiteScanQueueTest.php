<?php
/**
 * Integration tests for the multisite malware scan queue runner.
 */

declare( strict_types=1 );

namespace CipherWiz\Tests\PHPUnit; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use CipherWiz\Modules\CipherWiz_Malware_Scanner;

final class MultisiteScanQueueTest extends CipherWiz_Test_Case {
	private function create_scan_fixture_files( int $count ): void {
		for ( $i = 0; $i < $count; ++$i ) {
			$path = WP_CONTENT_DIR . '/plugins/multisite-fixture-' . $i . '.php';
			file_put_contents( $path, "<?php echo 'ok';\n" );
		}
	}

	/**
	 * @return array<string, mixed>
	 */
	private function get_site_status( int $blog_id ): array {
		switch_to_blog( $blog_id );
		try {
			return CipherWiz_Malware_Scanner::get_site_scan_status();
		} finally {
			restore_current_blog();
		}
	}

	public function test_queue_multisite_scan_is_idempotent_for_active_scan(): void {
		$GLOBALS['cipherwiz_test_is_multisite'] = true;
		$GLOBALS['cipherwiz_test_sites']        = array( 1, 2 );

		$first  = CipherWiz_Malware_Scanner::queue_multisite_scan( 2, 'quick' );
		$second = CipherWiz_Malware_Scanner::queue_multisite_scan( 2, 'quick' );

		$this->assertTrue( (bool) $first['enqueued'] );
		$this->assertFalse( (bool) $first['already_active'] );
		$this->assertSame( 'queued', $first['status'] );
		$this->assertSame( 2, $first['blog_id'] );
		$this->assertNotSame( '', (string) $first['scan_id'] );

		$this->assertFalse( (bool) $second['enqueued'] );
		$this->assertTrue( (bool) $second['already_active'] );
		$this->assertSame( (string) $first['scan_id'], (string) $second['scan_id'] );
	}

	public function test_process_multisite_queue_transitions_to_completed_state(): void {
		$GLOBALS['cipherwiz_test_is_multisite'] = true;
		$GLOBALS['cipherwiz_test_sites']        = array( 1, 2 );
		$this->create_scan_fixture_files( 140 );

		$queued = CipherWiz_Malware_Scanner::queue_multisite_scan( 2, 'quick' );
		$this->assertTrue( (bool) $queued['enqueued'] );

		$status = $this->get_site_status( 2 );
		$tries  = 0;

		while ( in_array( (string) ( $status['status'] ?? '' ), array( 'queued', 'running' ), true ) && $tries < 12 ) {
			CipherWiz_Malware_Scanner::process_multisite_scan_queue();
			$status = $this->get_site_status( 2 );
			++$tries;
		}

		$this->assertSame( 'completed', $status['status'] );
		$this->assertSame( 100, (int) $status['progress'] );
		$this->assertNotSame( '', (string) $status['last_scanned_at'] );
	}

	public function test_process_multisite_queue_handles_partial_failure_per_site(): void {
		$GLOBALS['cipherwiz_test_is_multisite'] = true;
		$GLOBALS['cipherwiz_test_sites']        = array( 1, 2, 3 );
		$this->create_scan_fixture_files( 140 );

		$site2 = CipherWiz_Malware_Scanner::queue_multisite_scan( 2, 'quick' );
		$site3 = CipherWiz_Malware_Scanner::queue_multisite_scan( 3, 'quick' );

		CipherWiz_Malware_Scanner::process_multisite_scan_queue();

		switch_to_blog( 3 );
		try {
			delete_option( 'cipherwiz_scan_' . (string) $site3['scan_id'] );
			update_option(
				CipherWiz_Malware_Scanner::SITE_SCAN_STATUS_OPTION,
				array_merge(
					CipherWiz_Malware_Scanner::get_site_scan_status(),
					array(
						'scan_id' => (string) $site3['scan_id'],
						'status'  => 'running',
					)
				),
				false
			);
		} finally {
			restore_current_blog();
		}

		$site2_status = $this->get_site_status( 2 );
		$site3_status = $this->get_site_status( 3 );
		$tries        = 0;

		while (
			(
				in_array( (string) ( $site2_status['status'] ?? '' ), array( 'queued', 'running' ), true ) ||
				in_array( (string) ( $site3_status['status'] ?? '' ), array( 'queued', 'running' ), true )
			) &&
			$tries < 14
		) {
			CipherWiz_Malware_Scanner::process_multisite_scan_queue();
			$site2_status = $this->get_site_status( 2 );
			$site3_status = $this->get_site_status( 3 );
			++$tries;
		}

		$this->assertSame( (string) $site2['scan_id'], (string) $site2_status['scan_id'] );
		$this->assertSame( (string) $site3['scan_id'], (string) $site3_status['scan_id'] );
		$this->assertSame( 'completed', $site2_status['status'] );
		$this->assertSame( 'failed', $site3_status['status'] );
	}
}
