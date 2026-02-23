<?php
/**
 * Plugin Name: Phone Login for WooCommerce
 * Plugin URI: https://github.com/anisur2805/Phone-Login-for-WooCommerce
 * Description: Replaces email-based registration/login with phone-based authentication for WooCommerce.
 * Version: 1.0.0
 * Author: Anisur Rahman
 * Author URI: https://github.com/anisur2805
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: phone-login-wc
 * Domain Path: /languages
 * Requires Plugins: woocommerce
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 9.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PLWC_VERSION', '1.0.0' );
define( 'PLWC_PLUGIN_FILE', __FILE__ );
define( 'PLWC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PLWC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once PLWC_PLUGIN_DIR . 'includes/class-plwc-loader.php';
require_once PLWC_PLUGIN_DIR . 'includes/class-plwc-activator.php';
require_once PLWC_PLUGIN_DIR . 'includes/class-plwc-deactivator.php';

register_activation_hook( __FILE__, array( 'PLWC_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'PLWC_Deactivator', 'deactivate' ) );

if ( ! function_exists( 'plwc_declare_wc_compatibility' ) ) {
	/**
	 * Declare WooCommerce feature compatibility.
	 */
	function plwc_declare_wc_compatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
}
add_action( 'before_woocommerce_init', 'plwc_declare_wc_compatibility' );

/**
 * Boot plugin.
 */
function plwc_run() {
	$loader = new PLWC_Loader();
	$loader->run();
}
plwc_run();
