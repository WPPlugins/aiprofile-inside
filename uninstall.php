<?php
/**
 * AiProfile Inside: remove everything the plugin stored when it is deleted.
 *
 * @package aiprofile-inside
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// When the site was linked (instant updates, the question form, the visit
// reports or the AI assistant), tell AiProfile to forget it, so no more pings
// are sent here and the assistant's public key goes with the registration.
$aiprofile_inside_site = get_option( 'aiprofile_inside_site', array() );
if ( is_array( $aiprofile_inside_site ) && ! empty( $aiprofile_inside_site['secret'] ) ) {
	$aiprofile_inside_origin = defined( 'AIPROFILE_INSIDE_ORIGIN' ) ? AIPROFILE_INSIDE_ORIGIN : 'https://www.aiprofile.com';
	$aiprofile_inside_origin = untrailingslashit( esc_url_raw( (string) $aiprofile_inside_origin, array( 'https' ) ) );
	if ( '' !== $aiprofile_inside_origin ) {
		wp_safe_remote_request(
			$aiprofile_inside_origin . '/api/v1/embed/site',
			array(
				'method'   => 'DELETE',
				'timeout'  => 5,
				'blocking' => false,
				'headers'  => array( 'Authorization' => 'Bearer ' . $aiprofile_inside_site['secret'] ),
			)
		);
	}
}

// The "AiProfile" link in the footer menu or navigation goes with the plugin
// (only our own item, found by its class). The plugin's own footer line goes
// by itself.
$aiprofile_inside_settings = get_option( 'aiprofile_inside_settings', array() );
if ( is_array( $aiprofile_inside_settings ) && ! empty( $aiprofile_inside_settings['footer'] ) && is_array( $aiprofile_inside_settings['footer'] ) ) {
	require_once __DIR__ . '/includes/footer.php';
	aiprofile_inside_remove_footer_link( $aiprofile_inside_settings['footer'] );
}

$aiprofile_inside_keys = get_option( 'aiprofile_inside_cache_keys', array() );
if ( is_array( $aiprofile_inside_keys ) ) {
	foreach ( $aiprofile_inside_keys as $aiprofile_inside_key ) {
		delete_transient( (string) $aiprofile_inside_key );
		delete_transient( (string) $aiprofile_inside_key . '_good' );
	}
}
delete_option( 'aiprofile_inside_cache_keys' );
delete_option( 'aiprofile_inside_last_fetch' );
delete_option( 'aiprofile_inside_settings' );
delete_option( 'aiprofile_inside_site' );
// The version whose one-time steps ran (since 1.3.5), and the 1.4.0 title step.
delete_option( 'aiprofile_inside_upgraded' );
delete_option( 'aiprofile_inside_title_140' );
// What the page layout check saw, and its one-off purge (since 1.3.6).
delete_option( 'aiprofile_inside_use_own_template' );
wp_clear_scheduled_hook( 'aiprofile_inside_layout_purge' );
delete_transient( 'aiprofile_inside_seen_pings' );
// The visit reports waiting for WP-Cron (since 1.4.0).
delete_option( 'aiprofile_inside_visit_queue' );
delete_option( 'aiprofile_inside_visit_lock' );
wp_clear_scheduled_hook( 'aiprofile_inside_flush_visits' );
// The twice-daily check for new answers (since 1.3.2).
wp_clear_scheduled_hook( 'aiprofile_inside_refresh' );
// The AI assistant (since 1.5.0): AiProfile's last status, today's ticket and
// the status checks. Its key pair lived in aiprofile_inside_site, deleted
// above.
delete_option( 'aiprofile_inside_assistant_status' );
delete_option( 'aiprofile_inside_assistant_ticket' );
wp_clear_scheduled_hook( 'aiprofile_inside_assistant_status' );
wp_clear_scheduled_hook( 'aiprofile_inside_assistant_status_soon' );
// The page with the answers stays: it is the owner's content now.

// Leftovers in the options table (keys dropped from the bounded list above,
// and the question form's counters).
global $wpdb;
$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_aiprofile_inside_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_aiprofile_inside_' ) . '%'
	)
);
