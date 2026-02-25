<?php
/**
 * PHPUnit bootstrap for CipherWiz tests.
 */

declare( strict_types=1 );

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Test bootstrap provides WordPress core function shims.

if ( ! defined( 'ABSPATH' ) ) {
	$cipherwiz_tmp_root = realpath( sys_get_temp_dir() );
	if ( false === $cipherwiz_tmp_root ) {
		$cipherwiz_tmp_root = sys_get_temp_dir();
	}

	define( 'ABSPATH', rtrim( str_replace( '\\', '/', $cipherwiz_tmp_root ), '/\\' ) . '/cipherwiz-test-site/' );
}

if ( ! defined( 'WP_CONTENT_DIR' ) ) {
	define( 'WP_CONTENT_DIR', ABSPATH . 'wp-content' );
}

if ( ! defined( 'CIPHERWIZ_PLUGIN_DIR' ) ) {
	define( 'CIPHERWIZ_PLUGIN_DIR', dirname( __DIR__, 2 ) . '/' );
}

if ( ! defined( 'CIPHERWIZ_PLUGIN_FILE' ) ) {
	define( 'CIPHERWIZ_PLUGIN_FILE', CIPHERWIZ_PLUGIN_DIR . 'cipherwiz.php' );
}

if ( ! defined( 'CIPHERWIZ_VERSION' ) ) {
	define( 'CIPHERWIZ_VERSION', '1.0.0' );
}

if ( ! defined( 'CIPHERWIZ_DB_PREFIX' ) ) {
	define( 'CIPHERWIZ_DB_PREFIX', 'cipherwiz_' );
}

if ( ! defined( 'DAY_IN_SECONDS' ) ) {
	define( 'DAY_IN_SECONDS', 86400 );
}

if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}

if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
	define( 'MINUTE_IN_SECONDS', 60 );
}

if ( ! defined( 'COOKIEPATH' ) ) {
	define( 'COOKIEPATH', '/' );
}

if ( ! defined( 'COOKIE_DOMAIN' ) ) {
	define( 'COOKIE_DOMAIN', '' );
}

if ( ! defined( 'ARRAY_A' ) ) {
	define( 'ARRAY_A', 'ARRAY_A' );
}

if ( ! defined( 'OBJECT' ) ) {
	define( 'OBJECT', 'OBJECT' );
}

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		private string $code;
		private string $message;

		public function __construct( string $code = '', string $message = '' ) {
			$this->code    = $code;
			$this->message = $message;
		}

		public function get_error_code(): string {
			return $this->code;
		}

		public function get_error_message(): string {
			return $this->message;
		}
	}
}

if ( ! class_exists( 'WP_User' ) ) {
	class WP_User {
		public int $ID;
		public string $user_login;
		public string $user_email;
		public array $roles;

		public function __construct( int $id = 0, string $login = '', string $email = '', array $roles = array() ) {
			$this->ID         = $id;
			$this->user_login = $login;
			$this->user_email = $email;
			$this->roles      = $roles;
		}

		public function exists(): bool {
			return $this->ID > 0;
		}
	}
}

if ( ! class_exists( 'WP_REST_Request' ) ) {
	class WP_REST_Request {
		/**
		 * @var array<string, mixed>
		 */
		private array $params = array();

		/**
		 * @var array<string, mixed>
		 */
		private array $json_params = array();

		public function __construct( string $method = 'GET', string $route = '' ) {
		}

		/**
		 * @param mixed $value
		 */
		public function set_param( string $key, $value ): void {
			$this->params[ $key ] = $value;
		}

		/**
		 * @return mixed
		 */
		public function get_param( string $key ) {
			return $this->params[ $key ] ?? null;
		}

		/**
		 * @param array<string, mixed> $params
		 */
		public function set_json_params( array $params ): void {
			$this->json_params = $params;
		}

		/**
		 * @return array<string, mixed>
		 */
		public function get_json_params(): array {
			return $this->json_params;
		}
	}
}

if ( ! class_exists( 'WP_REST_Response' ) ) {
	class WP_REST_Response {
		/**
		 * @var mixed
		 */
		private $data;

		private int $status;

		/**
		 * @param mixed $data
		 */
		public function __construct( $data = null, int $status = 200 ) {
			$this->data   = $data;
			$this->status = $status;
		}

		/**
		 * @return mixed
		 */
		public function get_data() {
			return $this->data;
		}

		public function get_status(): int {
			return $this->status;
		}
	}
}

