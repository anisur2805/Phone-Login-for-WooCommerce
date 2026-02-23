<?php
/**
 * Admin settings.
 *
 * @package Phone_Login_WC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PLWC_Admin.
 */
class PLWC_Admin {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_filter( 'woocommerce_settings_tabs_array', array( $this, 'add_settings_tab' ), 50 );
		add_action( 'woocommerce_settings_tabs_phone_login', array( $this, 'render_settings_tab' ) );
		add_action( 'woocommerce_update_options_phone_login', array( $this, 'save_settings_tab' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Add custom Woo settings tab.
	 *
	 * @param array<string,string> $tabs Tabs.
	 * @return array<string,string>
	 */
	public function add_settings_tab( $tabs ) {
		$tabs['phone_login'] = __( 'Phone Login', 'phone-login-wc' );
		return $tabs;
	}

	/**
	 * Settings fields.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public function get_settings_fields() {
		$settings = PLWC_Helpers::get_settings();
		return array(
			array(
				'title' => __( 'Phone Login Settings', 'phone-login-wc' ),
				'type'  => 'title',
				'id'    => 'plwc_settings_section',
			),
			array(
				'title'   => __( 'Enable plugin', 'phone-login-wc' ),
				'id'      => 'plwc_settings[enabled]',
				'default' => $settings['enabled'],
				'type'    => 'checkbox',
			),
			array(
				'title'   => __( 'Default country code', 'phone-login-wc' ),
				'id'      => 'plwc_settings[default_country]',
				'type'    => 'select',
				'options' => PLWC_Helpers::get_countries(),
				'default' => $settings['default_country'],
			),
			array(
				'title'   => __( 'Validation regex pattern', 'phone-login-wc' ),
				'id'      => 'plwc_settings[validation_pattern]',
				'type'    => 'text',
				'default' => $settings['validation_pattern'],
			),
			array(
				'title'   => __( 'Show email field', 'phone-login-wc' ),
				'id'      => 'plwc_settings[show_email_field]',
				'type'    => 'checkbox',
				'default' => $settings['show_email_field'],
			),
			array(
				'title'   => __( 'Custom CSS class', 'phone-login-wc' ),
				'id'      => 'plwc_settings[phone_css_class]',
				'type'    => 'text',
				'default' => $settings['phone_css_class'],
			),
			array(
				'title'   => __( 'Enable security questions', 'phone-login-wc' ),
				'id'      => 'plwc_settings[enable_security_q]',
				'type'    => 'checkbox',
				'default' => $settings['enable_security_q'],
			),
			array(
				'title'   => __( 'Password reset method', 'phone-login-wc' ),
				'id'      => 'plwc_settings[reset_method]',
				'type'    => 'select',
				'options' => array(
					'display_link'      => __( 'Display reset link on screen', 'phone-login-wc' ),
					'security_question' => __( 'Security question method', 'phone-login-wc' ),
				),
				'default' => $settings['reset_method'],
			),
			array(
				'title'   => __( 'Generic error messages', 'phone-login-wc' ),
				'id'      => 'plwc_settings[generic_error_messages]',
				'type'    => 'checkbox',
				'default' => $settings['generic_error_messages'],
			),
			array(
				'type' => 'sectionend',
				'id'   => 'plwc_settings_section',
			),
		);
	}

	/**
	 * Render settings tab.
	 *
	 * @return void
	 */
	public function render_settings_tab() {
		woocommerce_admin_fields( $this->get_settings_fields() );
		require PLWC_PLUGIN_DIR . 'admin/views/settings-page.php';
	}

	/**
	 * Save settings tab.
	 *
	 * @return void
	 */
	public function save_settings_tab() {
		if ( isset( $_POST['plwc_settings'] ) ) {
			$settings = wp_unslash( $_POST['plwc_settings'] );
			$clean    = array(
				'enabled'                => isset( $settings['enabled'] ) ? 'yes' : 'no',
				'default_country'        => sanitize_text_field( $settings['default_country'] ?? 'BD' ),
				'validation_pattern'     => sanitize_text_field( $settings['validation_pattern'] ?? '/^\\+?[0-9]{10,15}$/' ),
				'show_email_field'       => isset( $settings['show_email_field'] ) ? 'yes' : 'no',
				'phone_css_class'        => sanitize_html_class( $settings['phone_css_class'] ?? 'plwc-phone-input' ),
				'enable_security_q'      => isset( $settings['enable_security_q'] ) ? 'yes' : 'no',
				'reset_method'           => sanitize_text_field( $settings['reset_method'] ?? 'display_link' ),
				'generic_error_messages' => isset( $settings['generic_error_messages'] ) ? 'yes' : 'no',
			);
			update_option( 'plwc_settings', $clean );
		}

		woocommerce_update_options( $this->get_settings_fields() );
	}

	/**
	 * Enqueue admin scripts.
	 *
	 * @param string $hook Hook.
	 * @return void
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( false === strpos( $hook, 'woocommerce_page_wc-settings' ) && 'users.php' !== $hook ) {
			return;
		}

		wp_enqueue_style( 'plwc-admin-css', PLWC_PLUGIN_URL . 'assets/css/phone-login-admin.css', array(), PLWC_VERSION );
		wp_enqueue_script( 'plwc-admin-js', PLWC_PLUGIN_URL . 'assets/js/phone-login-admin.js', array(), PLWC_VERSION, true );
	}
}
