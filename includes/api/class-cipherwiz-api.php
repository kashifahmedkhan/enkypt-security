<?php
/**
 * REST API handler
 *
 * @package CipherWiz
 * @subpackage API
 * @since 1.0.0
 */

declare( strict_types=1 );

namespace CipherWiz\API; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use CipherWiz\API\Endpoints\Scan_Endpoint;
use CipherWiz\API\Endpoints\Threats_Endpoint;
use CipherWiz\API\Endpoints\Settings_Endpoint;
use CipherWiz\API\Endpoints\Logs_Endpoint;
use CipherWiz\API\Endpoints\License_Endpoint;
use CipherWiz\API\Endpoints\File_Integrity_Endpoint;
use CipherWiz\API\Endpoints\WAF_Endpoint;
use CipherWiz\API\Endpoints\Vulnerabilities_Endpoint;
use CipherWiz\API\Endpoints\TwoFA_Endpoint;
use CipherWiz\API\Endpoints\Country_Blocking_Endpoint;
use CipherWiz\API\Endpoints\Reports_Endpoint;
use CipherWiz\Modules\CipherWiz_Health_Score;
use CipherWiz\Modules\CipherWiz_Malware_Scanner;
use CipherWiz\Modules\CipherWiz_Vulnerability_Scanner;
use CipherWiz\Modules\CipherWiz_WAF;
use CipherWiz\CipherWiz_License_Manager;
use CipherWiz\Utils\CipherWiz_Logger;

/**
 * Class CipherWiz_API
 *
 * Registers all REST API routes and loads endpoint controllers.
 *
 * @since 1.0.0
 */
class CipherWiz_API {

	/**
	 * REST API namespace.
	 *
	 * @var string
	 */
	public const NAMESPACE = 'cipherwiz/v1';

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
		add_action(
			CipherWiz_Malware_Scanner::MULTISITE_RUNNER_HOOK,
			array( 'CipherWiz\Modules\CipherWiz_Malware_Scanner', 'process_multisite_scan_queue' )
		);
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

