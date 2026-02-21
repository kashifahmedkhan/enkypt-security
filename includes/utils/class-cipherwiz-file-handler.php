<?php
/**
 * File handler utility class
 *
 * @package CipherWiz
 * @subpackage Utils
 * @since 1.0.0
 */

declare( strict_types=1 );

namespace CipherWiz\Utils; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CipherWiz_File_Handler
 *
 * Handles file path sanitization, validation, and directory operations.
 *
 * @since 1.0.0
 */
class CipherWiz_File_Handler {

	/**
	 * Directories to skip during file listing.
	 *
	 * @var string[]
	 */
	private static array $skip_dirs = array(
		'.git',
		'node_modules',
		'vendor',
		'.svn',
		'.hg',
		'cipherwiz-quarantine',
	);

	/**
	 * Sanitize a file path ensuring it stays within ABSPATH.
	 *
	 * @param string $path File path to sanitize.
	 * @return string|false Sanitized real path, or false if invalid.
	 */
	public static function sanitize_path( string $path ) {
		// Remove null bytes and directory traversal.
		$path = str_replace( array( "\0", '..' ), '', $path );
		$path = wp_normalize_path( $path );

		$real_path = realpath( $path );
		if ( false === $real_path ) {
			return false;
		}

		$abspath   = wp_normalize_path( untrailingslashit( ABSPATH ) );
		$real_path = wp_normalize_path( $real_path );

		if ( 0 !== strpos( $real_path, $abspath ) ) {
			return false;
		}

		return $real_path;
	}

	/**
	 * Check if a file path is valid and within the WordPress installation.
	 *
	 * @param string $path File path to validate.
	 * @return bool True if the path is valid.
	 */
	public static function is_valid_path( string $path ): bool {
		$sanitized = self::sanitize_path( $path );
		return false !== $sanitized && file_exists( $sanitized );
	}

	/**
	 * Get a list of files in a directory.
	 *
	 * @param string   $directory  Directory to list.
	 * @param string[] $extensions File extensions to include (e.g., ['php', 'js']). Empty for all.
	 * @param bool     $recursive  Whether to recurse into subdirectories.
	 * @return string[] Array of file paths.
	 */
	public static function get_file_list(
		string $directory,
		array $extensions = array(),
		bool $recursive = true
	): array {
		$sanitized = self::sanitize_path( $directory );
		if ( false === $sanitized || ! is_dir( $sanitized ) ) {
			return array();
		}

		$files = array();

		if ( $recursive ) {
			$iterator = new \RecursiveIteratorIterator(
				new \RecursiveCallbackFilterIterator(
					new \RecursiveDirectoryIterator(
						$sanitized,
						\FilesystemIterator::SKIP_DOTS
					),
					function ( $current ) {
						if ( $current->isDir() ) {
							return ! in_array( $current->getFilename(), self::$skip_dirs, true );
						}
						return true;
					}
				),
				\RecursiveIteratorIterator::LEAVES_ONLY
			);
		} else {
			$iterator = new \DirectoryIterator( $sanitized );
		}

		foreach ( $iterator as $file ) {
			if ( $file->isDir() || in_array( $file->getFilename(), array( '.', '..' ), true ) ) {
				continue;
			}

			if ( ! empty( $extensions ) ) {
				$ext = strtolower( $file->getExtension() );
				if ( ! in_array( $ext, $extensions, true ) ) {
					continue;
				}
			}

			$files[] = $file->getPathname();
		}

		return $files;
	}

	/**
	 * Get file permissions as an octal string.
	 *
	 * @param string $path File path.
	 * @return string Octal permissions string (e.g., '644').
	 */
	public static function get_file_permissions( string $path ): string {
		if ( ! file_exists( $path ) ) {
			return '000';
		}

		return decoct( fileperms( $path ) & 0777 );
	}

	/**
	 * Check if a file is world-writable.
	 *
	 * @param string $path File path.
	 * @return bool True if world-writable.
	 */
	public static function is_world_writable( string $path ): bool {
		if ( ! file_exists( $path ) ) {
			return false;
		}

		return (bool) ( fileperms( $path ) & 0002 );
	}

	/**
	 * Check critical file and directory permissions.
	 *
	 * @return array[] Array of permission check results.
	 */
	public static function check_critical_permissions(): array {
		$checks = array(
			array(
				'file'        => ABSPATH . 'wp-config.php',
				'recommended' => '440',
				'max_allowed' => 0644,
			),
			array(
				'file'        => ABSPATH . '.htaccess',
				'recommended' => '444',
				'max_allowed' => 0644,
			),
			array(
				'file'        => WP_CONTENT_DIR,
				'recommended' => '755',
				'max_allowed' => 0755,
			),
			array(
				'file'        => ABSPATH . 'wp-includes',
				'recommended' => '755',
				'max_allowed' => 0755,
			),
			array(
				'file'        => ABSPATH . 'wp-admin',
				'recommended' => '755',
				'max_allowed' => 0755,
			),
		);

		$results = array();

		foreach ( $checks as $check ) {
			if ( ! file_exists( $check['file'] ) ) {
				continue;
			}

			$current     = self::get_file_permissions( $check['file'] );
			$current_oct = fileperms( $check['file'] ) & 0777;

			$results[] = array(
				'file'        => $check['file'],
				'current'     => $current,
				'recommended' => $check['recommended'],
				'ok'          => $current_oct <= $check['max_allowed'],
			);
		}

		return $results;
	}
}
