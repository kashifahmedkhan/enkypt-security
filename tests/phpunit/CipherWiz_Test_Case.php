<?php
/**
 * Base PHPUnit test case for CipherWiz.
 */

declare( strict_types=1 );

namespace CipherWiz\Tests\PHPUnit; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

use PHPUnit\Framework\TestCase;

abstract class CipherWiz_Test_Case extends TestCase {
	protected function setUp(): void {
		parent::setUp();
		\cipherwiz_test_reset_env();
	}

	/**
	 * @param mixed $value
	 */
	protected function assertWpError( $value, string $expected_code = '' ): void {
		$this->assertInstanceOf( \WP_Error::class, $value );
		if ( '' !== $expected_code ) {
			$this->assertSame( $expected_code, $value->get_error_code() );
		}
	}
}
