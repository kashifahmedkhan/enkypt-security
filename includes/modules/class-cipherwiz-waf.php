<?php
/**
 * Web Application Firewall (WAF) module
 *
 * @package CipherWiz
 * @subpackage Modules
 * @since 1.0.0
 */

declare( strict_types=1 );

namespace CipherWiz\Modules; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use CipherWiz\Utils\CipherWiz_Logger;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.PreparedSQL.NotPrepared -- WAF analytics rely on direct aggregate queries.

/**
 * Class CipherWiz_WAF
 *
 * Inspects incoming HTTP requests against a rule set loaded from
 * data/waf-rules.json. Supports two operating modes:
 *
 *   block   — matching requests are logged AND terminated with a 403.
 *   monitor — matching requests are logged only (no blocking).
 *
 * Per-IP whitelist and blacklist are stored in WP options. Whitelisted IPs
 * skip inspection entirely. Blacklisted IPs are always blocked.
 *
 * @since 1.0.0
 */
class CipherWiz_WAF {

	/**
	 * Option key for the IP whitelist.
	 */
	const WHITELIST_OPTION = 'cipherwiz_waf_whitelist';

	/**
	 * Option key for the IP blacklist.
	 */
	const BLACKLIST_OPTION = 'cipherwiz_waf_blacklist';

	/**
	 * POST body keys excluded from inspection to avoid false-positives.
	 * (e.g., login password, post content from the editor.)
	 *
	 * @var string[]
	 */
	private static array $skip_post_keys = array(
		'pwd',
		'password',
		'pass',
		'post_content',
		'content',
		'excerpt',
		'post_excerpt',
		'_wpnonce',
		'_wp_http_referer',
	);

	/**
	 * Cached WAF rules loaded from JSON.
	 *
	 * @var array<int, array<string, string>>|null
	 */
	private static ?array $rules_cache = null;

	// -------------------------------------------------------------------------
	// Bootstrap
	// -------------------------------------------------------------------------

	/**
	 * Register the request inspection hook.
	 *
	 * Called by CipherWiz_Core::load_modules(). Hooks into 'init' with the
	 * highest-possible priority so the WAF fires before any plugin or theme
	 * code processes the request.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'init', array( $this, 'inspect_request' ), 1 );
	}

	// -------------------------------------------------------------------------
	// Request inspection (public because it's an action callback)
	// -------------------------------------------------------------------------

	/**
	 * Inspect the current request and block or log if a rule matches.
	 *
	 * @return void
	 */
	public function inspect_request(): void {
		$settings = get_option( 'cipherwiz_settings', array() );

		if ( empty( $settings['waf_enabled'] ) ) {
			return;
		}

		$mode           = $settings['waf_mode'] ?? 'monitor';
		$ip             = self::get_client_ip();
		$request_uri    = self::get_server_value( 'REQUEST_URI', '' );
		$request_method = self::get_server_value( 'REQUEST_METHOD', 'GET' );
		$user_agent     = substr( self::get_server_value( 'HTTP_USER_AGENT', '' ), 0, 1024 );

		// Whitelisted IPs bypass inspection entirely.
		$whitelist = get_option( self::WHITELIST_OPTION, array() );
		if ( is_array( $whitelist ) && in_array( $ip, $whitelist, true ) ) {
			return;
		}

		// Blacklisted IPs are always blocked, regardless of mode.
		$blacklist = get_option( self::BLACKLIST_OPTION, array() );
		if ( is_array( $blacklist ) && in_array( $ip, $blacklist, true ) ) {
			self::log_event(
				array(
					'ip_address'     => $ip,
					'attack_type'    => 'blacklist',
					'blocked_url'    => $request_uri,
					'request_method' => $request_method,
					'user_agent'     => substr( $user_agent, 0, 255 ),
					'rule_matched'   => 'IP blacklist',
					'severity'       => 'high',
				)
			);
			self::block_request( __( 'IP is blacklisted.', 'cipherwiz' ) );
			return;
		}

		// Build request payload and run rule matching.
		$payload = self::build_payload();
		$matched = self::match_rules( $payload, $user_agent );

		if ( null === $matched ) {
			return;
		}

		// Log the event.
		self::log_event(
			array(
				'ip_address'     => $ip,
				'attack_type'    => $matched['type'] ?? 'unknown',
				'blocked_url'    => substr( $request_uri, 0, 2048 ),
				'request_method' => $request_method,
				'user_agent'     => substr( $user_agent, 0, 255 ),
				'rule_matched'   => $matched['id'] . ': ' . ( $matched['name'] ?? '' ),
				'severity'       => $matched['severity'] ?? 'medium',
			)
		);

		// In block mode (and when the rule action is 'block'), terminate the request.
		if ( 'block' === $mode && ( $matched['action'] ?? 'block' ) === 'block' ) {
			self::block_request( __( 'Request blocked by CipherWiz WAF.', 'cipherwiz' ) );
		}
	}

