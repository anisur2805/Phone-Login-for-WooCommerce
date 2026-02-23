<?php
/**
 * Registration logic.
 *
 * @package Phone_Login_WC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PLWC_Registration.
 */
class PLWC_Registration {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'woocommerce_register_form_start', array( $this, 'render_phone_field' ) );
		add_filter( 'woocommerce_registration_errors', array( $this, 'validate_registration' ), 10, 3 );
		add_filter( 'woocommerce_new_customer_data', array( $this, 'inject_customer_data' ), 10, 1 );
		add_action( 'woocommerce_created_customer', array( $this, 'save_user_phone_meta' ), 10, 3 );
		add_action( 'init', array( $this, 'map_register_post_fields' ), 1 );
	}

	/**
	 * Force email/username from phone on register POST.
	 *
	 * @return void
	 */
	public function map_register_post_fields() {
		$settings = PLWC_Helpers::get_settings();
		if ( 'yes' !== $settings['enabled'] ) {
			return;
		}

		if ( empty( $_POST['register'] ) || empty( $_POST['plwc_phone'] ) ) {
			return;
		}

		$country = isset( $_POST['plwc_country'] ) ? sanitize_text_field( wp_unslash( $_POST['plwc_country'] ) ) : $settings['default_country'];
		$phone   = sanitize_text_field( wp_unslash( $_POST['plwc_phone'] ) );
		$codes   = PLWC_Helpers::get_countries();
		$phone   = ( isset( $codes[ $country ] ) ? $codes[ $country ] : '+880' ) . preg_replace( '/\D/', '', $phone );
		$phone   = PLWC_Helpers::normalize_phone( $phone );

		$_POST['email']    = PLWC_Helpers::dummy_email_from_phone( $phone );
		$_POST['reg_email'] = $_POST['email'];
		$_POST['username'] = sanitize_user( 'plwc_' . preg_replace( '/\D/', '', $phone ), true );
		$_POST['reg_username'] = $_POST['username'];
	}

	/**
	 * Render registration phone field.
	 *
	 * @return void
	 */
	public function render_phone_field() {
		$settings = PLWC_Helpers::get_settings();
		if ( 'yes' !== $settings['enabled'] ) {
			return;
		}

		$countries = PLWC_Helpers::get_countries();
		$selected  = isset( $_POST['plwc_country'] ) ? sanitize_text_field( wp_unslash( $_POST['plwc_country'] ) ) : $settings['default_country'];
		$phone     = isset( $_POST['plwc_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['plwc_phone'] ) ) : '';
		?>
		<p class="form-row form-row-wide plwc-field-wrap">
			<label for="plwc_country"><?php esc_html_e( 'Country Code', 'phone-login-wc' ); ?>&nbsp;<span class="required">*</span></label>
			<select name="plwc_country" id="plwc_country" class="plwc-country-selector">
				<?php foreach ( $countries as $country => $code ) : ?>
					<option value="<?php echo esc_attr( $country ); ?>" <?php selected( $selected, $country ); ?>><?php echo esc_html( $country . ' (' . $code . ')' ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p class="form-row form-row-wide plwc-field-wrap">
			<label for="plwc_phone"><?php esc_html_e( 'Phone Number', 'phone-login-wc' ); ?>&nbsp;<span class="required">*</span></label>
			<input type="tel" class="input-text <?php echo esc_attr( $settings['phone_css_class'] ); ?>" name="plwc_phone" id="plwc_phone" placeholder="01712 345 678" value="<?php echo esc_attr( $phone ); ?>" maxlength="15" minlength="10" inputmode="numeric" autocomplete="tel" />
		</p>
		<?php if ( 'yes' === $settings['enable_security_q'] ) : ?>
			<p class="form-row form-row-wide plwc-field-wrap">
				<label for="plwc_security_question"><?php esc_html_e( 'Security Question', 'phone-login-wc' ); ?></label>
				<input type="text" class="input-text" name="plwc_security_question" id="plwc_security_question" value="<?php echo isset( $_POST['plwc_security_question'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['plwc_security_question'] ) ) ) : ''; ?>" placeholder="<?php esc_attr_e( 'What is your favorite color?', 'phone-login-wc' ); ?>" />
			</p>
			<p class="form-row form-row-wide plwc-field-wrap">
				<label for="plwc_security_answer"><?php esc_html_e( 'Security Answer', 'phone-login-wc' ); ?></label>
				<input type="text" class="input-text" name="plwc_security_answer" id="plwc_security_answer" value="" />
			</p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Validate registration.
	 *
	 * @param WP_Error $errors Error object.
	 * @param string   $username Username.
	 * @param string   $email Email.
	 * @return WP_Error
	 */
	public function validate_registration( $errors, $username, $email ) {
		$settings = PLWC_Helpers::get_settings();
		if ( 'yes' !== $settings['enabled'] ) {
			return $errors;
		}

		$country = isset( $_POST['plwc_country'] ) ? sanitize_text_field( wp_unslash( $_POST['plwc_country'] ) ) : $settings['default_country'];
		$phone   = isset( $_POST['plwc_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['plwc_phone'] ) ) : '';
		$code    = PLWC_Helpers::get_countries();
		$phone   = ( isset( $code[ $country ] ) ? $code[ $country ] : '+880' ) . preg_replace( '/\D/', '', $phone );
		$phone   = PLWC_Helpers::normalize_phone( $phone );

		if ( empty( $phone ) || ! PLWC_Helpers::is_valid_phone( $phone ) ) {
			$errors->add( 'plwc_phone_invalid', esc_html__( 'Please enter a valid phone number', 'phone-login-wc' ) );
		}

		if ( PLWC_Helpers::get_user_by_phone( $phone ) ) {
			$errors->add( 'plwc_phone_exists', esc_html__( 'Phone number already registered', 'phone-login-wc' ) );
		}

		if ( 'yes' === $settings['enable_security_q'] ) {
			$question = isset( $_POST['plwc_security_question'] ) ? sanitize_text_field( wp_unslash( $_POST['plwc_security_question'] ) ) : '';
			$answer   = isset( $_POST['plwc_security_answer'] ) ? sanitize_text_field( wp_unslash( $_POST['plwc_security_answer'] ) ) : '';
			if ( empty( $question ) || empty( $answer ) ) {
				$errors->add( 'plwc_security_missing', esc_html__( 'Security question and answer are required', 'phone-login-wc' ) );
			}
		}

		return $errors;
	}

	/**
	 * Inject user data before user creation.
	 *
	 * @param array<string,mixed> $data Customer data.
	 * @return array<string,mixed>
	 */
	public function inject_customer_data( $data ) {
		$settings = PLWC_Helpers::get_settings();
		if ( 'yes' !== $settings['enabled'] ) {
			return $data;
		}

		$country = isset( $_POST['plwc_country'] ) ? sanitize_text_field( wp_unslash( $_POST['plwc_country'] ) ) : $settings['default_country'];
		$phone   = isset( $_POST['plwc_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['plwc_phone'] ) ) : '';
		$code    = PLWC_Helpers::get_countries();
		$phone   = ( isset( $code[ $country ] ) ? $code[ $country ] : '+880' ) . preg_replace( '/\D/', '', $phone );
		$phone   = PLWC_Helpers::normalize_phone( $phone );

		$username        = 'plwc_' . preg_replace( '/\D/', '', $phone );
		$data['user_login'] = sanitize_user( $username, true );
		$data['user_email'] = PLWC_Helpers::dummy_email_from_phone( $phone );

		return $data;
	}

	/**
	 * Save phone on user meta.
	 *
	 * @param int        $customer_id User ID.
	 * @param array      $new_customer_data User data.
	 * @param bool       $password_generated Generated password?
	 * @return void
	 */
	public function save_user_phone_meta( $customer_id, $new_customer_data, $password_generated ) {
		unset( $new_customer_data, $password_generated );
		$settings = PLWC_Helpers::get_settings();
		if ( 'yes' !== $settings['enabled'] ) {
			return;
		}

		$country = isset( $_POST['plwc_country'] ) ? sanitize_text_field( wp_unslash( $_POST['plwc_country'] ) ) : $settings['default_country'];
		$phone   = isset( $_POST['plwc_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['plwc_phone'] ) ) : '';
		$code    = PLWC_Helpers::get_countries();
		$phone   = ( isset( $code[ $country ] ) ? $code[ $country ] : '+880' ) . preg_replace( '/\D/', '', $phone );
		$phone   = PLWC_Helpers::normalize_phone( $phone );

		update_user_meta( $customer_id, 'billing_phone', $phone );
		update_user_meta( $customer_id, 'login_phone', $phone );

		if ( 'yes' === $settings['enable_security_q'] ) {
			global $wpdb;
			$table    = $wpdb->prefix . 'phone_security_questions';
			$question = isset( $_POST['plwc_security_question'] ) ? sanitize_text_field( wp_unslash( $_POST['plwc_security_question'] ) ) : '';
			$answer   = isset( $_POST['plwc_security_answer'] ) ? sanitize_text_field( wp_unslash( $_POST['plwc_security_answer'] ) ) : '';
			if ( $question && $answer ) {
				$wpdb->insert(
					$table,
					array(
						'user_id'      => (int) $customer_id,
						'question'     => $question,
						'answer_hash'  => wp_hash_password( $answer ),
					),
					array( '%d', '%s', '%s' )
				);
			}
		}

		do_action( 'plwc_after_phone_register', $customer_id, $phone );
	}
}