if ( ! class_exists( 'CipherWiz_Test_WPDB' ) ) {
	class CipherWiz_Test_WPDB {
		public string $prefix = 'wp_';
		public int $insert_id = 0;

		/**
		 * @var array<string, array<int, array<string, mixed>>>
		 */
		public array $tables = array();

		/**
		 * @var array<string, array<string, mixed>>
		 */
		public array $query_overrides = array(
			'get_var'     => array(),
			'get_row'     => array(),
			'get_results' => array(),
		);

		public function reset(): void {
			$this->insert_id       = 0;
			$this->tables          = array();
			$this->query_overrides = array(
				'get_var'     => array(),
				'get_row'     => array(),
				'get_results' => array(),
			);
		}

		public function prepare( string $query, ...$args ): string {
			if ( 1 === count( $args ) && is_array( $args[0] ) ) {
				$args = $args[0];
			}

			$index = 0;
			return (string) preg_replace_callback(
				'/%[ds]/',
				static function ( array $matches ) use ( &$args, &$index ) {
					$value = $args[ $index ] ?? '';
					++$index;

					if ( '%d' === $matches[0] ) {
						return (string) (int) $value;
					}

					return "'" . addslashes( (string) $value ) . "'";
				},
				$query
			);
		}

		/**
		 * @param array<string, mixed> $data
		 * @param array<string, mixed> $where
		 */
		private function row_matches( array $row, array $where ): bool {
			foreach ( $where as $key => $expected ) {
				if ( ! array_key_exists( $key, $row ) ) {
					return false;
				}

				if ( (string) $row[ $key ] !== (string) $expected ) {
					return false;
				}
			}

			return true;
		}

		/**
		 * @param string $method
		 * @return mixed
		 */
		private function maybe_override( string $method, string $query ) {
			$overrides = $this->query_overrides[ $method ] ?? array();
			foreach ( $overrides as $pattern => $result ) {
				$matched = false;

				if ( '' !== $pattern && '/' === $pattern[0] ) {
					$matched = 1 === preg_match( $pattern, $query );
				} else {
					$matched = false !== strpos( $query, $pattern );
				}

				if ( $matched ) {
					if ( is_callable( $result ) ) {
						return $result( $query, $this );
					}

					return $result;
				}
			}

			return null;
		}

		public function insert( string $table, array $data, array $format = array() ): int {
			if ( ! isset( $this->tables[ $table ] ) ) {
				$this->tables[ $table ] = array();
			}

			if ( ! isset( $data['id'] ) ) {
				++$this->insert_id;
				$data['id'] = $this->insert_id;
			} else {
				$this->insert_id = (int) $data['id'];
			}

			$this->tables[ $table ][] = $data;
			return 1;
		}

		public function update( string $table, array $data, array $where, array $format = array(), array $where_format = array() ): int {
			if ( ! isset( $this->tables[ $table ] ) ) {
				return 0;
			}

			$updated = 0;
			foreach ( $this->tables[ $table ] as $index => $row ) {
				if ( ! $this->row_matches( $row, $where ) ) {
					continue;
				}

				$this->tables[ $table ][ $index ] = array_merge( $row, $data );
				++$updated;
			}

			return $updated;
		}

		public function delete( string $table, array $where, array $where_format = array() ): int {
			if ( ! isset( $this->tables[ $table ] ) ) {
				return 0;
			}

			$deleted = 0;
			$kept    = array();

			foreach ( $this->tables[ $table ] as $row ) {
				if ( $this->row_matches( $row, $where ) ) {
					++$deleted;
					continue;
				}

				$kept[] = $row;
			}

			$this->tables[ $table ] = $kept;
			return $deleted;
		}

		/**
		 * @return mixed
		 */
		public function get_var( string $query ) {
			$override = $this->maybe_override( 'get_var', $query );
			if ( null !== $override ) {
				return $override;
			}

			if ( preg_match( '/SELECT\s+id\s+FROM\s+([\w_]+)\s+WHERE\s+user_id\s*=\s*(\d+)/i', $query, $matches ) ) {
				$table   = $matches[1];
				$user_id = (int) $matches[2];
				$rows    = $this->tables[ $table ] ?? array();

				foreach ( $rows as $row ) {
					if ( (int) ( $row['user_id'] ?? 0 ) === $user_id ) {
						return $row['id'] ?? null;
					}
				}

				return null;
			}

			if ( preg_match( '/SELECT\s+COUNT\(\*\)\s+FROM\s+([\w_]+)/i', $query, $matches ) ) {
				$table = $matches[1];
				$rows  = $this->tables[ $table ] ?? array();

				if ( preg_match( '/WHERE\s+(.+)$/i', $query, $where_matches ) ) {
					$where = preg_replace( '/\s+ORDER\s+BY.+$/i', '', $where_matches[1] );
					$where = preg_replace( '/\s+LIMIT.+$/i', '', $where ?? '' );
					$rows  = array_filter(
						$rows,
						function ( array $row ) use ( $where ): bool {
							$clauses = preg_split( '/\s+AND\s+/i', (string) $where ) ?: array();

							foreach ( $clauses as $clause ) {
								$clause = trim( (string) $clause );

								if ( preg_match( '/([\w_]+)\s*=\s*\'([^\']*)\'/i', $clause, $m ) ) {
									if ( (string) ( $row[ $m[1] ] ?? '' ) !== (string) $m[2] ) {
										return false;
									}
									continue;
								}

								if ( preg_match( '/([\w_]+)\s*=\s*(\d+)/i', $clause, $m ) ) {
									if ( (int) ( $row[ $m[1] ] ?? 0 ) !== (int) $m[2] ) {
										return false;
									}
									continue;
								}

								if ( preg_match( '/([\w_]+)\s+IN\s*\((.+)\)/i', $clause, $m ) ) {
									$values = array_map(
										static fn( string $v ): string => trim( trim( $v ), "'\"" ),
										explode( ',', $m[2] )
									);

									if ( ! in_array( (string) ( $row[ $m[1] ] ?? '' ), $values, true ) ) {
										return false;
									}
								}
							}

							return true;
						}
					);
				}

				return count( $rows );
			}

			return null;
		}

		/**
		 * @return mixed
		 */
		public function get_row( string $query, string $output = OBJECT ) {
			$override = $this->maybe_override( 'get_row', $query );
			if ( null !== $override ) {
				return $override;
			}

			if ( ! preg_match( '/FROM\s+([\w_]+)\s+WHERE\s+(.+)$/i', $query, $matches ) ) {
				return null;
			}

			$table = $matches[1];
			$where = preg_replace( '/\s+ORDER\s+BY.+$/i', '', $matches[2] );
			$where = preg_replace( '/\s+LIMIT.+$/i', '', $where ?? '' );
			$rows  = $this->tables[ $table ] ?? array();

			foreach ( $rows as $row ) {
				$ok      = true;
				$clauses = preg_split( '/\s+AND\s+/i', (string) $where ) ?: array();
				foreach ( $clauses as $clause ) {
					$clause = trim( (string) $clause );

					if ( preg_match( '/([\w_]+)\s*=\s*(\d+)/i', $clause, $m ) ) {
						if ( (int) ( $row[ $m[1] ] ?? 0 ) !== (int) $m[2] ) {
							$ok = false;
							break;
						}
						continue;
					}

					if ( preg_match( '/([\w_]+)\s*=\s*\'([^\']*)\'/i', $clause, $m ) ) {
						if ( (string) ( $row[ $m[1] ] ?? '' ) !== (string) $m[2] ) {
							$ok = false;
							break;
						}
					}
				}

				if ( ! $ok ) {
					continue;
				}

				if ( ARRAY_A === $output ) {
					return $row;
				}

				return (object) $row;
			}

			return null;
		}

		/**
		 * @return array<int, mixed>
		 */
		public function get_results( string $query, string $output = OBJECT ): array {
			$override = $this->maybe_override( 'get_results', $query );
			if ( null !== $override ) {
				return (array) $override;
			}

			if ( ! preg_match( '/FROM\s+([\w_]+)/i', $query, $matches ) ) {
				return array();
			}

			$table = $matches[1];
			$rows  = $this->tables[ $table ] ?? array();

			if ( ARRAY_A === $output ) {
				return array_values( $rows );
			}

			return array_map( static fn( array $row ) => (object) $row, array_values( $rows ) );
		}

		public function query( string $query ): int {
			if ( preg_match( '/TRUNCATE\s+TABLE\s+([\w_]+)/i', $query, $matches ) ) {
				$this->tables[ $matches[1] ] = array();
				return 1;
			}

			return 0;
		}
	}
}

