<?php
/**
 * Login form template.
 *
 * @var array<string,string> $atts
 *
 * @package Phone_Login_WC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<form class="plwc-form plwc-login-form" data-action="plwc_phone_login" data-redirect="<?php echo esc_url( $atts['redirect_url'] ); ?>">
	<div class="plwc-row">
		<label for="plwc_shortcode_login_phone"><?php esc_html_e( 'Phone Number', 'phone-login-wc' ); ?></label>
		<input id="plwc_shortcode_login_phone" type="tel" name="phone" required minlength="10" maxlength="15" inputmode="numeric" placeholder="+8801712345678" />
	</div>
	<div class="plwc-row plwc-password-wrap">
		<label for="plwc_shortcode_login_password"><?php esc_html_e( 'Password', 'phone-login-wc' ); ?></label>
		<input id="plwc_shortcode_login_password" type="password" name="password" required />
		<button type="button" class="plwc-toggle-password" aria-label="<?php esc_attr_e( 'Show password', 'phone-login-wc' ); ?>">Show</button>
	</div>
	<?php if ( 'yes' === $atts['show_remember_me'] ) : ?>
		<div class="plwc-row plwc-inline">
			<label><input type="checkbox" name="remember" value="1" /> <?php esc_html_e( 'Remember me', 'phone-login-wc' ); ?></label>
		</div>
	<?php endif; ?>
	<div class="plwc-row">
		<button type="submit" class="plwc-submit" disabled><?php echo esc_html( $atts['button_text'] ); ?></button>
		<span class="plwc-spinner" aria-hidden="true"></span>
	</div>
	<div class="plwc-message" aria-live="polite"></div>
</form>
