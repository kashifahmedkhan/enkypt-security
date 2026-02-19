<?php
/**
 * Logger utility class
 *
 * @package WP_Cipher
 * @subpackage Utils
 * @since 2.0.0
 */

declare( strict_types=1 );

namespace WP_Cipher\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WP_Cipher_Logger
 *
 * Handles activity logging to the wpcipher_security_logs database table.
 *
 * @since 2.0.0
 */
class WP_Cipher_Logger {

	/**
	 * Log an event to the activity log.
	 *
	 * @param string $event_type  Event type identifier.
	 * @param string $description Human-readable description.
	 * @param string $severity    Severity level: info, warning, critical.
	 * @param array  $metadata    Optional additional metadata.
	 * @return int|false Insert ID on success, false on failure.
	 */
	public static function log(
		string $event_type,
		string $description,
		string $severity = 'info',
		array $metadata = array()
	) {
		global $wpdb;

		$user_id  = get_current_user_id();
		$user     = wp_get_current_user();
		$username = $user->exists() ? $user->user_login : '';

		$result = $wpdb->insert(
			$wpdb->prefix . WPCIPHER_DB_PREFIX . 'logs',
			array(
				'event_type'  => sanitize_text_field( $event_type ),
				'user_id'     => $user_id,
				'username'    => sanitize_user( $username ),
				'ip_address'  => self::get_client_ip(),
				'user_agent'  => isset( $_SERVER['HTTP_USER_AGENT'] )
					? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 255 )
					: '',
				'description' => sanitize_text_field( $description ),
				'severity'    => in_array( $severity, array( 'info', 'warning', 'critical' ), true )
					? $severity
					: 'info',
				'metadata'    => ! empty( $metadata ) ? wp_json_encode( $metadata ) : null,
				'created_at'  => current_time( 'mysql' ),
			),
			array( '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		if ( false === $result ) {
			return false;
		}

		return (int) $wpdb->insert_id;
	}

	/**
	 * Get activity logs with filtering and pagination.
	 *
	 * @param array $args {
	 *     Optional. Query arguments.
	 *
	 *     @type int    $limit      Number of results. Default 50.
	 *     @type int    $offset     Offset for pagination. Default 0.
	 *     @type string $event_type Filter by event type.
	 *     @type string $severity   Filter by severity.
	 *     @type string $date_from  Filter by start date (Y-m-d H:i:s).
	 *     @type string $date_to    Filter by end date (Y-m-d H:i:s).
	 * }
	 * @return array{ logs: array, total: int }
	 */
	public static function get_logs( array $args = array() ): array {
		global $wpdb;

		$defaults = array(
			'limit'      => 50,
			'offset'     => 0,
			'event_type' => '',
			'severity'   => '',
			'date_from'  => '',
			'date_to'    => '',
		);

		$args   = wp_parse_args( $args, $defaults );
		$table  = $wpdb->prefix . WPCIPHER_DB_PREFIX . 'logs';
		$where  = array( '1=1' );
		$values = array();

		if ( ! empty( $args['event_type'] ) ) {
			$where[]  = 'event_type = %s';
			$values[] = $args['event_type'];
		}

		if ( ! empty( $args['severity'] ) ) {
			$where[]  = 'severity = %s';
			$values[] = $args['severity'];
		}

		if ( ! empty( $args['date_from'] ) ) {
			$where[]  = 'created_at >= %s';
			$values[] = $args['date_from'];
		}

		if ( ! empty( $args['date_to'] ) ) {
			$where[]  = 'created_at <= %s';
			$values[] = $args['date_to'];
		}

		$where_clause = implode( ' AND ', $where );

		// Get total count.
		if ( ! empty( $values ) ) {
			$total = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$table} WHERE {$where_clause}", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					...$values
				)
			);
		} else {
			$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}

		// Get paginated results.
		$query_values   = array_merge( $values, array( (int) $args['limit'], (int) $args['offset'] ) );
		$prepared_query = $wpdb->prepare(
			"SELECT * FROM {$table} WHERE {$where_clause} ORDER BY created_at DESC LIMIT %d OFFSET %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			...$query_values
		);

		$logs = $wpdb->get_results( $prepared_query, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		return array(
			'logs'  => is_array( $logs ) ? $logs : array(),
			'total' => $total,
		);
	}

	/**
	 * Clear all activity logs.
	 *
	 * @return bool True on success.
	 */
	public static function clear_logs(): bool {
		global $wpdb;

		$table  = $wpdb->prefix . WPCIPHER_DB_PREFIX . 'logs';
		$result = $wpdb->query( "TRUNCATE TABLE {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		return false !== $result;
	}

	/**
	 * Clean up logs older than the specified number of days.
	 *
	 * @param int $days Number of days to retain. Default 30.
	 * @return int Number of deleted rows.
	 */
	public static function cleanup_old_logs( int $days = 30 ): int {
		global $wpdb;

		$table  = $wpdb->prefix . WPCIPHER_DB_PREFIX . 'logs';
		$result = $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$table} WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$days
			)
		);

		return false !== $result ? (int) $result : 0;
	}

	/**
	 * Get the client IP address.
	 *
	 * @return string Client IP address.
	 */
	public static function get_client_ip(): string {
		$headers = array(
			'HTTP_CF_CONNECTING_IP',
			'HTTP_X_FORWARDED_FOR',
			'HTTP_X_REAL_IP',
			'REMOTE_ADDR',
		);

		foreach ( $headers as $header ) {
			if ( ! empty( $_SERVER[ $header ] ) ) {
				$ip = sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) );

				// HTTP_X_FORWARDED_FOR may contain multiple IPs; take the first.
				if ( 'HTTP_X_FORWARDED_FOR' === $header && strpos( $ip, ',' ) !== false ) {
					$ip = trim( explode( ',', $ip )[0] );
				}

				if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
					return $ip;
				}
			}
		}

		return '127.0.0.1';
	}
}
