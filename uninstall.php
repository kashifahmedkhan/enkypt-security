<?php
/**
 * Uninstall CipherWiz
 *
 * Fired when the plugin is deleted (uninstalled).
 * Removes all database tables, options, and transients.
 *
 * @package CipherWiz
 * @since   1.0.0
 */

declare( strict_types=1 );

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Uninstall cleanup requires direct table and option removal.

// If uninstall not called from WordPress, abort.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	die;
}

global $wpdb;

$prefix = $wpdb->prefix . 'cipherwiz_';

// Drop all plugin tables.
$tables = array(
	$prefix . 'logs',
	$prefix . 'scan_results',
	$prefix . 'waf_logs',
	$prefix . '2fa',
	$prefix . 'vulnerabilities',
);

foreach ( $tables as $table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

// Delete all plugin options.
$options = array(
	'cipherwiz_settings',
	'cipherwiz_version',
	'cipherwiz_first_installed',
	'cipherwiz_license_tier',
	'cipherwiz_license_key',
	'cipherwiz_license_instance_id',
	'cipherwiz_license_status',
	'cipherwiz_license_expires',
	'cipherwiz_license_activations',
	'cipherwiz_license_activation_limit',
);

foreach ( $options as $option ) {
	delete_option( $option );
}

// Delete all plugin transients.
$wpdb->query(
	"DELETE FROM {$wpdb->options} WHERE option_name LIKE '%\_transient\_cipherwiz\_%' OR option_name LIKE '%\_transient\_timeout\_cipherwiz\_%'"
);

// Remove quarantine directory.
$quarantine_dir = WP_CONTENT_DIR . '/cipherwiz-quarantine/';
if ( is_dir( $quarantine_dir ) ) {
	$files = glob( $quarantine_dir . '*' );
	if ( is_array( $files ) ) {
		foreach ( $files as $file ) {
			if ( is_file( $file ) ) {
				wp_delete_file( $file );
			}
		}
	}

	if ( ! function_exists( 'WP_Filesystem' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}

	WP_Filesystem();
	global $wp_filesystem;

	if ( $wp_filesystem ) {
		$wp_filesystem->rmdir( $quarantine_dir, false );
	}
}
