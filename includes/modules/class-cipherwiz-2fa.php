<?php
/**
 * Two-Factor Authentication module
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

use OTPHP\TOTP;
use CipherWiz\Utils\CipherWiz_Crypto;
use CipherWiz\Utils\CipherWiz_Logger;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- 2FA records are stored in a dedicated plugin table.

/**
 * Class CipherWiz_2FA
 *
 * Provides TOTP-based two-factor authentication using RFC 6238.
 * Compatible with Google Authenticator, Authy, and other TOTP apps.
 *
 * Flow:
 *  1. User calls setup() via the API — receives secret + provisioning URI.
 *  2. User scans QR code and calls confirm() with first code to activate.
 *  3. On next login, authenticate filter intercepts, stores pending token,
 *     redirects to the 2FA verification page.
 *  4. User enters code; if valid, login proceeds normally.
 *
 * @since 1.0.0
 */
class CipherWiz_2FA {

	/**
	 * DB table suffix.
	 */
	const TABLE_SUFFIX = '2fa';

	/**
	 * Setup transient prefix.
	 */
	const SETUP_TRANSIENT_PREFIX = 'cipherwiz_2fa_setup_';

	/**
	 * Pending-login transient prefix.
	 */
	const PENDING_TRANSIENT_PREFIX = 'cipherwiz_2fa_pending_';

	/**
	 * Cookie name for the pending login token.
	 */
	const COOKIE_NAME = 'cipherwiz_2fa_token';

	/**
	 * TOTP secret size in bytes.
	 * 20 bytes → 32-char uppercase base32, fits in VARCHAR(64).
	 */
	const SECRET_BYTES = 20;

	/**
	 * Number of backup codes to generate.
	 */
	const BACKUP_CODE_COUNT = 8;

	// -------------------------------------------------------------------------
	// Hooks
	// -------------------------------------------------------------------------

