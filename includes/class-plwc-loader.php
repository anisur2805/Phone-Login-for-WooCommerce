<?php
/**
 * Main plugin loader.
 *
 * @package Phone_Login_WC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once PLWC_PLUGIN_DIR . 'includes/class-plwc-helpers.php';
require_once PLWC_PLUGIN_DIR . 'includes/class-plwc-security.php';
require_once PLWC_PLUGIN_DIR . 'includes/class-plwc-registration.php';
require_once PLWC_PLUGIN_DIR . 'includes/class-plwc-login.php';
require_once PLWC_PLUGIN_DIR . 'includes/class-plwc-password-reset.php';
require_once PLWC_PLUGIN_DIR . 'includes/class-plwc-ajax.php';
require_once PLWC_PLUGIN_DIR . 'includes/class-plwc-shortcodes.php';
require_once PLWC_PLUGIN_DIR . 'includes/class-plwc-rest-api.php';
require_once PLWC_PLUGIN_DIR . 'admin/class-plwc-admin.php';
require_once PLWC_PLUGIN_DIR . 'admin/class-plwc-admin-users.php';
require_once PLWC_PLUGIN_DIR . 'public/class-plwc-public.php';

/**
 * Class PLWC_Loader.
 */
class PLWC_Loader {

	/**
	 * Run plugin hooks.
	 *
	 * @return void
	 */
	public function run() {
		add_action( 'init', array( $this, 'load_textdomain' ) );

		$registration = new PLWC_Registration();
		$login        = new PLWC_Login();
		$reset        = new PLWC_Password_Reset();
		$ajax         = new PLWC_AJAX();
		$shortcodes   = new PLWC_Shortcodes();
		$rest_api     = new PLWC_REST_API();
		$admin        = new PLWC_Admin();
		$admin_users  = new PLWC_Admin_Users();
		$public       = new PLWC_Public();

		$registration->hooks();
		$login->hooks();
		$reset->hooks();
		$ajax->hooks();
		$shortcodes->hooks();
		$rest_api->hooks();
		$admin->hooks();
		$admin_users->hooks();
		$public->hooks();
	}

	/**
	 * Load i18n files.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'phone-login-wc', false, dirname( plugin_basename( PLWC_PLUGIN_FILE ) ) . '/languages' );
	}
}
