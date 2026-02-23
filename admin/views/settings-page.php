<?php
/**
 * Settings help view.
 *
 * @package Phone_Login_WC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="plwc-settings-help">
	<h3><?php esc_html_e( 'Manual Password Reset Tool', 'phone-login-wc' ); ?></h3>
	<p><?php esc_html_e( 'Use shortcode [plwc_admin_reset_tool] in an admin-only page to reset password by phone number.', 'phone-login-wc' ); ?></p>
	<h3><?php esc_html_e( 'Testing Notes', 'phone-login-wc' ); ?></h3>
	<ol>
		<li><?php esc_html_e( 'Registration test: create a new WooCommerce account using only phone + password.', 'phone-login-wc' ); ?></li>
		<li><?php esc_html_e( 'Login test: sign in with phone and verify redirect.', 'phone-login-wc' ); ?></li>
		<li><?php esc_html_e( 'Duplicate prevention: register same phone twice, second attempt must fail.', 'phone-login-wc' ); ?></li>
		<li><?php esc_html_e( 'Rate limiting: fail login 5 times in 15 minutes and verify lockout.', 'phone-login-wc' ); ?></li>
		<li><?php esc_html_e( 'Password reset: use reset form and confirm reset link generation.', 'phone-login-wc' ); ?></li>
	</ol>
</div>