	/**
	 * Register WordPress hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_filter( 'authenticate', array( $this, 'authenticate_intercept' ), 100, 3 );
		add_action( 'login_init', array( $this, 'handle_2fa_page' ) );
	}

	/**
	 * Intercept successful logins when 2FA is enabled for the user.
	 *
	 * @param \WP_User|\WP_Error|null $user     Authenticated user or error.
	 * @param string                  $_username Username (unused, required by wp_authenticate filter signature).
	 * @param string                  $_password Password (unused, required by wp_authenticate filter signature).
	 * @return \WP_User|\WP_Error|null Original or modified user.
	 */
	public function authenticate_intercept( $user, string $_username = '', string $_password = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Required by WordPress authenticate filter.
		if ( ! ( $user instanceof \WP_User ) ) {
			return $user;
		}

		if ( ! self::is_enabled( $user->ID ) ) {
			return $user;
		}

		// Generate a one-time pending token (5-minute TTL).
		$token = wp_generate_password( 32, false );
		set_transient( self::PENDING_TRANSIENT_PREFIX . $token, $user->ID, 5 * MINUTE_IN_SECONDS );

		self::set_pending_token_cookie( $token, time() + 5 * MINUTE_IN_SECONDS );

		// Redirect to the 2FA verification page.
		$redirect = add_query_arg( 'action', 'cipherwiz_2fa', wp_login_url() );
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Handle the 2FA verification page on wp-login.php.
	 *
	 * Fires on login_init. Renders the 2FA form and processes submissions.
	 *
	 * @return void
	 */
	public function handle_2fa_page(): void {
		$action = isset( $_GET['action'] )
			? sanitize_text_field( wp_unslash( (string) $_GET['action'] ) )
			: '';

		if ( 'cipherwiz_2fa' !== $action ) {
			return;
		}

		$error_message = '';
		$token         = isset( $_COOKIE[ self::COOKIE_NAME ] )
			? sanitize_text_field( wp_unslash( (string) $_COOKIE[ self::COOKIE_NAME ] ) )
			: '';

		if ( empty( $token ) ) {
			wp_safe_redirect( wp_login_url() );
			exit;
		}

		$user_id = (int) get_transient( self::PENDING_TRANSIENT_PREFIX . $token );
		if ( ! $user_id ) {
			// Token expired or invalid — send back to login.
			wp_safe_redirect( wp_login_url() );
			exit;
		}

		$request_method = isset( $_SERVER['REQUEST_METHOD'] )
			? strtoupper( sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_METHOD'] ) ) )
			: 'GET';

		if ( 'POST' === $request_method ) {
			$nonce = isset( $_POST['cipherwiz_2fa_nonce'] )
				? sanitize_text_field( wp_unslash( (string) $_POST['cipherwiz_2fa_nonce'] ) )
				: '';

			if ( ! wp_verify_nonce( $nonce, 'cipherwiz_2fa_verify' ) ) {
				$error_message = __( 'Security check failed. Please try again.', 'cipherwiz' );
			} else {
				$code = isset( $_POST['cipherwiz_2fa_code'] )
					? sanitize_text_field( wp_unslash( (string) $_POST['cipherwiz_2fa_code'] ) )
					: '';

				if ( self::verify_code( $user_id, $code ) ) {
					// Valid — complete login.
					delete_transient( self::PENDING_TRANSIENT_PREFIX . $token );
					self::clear_pending_token_cookie();

					self::update_last_used( $user_id );

					wp_set_auth_cookie( $user_id );
					wp_safe_redirect(
						// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress hook.
						apply_filters( 'login_redirect', admin_url(), admin_url(), get_user_by( 'id', $user_id ) )
					);
					exit;
				} else {
					$error_message = __( 'Invalid authentication code. Please try again.', 'cipherwiz' );
				}
			}
		}

		// Render the 2FA verification form.
		self::render_2fa_form( $error_message );
		exit;
	}

	// -------------------------------------------------------------------------
	// Public static API
	// -------------------------------------------------------------------------

	/**
	 * Begin 2FA setup for a user.
	 *
	 * Generates a new TOTP secret and stores it temporarily in a transient
	 * (valid for 10 minutes). The secret is committed to the DB only after
	 * the user confirms with their first code via confirm().
	 *
	 * @param int $user_id WordPress user ID.
	 * @return array{secret: string, provisioning_uri: string} Setup data.
	 */
	public static function setup( int $user_id ): array {
		$user = get_user_by( 'id', $user_id );
		$totp = TOTP::create( null, 30, 'sha1', 6, 0, null, self::SECRET_BYTES );

		$label  = $user ? $user->user_email : 'user@' . wp_parse_url( get_site_url(), PHP_URL_HOST );
		$issuer = get_bloginfo( 'name' );
		if ( empty( $issuer ) ) {
			$issuer = 'CipherWiz';
		}

		$totp->setLabel( $label );
		$totp->setIssuer( $issuer );

		$secret           = $totp->getSecret();
		$provisioning_uri = $totp->getProvisioningUri();

		// Store setup data in a short-lived transient.
		set_transient(
			self::SETUP_TRANSIENT_PREFIX . $user_id,
			array(
				'secret'           => $secret,
				'provisioning_uri' => $provisioning_uri,
				'label'            => $label,
				'issuer'           => $issuer,
			),
			10 * MINUTE_IN_SECONDS
		);

		return array(
			'secret'           => $secret,
			'provisioning_uri' => $provisioning_uri,
		);
	}

	/**
	 * Confirm a 2FA setup by verifying the first code.
	 *
	 * If valid, saves the secret to the DB and enables 2FA for the user.
	 * Also generates and returns 8 one-time backup codes.
	 *
	 * @param int    $user_id WordPress user ID.
	 * @param string $code    6-digit TOTP code entered by the user.
	 * @return array{success: bool, backup_codes: string[]} Result and plain backup codes.
	 */
	public static function confirm( int $user_id, string $code ): array {
		$setup_data = get_transient( self::SETUP_TRANSIENT_PREFIX . $user_id );

		if ( ! is_array( $setup_data ) || empty( $setup_data['secret'] ) ) {
			return array(
				'success'      => false,
				'backup_codes' => array(),
			);
		}

		$totp = TOTP::createFromSecret( $setup_data['secret'] );

		if ( ! $totp->verify( $code, null, 29 ) ) {
			return array(
				'success'      => false,
				'backup_codes' => array(),
			);
		}

		// Generate backup codes.
		list( $plain_codes, $hashed_codes ) = self::generate_backup_codes();

		global $wpdb;
		$table = $wpdb->prefix . CIPHERWIZ_DB_PREFIX . self::TABLE_SUFFIX;
		$now   = current_time( 'mysql' );

		// Upsert the 2FA record.
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Plugin table names are static/trusted.
		$existing = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . $table . ' WHERE user_id = %d', $user_id ) );

		if ( $existing ) {
			$wpdb->update(
				$table,
				array(
					'secret_key'     => $setup_data['secret'],
					'recovery_codes' => wp_json_encode( $hashed_codes ),
					'enabled'        => 1,
				),
				array( 'user_id' => $user_id ),
				array( '%s', '%s', '%d' ),
				array( '%d' )
			);
		} else {
			$wpdb->insert(
				$table,
				array(
					'user_id'        => $user_id,
					'secret_key'     => $setup_data['secret'],
					'recovery_codes' => wp_json_encode( $hashed_codes ),
					'enabled'        => 1,
					'created_at'     => $now,
				),
				array( '%d', '%s', '%s', '%d', '%s' )
			);
		}

		delete_transient( self::SETUP_TRANSIENT_PREFIX . $user_id );

		CipherWiz_Logger::log(
			'2fa_enabled',
			/* translators: %d: WordPress user ID */
			sprintf( __( '2FA enabled for user #%d', 'cipherwiz' ), $user_id ),
			'info',
			array( 'user_id' => $user_id )
		);

		return array(
			'success'      => true,
			'backup_codes' => $plain_codes,
		);
	}

