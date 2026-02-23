<?php
/**
 * Public/frontend integration.
 *
 * @package Phone_Login_WC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PLWC_Public.
 */
class PLWC_Public {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'woocommerce_get_billing_phone', array( $this, 'prefill_billing_phone' ), 10, 2 );
		add_filter( 'woocommerce_checkout_fields', array( $this, 'tune_checkout_fields' ) );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'account_menu_tweak' ) );
		add_action( 'woocommerce_edit_account_form', array( $this, 'add_account_phone_field' ) );
		add_action( 'woocommerce_save_account_details_errors', array( $this, 'validate_account_phone' ), 10, 2 );
		add_action( 'woocommerce_save_account_details', array( $this, 'save_account_phone' ), 10, 1 );
		add_action( 'woocommerce_account_dashboard', array( $this, 'render_dashboard_welcome' ), 1 );
		add_filter( 'woocommerce_save_account_details_required_fields', array( $this, 'remove_email_required' ) );
	}

	/**
	 * Enqueue frontend assets.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		wp_enqueue_style( 'plwc-css', PLWC_PLUGIN_URL . 'assets/css/phone-login.css', array(), PLWC_VERSION );
		wp_enqueue_script( 'plwc-js', PLWC_PLUGIN_URL . 'assets/js/phone-login.js', array(), PLWC_VERSION, true );
		wp_localize_script(
			'plwc-js',
			'plwcData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'plwc_public_nonce' ),
			)
		);
	}

	/**
	 * Prefill billing phone from user meta.
	 *
	 * @param string   $value Value.
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public function prefill_billing_phone( $value, $order ) {
		unset( $order );
		if ( is_user_logged_in() ) {
			$phone = get_user_meta( get_current_user_id(), 'login_phone', true );
			if ( $phone ) {
				return (string) $phone;
			}
		}
		return (string) $value;
	}

	/**
	 * Checkout field behavior.
	 *
	 * @param array<string,mixed> $fields Fields.
	 * @return array<string,mixed>
	 */
	public function tune_checkout_fields( $fields ) {
		$settings = PLWC_Helpers::get_settings();
		if ( isset( $fields['billing']['billing_phone'] ) ) {
			$fields['billing']['billing_phone']['required'] = true;
			$fields['billing']['billing_phone']['priority'] = 10;
		}

		if ( isset( $fields['billing']['billing_email'] ) ) {
			$fields['billing']['billing_email']['required'] = false;
			if ( 'no' === $settings['show_email_field'] ) {
				$fields['billing']['billing_email']['class'][] = 'plwc-hidden-email';
			}
			if ( is_user_logged_in() ) {
				$user = wp_get_current_user();
				$fields['billing']['billing_email']['default'] = $user->user_email;
			}
		}

		return $fields;
	}

	/**
	 * Menu tweak placeholder.
	 *
	 * @param array<string,string> $items Items.
	 * @return array<string,string>
	 */
	public function account_menu_tweak( $items ) {
		return $items;
	}

	/**
	 * Add phone field on account details.
	 *
	 * @return void
	 */
	public function add_account_phone_field() {
		$user  = wp_get_current_user();
		$phone = get_user_meta( $user->ID, 'login_phone', true );
		$settings = PLWC_Helpers::get_settings();
		?>
		<fieldset class="plwc-account-phone">
			<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
				<label for="account_login_phone"><?php esc_html_e( 'Phone Number', 'phone-login-wc' ); ?></label>
				<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="account_login_phone" id="account_login_phone" value="<?php echo esc_attr( (string) $phone ); ?>" />
			</p>
			<?php if ( 'yes' === $settings['show_email_field'] ) : ?>
				<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
					<label for="account_email"><?php esc_html_e( 'Email (system-managed)', 'phone-login-wc' ); ?></label>
					<input type="email" id="account_email" value="<?php echo esc_attr( $user->user_email ); ?>" readonly />
				</p>
			<?php endif; ?>
		</fieldset>
		<?php
	}

	/**
	 * Validate account phone.
	 *
	 * @param WP_Error $errors Errors.
	 * @param WP_User  $user User.
	 * @return void
	 */
	public function validate_account_phone( $errors, $user ) {
		$phone = isset( $_POST['account_login_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['account_login_phone'] ) ) : '';
		if ( empty( $phone ) || ! PLWC_Helpers::is_valid_phone( $phone ) ) {
			$errors->add( 'plwc_account_phone_invalid', esc_html__( 'Please enter a valid phone number', 'phone-login-wc' ) );
			return;
		}

		$existing = PLWC_Helpers::get_user_by_phone( $phone );
		if ( $existing && (int) $existing->ID !== (int) $user->ID ) {
			$errors->add( 'plwc_account_phone_taken', esc_html__( 'Phone number already in use', 'phone-login-wc' ) );
		}
	}

	/**
	 * Save account phone.
	 *
	 * @param int $user_id User id.
	 * @return void
	 */
	public function save_account_phone( $user_id ) {
		if ( ! isset( $_POST['account_login_phone'] ) ) {
			return;
		}
		$phone = sanitize_text_field( wp_unslash( $_POST['account_login_phone'] ) );
		$phone = PLWC_Helpers::normalize_phone( $phone );
		update_user_meta( $user_id, 'billing_phone', $phone );
		update_user_meta( $user_id, 'login_phone', $phone );
	}

	/**
	 * Render welcome with phone identifier.
	 *
	 * @return void
	 */
	public function render_dashboard_welcome() {
		if ( ! is_user_logged_in() ) {
			return;
		}
		$phone = get_user_meta( get_current_user_id(), 'login_phone', true );
		if ( ! $phone ) {
			return;
		}
		echo '<p class="plwc-dashboard-welcome">' . sprintf( esc_html__( 'Welcome, %s', 'phone-login-wc' ), esc_html( PLWC_Helpers::mask_phone_display( $phone ) ) ) . '</p>';
	}

	/**
	 * Remove email requirement on account details.
	 *
	 * @param array<string,string> $fields Fields.
	 * @return array<string,string>
	 */
	public function remove_email_required( $fields ) {
		if ( isset( $fields['account_email'] ) ) {
			unset( $fields['account_email'] );
		}
		return $fields;
	}
}