	// -------------------------------------------------------------------------
	// Public API — used by WAF_Endpoint
	// -------------------------------------------------------------------------

	/**
	 * Retrieve paginated WAF log entries.
	 *
	 * @param array{limit: int, offset: int, attack_type?: string} $args Query args.
	 * @return array{logs: array, total: int} Result set.
	 */
	public static function get_logs( array $args ): array {
		global $wpdb;

		$table       = $wpdb->prefix . CIPHERWIZ_DB_PREFIX . 'waf_logs';
		$limit       = max( 1, (int) ( $args['limit'] ?? 50 ) );
		$offset      = max( 0, (int) ( $args['offset'] ?? 0 ) );
		$attack_type = ! empty( $args['attack_type'] ) ? sanitize_text_field( (string) $args['attack_type'] ) : '';
		$severity    = ! empty( $args['severity'] ) ? sanitize_text_field( (string) $args['severity'] ) : '';

		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared -- Plugin table names are static/trusted.
		if ( '' !== $attack_type && '' !== $severity ) {
			$query       = $wpdb->prepare(
				'SELECT * FROM ' . $table . ' WHERE attack_type = %s AND severity = %s ORDER BY created_at DESC LIMIT %d OFFSET %d',
				$attack_type,
				$severity,
				$limit,
				$offset
			);
			$count_query = $wpdb->prepare(
				'SELECT COUNT(*) FROM ' . $table . ' WHERE attack_type = %s AND severity = %s',
				$attack_type,
				$severity
			);
		} elseif ( '' !== $attack_type ) {
			$query       = $wpdb->prepare(
				'SELECT * FROM ' . $table . ' WHERE attack_type = %s ORDER BY created_at DESC LIMIT %d OFFSET %d',
				$attack_type,
				$limit,
				$offset
			);
			$count_query = $wpdb->prepare(
				'SELECT COUNT(*) FROM ' . $table . ' WHERE attack_type = %s',
				$attack_type
			);
		} elseif ( '' !== $severity ) {
			$query       = $wpdb->prepare(
				'SELECT * FROM ' . $table . ' WHERE severity = %s ORDER BY created_at DESC LIMIT %d OFFSET %d',
				$severity,
				$limit,
				$offset
			);
			$count_query = $wpdb->prepare(
				'SELECT COUNT(*) FROM ' . $table . ' WHERE severity = %s',
				$severity
			);
		} else {
			$query       = $wpdb->prepare(
				'SELECT * FROM ' . $table . ' ORDER BY created_at DESC LIMIT %d OFFSET %d',
				$limit,
				$offset
			);
			$count_query = 'SELECT COUNT(*) FROM ' . $table;
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $query is prepared above.
		$logs = $wpdb->get_results( $query, ARRAY_A );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $count_query is prepared above (or static trusted table count query).
		$total = (int) $wpdb->get_var( $count_query );

		return array(
			'logs'  => is_array( $logs ) ? $logs : array(),
			'total' => $total,
		);
	}

	/**
	 * Return aggregate WAF statistics.
	 *
	 * @return array{total_today: int, total_week: int, total_month: int, by_type: array, mode: string, enabled: bool} Stats.
	 */
	public static function get_stats(): array {
		global $wpdb;

		$settings    = get_option( 'cipherwiz_settings', array() );
		$table       = $wpdb->prefix . CIPHERWIZ_DB_PREFIX . 'waf_logs';
		$week_ago    = gmdate( 'Y-m-d H:i:s', strtotime( '-7 days' ) );
		$month_ago   = gmdate( 'Y-m-d H:i:s', strtotime( '-30 days' ) );
		$today_start = gmdate( 'Y-m-d 00:00:00' );

		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared -- Plugin table names are static/trusted.
		$counts = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT
					SUM(CASE WHEN created_at >= %s THEN 1 ELSE 0 END) AS total_today,
					SUM(CASE WHEN created_at >= %s THEN 1 ELSE 0 END) AS total_week,
					SUM(CASE WHEN created_at >= %s THEN 1 ELSE 0 END) AS total_month
				FROM ' . $table,
				$today_start,
				$week_ago,
				$month_ago
			),
			ARRAY_A
		);

