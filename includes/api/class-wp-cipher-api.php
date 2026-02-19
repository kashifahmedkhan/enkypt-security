<?php
/**
 * REST API handler
 *
 * @package WP_Cipher
 * @subpackage API
 * @since 2.0.0
 */

declare( strict_types=1 );

namespace WP_Cipher\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Cipher\API\Endpoints\Scan_Endpoint;
use WP_Cipher\API\Endpoints\Threats_Endpoint;
use WP_Cipher\API\Endpoints\Settings_Endpoint;
use WP_Cipher\API\Endpoints\Logs_Endpoint;
use WP_Cipher\API\Endpoints\License_Endpoint;
use WP_Cipher\API\Endpoints\File_Integrity_Endpoint;
use WP_Cipher\API\Endpoints\WAF_Endpoint;
use WP_Cipher\API\Endpoints\Vulnerabilities_Endpoint;
use WP_Cipher\API\Endpoints\TwoFA_Endpoint;
use WP_Cipher\API\Endpoints\Country_Blocking_Endpoint;
use WP_Cipher\API\Endpoints\Reports_Endpoint;
use WP_Cipher\Modules\WP_Cipher_Health_Score;
use WP_Cipher\Utils\WP_Cipher_Logger;

/**
 * Class WP_Cipher_API
 *
 * Registers all REST API routes and loads endpoint controllers.
 *
 * @since 2.0.0
 */
class WP_Cipher_API {

	/**
	 * REST API namespace.
	 *
	 * @var string
	 */
	public const NAMESPACE = 'wp-cipher/v1';

	/**
	 * Endpoint instances.
	 *
	 * @var array<object>
	 */
	private array $endpoints = array();

	/**
	 * Initialize the API.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register all REST API routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		$this->endpoints = array(
			new Scan_Endpoint(),
			new Threats_Endpoint(),
			new Settings_Endpoint(),
			new Logs_Endpoint(),
			new License_Endpoint(),
			new File_Integrity_Endpoint(),
			new WAF_Endpoint(),
			new Vulnerabilities_Endpoint(),
			new TwoFA_Endpoint(),
			new Country_Blocking_Endpoint(),
			new Reports_Endpoint(),
		);

		foreach ( $this->endpoints as $endpoint ) {
			$endpoint->register_routes();
		}

		register_rest_route(
			self::NAMESPACE,
			'/health-score',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_health_score' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);
	}

	/**
	 * Check if the current user has permission to access the API.
	 *
	 * @return bool True if user has manage_options capability.
	 */
	public function check_permissions(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Get security health score.
	 *
	 * @return \WP_REST_Response Health score response.
	 */
	public function get_health_score(): \WP_REST_Response {
		$health_score = new WP_Cipher_Health_Score();
		$result       = $health_score->calculate_score();

		WP_Cipher_Logger::log(
			'health_check',
			sprintf(
				/* translators: 1: score, 2: grade */
				__( 'Health score calculated: %1$d (%2$s)', 'wp-cipher' ),
				$result['score'],
				$result['grade']
			),
			'info'
		);

		return new \WP_REST_Response(
			array(
				'success' => true,
				'data'    => $result,
			),
			200
		);
	}
}
