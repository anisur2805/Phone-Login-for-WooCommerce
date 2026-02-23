<?php
/**
 * Uninstall plugin.
 *
 * @package Phone_Login_WC
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$attempts_table = $wpdb->prefix . 'phone_login_attempts';
$question_table = $wpdb->prefix . 'phone_security_questions';

$wpdb->query( "DROP TABLE IF EXISTS {$attempts_table}" );
$wpdb->query( "DROP TABLE IF EXISTS {$question_table}" );

delete_option( 'plwc_settings' );
delete_option( 'plwc_api_key' );