	/**
	 * Disable 2FA for a user after verifying their current code.
	 *
	 * @param int    $user_id WordPress user ID.
	 * @param string $code    6-digit TOTP code (or backup code) to confirm identity.
	 * @return bool True if 2FA was disabled successfully.
	 */
	public static function disable( int $user_id, string $code ): bool {
		if ( ! self::verify_code( $user_id, $code ) ) {
			return false;
		}

		global $wpdb;
		$deleted = $wpdb->delete(
			$wpdb->prefix . CIPHERWIZ_DB_PREFIX . self::TABLE_SUFFIX,
			array( 'user_id' => $user_id ),
			array( '%d' )
		);

		if ( $deleted ) {
			CipherWiz_Logger::log(
				'2fa_disabled',
				/* translators: %d: WordPress user ID */
				sprintf( __( '2FA disabled for user #%d', 'cipherwiz' ), $user_id ),
				'warning',
				array( 'user_id' => $user_id )
			);
		}

		return (bool) $deleted;
	}

	/**
	 * Regenerate backup codes for a user.
	 *
	 * @param int $user_id WordPress user ID.
	 * @return string[]|false Array of plain backup codes, or false if 2FA is not set up.
	 */
	public static function regenerate_backup_codes( int $user_id ) {
		global $wpdb;

		$table = $wpdb->prefix . CIPHERWIZ_DB_PREFIX . self::TABLE_SUFFIX;
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Plugin table names are static/trusted.
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT id FROM ' . $table . ' WHERE user_id = %d AND enabled = 1', $user_id ) );

		if ( ! $row ) {
			return false;
		}

		list( $plain_codes, $hashed_codes ) = self::generate_backup_codes();

		$wpdb->update(
			$table,
			array( 'recovery_codes' => wp_json_encode( $hashed_codes ) ),
			array( 'user_id' => $user_id ),
			array( '%s' ),
			array( '%d' )
		);

		return $plain_codes;
	}

	/**
	 * Return 2FA status for a user.
	 *
	 * @param int $user_id WordPress user ID.
	 * @return array{enabled: bool, has_setup_pending: bool} Status array.
	 */
	public static function get_status( int $user_id ): array {
		$pending = get_transient( self::SETUP_TRANSIENT_PREFIX . $user_id );

		return array(
			'enabled'           => self::is_enabled( $user_id ),
			'has_setup_pending' => ! empty( $pending ),
		);
	}

