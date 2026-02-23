<?php
/**
 * AJAX handlers.
 *
 * @package Phone_Login_WC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PLWC_AJAX.
 */
class PLWC_AJAX {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'wp_ajax_nopriv_plwc_phone_login', array( $this, 'phone_login' ) );
		add_action( 'wp_ajax_nopriv_plwc_phone_register', array( $this, 'phone_register' ) );
		add_action( 'wp_ajax_plwc_check_phone_exists', array( $this, 'check_phone_exists' ) );
		add_action( 'wp_ajax_nopriv_plwc_check_phone_exists', array( $this, 'check_phone_exists' ) );
		add_action( 'wp_ajax_plwc_update_phone', array( $this, 'update_phone' ) );
		add_action( 'wp_ajax_nopriv_plwc_reset_password', array( $this, 'reset_password' ) );
		add_action( 'wp_ajax_plwc_reset_password', array( $this, 'reset_password' ) );
	}

	/**
	 * Phone login handler.
	 *
	 * @return void
	 */
	public function phone_login() {
		check_ajax_referer( 'plwc_public_nonce', 'nonce' );
		$phone    = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$password = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';
		$remember = ! empty( $_POST['remember'] );

		if ( ! PLWC_Helpers::is_valid_phone( $phone ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please enter a valid phone number', 'phone-login-wc' ) ), 422 );
		}

		$user = PLWC_Helpers::get_user_by_phone( $phone );
		if ( ! $user ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Phone number not found', 'phone-login-wc' ) ), 404 );
		}

		$creds = array(
			'user_login'    => $user->user_login,
			'user_password' => $password,
			'remember'      => $remember,
		);
		$auth = wp_signon( $creds, is_ssl() );
		if ( is_wp_error( $auth ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Incorrect password', 'phone-login-wc' ) ), 401 );
		}

		wp_send_json_success(
			array(
				'message'  => esc_html__( 'Login successful', 'phone-login-wc' ),
				'redirect' => wc_get_page_permalink( 'myaccount' ),
			)
		);
	}

	/**
	 * Phone register handler.
	 *
	 * @return void
	 */
	public function phone_register() {
		check_ajax_referer( 'plwc_public_nonce', 'nonce' );
		$phone    = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$password = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';
		$country  = isset( $_POST['country_code'] ) ? sanitize_text_field( wp_unslash( $_POST['country_code'] ) ) : '';

		if ( $country ) {
			$phone = $country . preg_replace( '/\D/', '', $phone );
		}

		if ( ! PLWC_Helpers::is_valid_phone( $phone ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please enter a valid phone number', 'phone-login-wc' ) ), 422 );
		}

		if ( PLWC_Helpers::get_user_by_phone( $phone ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Phone number already registered', 'phone-login-wc' ) ), 409 );
		}

		$phone      = PLWC_Helpers::normalize_phone( $phone );
		$username   = 'plwc_' . preg_replace( '/\D/', '', $phone );
		$email      = PLWC_Helpers::dummy_email_from_phone( $phone );
		$user_id    = wc_create_new_customer( $email, $username, $password );

		if ( is_wp_error( $user_id ) ) {
			wp_send_json_error( array( 'message' => $user_id->get_error_message() ), 400 );
		}

		update_user_meta( $user_id, 'billing_phone', $phone );
		update_user_meta( $user_id, 'login_phone', $phone );

		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true );

		wp_send_json_success(
			array(
				'message'  => esc_html__( 'Registration successful', 'phone-login-wc' ),
				'redirect' => wc_get_page_permalink( 'myaccount' ),
			)
		);
	}

	/**
	 * Check phone exists.
	 *
	 * @return void
	 */
	public function check_phone_exists() {
		check_ajax_referer( 'plwc_public_nonce', 'nonce' );
		$phone = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		wp_send_json_success(
			array(
				'exists' => (bool) PLWC_Helpers::get_user_by_phone( $phone ),
			)
		);
	}

	/**
	 * Update current user phone.
	 *
	 * @return void
	 */
	public function update_phone() {
		check_ajax_referer( 'plwc_public_nonce', 'nonce' );
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Unauthorized', 'phone-login-wc' ) ), 403 );
		}

		$phone = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		if ( ! PLWC_Helpers::is_valid_phone( $phone ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please enter a valid phone number', 'phone-login-wc' ) ), 422 );
		}

		$existing = PLWC_Helpers::get_user_by_phone( $phone );
		if ( $existing && (int) $existing->ID !== get_current_user_id() ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Phone number already in use', 'phone-login-wc' ) ), 409 );
		}

		$phone = PLWC_Helpers::normalize_phone( $phone );
		update_user_meta( get_current_user_id(), 'billing_phone', $phone );
		update_user_meta( get_current_user_id(), 'login_phone', $phone );

		wp_send_json_success( array( 'message' => esc_html__( 'Phone number updated', 'phone-login-wc' ) ) );
	}

	/**
	 * Reset password.
	 *
	 * @return void
	 */
	public function reset_password() {
		check_ajax_referer( 'plwc_public_nonce', 'nonce' );
		$phone = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$reset = new PLWC_Password_Reset();
		$data  = $reset->reset_by_phone( $phone );

		if ( empty( $data['success'] ) ) {
			wp_send_json_error( array( 'message' => $data['message'] ), 404 );
		}

		wp_send_json_success( $data );
	}
}