if ( ! function_exists( 'cipherwiz_test_rrmdir' ) ) {
	function cipherwiz_test_rrmdir( string $dir ): void {
		if ( ! is_dir( $dir ) ) {
			return;
		}

		$items = scandir( $dir );
		if ( ! is_array( $items ) ) {
			return;
		}

			foreach ( $items as $item ) {
				if ( '.' === $item || '..' === $item ) {
					continue;
				}

				$path = $dir . DIRECTORY_SEPARATOR . $item;
				if ( is_dir( $path ) ) {
					cipherwiz_test_rrmdir( $path );
				} else {
					wp_delete_file( $path );
				}
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Test bootstrap teardown helper.
			@rmdir( $dir );
		}
	}

if ( ! function_exists( 'cipherwiz_test_reset_env' ) ) {
	function cipherwiz_test_reset_env(): void {
		global $wpdb, $wp_version;

		if ( ! $wpdb instanceof CipherWiz_Test_WPDB ) {
			$wpdb = new CipherWiz_Test_WPDB();
		} else {
			$wpdb->reset();
		}

		$wp_version = '6.5.0';

		$GLOBALS['cipherwiz_test_options']           = array(
			'siteurl'     => 'https://example.test',
			'admin_email' => 'admin@example.test',
		);
		$GLOBALS['cipherwiz_test_options_by_blog']   = array(
			1 => $GLOBALS['cipherwiz_test_options'],
		);
		$GLOBALS['cipherwiz_test_transients']        = array();
		$GLOBALS['cipherwiz_test_transients_by_blog'] = array();
		$GLOBALS['cipherwiz_test_site_transients']   = array();
		$GLOBALS['cipherwiz_test_network_options']   = array();
		$GLOBALS['cipherwiz_test_filters']           = array();
		$GLOBALS['cipherwiz_test_mail']              = array();
		$GLOBALS['cipherwiz_test_remote_post']       = null;
		$GLOBALS['cipherwiz_test_is_ssl']            = true;
		$GLOBALS['cipherwiz_test_is_multisite']      = false;
		$GLOBALS['cipherwiz_test_sites']             = array( 1 );
		$GLOBALS['cipherwiz_test_current_blog_id']   = 1;
		$GLOBALS['cipherwiz_test_blog_stack']        = array( 1 );
		$GLOBALS['cipherwiz_test_blog_details']      = array(
			1 => (object) array(
				'blogname' => 'CipherWiz Test Site',
				'siteurl'  => 'https://example.test',
			),
		);
		$GLOBALS['cipherwiz_test_current_user_id']   = 1;
		$GLOBALS['cipherwiz_test_capabilities']      = array();
		$GLOBALS['cipherwiz_test_is_admin']          = false;
		$GLOBALS['cipherwiz_test_is_user_logged_in'] = false;
		$GLOBALS['cipherwiz_test_last_redirect']     = null;
		$GLOBALS['cipherwiz_test_scheduled_events']  = array();
		$GLOBALS['cipherwiz_test_bloginfo']          = array(
			'name'    => 'CipherWiz Test Site',
			'version' => $wp_version,
		);
		$GLOBALS['cipherwiz_test_users_by_id']       = array(
			1 => new WP_User( 1, 'admin', 'admin@example.test', array( 'administrator' ) ),
		);
		$GLOBALS['cipherwiz_test_users_by_login']    = array(
			'admin' => $GLOBALS['cipherwiz_test_users_by_id'][1],
		);

		$_SERVER = array(
			'REMOTE_ADDR'     => '127.0.0.1',
			'REQUEST_URI'     => '/',
			'REQUEST_METHOD'  => 'GET',
			'HTTP_USER_AGENT' => 'PHPUnit',
		);
		$_GET    = array();
		$_POST   = array();
		$_COOKIE = array();

		cipherwiz_test_rrmdir( ABSPATH );

			wp_mkdir_p( ABSPATH );
			wp_mkdir_p( WP_CONTENT_DIR );
			wp_mkdir_p( WP_CONTENT_DIR . '/plugins' );
			wp_mkdir_p( WP_CONTENT_DIR . '/themes' );
			wp_mkdir_p( WP_CONTENT_DIR . '/uploads' );
			wp_mkdir_p( ABSPATH . 'wp-admin' );
			wp_mkdir_p( ABSPATH . 'wp-includes' );

		if ( ! file_exists( ABSPATH . 'wp-config.php' ) ) {
			file_put_contents( ABSPATH . 'wp-config.php', "<?php\n" );
		}

		if ( ! file_exists( ABSPATH . '.htaccess' ) ) {
			file_put_contents( ABSPATH . '.htaccess', "# test\n" );
		}
	}
}

if ( ! function_exists( '__' ) ) {
	function __( string $text, string $domain = '' ): string {
		return $text;
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	/**
	 * @param mixed $value
	 * @return mixed
	 */
	function apply_filters( string $hook_name, $value ) {
		return $value;
	}
}

if ( ! function_exists( 'add_filter' ) ) {
	/**
	 * @param callable|array|string $callback
	 */
	function add_filter( string $hook_name, $callback, int $priority = 10, int $accepted_args = 1 ): bool {
		$GLOBALS['cipherwiz_test_filters'][ $hook_name ][] = $callback;
		return true;
	}
}

if ( ! function_exists( 'remove_filter' ) ) {
	/**
	 * @param callable|array|string $callback
	 */
	function remove_filter( string $hook_name, $callback, int $priority = 10 ): bool {
		return true;
	}
}

if ( ! function_exists( 'add_action' ) ) {
	/**
	 * @param callable|array|string $callback
	 */
	function add_action( string $hook_name, $callback, int $priority = 10, int $accepted_args = 1 ): bool {
		return add_filter( $hook_name, $callback, $priority, $accepted_args );
	}
}

if ( ! function_exists( 'register_rest_route' ) ) {
	/**
	 * @param array<string, mixed> $args
	 */
	function register_rest_route( string $namespace, string $route, array $args ): bool {
		return true;
	}
}

if ( ! function_exists( 'rest_ensure_response' ) ) {
	/**
	 * @param mixed $response
	 */
	function rest_ensure_response( $response ): WP_REST_Response {
		if ( $response instanceof WP_REST_Response ) {
			return $response;
		}

		return new WP_REST_Response( $response, 200 );
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	/**
	 * @param mixed $str
	 */
	function sanitize_text_field( $str ): string {
		return trim( preg_replace( '/[\x00-\x1F\x7F]/', '', (string) $str ) ?? '' );
	}
}

if ( ! function_exists( 'sanitize_user' ) ) {
	function sanitize_user( string $username ): string {
		return preg_replace( '/[^a-zA-Z0-9_\-\.]/', '', $username ) ?? '';
	}
}

if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( string $key ): string {
		return strtolower( preg_replace( '/[^a-zA-Z0-9_\-]/', '', $key ) ?? '' );
	}
}

if ( ! function_exists( 'absint' ) ) {
	/**
	 * @param mixed $maybeint
	 */
	function absint( $maybeint ): int {
		return abs( (int) $maybeint );
	}
}

if ( ! function_exists( 'wp_unslash' ) ) {
	/**
	 * @param mixed $value
	 * @return mixed
	 */
	function wp_unslash( $value ) {
		if ( is_array( $value ) ) {
			return array_map( 'wp_unslash', $value );
		}

		return stripslashes( (string) $value );
	}
}

if ( ! function_exists( 'wp_json_encode' ) ) {
	/**
	 * @param mixed $value
	 */
	function wp_json_encode( $value ): string {
		return (string) json_encode( $value );
	}
}

if ( ! function_exists( 'wp_parse_args' ) ) {
	/**
	 * @param mixed $args
	 */
	function wp_parse_args( $args, array $defaults = array() ): array {
		if ( is_array( $args ) ) {
			return array_merge( $defaults, $args );
		}

		return $defaults;
	}
}

if ( ! function_exists( 'wp_normalize_path' ) ) {
	function wp_normalize_path( string $path ): string {
		return str_replace( '\\', '/', $path );
	}
}

if ( ! function_exists( 'untrailingslashit' ) ) {
	function untrailingslashit( string $path ): string {
		return rtrim( $path, '/\\' );
	}
}

if ( ! function_exists( 'home_url' ) ) {
	function home_url( string $path = '' ): string {
		$base = 'https://example.test';
		if ( '' === $path ) {
			return $base;
		}

		return $base . '/' . ltrim( $path, '/' );
	}
}

if ( ! function_exists( 'admin_url' ) ) {
	function admin_url( string $path = '' ): string {
		$base = 'https://example.test/wp-admin/';
		return $base . ltrim( $path, '/' );
	}
}

if ( ! function_exists( 'get_site_url' ) ) {
	function get_site_url(): string {
		return 'https://example.test';
	}
}

	if ( ! function_exists( 'wp_parse_url' ) ) {
		/**
		 * @return mixed
		 */
		function wp_parse_url( string $url, int $component = -1 ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Compatibility shim for tests.
			return parse_url( $url, $component );
		}
	}

if ( ! function_exists( 'get_option' ) ) {
	if ( ! function_exists( 'cipherwiz_test_current_blog_id' ) ) {
		function cipherwiz_test_current_blog_id(): int {
			return (int) ( $GLOBALS['cipherwiz_test_current_blog_id'] ?? 1 );
		}
	}

	/**
	 * @param mixed $default
	 * @return mixed
	 */
	function get_option( string $option, $default = false ) {
		$blog_id = cipherwiz_test_current_blog_id();
		if ( isset( $GLOBALS['cipherwiz_test_options_by_blog'][ $blog_id ] ) ) {
			if ( array_key_exists( $option, $GLOBALS['cipherwiz_test_options_by_blog'][ $blog_id ] ) ) {
				return $GLOBALS['cipherwiz_test_options_by_blog'][ $blog_id ][ $option ];
			}

			return $default;
		}

		if ( isset( $GLOBALS['cipherwiz_test_options'][ $option ] ) ) {
			return $GLOBALS['cipherwiz_test_options'][ $option ];
		}

		return $default;
	}
}

if ( ! function_exists( 'update_option' ) ) {
	/**
	 * @param mixed $value
	 */
	function update_option( string $option, $value, bool $autoload = true ): bool {
		$blog_id = cipherwiz_test_current_blog_id();
		if ( ! isset( $GLOBALS['cipherwiz_test_options_by_blog'][ $blog_id ] ) ) {
			$GLOBALS['cipherwiz_test_options_by_blog'][ $blog_id ] = array();
		}
		$GLOBALS['cipherwiz_test_options_by_blog'][ $blog_id ][ $option ] = $value;
		$GLOBALS['cipherwiz_test_options'][ $option ] = $value;
		return true;
	}
}

if ( ! function_exists( 'delete_option' ) ) {
	function delete_option( string $option ): bool {
		$blog_id = cipherwiz_test_current_blog_id();
		unset( $GLOBALS['cipherwiz_test_options_by_blog'][ $blog_id ][ $option ] );
		unset( $GLOBALS['cipherwiz_test_options'][ $option ] );
		return true;
	}
}

if ( ! function_exists( 'get_transient' ) ) {
	/**
	 * @return mixed
	 */
	function get_transient( string $key ) {
		$blog_id = cipherwiz_test_current_blog_id();
		if ( isset( $GLOBALS['cipherwiz_test_transients_by_blog'][ $blog_id ] ) ) {
			if ( array_key_exists( $key, $GLOBALS['cipherwiz_test_transients_by_blog'][ $blog_id ] ) ) {
				return $GLOBALS['cipherwiz_test_transients_by_blog'][ $blog_id ][ $key ];
			}

			return false;
		}

		return $GLOBALS['cipherwiz_test_transients'][ $key ] ?? false;
	}
}

if ( ! function_exists( 'set_transient' ) ) {
	/**
	 * @param mixed $value
	 */
	function set_transient( string $key, $value, int $expiration = 0 ): bool {
		$blog_id = cipherwiz_test_current_blog_id();
		if ( ! isset( $GLOBALS['cipherwiz_test_transients_by_blog'][ $blog_id ] ) ) {
			$GLOBALS['cipherwiz_test_transients_by_blog'][ $blog_id ] = array();
		}
		$GLOBALS['cipherwiz_test_transients_by_blog'][ $blog_id ][ $key ] = $value;
		$GLOBALS['cipherwiz_test_transients'][ $key ] = $value;
		return true;
	}
}

if ( ! function_exists( 'delete_transient' ) ) {
	function delete_transient( string $key ): bool {
		$blog_id = cipherwiz_test_current_blog_id();
		unset( $GLOBALS['cipherwiz_test_transients_by_blog'][ $blog_id ][ $key ] );
		unset( $GLOBALS['cipherwiz_test_transients'][ $key ] );
		return true;
	}
}

if ( ! function_exists( 'get_site_option' ) ) {
	/**
	 * @param mixed $default
	 * @return mixed
	 */
	function get_site_option( string $option, $default = false ) {
		return $GLOBALS['cipherwiz_test_network_options'][ $option ] ?? $default;
	}
}

if ( ! function_exists( 'update_site_option' ) ) {
	/**
	 * @param mixed $value
	 */
	function update_site_option( string $option, $value ): bool {
		$GLOBALS['cipherwiz_test_network_options'][ $option ] = $value;
		return true;
	}
}

if ( ! function_exists( 'delete_site_option' ) ) {
	function delete_site_option( string $option ): bool {
		unset( $GLOBALS['cipherwiz_test_network_options'][ $option ] );
		return true;
	}
}

if ( ! function_exists( 'get_site_transient' ) ) {
	/**
	 * @return mixed
	 */
	function get_site_transient( string $key ) {
		return $GLOBALS['cipherwiz_test_site_transients'][ $key ] ?? false;
	}
}

if ( ! function_exists( 'set_site_transient' ) ) {
	/**
	 * @param mixed $value
	 */
	function set_site_transient( string $key, $value, int $expiration = 0 ): bool {
		$GLOBALS['cipherwiz_test_site_transients'][ $key ] = $value;
		return true;
	}
}

if ( ! function_exists( 'is_wp_error' ) ) {
	/**
	 * @param mixed $thing
	 */
	function is_wp_error( $thing ): bool {
		return $thing instanceof WP_Error;
	}
}

if ( ! function_exists( 'wp_remote_post' ) ) {
	/**
	 * @param array<string, mixed> $args
	 * @return array<string, mixed>|WP_Error
	 */
	function wp_remote_post( string $url, array $args = array() ) {
		$handler = $GLOBALS['cipherwiz_test_remote_post'] ?? null;
		if ( is_callable( $handler ) ) {
			return $handler( $url, $args );
		}

		return array(
			'response' => array( 'code' => 200 ),
			'body'     => '{}',
		);
	}
}

if ( ! function_exists( 'wp_remote_retrieve_response_code' ) ) {
	/**
	 * @param array<string, mixed> $response
	 */
	function wp_remote_retrieve_response_code( array $response ): int {
		return (int) ( $response['response']['code'] ?? 0 );
	}
}

if ( ! function_exists( 'wp_remote_retrieve_body' ) ) {
	/**
	 * @param array<string, mixed> $response
	 */
	function wp_remote_retrieve_body( array $response ): string {
		return (string) ( $response['body'] ?? '' );
	}
}

if ( ! function_exists( 'current_time' ) ) {
	function current_time( string $type = 'mysql' ): string {
		if ( 'mysql' === $type ) {
			return gmdate( 'Y-m-d H:i:s' );
		}

		return (string) time();
	}
}

if ( ! function_exists( 'is_ssl' ) ) {
	function is_ssl(): bool {
		return (bool) ( $GLOBALS['cipherwiz_test_is_ssl'] ?? false );
	}
}

if ( ! function_exists( 'get_bloginfo' ) ) {
	function get_bloginfo( string $show = '' ): string {
		return (string) ( $GLOBALS['cipherwiz_test_bloginfo'][ $show ] ?? '' );
	}
}

if ( ! function_exists( 'get_user_by' ) ) {
	/**
	 * @return WP_User|false
	 */
	function get_user_by( string $field, $value ) {
		if ( 'id' === $field ) {
			return $GLOBALS['cipherwiz_test_users_by_id'][ (int) $value ] ?? false;
		}

		if ( 'login' === $field ) {
			return $GLOBALS['cipherwiz_test_users_by_login'][ (string) $value ] ?? false;
		}

		return false;
	}
}

if ( ! function_exists( 'current_user_can' ) ) {
	function current_user_can( string $capability ): bool {
		return (bool) ( $GLOBALS['cipherwiz_test_capabilities'][ $capability ] ?? false );
	}
}

if ( ! function_exists( 'get_current_user_id' ) ) {
	function get_current_user_id(): int {
		return (int) ( $GLOBALS['cipherwiz_test_current_user_id'] ?? 0 );
	}
}

if ( ! function_exists( 'wp_get_current_user' ) ) {
	function wp_get_current_user(): WP_User {
		$user_id = get_current_user_id();
		return $GLOBALS['cipherwiz_test_users_by_id'][ $user_id ] ?? new WP_User();
	}
}

if ( ! function_exists( 'is_user_logged_in' ) ) {
	function is_user_logged_in(): bool {
		return (bool) ( $GLOBALS['cipherwiz_test_is_user_logged_in'] ?? false );
	}
}

if ( ! function_exists( 'is_admin' ) ) {
	function is_admin(): bool {
		return (bool) ( $GLOBALS['cipherwiz_test_is_admin'] ?? false );
	}
}

if ( ! function_exists( 'is_multisite' ) ) {
	function is_multisite(): bool {
		return (bool) ( $GLOBALS['cipherwiz_test_is_multisite'] ?? false );
	}
}

if ( ! function_exists( 'get_sites' ) ) {
	/**
	 * @param array<string, mixed> $args
	 * @return array<int, int>
	 */
	function get_sites( array $args = array() ): array {
		return (array) ( $GLOBALS['cipherwiz_test_sites'] ?? array() );
	}
}

if ( ! function_exists( 'get_current_blog_id' ) ) {
	function get_current_blog_id(): int {
		return (int) ( $GLOBALS['cipherwiz_test_current_blog_id'] ?? 1 );
	}
}

if ( ! function_exists( 'switch_to_blog' ) ) {
	function switch_to_blog( int $new_blog_id ): bool {
		$new_blog_id = max( 1, $new_blog_id );
		$stack       = (array) ( $GLOBALS['cipherwiz_test_blog_stack'] ?? array( get_current_blog_id() ) );
		$stack[]     = $new_blog_id;

		if ( ! isset( $GLOBALS['cipherwiz_test_options_by_blog'][ $new_blog_id ] ) ) {
			$GLOBALS['cipherwiz_test_options_by_blog'][ $new_blog_id ] = array(
				'siteurl'     => 'https://example.test/site-' . $new_blog_id,
				'admin_email' => 'admin@example.test',
			);
		}
		if ( ! isset( $GLOBALS['cipherwiz_test_transients_by_blog'][ $new_blog_id ] ) ) {
			$GLOBALS['cipherwiz_test_transients_by_blog'][ $new_blog_id ] = array();
		}
		if ( ! isset( $GLOBALS['cipherwiz_test_blog_details'][ $new_blog_id ] ) ) {
			$GLOBALS['cipherwiz_test_blog_details'][ $new_blog_id ] = (object) array(
				'blogname' => 'Site ' . $new_blog_id,
				'siteurl'  => 'https://example.test/site-' . $new_blog_id,
			);
		}

		$GLOBALS['cipherwiz_test_blog_stack']      = $stack;
		$GLOBALS['cipherwiz_test_current_blog_id'] = $new_blog_id;

		return true;
	}
}

if ( ! function_exists( 'restore_current_blog' ) ) {
	function restore_current_blog(): bool {
		$stack = (array) ( $GLOBALS['cipherwiz_test_blog_stack'] ?? array( get_current_blog_id() ) );
		if ( count( $stack ) > 1 ) {
			array_pop( $stack );
		}

		$GLOBALS['cipherwiz_test_blog_stack']      = $stack;
		$GLOBALS['cipherwiz_test_current_blog_id'] = (int) end( $stack );

		return true;
	}
}

if ( ! function_exists( 'get_blog_details' ) ) {
	/**
	 * @return object|false
	 */
	function get_blog_details( int $blog_id ) {
		if ( isset( $GLOBALS['cipherwiz_test_blog_details'][ $blog_id ] ) ) {
			return $GLOBALS['cipherwiz_test_blog_details'][ $blog_id ];
		}

		if ( in_array( $blog_id, (array) ( $GLOBALS['cipherwiz_test_sites'] ?? array() ), true ) ) {
			return (object) array(
				'blogname' => 'Site ' . $blog_id,
				'siteurl'  => 'https://example.test/site-' . $blog_id,
			);
		}

		return false;
	}
}

if ( ! function_exists( 'status_header' ) ) {
	function status_header( int $code ): void {
		// No-op in tests.
	}
}

if ( ! function_exists( 'nocache_headers' ) ) {
	function nocache_headers(): void {
		// No-op in tests.
	}
}

if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( string $text ): string {
		return $text;
	}
}

if ( ! function_exists( 'esc_html__' ) ) {
	function esc_html__( string $text, string $domain = '' ): string { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- WordPress stub for tests.
		return $text;
	}
}

if ( ! function_exists( 'esc_attr__' ) ) {
	function esc_attr__( string $text, string $domain = '' ): string { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- WordPress stub for tests.
		return $text;
	}
}

if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( string $url ): string {
		return $url;
	}
}

