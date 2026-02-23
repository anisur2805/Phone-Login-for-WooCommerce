<?php
/**
 * Password reset logic.
 *
 * @package Phone_Login_WC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PLWC_Password_Reset.
 */
class PLWC_Password_Reset {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_filter( 'lostpassword_url', array( $this, 'filter_lost_password_url' ), 10, 2 );
		add_shortcode( 'plwc_admin_reset_tool', array( $this, 'admin_reset_tool_shortcode' ) );
	}

	/**
	 * Set lost password URL.
	 *
	 * @param string $url URL.
	 * @param string $redirect Redirect.
	 * @return string
	 */
	public function filter_lost_password_url( $url, $redirect ) {
		unset( $redirect );
		return add_query_arg( 'plwc_action', 'reset_password', wc_get_page_permalink( 'myaccount' ) ?: $url );
	}

	/**
	 * Generate reset link from phone.
	 *
	 * @param string $phone Phone.
	 * @return array<string,string|bool>
	 */
	public function reset_by_phone( $phone ) {
		$user = PLWC_Helpers::get_user_by_phone( $phone );
		if ( ! $user ) {
			return array(
				'success' => false,
				'message' => esc_html__( 'Phone number not found', 'phone-login-wc' ),
			);
		}

		$key   = get_password_reset_key( $user );
		$link  = network_site_url( 'wp-login.php?action=rp&key=' . rawurlencode( $key ) . '&login=' . rawurlencode( $user->user_login ), 'login' );
		return array(
			'success' => true,
			'message' => esc_html__( 'Please save this link', 'phone-login-wc' ),
			'link'    => esc_url_raw( $link ),
		);
	}

	/**
	 * Validate security question.
	 *
	 * @param int    $user_id User id.
	 * @param string $answer Answer.
	 * @return bool
	 */
	public function validate_security_answer( $user_id, $answer ) {
		global $wpdb;
		$table = $wpdb->prefix . 'phone_security_questions';
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT answer_hash FROM {$table} WHERE user_id = %d ORDER BY id DESC LIMIT 1", $user_id ) );

		if ( ! $row || empty( $row->answer_hash ) ) {
			return false;
		}

		return wp_check_password( $answer, $row->answer_hash );
	}

	/**
	 * Admin tool for manual reset.
	 *
	 * @return string
	 */
	public function admin_reset_tool_shortcode() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return '';
		}

		$output = '';
		if ( isset( $_POST['plwc_admin_reset_nonce'], $_POST['plwc_admin_phone'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['plwc_admin_reset_nonce'] ) ), 'plwc_admin_reset' ) ) {
			$phone = sanitize_text_field( wp_unslash( $_POST['plwc_admin_phone'] ) );
			$user  = PLWC_Helpers::get_user_by_phone( $phone );
			if ( $user ) {
				$new_password = wp_generate_password( 12, true, true );
				wp_set_password( $new_password, $user->ID );
				$output .= '<div class="notice notice-success"><p>' . esc_html__( 'Password reset complete. New password:', 'phone-login-wc' ) . ' <code>' . esc_html( $new_password ) . '</code></p></div>';
			} else {
				$output .= '<div class="notice notice-error"><p>' . esc_html__( 'Phone not found.', 'phone-login-wc' ) . '</p></div>';
			}
		}

		$output .= '<form method="post" class="plwc-admin-reset-form">';
		$output .= wp_nonce_field( 'plwc_admin_reset', 'plwc_admin_reset_nonce', true, false );
		$output .= '<p><label>' . esc_html__( 'Phone number', 'phone-login-wc' ) . ' <input type="text" name="plwc_admin_phone" required></label></p>';
		$output .= '<p><button type="submit" class="button button-primary">' . esc_html__( 'Reset Password', 'phone-login-wc' ) . '</button></p>';
		$output .= '</form>';

		return $output;
	}
}
