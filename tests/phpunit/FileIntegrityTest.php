<?php
/**
 * Tests for WP_Cipher_File_Integrity.
 */

declare( strict_types=1 );

namespace WP_Cipher\Tests\PHPUnit; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

use WP_Cipher\Modules\WP_Cipher_File_Integrity;

final class FileIntegrityTest extends WP_Cipher_Test_Case {
	private function create_monitored_fixture_files(): void {
		file_put_contents( ABSPATH . 'wp-login.php', "<?php echo 'login';\n" );
		file_put_contents( ABSPATH . 'wp-includes/functions.php', "<?php echo 'functions';\n" );
		file_put_contents( ABSPATH . 'wp-admin/admin.php', "<?php echo 'admin';\n" );
	}

	public function test_run_check_returns_no_baseline_when_not_initialized(): void {
		$module = new WP_Cipher_File_Integrity();
		$result = $module->run_check();

		$this->assertSame( 'no_baseline', $result['status'] );
		$this->assertSame( array(), $result['changed'] );
	}

	public function test_set_baseline_and_run_check_returns_clean_status(): void {
		$this->create_monitored_fixture_files();

		$module    = new WP_Cipher_File_Integrity();
		$baseline  = $module->set_baseline();
		$check     = $module->run_check();

		$this->assertGreaterThan( 0, $baseline['file_count'] );
		$this->assertSame( 'clean', $check['status'] );
		$this->assertSame( array(), $check['changed'] );
	}

	public function test_run_check_detects_modified_file_after_baseline(): void {
		$this->create_monitored_fixture_files();

		$module = new WP_Cipher_File_Integrity();
		$module->set_baseline();

		file_put_contents( ABSPATH . 'wp-login.php', "<?php echo 'changed';\n" );

		$check = $module->run_check();

		$this->assertSame( 'changed', $check['status'] );
		$this->assertNotEmpty( $check['changed'] );

		$types = array_column( $check['changed'], 'type' );
		$this->assertContains( 'modified', $types );
	}
}
