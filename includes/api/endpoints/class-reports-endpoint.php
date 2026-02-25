<?php
/**
 * Reports REST API endpoint
 *
 * @package CipherWiz
 * @subpackage API\Endpoints
 * @since 1.0.0
 */

declare( strict_types=1 );

namespace CipherWiz\API\Endpoints; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use CipherWiz\API\CipherWiz_API;
use CipherWiz\Modules\CipherWiz_Reports;

/**
 * Class Reports_Endpoint
 *
 * Routes:
 *   GET  /reports/latest    — most recently generated report data
 *   GET  /reports/history   — list of past report summaries
 *   POST /reports/generate  — generate a new report now
 *   POST /reports/email     — send the latest report via email
 *
 * @since 1.0.0
 */
class Reports_Endpoint {

	/**
	 * Register REST routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		// GET /reports/latest.
		register_rest_route(
			CipherWiz_API::NAMESPACE,
			'/reports/latest',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_latest' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);

		// GET /reports/history.
		register_rest_route(
			CipherWiz_API::NAMESPACE,
			'/reports/history',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_history' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);

		// POST /reports/generate.
		register_rest_route(
			CipherWiz_API::NAMESPACE,
			'/reports/generate',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'generate' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);

		// POST /reports/email.
		register_rest_route(
			CipherWiz_API::NAMESPACE,
			'/reports/email',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'send_email' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'to' => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_email',
					),
				),
			)
		);

		// GET /reports/download.
		register_rest_route(
			CipherWiz_API::NAMESPACE,
			'/reports/download',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'download' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);
	}

	/**
	 * Return the latest report.
	 *
	 * @return \WP_REST_Response Report or null.
	 */
	public function get_latest(): \WP_REST_Response {
		$report = CipherWiz_Reports::get_latest();

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => $report,
			)
		);
	}

	/**
	 * Return the report history.
	 *
	 * @return \WP_REST_Response History list.
	 */
	public function get_history(): \WP_REST_Response {
		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => CipherWiz_Reports::get_history(),
			)
		);
	}

	/**
	 * Generate a new report.
	 *
	 * @return \WP_REST_Response Generated report.
	 */
	public function generate(): \WP_REST_Response {
		$report = CipherWiz_Reports::generate();

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => $report,
			)
		);
	}

	/**
	 * Send the latest report via email.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Send result.
	 */
	public function send_email( \WP_REST_Request $request ): \WP_REST_Response {
		$report = CipherWiz_Reports::get_latest();

		if ( null === $report ) {
			// Generate one first.
			$report = CipherWiz_Reports::generate();
		}

		// Allow overriding the recipient.
		$to = sanitize_email( (string) $request->get_param( 'to' ) );
		if ( ! empty( $to ) ) {
			$settings                  = get_option( 'cipherwiz_settings', array() );
			$settings['reports_email'] = $to;
			update_option( 'cipherwiz_settings', $settings );
		}

		$sent = CipherWiz_Reports::send_email( $report );

		return rest_ensure_response(
			array(
				'success' => $sent,
				'data'    => array( 'sent' => $sent ),
				'message' => $sent ? null : 'Email could not be sent. Check your WordPress email configuration.',
			)
		);
	}

	/**
	 * Download the latest report as a PDF document.
	 *
	 * @return \WP_REST_Response JSON response with base64-encoded PDF data.
	 */
	public function download(): \WP_REST_Response {
		$report = CipherWiz_Reports::get_latest();
		if ( null === $report ) {
			$report = CipherWiz_Reports::generate();
		}

		$pdf      = CipherWiz_Reports::generate_pdf( $report );
		$filename = 'cipherwiz-report-' . gmdate( 'Y-m-d' ) . '.pdf';

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array(
					'filename'   => $filename,
					'pdf_base64' => base64_encode( $pdf ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Base64 encoding required for PDF binary transport over JSON.
				),
			)
		);
	}

	/**
	 * Check permissions.
	 *
	 * @return bool True if user has manage_options capability.
	 */
	public function check_permissions(): bool {
		return current_user_can( 'manage_options' );
	}
}
