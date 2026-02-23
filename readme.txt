=== Phone Login for WooCommerce ===
Contributors: plugin-dev
Tags: woocommerce, phone login, registration
Requires at least: 5.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Replace WooCommerce email registration/login flow with phone number based authentication.

== Description ==
Phone Login for WooCommerce provides:
- Phone-based login and registration.
- Dummy email generation for WordPress compatibility.
- Rate limiting and login attempt logging.
- Password reset by phone with reset-link display.
- WooCommerce settings tab and admin user tools.
- AJAX forms, shortcodes and REST endpoints.

== Installation ==
1. Upload plugin to `/wp-content/plugins/`.
2. Activate plugin.
3. Go to WooCommerce > Settings > Phone Login.
4. Configure your phone login rules.

== FAQ ==
= Does this require OTP? =
No. This version is password-based and does not send SMS OTP.

== Changelog ==
= 1.0.0 =
* Initial release.
