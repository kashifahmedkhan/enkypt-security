<?php
/**
 * Dashboard page renderer
 *
 * @package WP_Cipher
 * @subpackage Admin
 * @since 2.0.0
 */

declare( strict_types=1 );

namespace WP_Cipher\Admin; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WP_Cipher_Dashboard
 *
 * Renders the root HTML element for the React dashboard application.
 *
 * @since 2.0.0
 */
class WP_Cipher_Dashboard {

	/**
	 * Render the dashboard page.
	 *
	 * @return void
	 */
	public function render(): void {
		$can_manage_site    = current_user_can( 'manage_options' );
		$can_manage_network = is_multisite() && current_user_can( 'manage_network_options' );

		if ( ! $can_manage_site && ! $can_manage_network ) {
			wp_die(
				esc_html__( 'You do not have sufficient permissions to access this page.', 'wp-cipher' )
			);
		}

		echo '<div class="wrap">';
		echo '<div id="wpcipher-root"></div>';
		echo '</div>';
	}
}
