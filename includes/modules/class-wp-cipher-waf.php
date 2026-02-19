<?php
/**
 * Web Application Firewall (WAF) module
 *
 * @package WP_Cipher
 * @subpackage Modules
 * @since 2.0.0
 */

declare( strict_types=1 );

namespace WP_Cipher\Modules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Cipher\Utils\WP_Cipher_Logger;

/**
 * Class WP_Cipher_WAF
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
 * @since 2.0.0
 */
class WP_Cipher_WAF {

	/**
	 * Option key for the IP whitelist.
	 */
	const WHITELIST_OPTION = 'wpcipher_waf_whitelist';

	/**
	 * Option key for the IP blacklist.
	 */
	const BLACKLIST_OPTION = 'wpcipher_waf_blacklist';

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
	 * Called by WP_Cipher_Core::load_modules(). Hooks into 'init' with the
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
		$settings = get_option( 'wpcipher_settings', array() );

		if ( empty( $settings['waf_enabled'] ) ) {
			return;
		}

		$mode = $settings['waf_mode'] ?? 'monitor';
		$ip   = self::get_client_ip();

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
					'blocked_url'    => $_SERVER['REQUEST_URI'] ?? '',
					'request_method' => $_SERVER['REQUEST_METHOD'] ?? 'GET',
					'user_agent'     => substr( $_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255 ),
					'rule_matched'   => 'IP blacklist',
					'severity'       => 'high',
				)
			);
			self::block_request( 'IP is blacklisted.' );
			return;
		}

		// Build request payload and run rule matching.
		$payload = self::build_payload();
		$ua      = substr( $_SERVER['HTTP_USER_AGENT'] ?? '', 0, 1024 );
		$matched = self::match_rules( $payload, $ua );

		if ( null === $matched ) {
			return;
		}

		// Log the event.
		self::log_event(
			array(
				'ip_address'     => $ip,
				'attack_type'    => $matched['type'] ?? 'unknown',
				'blocked_url'    => substr( $_SERVER['REQUEST_URI'] ?? '', 0, 2048 ),
				'request_method' => $_SERVER['REQUEST_METHOD'] ?? 'GET',
				'user_agent'     => substr( $ua, 0, 255 ),
				'rule_matched'   => $matched['id'] . ': ' . ( $matched['name'] ?? '' ),
				'severity'       => $matched['severity'] ?? 'medium',
			)
		);

		// In block mode (and when the rule action is 'block'), terminate the request.
		if ( 'block' === $mode && ( $matched['action'] ?? 'block' ) === 'block' ) {
			self::block_request( 'Request blocked by WP Cipher WAF.' );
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

		$table  = $wpdb->prefix . WPCIPHER_DB_PREFIX . 'waf_logs';
		$limit  = max( 1, (int) ( $args['limit'] ?? 50 ) );
		$offset = max( 0, (int) ( $args['offset'] ?? 0 ) );

		$where       = '1=1';
		$where_args  = array();

		if ( ! empty( $args['attack_type'] ) ) {
			$where       .= ' AND attack_type = %s';
			$where_args[] = $args['attack_type'];
		}

		if ( ! empty( $args['severity'] ) ) {
			$where       .= ' AND severity = %s';
			$where_args[] = $args['severity'];
		}

		$where_args[] = $limit;
		$where_args[] = $offset;

		// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
		$logs = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE {$where} ORDER BY created_at DESC LIMIT %d OFFSET %d",
				...$where_args
			),
			ARRAY_A
		);

		$count_args = array_slice( $where_args, 0, count( $where_args ) - 2 );

		if ( empty( $count_args ) ) {
			$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
		} else {
			$total = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$table} WHERE {$where}",
					...$count_args
				)
			);
		}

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

		$settings = get_option( 'wpcipher_settings', array() );
		$table    = $wpdb->prefix . WPCIPHER_DB_PREFIX . 'waf_logs';

		$today = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$table} WHERE DATE(created_at) = CURDATE()"
		);

		$week = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$table} WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)"
		);

		$month = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$table} WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"
		);

		$by_type_rows = $wpdb->get_results(
			"SELECT attack_type, COUNT(*) as count FROM {$table}
			 WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
			 GROUP BY attack_type
			 ORDER BY count DESC",
			ARRAY_A
		);

		$by_type = array();
		foreach ( (array) $by_type_rows as $row ) {
			$by_type[ $row['attack_type'] ] = (int) $row['count'];
		}

		return array(
			'total_today' => $today,
			'total_week'  => $week,
			'total_month' => $month,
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

		WP_Cipher_Logger::log(
			'waf_ip_' . $list_type,
			sprintf( 'IP %s added to WAF %s', $ip, $list_type ),
			'info',
			array( 'ip' => $ip, 'list' => $list_type )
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

		WP_Cipher_Logger::log(
			'waf_ip_removed',
			sprintf( 'IP %s removed from WAF %s', $ip, $list_type ),
			'info',
			array( 'ip' => $ip, 'list' => $list_type )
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

		$settings           = get_option( 'wpcipher_settings', array() );
		$settings['waf_mode'] = $mode;

		return (bool) update_option( 'wpcipher_settings', $settings );
	}

	/**
	 * Toggle WAF on or off.
	 *
	 * @param bool $enabled True to enable, false to disable.
	 * @return bool True on success.
	 */
	public static function set_enabled( bool $enabled ): bool {
		$settings                  = get_option( 'wpcipher_settings', array() );
		$settings['waf_enabled']   = $enabled;

		return (bool) update_option( 'wpcipher_settings', $settings );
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
		$parts[] = urldecode( $_SERVER['REQUEST_URI'] ?? '' );

		// GET parameters.
		foreach ( $_GET as $value ) {
			$parts[] = self::flatten_value( $value );
		}

		// POST parameters — skip known safe keys.
		foreach ( $_POST as $key => $value ) {
			if ( ! in_array( strtolower( (string) $key ), self::$skip_post_keys, true ) ) {
				$parts[] = self::flatten_value( $value );
			}
		}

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
		return (string) $value;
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

		$json_path = WPCIPHER_PLUGIN_DIR . 'data/waf-rules.json';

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
			$wpdb->prefix . WPCIPHER_DB_PREFIX . 'waf_logs',
			array(
				'ip_address'     => $data['ip_address']     ?? '',
				'attack_type'    => $data['attack_type']     ?? 'unknown',
				'blocked_url'    => $data['blocked_url']     ?? '',
				'request_method' => $data['request_method']  ?? 'GET',
				'user_agent'     => $data['user_agent']      ?? '',
				'rule_matched'   => $data['rule_matched']    ?? '',
				'severity'       => $data['severity']        ?? 'medium',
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
		$headers = array(
			'HTTP_CF_CONNECTING_IP', // Cloudflare.
			'HTTP_X_FORWARDED_FOR',  // Load balancers / proxies.
			'HTTP_X_REAL_IP',        // Nginx proxy.
			'REMOTE_ADDR',           // Direct connection.
		);

		foreach ( $headers as $header ) {
			if ( ! empty( $_SERVER[ $header ] ) ) {
				// X-Forwarded-For may contain a comma-separated list; take first.
				$ip = trim( explode( ',', (string) $_SERVER[ $header ] )[0] );
				if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
					return $ip;
				}
			}
		}

		return '0.0.0.0';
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
}