		register_rest_route(
			self::NAMESPACE,
			'/multisite/overview',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_multisite_overview' ),
				'permission_callback' => array( $this, 'check_network_permissions' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/multisite/bulk-scan',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'bulk_scan_multisite' ),
				'permission_callback' => array( $this, 'check_network_permissions' ),
				'args'                => array(
					'site_ids'  => array(
						'type'    => 'array',
						'default' => array(),
					),
					'scan_type' => array(
						'type'    => 'string',
						'default' => 'quick',
						'enum'    => array( 'quick', 'full', 'deep' ),
					),
				),
			)
		);
	}

	/**
	 * Check if the current user has permission to access the API.
	 *
	 * @return bool True if user has manage_options capability.
	 */
	public function check_permissions(): bool {
		return current_user_can( 'manage_options' ) || current_user_can( 'manage_network_options' );
	}

	/**
	 * Check if the current user can manage multisite network data.
	 *
	 * @return bool True when user can manage network options.
	 */
	public function check_network_permissions(): bool {
		return is_multisite() && current_user_can( 'manage_network_options' );
	}

	/**
	 * Get security health score.
	 *
	 * @return \WP_REST_Response Health score response.
	 */
	public function get_health_score(): \WP_REST_Response {
		$health_score = new CipherWiz_Health_Score();
		$result       = $health_score->calculate_score();

		CipherWiz_Logger::log(
			'health_check',
			sprintf(
				/* translators: 1: score, 2: grade */
				__( 'Health score calculated: %1$d (%2$s)', 'cipherwiz' ),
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

	/**
	 * Get aggregate security stats across multisite subsites.
	 *
	 * @return \WP_REST_Response Multisite overview response.
	 */
	public function get_multisite_overview(): \WP_REST_Response {
		if ( ! is_multisite() ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'Multisite is not enabled.', 'cipherwiz' ),
				),
				400
			);
		}

		$site_ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);
		$site_ids = array_map( 'intval', $site_ids );

		$license_manager = new CipherWiz_License_Manager();
		if ( ! $license_manager->has_feature( 'multisite_dashboard' ) ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'Multi-site dashboard requires a Growth or Scale plan.', 'cipherwiz' ),
				),
				403
			);
		}

		$tier        = $license_manager->get_tier();
		$site_limit  = $license_manager->get_multisite_limit();
		$limit_check = $license_manager->check_multisite_limit();

		$overview = array(
			'generated_at' => current_time( 'mysql' ),
			'license'      => array(
				'tier'         => $tier,
				'site_limit'   => $site_limit >= PHP_INT_MAX ? 0 : $site_limit,
				'within_limit' => ! is_wp_error( $limit_check ),
				'message'      => is_wp_error( $limit_check ) ? $limit_check->get_error_message() : '',
			),
			'totals'       => array(
				'sites'                => 0,
				'average_health_score' => 0,
				'open_threats'         => 0,
				'open_vulnerabilities' => 0,
				'waf_blocked_today'    => 0,
			),
			'sites'        => array(),
		);

		$health_score_total = 0;

		foreach ( $site_ids as $site_id ) {
			$details = get_blog_details( $site_id );
			if ( ! $details ) {
				continue;
			}

			switch_to_blog( $site_id );
			try {
				$health          = ( new CipherWiz_Health_Score() )->calculate_score();
				$latest_scan     = get_option( CipherWiz_Malware_Scanner::LAST_SCAN_OPTION, array() );
				$site_scan_state = CipherWiz_Malware_Scanner::get_site_scan_status();
				$threats         = CipherWiz_Malware_Scanner::get_threats( 1, 0, 'all' );
				$vulnerabilities = CipherWiz_Vulnerability_Scanner::get_scan_status();
				$waf_stats       = CipherWiz_WAF::get_stats();

				$scan_status_raw = (string) ( $site_scan_state['status'] ?? '' );
				if ( '' === $scan_status_raw ) {
					$scan_status_raw = (string) ( $latest_scan['status'] ?? 'not_run' );
				}
				$scan_status     = $this->normalize_multisite_scan_status( $scan_status_raw );
				$last_scanned_at = (string) ( $site_scan_state['last_scanned_at'] ?? '' );
				if ( '' === $last_scanned_at ) {
					$last_scanned_at = (string) ( $site_scan_state['completed_at'] ?? '' );
				}
				if ( '' === $last_scanned_at ) {
					$last_scanned_at = (string) ( $latest_scan['scanned_at'] ?? '' );
				}
				$scan_progress = (int) ( $site_scan_state['progress'] ?? 0 );
				if ( 'completed' === $scan_status ) {
					$scan_progress = 100;
				}

				$site_data = array(
					'blog_id'              => $site_id,
					'name'                 => $details->blogname,
					'url'                  => $details->siteurl,
					'health_score'         => (int) ( $health['score'] ?? 0 ),
					'health_grade'         => (string) ( $health['grade'] ?? 'F' ),
					'open_threats'         => (int) ( $threats['total'] ?? 0 ),
					'open_vulnerabilities' => (int) ( $vulnerabilities['total_open'] ?? 0 ),
					'waf_blocked_today'    => (int) ( $waf_stats['total_today'] ?? 0 ),
					'last_scan_status'     => $scan_status,
					'last_scanned_at'      => $last_scanned_at,
					'scan_progress'        => max( 0, min( 100, $scan_progress ) ),
				);
			} finally {
				restore_current_blog();
			}

			$health_score_total                         += $site_data['health_score'];
			$overview['totals']['open_threats']         += $site_data['open_threats'];
			$overview['totals']['open_vulnerabilities'] += $site_data['open_vulnerabilities'];
			$overview['totals']['waf_blocked_today']    += $site_data['waf_blocked_today'];
			$overview['sites'][]                         = $site_data;
		}

		$site_count                                 = count( $overview['sites'] );
		$overview['totals']['sites']                = $site_count;
		$overview['totals']['average_health_score'] = $site_count > 0
			? (int) round( $health_score_total / $site_count )
			: 0;

		return new \WP_REST_Response(
			array(
				'success' => true,
				'data'    => $overview,
			),
			200
		);
	}

	/**
	 * Trigger scans across multiple subsites.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Bulk scan response.
	 */
	public function bulk_scan_multisite( \WP_REST_Request $request ): \WP_REST_Response {
		if ( ! is_multisite() ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'Multisite is not enabled.', 'cipherwiz' ),
				),
				400
			);
		}

		$license_manager = new CipherWiz_License_Manager();
		if ( ! $license_manager->has_feature( 'multisite_dashboard' ) ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'Multi-site dashboard requires a Growth or Scale plan.', 'cipherwiz' ),
				),
				403
			);
		}

		$requested_site_ids = $this->sanitize_site_ids( $request->get_param( 'site_ids' ) );
		$all_site_ids       = get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);
		$all_site_ids       = array_map( 'intval', $all_site_ids );

		$target_site_ids = empty( $requested_site_ids )
			? $all_site_ids
			: array_values( array_intersect( $all_site_ids, $requested_site_ids ) );

		$site_limit = $license_manager->get_multisite_limit();
		if ( $site_limit > 0 && count( $target_site_ids ) > $site_limit ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => sprintf(
						/* translators: %d: subsite limit */
						__( 'Your plan supports bulk scans for up to %d subsites at a time.', 'cipherwiz' ),
						$site_limit
					),
				),
				403
			);
		}

		if ( empty( $target_site_ids ) ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'No eligible subsites found for bulk scan.', 'cipherwiz' ),
				),
				400
			);
		}

		$scan_type = sanitize_key( (string) ( $request->get_param( 'scan_type' ) ?? 'quick' ) );
		if ( ! in_array( $scan_type, array( 'quick', 'full', 'deep' ), true ) ) {
			$scan_type = 'quick';
		}

		$started = array();
		$queued  = 0;
		$active  = 0;

		foreach ( $target_site_ids as $site_id ) {
			$queue_result = CipherWiz_Malware_Scanner::queue_multisite_scan( $site_id, $scan_type );
			$started[]    = array(
				'blog_id'        => (int) ( $queue_result['blog_id'] ?? $site_id ),
				'scan_id'        => (string) ( $queue_result['scan_id'] ?? '' ),
				'status'         => (string) ( $queue_result['status'] ?? 'queued' ),
				'progress'       => (int) ( $queue_result['progress'] ?? 0 ),
				'enqueued'       => ! empty( $queue_result['enqueued'] ),
				'already_active' => ! empty( $queue_result['already_active'] ),
			);
			if ( ! empty( $queue_result['enqueued'] ) ) {
				++$queued;
			}
			if ( ! empty( $queue_result['already_active'] ) ) {
				++$active;
			}
		}
		$run_summary = CipherWiz_Malware_Scanner::process_multisite_scan_queue();

		return new \WP_REST_Response(
			array(
				'success' => true,
				'data'    => array(
					'started'              => $started,
					'total_sites'          => count( $started ),
					'queued_sites'         => $queued,
					'already_active_sites' => $active,
					'runner'               => array(
						'processed' => (int) ( $run_summary['processed'] ?? 0 ),
						'remaining' => (int) ( $run_summary['remaining'] ?? 0 ),
					),
				),
			),
			200
		);
	}

	/**
	 * Normalize multisite scan status labels.
	 *
	 * @param string $status Raw status.
	 * @return string Normalized status label.
	 */
	private function normalize_multisite_scan_status( string $status ): string {
		$status = sanitize_key( $status );
		if ( 'complete' === $status ) {
			return 'completed';
		}

		return in_array( $status, array( 'queued', 'running', 'completed', 'failed', 'not_run' ), true )
			? $status
			: 'not_run';
	}

	/**
	 * Sanitize a list of incoming site IDs.
	 *
	 * @param mixed $raw Raw request value.
	 * @return int[] Sanitized unique IDs.
	 */
	private function sanitize_site_ids( $raw ): array {
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$ids = array_map( 'absint', $raw );
		$ids = array_filter(
			$ids,
			static function ( int $id ): bool {
				return $id > 0;
			}
		);

		return array_values( array_unique( $ids ) );
	}
}
