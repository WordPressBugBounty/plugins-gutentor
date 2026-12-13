<?php
/**
 * Gutentor uninstall cleanup.
 *
 * Fired when the plugin is deleted from the Plugins screen. Removes the
 * plugin's options, meta, transients, scheduled events, and generated
 * dynamic-CSS files. Deactivation behavior is unchanged (see
 * includes/deactivator.php).
 *
 * @package Gutentor
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Options written by the free plugin (including the Pro license shim loaded
// by the free plugin and the tracking agent registry).
$gutentor_uninstall_options = array(
	'gutentor_settings_options',
	'gutentor_widget_dcss',
	'__gutentor_do_redirect',
	'__gutentor_helper_options',
	'agent_' . md5( 'https://tracking.acmeit.org/' ),
	'gutentor-pro_license_key',
	'widget_gutentor_wp_block_widget',
);
foreach ( $gutentor_uninstall_options as $gutentor_option ) {
	delete_option( $gutentor_option );
}

// Legacy per-category options: gutentor-cat-{term_id}.
$gutentor_cat_options = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup, no cacheable API for option sweeps.
	$wpdb->prepare(
		"SELECT option_name FROM $wpdb->options WHERE option_name LIKE %s",
		$wpdb->esc_like( 'gutentor-cat-' ) . '%'
	)
);
if ( $gutentor_cat_options ) {
	foreach ( $gutentor_cat_options as $gutentor_cat_option ) {
		delete_option( $gutentor_cat_option );
	}
}

// Scheduled events.
wp_clear_scheduled_hook( 'gutentor_weekly_scheduled_events' );
wp_clear_scheduled_hook( 'gutentor_daily_scheduled_events' );

// Post (and attachment) meta.
foreach (
	array(
		'gutentor_dynamic_css',
		'gutentor_css_info',
		'gutentor_gfont_url',
		'gutentor_edd_demo_url',
		'_gutentor_import_source_url',
		'_gutentor_import_source_key_version',
		'_gutentor_import_source_origin',
		'_gutentor_import_source_id',
	) as $gutentor_post_meta_key
) {
	delete_post_meta_by_key( $gutentor_post_meta_key );
}

// Term meta.
$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup by meta key.
	$wpdb->prepare(
		"DELETE FROM $wpdb->termmeta WHERE meta_key = %s",
		'gutentor_meta'
	)
);

// User meta.
foreach (
	array(
		'gutentor_templateberg_notice_calendar',
		'gutentor-pro_upgrade_to_pro_notice',
		'gutentor-pro_upgrade_to_pro_notice_partially',
	) as $gutentor_user_meta_key
) {
	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup by meta key.
		$wpdb->prepare(
			"DELETE FROM $wpdb->usermeta WHERE meta_key = %s",
			$gutentor_user_meta_key
		)
	);
}

// Transients (including their timeout rows).
$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall transient sweep.
	$wpdb->prepare(
		"DELETE FROM $wpdb->options WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_gutentor_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_gutentor_' ) . '%'
	)
);

// Generated dynamic-CSS files under uploads/gutentor/.
$gutentor_upload_dir = wp_upload_dir( null, false );
if ( $gutentor_upload_dir && ! empty( $gutentor_upload_dir['basedir'] ) ) {
	$gutentor_css_dir = trailingslashit( $gutentor_upload_dir['basedir'] ) . 'gutentor';
	if ( is_dir( $gutentor_css_dir ) && strpos( realpath( $gutentor_css_dir ), realpath( $gutentor_upload_dir['basedir'] ) ) === 0 ) {
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( WP_Filesystem() ) {
			global $wp_filesystem;
			$wp_filesystem->rmdir( $gutentor_css_dir, true );
		}
	}
}