		$by_type_rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT attack_type, COUNT(*) AS count FROM ' . $table . ' WHERE created_at >= %s GROUP BY attack_type ORDER BY count DESC',
				$month_ago
			),
			ARRAY_A
		);
		$by_type      = array();
		foreach ( (array) $by_type_rows as $row ) {
			$by_type[ $row['attack_type'] ] = (int) $row['count'];
		}

		$total_today = is_array( $counts ) ? (int) ( $counts['total_today'] ?? 0 ) : 0;
		$total_week  = is_array( $counts ) ? (int) ( $counts['total_week'] ?? 0 ) : 0;
		$total_month = is_array( $counts ) ? (int) ( $counts['total_month'] ?? 0 ) : 0;

		return array(
			'total_today' => $total_today,
			'total_week'  => $total_week,
			'total_month' => $total_month,
			'by_type'     => $by_type,
			'mode'        => $settings['waf_mode'] ?? 'monitor',
			'enabled'     => ! empty( $settings['waf_enabled'] ),
		);
	}

	/**
	 * Return the current IP whitelist or blacklist.
	 *
	 * @param string $list_type 'whitelist' or 'blacklist'.
	 * @return string[] List of IP addresses.
	 */
	public static function get_ip_list( string $list_type = 'whitelist' ): array {
		$option = 'whitelist' === $list_type ? self::WHITELIST_OPTION : self::BLACKLIST_OPTION;
		$list   = get_option( $option, array() );
		return is_array( $list ) ? $list : array();
	}

	/**
	 * Add an IP address to a list.
	 *
	 * @param string $ip        IP address to add (IPv4 or IPv6).
	 * @param string $list_type 'whitelist' or 'blacklist'.
	 * @return bool True if added (false if already present or invalid).
	 */
	public static function add_ip( string $ip, string $list_type = 'blacklist' ): bool {
		$ip = sanitize_text_field( $ip );

		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return false;
		}

		$option = 'whitelist' === $list_type ? self::WHITELIST_OPTION : self::BLACKLIST_OPTION;
		$list   = get_option( $option, array() );

		if ( ! is_array( $list ) ) {
			$list = array();
		}

		if ( in_array( $ip, $list, true ) ) {
			return false; // Already in list.
		}

		$list[] = $ip;
		update_option( $option, $list );

		CipherWiz_Logger::log(
			'waf_ip_' . $list_type,
			sprintf(
				/* translators: 1: IP address, 2: list type (whitelist/blacklist) */
				__( 'IP %1$s added to WAF %2$s', 'cipherwiz' ),
				$ip,
				$list_type
			),
			'info',
			array(
				'ip'   => $ip,
				'list' => $list_type,
			)
		);

		return true;
	}

	/**
	 * Remove an IP address from a list.
	 *
	 * @param string $ip        IP address to remove.
	 * @param string $list_type 'whitelist' or 'blacklist'.
	 * @return bool True if removed.
	 */
	public static function remove_ip( string $ip, string $list_type = 'blacklist' ): bool {
		$ip     = sanitize_text_field( $ip );
		$option = 'whitelist' === $list_type ? self::WHITELIST_OPTION : self::BLACKLIST_OPTION;
		$list   = get_option( $option, array() );

		if ( ! is_array( $list ) ) {
			return false;
		}

		$new_list = array_values( array_diff( $list, array( $ip ) ) );

		if ( count( $new_list ) === count( $list ) ) {
			return false; // IP was not in the list.
		}

		update_option( $option, $new_list );

		CipherWiz_Logger::log(
			'waf_ip_removed',
			sprintf(
				/* translators: 1: IP address, 2: list type (whitelist/blacklist) */
				__( 'IP %1$s removed from WAF %2$s', 'cipherwiz' ),
				$ip,
				$list_type
			),
			'info',
			array(
				'ip'   => $ip,
				'list' => $list_type,
			)
		);

		return true;
	}

	/**
	 * Update the WAF operating mode.
	 *
	 * @param string $mode 'block' or 'monitor'.
	 * @return bool True on success.
	 */
	public static function update_mode( string $mode ): bool {
		if ( ! in_array( $mode, array( 'block', 'monitor' ), true ) ) {
			return false;
		}

		$settings             = get_option( 'cipherwiz_settings', array() );
		$settings['waf_mode'] = $mode;

		return (bool) update_option( 'cipherwiz_settings', $settings );
	}

	/**
	 * Toggle WAF on or off.
	 *
	 * @param bool $enabled True to enable, false to disable.
	 * @return bool True on success.
	 */
	public static function set_enabled( bool $enabled ): bool {
		$settings                = get_option( 'cipherwiz_settings', array() );
		$settings['waf_enabled'] = $enabled;

		return (bool) update_option( 'cipherwiz_settings', $settings );
	}

	// -------------------------------------------------------------------------
	// Private helpers
	// -------------------------------------------------------------------------

	/**
	 * Build a consolidated payload string from the current request for rule matching.
	 *
	 * Includes: REQUEST_URI, GET params, POST params (excluding safe keys).
	 *
	 * @return string Payload string.
	 */
	private static function build_payload(): string {
		$parts = array();

		// Request URI (path + query string).
		$parts[] = urldecode( self::get_server_value( 'REQUEST_URI', '' ) );

		// GET parameters.
		// Nonce verification is not applicable here; the WAF inspects all incoming requests.
		// phpcs:disable WordPress.Security.NonceVerification
		$get_values = isset( $_GET ) && is_array( $_GET ) ? wp_unslash( $_GET ) : array();
		foreach ( $get_values as $value ) {
			$parts[] = self::flatten_value( $value );
		}

		// POST parameters — skip known safe keys.
		$post_values = isset( $_POST ) && is_array( $_POST ) ? wp_unslash( $_POST ) : array();
		foreach ( $post_values as $key => $value ) {
			if ( ! in_array( strtolower( (string) $key ), self::$skip_post_keys, true ) ) {
				$parts[] = self::flatten_value( $value );
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification

		return implode( ' ', array_filter( $parts ) );
	}

	/**
	 * Recursively flatten an array value to a string.
	 *
	 * @param mixed $value Value to flatten.
	 * @return string Flattened string.
	 */
	private static function flatten_value( $value ): string {
		if ( is_array( $value ) ) {
			return implode( ' ', array_map( array( self::class, 'flatten_value' ), $value ) );
		}
		return sanitize_text_field( (string) $value );
	}

	/**
	 * Match the request payload and user agent against all loaded rules.
	 *
	 * Returns the first matching rule or null if no match found.
	 *
	 * @param string $payload  Combined request payload.
	 * @param string $ua       HTTP User-Agent string.
	 * @return array<string, string>|null Matched rule or null.
	 */
	private static function match_rules( string $payload, string $ua ): ?array {
		foreach ( self::load_rules() as $rule ) {
			if ( empty( $rule['pattern'] ) ) {
				continue;
			}

			// Some rules only inspect the user agent.
			$subject = ( ( $rule['inspect'] ?? '' ) === 'user_agent' ) ? $ua : $payload;

			$pattern = '/' . str_replace( '/', '\\/', $rule['pattern'] ) . '/i';

			if ( @preg_match( $pattern, $subject ) === 1 ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				return $rule;
			}
		}

		return null;
	}

	/**
	 * Load rules from data/waf-rules.json.
	 *
	 * Results are cached for the lifetime of the request.
	 *
	 * @return array<int, array<string, string>> Rule records.
	 */
	private static function load_rules(): array {
		if ( null !== self::$rules_cache ) {
			return self::$rules_cache;
		}

		$json_path = CIPHERWIZ_PLUGIN_DIR . 'data/waf-rules.json';

		if ( ! file_exists( $json_path ) ) {
			self::$rules_cache = array();
			return self::$rules_cache;
		}

		$raw  = file_get_contents( $json_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$data = false !== $raw ? json_decode( $raw, true ) : null;

		self::$rules_cache = is_array( $data['rules'] ?? null )
			? $data['rules']
			: array();

		return self::$rules_cache;
	}

	/**
	 * Insert a WAF event row into the database.
	 *
	 * @param array<string, string> $data Event data.
	 * @return void
	 */
	private static function log_event( array $data ): void {
		global $wpdb;

		$wpdb->insert(
			$wpdb->prefix . CIPHERWIZ_DB_PREFIX . 'waf_logs',
			array(
				'ip_address'     => $data['ip_address'] ?? '',
				'attack_type'    => $data['attack_type'] ?? 'unknown',
				'blocked_url'    => $data['blocked_url'] ?? '',
				'request_method' => $data['request_method'] ?? 'GET',
				'user_agent'     => $data['user_agent'] ?? '',
				'rule_matched'   => $data['rule_matched'] ?? '',
				'severity'       => $data['severity'] ?? 'medium',
				'created_at'     => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);
	}

	/**
	 * Get the real client IP address.
	 *
	 * Checks common proxy headers before falling back to REMOTE_ADDR.
	 *
	 * @return string Client IP address.
	 */
	private static function get_client_ip(): string {
		$remote_addr = self::get_server_value( 'REMOTE_ADDR', '' );

		if ( self::should_trust_forwarded_headers( $remote_addr ) ) {
			foreach ( array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP' ) as $header ) {
				$header_value = self::get_server_value( $header, '' );
				if ( '' === $header_value ) {
					continue;
				}

				$ip = trim( explode( ',', $header_value )[0] );
				if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
					return $ip;
				}
			}
		}

		if ( filter_var( $remote_addr, FILTER_VALIDATE_IP ) ) {
			return $remote_addr;
		}

		return '0.0.0.0';
	}

	/**
	 * Determine whether proxy-forwarded headers should be trusted.
	 *
	 * @param string $remote_addr Remote address from the direct connection.
	 * @return bool True when REMOTE_ADDR is private/reserved.
	 */
	private static function should_trust_forwarded_headers( string $remote_addr ): bool {
		if ( ! filter_var( $remote_addr, FILTER_VALIDATE_IP ) ) {
			return false;
		}

		return false === filter_var(
			$remote_addr,
			FILTER_VALIDATE_IP,
			FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
		);
	}

	/**
	 * Terminate the current request with a 403 Forbidden response.
	 *
	 * @param string $message Message to include in the response body.
	 * @return void
	 */
	private static function block_request( string $message = 'Forbidden' ): void {
		// Avoid blocking WP admin AJAX/REST for logged-in administrators.
		if ( defined( 'DOING_AJAX' ) && DOING_AJAX && current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( defined( 'REST_REQUEST' ) && REST_REQUEST && current_user_can( 'manage_options' ) ) {
			return;
		}

		status_header( 403 );
		nocache_headers();
		header( 'Content-Type: text/plain; charset=UTF-8' );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo esc_html( '403 Forbidden — ' . $message );
		exit;
	}

	/**
	 * Read and sanitize a scalar server variable.
	 *
	 * @param string $key     Server array key.
	 * @param string $fallback Default value when key does not exist.
	 * @return string Sanitized value.
	 */
	private static function get_server_value( string $key, string $fallback = '' ): string {
		if ( empty( $_SERVER[ $key ] ) ) {
			return $fallback;
		}

		return sanitize_text_field( wp_unslash( (string) $_SERVER[ $key ] ) );
	}
}
