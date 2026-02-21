<?php
/**
 * Crypto utility class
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
 * Class CipherWiz_Crypto
 *
 * Provides encryption, decryption, and hashing utilities using
 * WordPress salts and OpenSSL.
 *
 * @since 1.0.0
 */
class CipherWiz_Crypto {

	/**
	 * Cipher method for OpenSSL.
	 *
	 * @var string
	 */
	private static string $cipher = 'aes-256-cbc';

	/**
	 * Encrypt data using AES-256-CBC.
	 *
	 * @param string $data Data to encrypt.
	 * @return string|false Base64-encoded encrypted data with prepended IV, or false on failure.
	 */
	public static function encrypt( string $data ) {
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return false;
		}

		$key    = self::get_encryption_key();
		$iv_len = openssl_cipher_iv_length( self::$cipher );
		$iv     = openssl_random_pseudo_bytes( $iv_len );

		$encrypted = openssl_encrypt( $data, self::$cipher, $key, OPENSSL_RAW_DATA, $iv );

		if ( false === $encrypted ) {
			return false;
		}

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		return base64_encode( $iv . $encrypted );
	}

	/**
	 * Decrypt data encrypted with self::encrypt().
	 *
	 * @param string $encrypted_data Base64-encoded encrypted data.
	 * @return string|false Decrypted data, or false on failure.
	 */
	public static function decrypt( string $encrypted_data ) {
		if ( ! function_exists( 'openssl_decrypt' ) ) {
			return false;
		}

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		$raw = base64_decode( $encrypted_data, true );
		if ( false === $raw ) {
			return false;
		}

		$key    = self::get_encryption_key();
		$iv_len = openssl_cipher_iv_length( self::$cipher );
		$iv     = substr( $raw, 0, $iv_len );
		$data   = substr( $raw, $iv_len );

		return openssl_decrypt( $data, self::$cipher, $key, OPENSSL_RAW_DATA, $iv );
	}

	/**
	 * Create a secure hash of data.
	 *
	 * @param string $data Data to hash.
	 * @return string SHA-256 hash.
	 */
	public static function hash( string $data ): string {
		$salt = defined( 'SECURE_AUTH_SALT' ) ? SECURE_AUTH_SALT : 'cipherwiz-fallback-salt';
		return hash( 'sha256', $data . $salt );
	}

	/**
	 * Verify data against a hash in a timing-safe manner.
	 *
	 * @param string $data Data to verify.
	 * @param string $hash Hash to compare against.
	 * @return bool True if the hash matches.
	 */
	public static function verify_hash( string $data, string $hash ): bool {
		return hash_equals( self::hash( $data ), $hash );
	}

	/**
	 * Get the encryption key derived from WordPress salts.
	 *
	 * @return string 32-byte encryption key.
	 */
	private static function get_encryption_key(): string {
		$auth_key = defined( 'AUTH_KEY' ) ? AUTH_KEY : 'cipherwiz-fallback-key';
		$salt     = defined( 'SECURE_AUTH_SALT' ) ? SECURE_AUTH_SALT : 'cipherwiz-fallback-salt';

		return substr( hash( 'sha256', $auth_key . $salt, true ), 0, 32 );
	}
}
