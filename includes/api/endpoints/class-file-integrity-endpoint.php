<?php
/**
 * File Integrity REST API endpoint
 *
 * @package Enkypt Security
 * @subpackage API\Endpoints
 * @since 1.0.0
 */

declare( strict_types=1 );

namespace Enkypt\API\Endpoints; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Enkypt\API\Enkypt_API;
use Enkypt\Modules\Enkypt_File_Integrity;

/**
 * Class File_Integrity_Endpoint
 *
 * Exposes file integrity status, baseline management, and manual checks.
 *
 * Routes:
 *   GET  /enkypt/v1/file-integrity            — get stored status
 *   POST /enkypt/v1/file-integrity/baseline   — set/reset baseline
 *   POST /enkypt/v1/file-integrity/check      — run a manual check
 *
 * @since 1.0.0
 */
class File_Integrity_Endpoint {

	/**
	 * File integrity module instance.
	 *
	 * @var Enkypt_File_Integrity
	 */
	private Enkypt_File_Integrity $module;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->module = new Enkypt_File_Integrity();
	}

	/**
	 * Register REST routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			Enkypt_API::NAMESPACE,
			'/file-integrity',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_status' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);

		register_rest_route(
			Enkypt_API::NAMESPACE,
			'/file-integrity/baseline',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'set_baseline' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);

		register_rest_route(
			Enkypt_API::NAMESPACE,
			'/file-integrity/check',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'run_check' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);
	}

	/**
	 * Return stored file integrity status (no re-scan).
	 *
	 * @return \WP_REST_Response Status response.
	 */
	public function get_status(): \WP_REST_Response {
		return new \WP_REST_Response(
			array(
				'success' => true,
				'data'    => $this->module->get_status(),
			),
			200
		);
	}

	/**
	 * Set (or reset) the file integrity baseline.
	 *
	 * Hashes all monitored files and stores them as the reference state.
	 * This operation may take a few seconds on large installs.
	 *
	 * @return \WP_REST_Response Baseline summary response.
	 */
	public function set_baseline(): \WP_REST_Response {
		$result = $this->module->set_baseline();

		return new \WP_REST_Response(
			array(
				'success' => true,
				'data'    => $result,
			),
			200
		);
	}

	/**
	 * Run a file integrity check against the stored baseline.
	 *
	 * @return \WP_REST_Response Check result response.
	 */
	public function run_check(): \WP_REST_Response {
		$result = $this->module->run_check();

		return new \WP_REST_Response(
			array(
				'success' => true,
				'data'    => $result,
			),
			200
		);
	}

	/**
	 * Check permissions — manage_options required.
	 *
	 * @return bool True if the current user has permission.
	 */
	public function check_permissions(): bool {
		return current_user_can( 'manage_options' );
	}
}
