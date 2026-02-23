<?php
/**
 * REST API endpoints.
 *
 * @package Phone_Login_WC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PLWC_REST_API.
 */
class PLWC_REST_API {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			'plwc/v1',
			'/login',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'api_login' ),
				'permission_callback' => array( $this, 'permission_check' ),
			)
		);

		register_rest_route(
			'plwc/v1',
			'/register',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'api_register' ),
				'permission_callback' => array( $this, 'permission_check' ),
			)
		);

		register_rest_route(
			'plwc/v1',
			'/check-phone/(?P<number>[0-9\+\-\s]+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'api_check_phone' ),
				'permission_callback' => array( $this, 'permission_check' ),
			)
		);
	}

	/**
	 * Permission check by nonce or api key.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return bool
	 */
	public function permission_check( $request ) {
		$nonce = $request->get_header( 'X-WP-Nonce' );
		if ( $nonce && wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return true;
		}

		$api_key = $request->get_header( 'X-PLWC-API-Key' );
		$saved   = get_option( 'plwc_api_key', '' );
		if ( $api_key && $saved && hash_equals( $saved, $api_key ) ) {
			return true;
		}

		return false;
	}

	/**
	 * API login.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function api_login( $request ) {
		$phone    = sanitize_text_field( (string) $request['phone'] );
		$password = (string) $request['password'];

		if ( ! PLWC_Helpers::is_valid_phone( $phone ) ) {
			return new WP_REST_Response( array( 'message' => __( 'Invalid phone number', 'phone-login-wc' ) ), 422 );
		}

		$user = PLWC_Helpers::get_user_by_phone( $phone );
		if ( ! $user || ! wp_check_password( $password, $user->user_pass, $user->ID ) ) {
			return new WP_REST_Response( array( 'message' => __( 'Invalid credentials', 'phone-login-wc' ) ), 401 );
		}

		return new WP_REST_Response( array( 'message' => __( 'Login successful', 'phone-login-wc' ), 'user_id' => $user->ID ), 200 );
	}

	/**
	 * API register.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function api_register( $request ) {
		$phone    = sanitize_text_field( (string) $request['phone'] );
		$password = (string) $request['password'];

		if ( ! PLWC_Helpers::is_valid_phone( $phone ) ) {
			return new WP_REST_Response( array( 'message' => __( 'Invalid phone number', 'phone-login-wc' ) ), 422 );
		}

		if ( PLWC_Helpers::get_user_by_phone( $phone ) ) {
			return new WP_REST_Response( array( 'message' => __( 'Phone already exists', 'phone-login-wc' ) ), 409 );
		}

		$normalized = PLWC_Helpers::normalize_phone( $phone );
		$user_id    = wc_create_new_customer(
			PLWC_Helpers::dummy_email_from_phone( $normalized ),
			'plwc_' . preg_replace( '/\D/', '', $normalized ),
			$password
		);

		if ( is_wp_error( $user_id ) ) {
			return new WP_REST_Response( array( 'message' => $user_id->get_error_message() ), 400 );
		}

		update_user_meta( $user_id, 'billing_phone', $normalized );
		update_user_meta( $user_id, 'login_phone', $normalized );

		return new WP_REST_Response( array( 'message' => __( 'Registration successful', 'phone-login-wc' ), 'user_id' => $user_id ), 201 );
	}

	/**
	 * API check phone.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function api_check_phone( $request ) {
		$phone = sanitize_text_field( (string) $request['number'] );
		return new WP_REST_Response( array( 'exists' => (bool) PLWC_Helpers::get_user_by_phone( $phone ) ), 200 );
	}
}
