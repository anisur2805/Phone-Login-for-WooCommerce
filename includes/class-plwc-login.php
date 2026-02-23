<?php
/**
 * Login logic.
 *
 * @package Phone_Login_WC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PLWC_Login.
 */
class PLWC_Login {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_filter( 'authenticate', array( $this, 'authenticate_by_phone' ), 30, 3 );
		add_filter( 'gettext', array( $this, 'replace_login_labels' ), 20, 3 );
		add_filter( 'login_errors', array( $this, 'normalize_login_error_text' ), 20 );
		add_action( 'login_form_login', array( $this, 'render_wp_login_hint' ) );
		add_action( 'login_enqueue_scripts', array( $this, 'customize_wp_login_form' ) );
		add_action( 'init', array( $this, 'map_phone_to_username' ), 1 );
	}

	/**
	 * Map legacy custom phone input into username field.
	 *
	 * @return void
	 */
	public function map_phone_to_username() {
		if ( isset( $_POST['plwc_login_phone'] ) && empty( $_POST['username'] ) ) {
			$_POST['username'] = sanitize_text_field( wp_unslash( $_POST['plwc_login_phone'] ) );
		}
	}

	/**
	 * Authenticate from phone + password.
	 *
	 * @param WP_User|WP_Error|null $user User.
	 * @param string                $username Username.
	 * @param string                $password Password.
	 * @return WP_User|WP_Error|null
	 */
	public function authenticate_by_phone( $user, $username, $password ) {
		$settings = PLWC_Helpers::get_settings();
		if ( 'yes' !== $settings['enabled'] || empty( $password ) ) {
			return $user;
		}

		if ( is_wp_error( $user ) ) {
			$allowed_codes = array(
				'invalid_username',
				'invalid_email',
				'incorrect_password',
				'empty_username',
			);
			foreach ( $user->get_error_codes() as $code ) {
				if ( ! in_array( $code, $allowed_codes, true ) ) {
					return $user;
				}
			}
		}

		$raw_phone = isset( $_POST['plwc_login_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['plwc_login_phone'] ) ) : $username;
		if ( empty( $raw_phone ) ) {
			return $user;
		}

		if ( ! PLWC_Helpers::is_valid_phone( $raw_phone ) ) {
			return new WP_Error( 'plwc_invalid_phone', apply_filters( 'plwc_login_error_message', esc_html__( 'Please enter a valid phone number', 'phone-login-wc' ), 'invalid_phone' ) );
		}

		$lock = PLWC_Security::check_lock_status( $raw_phone );
		if ( ! empty( $lock['locked'] ) ) {
			return new WP_Error( 'plwc_locked', apply_filters( 'plwc_login_error_message', esc_html__( 'Too many failed attempts. Please try again later.', 'phone-login-wc' ), 'locked' ) );
		}

		$phone_user = PLWC_Helpers::get_user_by_phone( $raw_phone );
		if ( ! $phone_user instanceof WP_User ) {
			PLWC_Security::log_attempt( $raw_phone, 'failed' );
			$msg = ( 'yes' === $settings['generic_error_messages'] ) ? esc_html__( 'Invalid login credentials', 'phone-login-wc' ) : esc_html__( 'Phone number not found', 'phone-login-wc' );
			return new WP_Error( 'plwc_phone_not_found', apply_filters( 'plwc_login_error_message', $msg, 'not_found' ) );
		}

		$verified = wp_check_password( $password, $phone_user->user_pass, $phone_user->ID );
		if ( ! $verified ) {
			PLWC_Security::log_attempt( $raw_phone, 'failed' );
			$msg = ( 'yes' === $settings['generic_error_messages'] ) ? esc_html__( 'Invalid login credentials', 'phone-login-wc' ) : esc_html__( 'Incorrect password', 'phone-login-wc' );
			return new WP_Error( 'plwc_bad_password', apply_filters( 'plwc_login_error_message', $msg, 'bad_password' ) );
		}

		PLWC_Security::log_attempt( $raw_phone, 'success' );
		PLWC_Security::reset_attempts( $raw_phone );
		do_action( 'plwc_after_phone_login', $phone_user->ID, PLWC_Helpers::normalize_phone( $raw_phone ) );

		return $phone_user;
	}

	/**
	 * Replace labels.
	 *
	 * @param string $translated Translated.
	 * @param string $text Original.
	 * @param string $domain Domain.
	 * @return string
	 */
	public function replace_login_labels( $translated, $text, $domain ) {
		unset( $domain );
		if ( in_array( $text, array( 'Username or email address', 'Username or Email Address' ), true ) ) {
			return esc_html__( 'Phone Number', 'phone-login-wc' );
		}
		if ( 'Username is required.' === $text ) {
			return esc_html__( 'Phone number is required.', 'phone-login-wc' );
		}

		return $translated;
	}

	/**
	 * WP login helper message.
	 *
	 * @return void
	 */
	public function render_wp_login_hint() {
		echo '<p class="message plwc-login-hint">' . esc_html__( 'Login using your phone number and password.', 'phone-login-wc' ) . '</p>';
	}

	/**
	 * Customize wp-login UI text.
	 *
	 * @return void
	 */
	public function customize_wp_login_form() {
		?>
		<script>
		window.addEventListener('DOMContentLoaded', function () {
			var label = document.querySelector('label[for="user_login"]');
			var input = document.getElementById('user_login');
			if (label) {
				label.textContent = '<?php echo esc_js( __( 'Phone Number', 'phone-login-wc' ) ); ?>';
			}
			if (input) {
				input.setAttribute('placeholder', '+8801712345678');
			}
		});
		</script>
		<?php
	}

	/**
	 * Normalize WP/Woo username-centric errors to phone-centric text.
	 *
	 * @param string $errors Error html/text.
	 * @return string
	 */
	public function normalize_login_error_text( $errors ) {
		if ( false !== stripos( $errors, 'is not registered on this site' ) ) {
			return esc_html__( 'Error: Phone number not found.', 'phone-login-wc' );
		}
		if ( false !== stripos( $errors, 'incorrect password' ) ) {
			return esc_html__( 'Error: Incorrect password.', 'phone-login-wc' );
		}
		$errors = str_replace( 'Username is required.', 'Phone number is required.', $errors );
		$errors = str_replace( 'username', 'phone number', $errors );
		$errors = str_replace( 'email address', 'phone number', $errors );

		return $errors;
	}
}
