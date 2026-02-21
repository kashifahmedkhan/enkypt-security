<?php
/**
 * Country Blocking REST API endpoint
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
use CipherWiz\Modules\CipherWiz_Country_Blocker;

/**
 * Class Country_Blocking_Endpoint
 *
 * Routes:
 *   GET  /country-blocking         — current config, stats, country list
 *   POST /country-blocking         — update blocking config
 *   POST /country-blocking/database — upload GeoLite2-Country.mmdb
 *
 * @since 1.0.0
 */
class Country_Blocking_Endpoint {

	/**
	 * Multipart field name used for MMDB uploads.
	 */
	private const DB_UPLOAD_FIELD = 'database';

	/**
	 * Maximum accepted MMDB upload size (60MB).
	 */
	private const MAX_DB_UPLOAD_SIZE = 62914560;

	/**
	 * Register REST routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			CipherWiz_API::NAMESPACE,
			'/country-blocking',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_config' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'update_config' ),
					'permission_callback' => array( $this, 'check_permissions' ),
					'args'                => array(
						'enabled'   => array(
							'type' => 'boolean',
						),
						'mode'      => array(
							'type' => 'string',
							'enum' => array( 'block', 'allow' ),
						),
						'countries' => array(
							'type'  => 'array',
							'items' => array( 'type' => 'string' ),
						),
					),
				),
			)
		);

		register_rest_route(
			CipherWiz_API::NAMESPACE,
			'/country-blocking/database',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'upload_database' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
			)
		);
	}

	/**
	 * Get current country blocking configuration and statistics.
	 *
	 * @return \WP_REST_Response Config response.
	 */
	public function get_config(): \WP_REST_Response {
		$settings = get_option( 'cipherwiz_settings', array() );

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => $this->get_config_payload( $settings ),
			)
		);
	}

	/**
	 * Upload GeoLite2-Country.mmdb via admin UI.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Upload response.
	 */
	public function upload_database( \WP_REST_Request $request ): \WP_REST_Response {
		$files = $request->get_file_params();

		if ( ! isset( $files[ self::DB_UPLOAD_FIELD ] ) || ! is_array( $files[ self::DB_UPLOAD_FIELD ] ) ) {
			return $this->error_response( 'No database file uploaded.', 400 );
		}

		$file       = $files[ self::DB_UPLOAD_FIELD ];
		$file_error = (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE );

		if ( UPLOAD_ERR_OK !== $file_error ) {
			return $this->error_response( $this->get_upload_error_message( $file_error ), 400 );
		}

		$tmp_name = (string) ( $file['tmp_name'] ?? '' );
		if ( '' === $tmp_name || ! file_exists( $tmp_name ) ) {
			return $this->error_response( 'Uploaded file is missing on the server.', 400 );
		}

		$original_name = sanitize_file_name( (string) ( $file['name'] ?? '' ) );
		if ( '' === $original_name ) {
			return $this->error_response( 'Uploaded file name is invalid.', 400 );
		}

		$extension = strtolower( (string) pathinfo( $original_name, PATHINFO_EXTENSION ) );
		if ( 'mmdb' !== $extension ) {
			return $this->error_response( 'Invalid file type. Please upload a .mmdb file.', 400 );
		}

		$size = (int) ( $file['size'] ?? 0 );
		if ( $size <= 0 ) {
			return $this->error_response( 'Uploaded file is empty.', 400 );
		}

		if ( $size > self::MAX_DB_UPLOAD_SIZE ) {
			return $this->error_response( 'File is too large. Maximum allowed size is 60MB.', 400 );
		}

		$destination = CipherWiz_Country_Blocker::get_preferred_database_path();
		$directory   = dirname( $destination );

		if ( ! is_dir( $directory ) && ! wp_mkdir_p( $directory ) ) {
			return $this->error_response( 'Could not create upload directory.', 500 );
		}

		if ( ! wp_is_writable( $directory ) ) {
			return $this->error_response( 'Upload directory is not writable.', 500 );
		}

		if ( ! file_exists( $directory . '/index.php' ) ) {
			file_put_contents( $directory . '/index.php', '<?php // Silence is golden.' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}

		if ( file_exists( $destination ) ) {
			wp_delete_file( $destination );
		}

		if ( ! is_uploaded_file( $tmp_name ) ) {
			return $this->error_response( 'Uploaded file source is invalid.', 400 );
		}

		$copied = copy( $tmp_name, $destination ); // phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.file_ops_copy
		if ( ! $copied ) {
			return $this->error_response( 'Could not store uploaded database file.', 500 );
		}

		clearstatcache( true, $destination );
		if ( ! file_exists( $destination ) || 0 === filesize( $destination ) ) {
			wp_delete_file( $destination );
			return $this->error_response( 'Uploaded database appears invalid or empty.', 500 );
		}

		$settings = get_option( 'cipherwiz_settings', array() );

		return rest_ensure_response(
			array(
				'success' => true,
				'message' => 'GeoIP database uploaded successfully.',
				'data'    => $this->get_config_payload( $settings ),
			)
		);
	}

	/**
	 * Update country blocking configuration.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Update response.
	 */
	public function update_config( \WP_REST_Request $request ): \WP_REST_Response {
		$settings = get_option( 'cipherwiz_settings', array() );

		if ( $request->has_param( 'enabled' ) ) {
			$settings['country_blocking_enabled'] = (bool) $request->get_param( 'enabled' );
		}

		if ( $request->has_param( 'mode' ) ) {
			$mode = (string) $request->get_param( 'mode' );
			if ( in_array( $mode, array( 'block', 'allow' ), true ) ) {
				$settings['country_blocking_mode'] = $mode;
			}
		}

		if ( $request->has_param( 'countries' ) ) {
			$countries = (array) $request->get_param( 'countries' );
			$countries = array_filter( array_map( 'sanitize_text_field', $countries ) );
			$mode      = $settings['country_blocking_mode'] ?? 'block';

			if ( 'block' === $mode ) {
				$settings['blocked_countries'] = array_values( $countries );
			} else {
				$settings['allowed_countries'] = array_values( $countries );
			}
		}

		update_option( 'cipherwiz_settings', $settings );

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => $this->get_config_payload( $settings ),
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

	/**
	 * Build a standard country-blocking config payload.
	 *
	 * @param array<string,mixed> $settings Stored plugin settings.
	 * @return array<string,mixed>
	 */
	private function get_config_payload( array $settings ): array {
		return array(
			'enabled'           => (bool) ( $settings['country_blocking_enabled'] ?? false ),
			'mode'              => $settings['country_blocking_mode'] ?? 'block',
			'blocked_countries' => (array) ( $settings['blocked_countries'] ?? array() ),
			'allowed_countries' => (array) ( $settings['allowed_countries'] ?? array() ),
			'has_database'      => CipherWiz_Country_Blocker::has_database(),
			'database_source'   => CipherWiz_Country_Blocker::get_database_source(),
			'database_path'     => CipherWiz_Country_Blocker::get_active_database_display_path(),
			'expected_path'     => CipherWiz_Country_Blocker::get_preferred_database_relative_path(),
			'stats'             => CipherWiz_Country_Blocker::get_stats(),
			'countries'         => CipherWiz_Country_Blocker::get_countries(),
		);
	}

	/**
	 * Create a standardized error REST response.
	 *
	 * @param string $message Error message.
	 * @param int    $status  HTTP status code.
	 * @return \WP_REST_Response
	 */
	private function error_response( string $message, int $status ): \WP_REST_Response {
		return new \WP_REST_Response(
			array(
				'success' => false,
				'message' => $message,
			),
			$status
		);
	}

	/**
	 * Convert PHP upload error codes to user-friendly messages.
	 *
	 * @param int $error_code PHP upload error code.
	 * @return string
	 */
	private function get_upload_error_message( int $error_code ): string {
		switch ( $error_code ) {
			case UPLOAD_ERR_INI_SIZE:
			case UPLOAD_ERR_FORM_SIZE:
				return 'File is too large for this server.';
			case UPLOAD_ERR_PARTIAL:
				return 'File upload was interrupted. Please try again.';
			case UPLOAD_ERR_NO_FILE:
				return 'No file was uploaded.';
			case UPLOAD_ERR_NO_TMP_DIR:
				return 'Server temporary directory is missing.';
			case UPLOAD_ERR_CANT_WRITE:
				return 'Server could not write the uploaded file.';
			case UPLOAD_ERR_EXTENSION:
				return 'Upload blocked by a server extension.';
			default:
				return 'Unknown upload error.';
		}
	}
}