if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( string $text ): string {
		return $text;
	}
}

if ( ! function_exists( 'add_query_arg' ) ) {
	/**
	 * @param array<string, mixed>|string $key
	 */
	function add_query_arg( $key, $value = '', string $url = '' ): string {
		if ( '' === $url ) {
			$url = 'https://example.test/wp-login.php';
		}

		$params = array();
		if ( is_array( $key ) ) {
			$params = $key;
		} else {
			$params[ (string) $key ] = $value;
		}

		$query = http_build_query( $params );
		$join  = false === strpos( $url, '?' ) ? '?' : '&';
		return $url . $join . $query;
	}
}

if ( ! function_exists( 'remove_query_arg' ) ) {
	function remove_query_arg( string $key, string $url ): string {
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) ) {
			return $url;
		}

		$query = array();
		if ( ! empty( $parts['query'] ) ) {
			parse_str( (string) $parts['query'], $query );
			unset( $query[ $key ] );
		}

		$rebuilt = '';
		if ( isset( $parts['scheme'] ) ) {
			$rebuilt .= $parts['scheme'] . '://';
		}
		if ( isset( $parts['host'] ) ) {
			$rebuilt .= $parts['host'];
		}
		if ( isset( $parts['port'] ) ) {
			$rebuilt .= ':' . $parts['port'];
		}
		if ( isset( $parts['path'] ) ) {
			$rebuilt .= $parts['path'];
		}
		if ( ! empty( $query ) ) {
			$rebuilt .= '?' . http_build_query( $query );
		}
		if ( isset( $parts['fragment'] ) ) {
			$rebuilt .= '#' . $parts['fragment'];
		}

		return '' !== $rebuilt ? $rebuilt : $url;
	}
}