	/**
	 * Check whether 2FA is enabled for a user.
	 *
	 * @param int $user_id WordPress user ID.
	 * @return bool True if 2FA is active.
	 */
	public static function is_enabled( int $user_id ): bool {
		global $wpdb;
		$table = $wpdb->prefix . CIPHERWIZ_DB_PREFIX . self::TABLE_SUFFIX;
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Plugin table names are static/trusted.
		$count = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . $table . ' WHERE user_id = %d AND enabled = 1', $user_id ) );
		return $count > 0;
	}

	// -------------------------------------------------------------------------
	// Private helpers
	// -------------------------------------------------------------------------

	/**
	 * Verify a TOTP code or backup code for a user.
	 *
	 * @param int    $user_id WordPress user ID.
	 * @param string $code    6-digit TOTP code or backup code.
	 * @return bool True if the code is valid.
	 */
	private static function verify_code( int $user_id, string $code ): bool {
		global $wpdb;

		$table = $wpdb->prefix . CIPHERWIZ_DB_PREFIX . self::TABLE_SUFFIX;
		$row   = $wpdb->get_row(
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Plugin table names are static/trusted.
			$wpdb->prepare( 'SELECT * FROM ' . $table . ' WHERE user_id = %d AND enabled = 1', $user_id ),
			ARRAY_A
		);

		if ( ! $row ) {
			return false;
		}

		// Normalize user input so backup codes work with or without separators.
		$code = strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', $code ) );

		// Try TOTP code first.
		$totp = TOTP::createFromSecret( $row['secret_key'] );
		if ( $totp->verify( $code, null, 29 ) ) {
			return true;
		}

		// Try backup codes.
		$hashed_codes = json_decode( $row['recovery_codes'] ?? '[]', true );
		if ( ! is_array( $hashed_codes ) ) {
			return false;
		}

		$code_hash = CipherWiz_Crypto::hash( $code );
		$index     = array_search( $code_hash, $hashed_codes, true );

		if ( false !== $index ) {
			// Consume the backup code (one-time use).
			unset( $hashed_codes[ $index ] );
			$wpdb->update(
				$table,
				array( 'recovery_codes' => wp_json_encode( array_values( $hashed_codes ) ) ),
				array( 'user_id' => $user_id ),
				array( '%s' ),
				array( '%d' )
			);
			return true;
		}

		return false;
	}

	/**
	 * Generate a fresh set of backup codes.
	 *
	 * @return array{0: string[], 1: string[]} [plain_codes, hashed_codes].
	 */
	private static function generate_backup_codes(): array {
		$plain_codes  = array();
		$hashed_codes = array();

		for ( $i = 0; $i < self::BACKUP_CODE_COUNT; $i++ ) {
			$code           = strtoupper( bin2hex( random_bytes( 4 ) ) ); // 8 hex chars.
			$plain_codes[]  = substr( $code, 0, 4 ) . '-' . substr( $code, 4 ); // XXXX-XXXX format.
			$hashed_codes[] = CipherWiz_Crypto::hash( str_replace( '-', '', $code ) );
		}

		return array( $plain_codes, $hashed_codes );
	}

	/**
	 * Update the last_used timestamp after a successful 2FA login.
	 *
	 * @param int $user_id WordPress user ID.
	 * @return void
	 */
	private static function update_last_used( int $user_id ): void {
		global $wpdb;

		$wpdb->update(
			$wpdb->prefix . CIPHERWIZ_DB_PREFIX . self::TABLE_SUFFIX,
			array( 'last_used' => current_time( 'mysql' ) ),
			array( 'user_id' => $user_id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Set the short-lived pending-login cookie with secure attributes.
	 *
	 * @param string $token   Random pending token.
	 * @param int    $expires Unix timestamp when the cookie expires.
	 * @return void
	 */
	private static function set_pending_token_cookie( string $token, int $expires ): void {
		setcookie(
			self::COOKIE_NAME,
			$token,
			array(
				'expires'  => $expires,
				'path'     => COOKIEPATH,
				'domain'   => COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}

	/**
	 * Expire the pending-login cookie.
	 *
	 * @return void
	 */
	private static function clear_pending_token_cookie(): void {
		self::set_pending_token_cookie( '', time() - HOUR_IN_SECONDS );
	}

	/**
	 * Render the 2FA verification HTML form.
	 *
	 * Outputs a WP-styled login page with a code input field.
	 *
	 * @param string $error_message Error message to display, or empty string.
	 * @return void
	 */
	private static function render_2fa_form( string $error_message ): void {
		$nonce = wp_create_nonce( 'cipherwiz_2fa_verify' );
		$logo  = esc_url( plugins_url( 'admin/src/assets/logo.svg', CIPHERWIZ_PLUGIN_FILE ) );

		// Output the login page using WP's helpers.
		login_header( esc_html__( 'Two-Factor Authentication', 'cipherwiz' ), '', null );

		if ( $error_message ) {
			echo '<div id="login_error"><strong>Error:</strong> ' . esc_html( $error_message ) . '</div>';
		}

		?>
		<form name="loginform" id="loginform" action="<?php echo esc_url( add_query_arg( 'action', 'cipherwiz_2fa', wp_login_url() ) ); ?>" method="post">
			<p style="margin-bottom:1em;color:#646970;font-size:0.875rem;">
				<?php echo esc_html__( 'Enter the 6-digit code from your authenticator app, or use a backup code.', 'cipherwiz' ); ?>
			</p>
			<p>
				<label for="cipherwiz_2fa_code"><?php echo esc_html__( 'Authentication Code', 'cipherwiz' ); ?></label>
				<input
					type="text"
					name="cipherwiz_2fa_code"
					id="cipherwiz_2fa_code"
					class="input"
					autocomplete="one-time-code"
					inputmode="numeric"
					pattern="[\d\-A-Za-z]{6,9}"
					maxlength="9"
					autofocus
					required
					placeholder="000000"
				/>
			</p>
			<input type="hidden" name="cipherwiz_2fa_nonce" value="<?php echo esc_attr( $nonce ); ?>" />
			<p class="submit">
				<input
					type="submit"
					name="wp-submit"
					id="wp-submit"
					class="button button-primary button-large"
					value="<?php echo esc_attr__( 'Verify', 'cipherwiz' ); ?>"
				/>
			</p>
		</form>
		<p id="nav">
			<a href="<?php echo esc_url( wp_login_url() ); ?>">
				&larr; <?php echo esc_html__( 'Back to login', 'cipherwiz' ); ?>
			</a>
		</p>
		<?php

		login_footer( 'cipherwiz_2fa_code' );
	}
}
