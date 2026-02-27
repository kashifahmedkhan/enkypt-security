<?php
/**
 * Tests notification email validation in settings endpoint.
 */

declare( strict_types=1 );

namespace Enkypt\Tests\PHPUnit; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Enkypt\API\Endpoints\Settings_Endpoint;

final class SettingsEndpointNotificationsTest extends Enkypt_Test_Case {
	public function test_valid_notification_email_is_persisted(): void {
		$endpoint = new Settings_Endpoint();
		$request  = new \WP_REST_Request( 'POST', '/enkypt/v1/settings' );
		$request->set_param( 'scope', 'site' );
		$request->set_json_params(
			array(
				'reports_email' => 'alerts@example.com',
			)
		);

		$response = $endpoint->update_settings( $request );
		$data     = $response->get_data();
		$settings = $data['data'] ?? array();

		$this->assertSame( 200, $response->get_status() );
		$this->assertTrue( (bool) ( $data['success'] ?? false ) );
		$this->assertSame( 'alerts@example.com', (string) ( $settings['reports_email'] ?? '' ) );
	}

	public function test_invalid_notification_email_returns_bad_request(): void {
		$endpoint = new Settings_Endpoint();
		$request  = new \WP_REST_Request( 'POST', '/enkypt/v1/settings' );
		$request->set_param( 'scope', 'site' );
		$request->set_json_params(
			array(
				'reports_email' => 'invalid@@example',
			)
		);

		$response = $endpoint->update_settings( $request );
		$data     = $response->get_data();

		$this->assertSame( 400, $response->get_status() );
		$this->assertFalse( (bool) ( $data['success'] ?? true ) );
		$this->assertSame( 'Please enter a valid notification email address.', (string) ( $data['message'] ?? '' ) );
	}

	public function test_email_alerts_cannot_be_enabled_without_email(): void {
		$endpoint = new Settings_Endpoint();
		$request  = new \WP_REST_Request( 'POST', '/enkypt/v1/settings' );
		$request->set_param( 'scope', 'site' );
		$request->set_json_params(
			array(
				'reports_enabled' => true,
				'reports_email'   => '',
			)
		);

		$response = $endpoint->update_settings( $request );
		$data     = $response->get_data();

		$this->assertSame( 400, $response->get_status() );
		$this->assertFalse( (bool) ( $data['success'] ?? true ) );
		$this->assertSame(
			'A valid notification email is required when email alerts are enabled.',
			(string) ( $data['message'] ?? '' )
		);
	}
}