if ( ! function_exists( 'wp_login_url' ) ) {
	function wp_login_url(): string {
		return 'https://example.test/wp-login.php';
	}
}

if ( ! function_exists( 'wp_safe_redirect' ) ) {
	function wp_safe_redirect( string $location ): void {
		$GLOBALS['cipherwiz_test_last_redirect'] = $location;
	}
}

if ( ! function_exists( 'wp_set_auth_cookie' ) ) {
	function wp_set_auth_cookie( int $user_id ): void {
		// No-op in tests.
	}
}

if ( ! function_exists( 'wp_generate_password' ) ) {
	function wp_generate_password( int $length = 12, bool $special_chars = true ): string {
		$bytes = random_bytes( (int) ceil( $length / 2 ) );
		return substr( bin2hex( $bytes ), 0, $length );
	}
}

if ( ! function_exists( 'wp_verify_nonce' ) ) {
	function wp_verify_nonce( string $nonce, string $action ): bool {
		return 'valid' === $nonce;
	}
}

if ( ! function_exists( 'wp_create_nonce' ) ) {
	function wp_create_nonce( string $action ): string {
		return 'valid';
	}
}

if ( ! function_exists( 'wp_generate_uuid4' ) ) {
	function wp_generate_uuid4(): string {
		$hex = bin2hex( random_bytes( 16 ) );
		return sprintf(
			'%s-%s-%s-%s-%s',
			substr( $hex, 0, 8 ),
			substr( $hex, 8, 4 ),
			substr( $hex, 12, 4 ),
			substr( $hex, 16, 4 ),
			substr( $hex, 20, 12 )
		);
	}
}

