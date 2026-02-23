<?php
/**
 * Activation handler.
 *
 * @package Phone_Login_WC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PLWC_Activator.
 */
class PLWC_Activator {

	/**
	 * Activate plugin.
	 *
	 * @return void
	 */
	public static function activate() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$attempts_table  = $wpdb->prefix . 'phone_login_attempts';
		$question_table  = $wpdb->prefix . 'phone_security_questions';
		$charset_collate = $wpdb->get_charset_collate();

		$sql_attempts = "CREATE TABLE {$attempts_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			phone_number varchar(20) NOT NULL,
			attempt_time datetime NOT NULL,
			ip_address varchar(45) NOT NULL,
			status enum('failed','success','locked') NOT NULL DEFAULT 'failed',
			PRIMARY KEY (id),
			KEY phone_number (phone_number),
			KEY attempt_time (attempt_time)
		) {$charset_collate};";

		$sql_questions = "CREATE TABLE {$question_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			question text NOT NULL,
			answer_hash varchar(255) NOT NULL,
			PRIMARY KEY (id),
			KEY user_id (user_id)
		) {$charset_collate};";

		dbDelta( $sql_attempts );
		dbDelta( $sql_questions );

		if ( false === get_option( 'plwc_settings', false ) ) {
			add_option(
				'plwc_settings',
				array(
					'enabled'                => 'yes',
					'default_country'        => 'BD',
					'validation_pattern'     => '/^\\+?[0-9]{10,15}$/',
					'show_email_field'       => 'no',
					'phone_css_class'        => 'plwc-phone-input',
					'enable_security_q'      => 'no',
					'reset_method'           => 'display_link',
					'generic_error_messages' => 'yes',
				)
			);
		}
	}
}
