<?php
/**
 * Register form template.
 *
 * @var array<string,string> $atts
 *
 * @package Phone_Login_WC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$countries = PLWC_Helpers::get_countries();
?>
<form class="plwc-form plwc-register-form" data-action="plwc_phone_register" data-redirect="<?php echo esc_url( $atts['redirect_url'] ); ?>">
	<div class="plwc-row">
		<label for="plwc_shortcode_register_country"><?php esc_html_e( 'Country', 'phone-login-wc' ); ?></label>
		<select id="plwc_shortcode_register_country" name="country_code">
			<?php foreach ( $countries as $country => $code ) : ?>
				<option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $country . ' (' . $code . ')' ); ?></option>
			<?php endforeach; ?>
		</select>
	</div>
	<div class="plwc-row">
		<label for="plwc_shortcode_register_phone"><?php esc_html_e( 'Phone Number', 'phone-login-wc' ); ?></label>
		<input id="plwc_shortcode_register_phone" type="tel" name="phone" required minlength="10" maxlength="15" inputmode="numeric" placeholder="01712 345 678" />
	</div>
	<div class="plwc-row plwc-password-wrap">
		<label for="plwc_shortcode_register_password"><?php esc_html_e( 'Password', 'phone-login-wc' ); ?></label>
		<input id="plwc_shortcode_register_password" type="password" name="password" required />
		<button type="button" class="plwc-toggle-password" aria-label="<?php esc_attr_e( 'Show password', 'phone-login-wc' ); ?>">Show</button>
	</div>
	<div class="plwc-row">
		<button type="submit" class="plwc-submit" disabled><?php echo esc_html( $atts['button_text'] ); ?></button>
		<span class="plwc-spinner" aria-hidden="true"></span>
	</div>
	<div class="plwc-message" aria-live="polite"></div>
</form>
