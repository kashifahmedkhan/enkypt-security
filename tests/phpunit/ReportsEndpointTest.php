<?php
/**
 * Tests reports endpoint actions.
 */

declare( strict_types=1 );

namespace Enkypt\Tests\PHPUnit; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Enkypt\API\Endpoints\Reports_Endpoint;

final class ReportsEndpointTest extends Enkypt_Test_Case {
	public function test_send_test_email_dispatches_message_for_valid_recipient(): void {
		$endpoint = new Reports_Endpoint();
		$request  = new \WP_REST_Request( 'POST', '/enkypt/v1/reports/test-email' );
		$request->set_param( 'to', 'ops@example.com' );

		$response = $endpoint->send_test_email( $request );
		$data     = $response->get_data();

		$this->assertSame( 200, $response->get_status() );
		$this->assertTrue( (bool) ( $data['success'] ?? false ) );
		$this->assertTrue( (bool) ( $data['data']['sent'] ?? false ) );
		$this->assertSame( 1, count( $GLOBALS['enkypt_test_mail'] ) );
		$this->assertSame( 'ops@example.com', (string) $GLOBALS['enkypt_test_mail'][0]['to'] );
	}

	public function test_send_test_email_rejects_invalid_recipient(): void {
		$endpoint = new Reports_Endpoint();
		$request  = new \WP_REST_Request( 'POST', '/enkypt/v1/reports/test-email' );
		$request->set_param( 'to', 'invalid@@example' );

		$response = $endpoint->send_test_email( $request );
		$data     = $response->get_data();

		$this->assertSame( 400, $response->get_status() );
		$this->assertFalse( (bool) ( $data['success'] ?? true ) );
		$this->assertSame( 0, count( $GLOBALS['enkypt_test_mail'] ) );
	}
}
