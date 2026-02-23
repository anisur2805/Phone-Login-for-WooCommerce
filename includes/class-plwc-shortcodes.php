<?php
/**
 * Shortcodes.
 *
 * @package Phone_Login_WC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PLWC_Shortcodes.
 */
class PLWC_Shortcodes {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_shortcode( 'phone_login_form', array( $this, 'login_form' ) );
		add_shortcode( 'phone_register_form', array( $this, 'register_form' ) );
		add_shortcode( 'phone_reset_password', array( $this, 'reset_form' ) );
	}

	/**
	 * Login form shortcode.
	 *
	 * @param array<string,string> $atts Attributes.
	 * @return string
	 */
	public function login_form( $atts ) {
		$atts = shortcode_atts(
			array(
				'redirect_url'     => wc_get_page_permalink( 'myaccount' ),
				'show_remember_me' => 'yes',
				'button_text'      => __( 'Login', 'phone-login-wc' ),
			),
			$atts,
			'phone_login_form'
		);

		ob_start();
		require PLWC_PLUGIN_DIR . 'public/views/login-form.php';
		return (string) ob_get_clean();
	}

	/**
	 * Register form shortcode.
	 *
	 * @param array<string,string> $atts Attributes.
	 * @return string
	 */
	public function register_form( $atts ) {
		$atts = shortcode_atts(
			array(
				'redirect_url'     => wc_get_page_permalink( 'myaccount' ),
				'show_remember_me' => 'no',
				'button_text'      => __( 'Register', 'phone-login-wc' ),
			),
			$atts,
			'phone_register_form'
		);

		ob_start();
		require PLWC_PLUGIN_DIR . 'public/views/register-form.php';
		return (string) ob_get_clean();
	}

	/**
	 * Password reset shortcode.
	 *
	 * @param array<string,string> $atts Attributes.
	 * @return string
	 */
	public function reset_form( $atts ) {
		$atts = shortcode_atts(
			array(
				'button_text' => __( 'Reset Password', 'phone-login-wc' ),
			),
			$atts,
			'phone_reset_password'
		);

		ob_start();
		require PLWC_PLUGIN_DIR . 'public/views/reset-password-form.php';
		return (string) ob_get_clean();
	}
}
