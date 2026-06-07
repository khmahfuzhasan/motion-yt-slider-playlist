<?php
/**
 * Uninstall cleanup for Motion YouTube Slider.
 *
 * @package Motion_YouTube_Slider
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'motion_yt_vsp_last_fetch' );

global $wpdb;

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup removes plugin transients with dynamic option-name patterns.
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_motion_yt_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_motion_yt_' ) . '%',
		$wpdb->esc_like( 'motion_yt_' ) . '%_backup',
		$wpdb->esc_like( '_transient_motion_yt_vsp_editor_update_' ) . '%'
	)
);
