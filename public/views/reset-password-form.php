<?php
/**
 * Reset password form template.
 *
 * @var array<string,string> $atts
 *
 * @package Phone_Login_WC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<form class="plwc-form plwc-reset-form" data-action="plwc_reset_password">
	<div class="plwc-row">
		<label for="plwc_shortcode_reset_phone"><?php esc_html_e( 'Phone Number', 'phone-login-wc' ); ?></label>
		<input id="plwc_shortcode_reset_phone" type="tel" name="phone" required minlength="10" maxlength="15" inputmode="numeric" placeholder="+8801712345678" />
	</div>
	<div class="plwc-row">
		<button type="submit" class="plwc-submit" disabled><?php echo esc_html( $atts['button_text'] ); ?></button>
		<span class="plwc-spinner" aria-hidden="true"></span>
	</div>
	<div class="plwc-message" aria-live="polite"></div>
</form>