if ( ! function_exists( 'login_header' ) ) {
	function login_header( string $title = '', string $message = '', $wp_error = null ): void {
		// No-op in tests.
	}
}

if ( ! function_exists( 'login_footer' ) ) {
	function login_footer( string $input_id = '' ): void {
		// No-op in tests.
	}
}

if ( ! function_exists( 'plugins_url' ) ) {
	function plugins_url( string $path = '', string $plugin = '' ): string {
		return 'https://example.test/wp-content/plugins/cipherwiz/' . ltrim( $path, '/' );
	}
}

if ( ! function_exists( 'is_email' ) ) {
	function is_email( string $email ): bool {
		return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
	}
}

if ( ! function_exists( 'wp_mail' ) ) {
	function wp_mail( string $to, string $subject, string $message ): bool {
		$GLOBALS['cipherwiz_test_mail'][] = array(
			'to'      => $to,
			'subject' => $subject,
			'body'    => $message,
		);
		return true;
	}
}

	if ( ! function_exists( 'wp_mkdir_p' ) ) {
		function wp_mkdir_p( string $target ): bool {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- Test-only fallback implementation.
			return @mkdir( $target, 0777, true ) || is_dir( $target );
		}
	}

	if ( ! function_exists( 'wp_delete_file' ) ) {
		function wp_delete_file( string $file ): bool {
			if ( ! file_exists( $file ) ) {
				return true;
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Test-only fallback implementation.
			return @unlink( $file );
		}
	}

if ( ! function_exists( 'wp_schedule_single_event' ) ) {
	/**
	 * @param array<int, mixed> $args
	 */
	function wp_schedule_single_event( int $timestamp, string $hook, array $args = array() ): bool {
		$GLOBALS['cipherwiz_test_scheduled_events'][] = array(
			'timestamp' => $timestamp,
			'hook'      => $hook,
			'args'      => $args,
		);
		return true;
	}
}

if ( ! function_exists( 'wp_schedule_event' ) ) {
	/**
	 * @param array<int, mixed> $args
	 */
	function wp_schedule_event( int $timestamp, string $recurrence, string $hook, array $args = array() ): bool {
		$GLOBALS['cipherwiz_test_scheduled_events'][] = array(
			'timestamp'  => $timestamp,
			'recurrence' => $recurrence,
			'hook'       => $hook,
			'args'       => $args,
		);
		return true;
	}
}

if ( ! function_exists( 'wp_next_scheduled' ) ) {
	/**
	 * @param array<int, mixed> $args
	 */
	function wp_next_scheduled( string $hook, array $args = array() ) {
		foreach ( (array) $GLOBALS['cipherwiz_test_scheduled_events'] as $event ) {
			if ( $event['hook'] === $hook ) {
				return (int) $event['timestamp'];
			}
		}

		return false;
	}
}

if ( ! function_exists( 'wp_clear_scheduled_hook' ) ) {
	/**
	 * @param array<int, mixed> $args
	 */
	function wp_clear_scheduled_hook( string $hook, array $args = array() ): int {
		$remaining = array();
		$removed   = 0;

		foreach ( (array) $GLOBALS['cipherwiz_test_scheduled_events'] as $event ) {
			if ( $event['hook'] === $hook ) {
				++$removed;
				continue;
			}

			$remaining[] = $event;
		}

		$GLOBALS['cipherwiz_test_scheduled_events'] = $remaining;
		return $removed;
	}
}

if ( ! function_exists( 'wp_unschedule_event' ) ) {
	/**
	 * @param array<int, mixed> $args
	 */
	function wp_unschedule_event( int $timestamp, string $hook, array $args = array() ): bool {
		$remaining = array();
		$removed   = false;

		foreach ( (array) $GLOBALS['cipherwiz_test_scheduled_events'] as $event ) {
			if ( (int) ( $event['timestamp'] ?? 0 ) === $timestamp && (string) ( $event['hook'] ?? '' ) === $hook ) {
				$removed = true;
				continue;
			}

			$remaining[] = $event;
		}

		$GLOBALS['cipherwiz_test_scheduled_events'] = $remaining;
		return $removed;
	}
}

require dirname( __DIR__, 2 ) . '/vendor/autoload.php';
require __DIR__ . '/CipherWiz_Test_Case.php';

cipherwiz_test_reset_env();
