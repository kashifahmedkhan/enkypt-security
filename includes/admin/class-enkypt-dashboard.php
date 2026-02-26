<?php
/**
 * Dashboard page renderer
 *
 * @package Enkypt Security
 * @subpackage Admin
 * @since 1.0.0
 */

declare( strict_types=1 );

namespace Enkypt\Admin; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Enkypt_Dashboard
 *
 * Renders the root HTML element for the React dashboard application.
 *
 * @since 1.0.0
 */
class Enkypt_Dashboard {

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
				esc_html__( 'You do not have sufficient permissions to access this page.', 'enkypt-security' )
			);
		}

		echo '<div class="wrap">';
		echo '<div id="enkypt-root"></div>';
		echo '</div>';
	}
}
