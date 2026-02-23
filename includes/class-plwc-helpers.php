<?php
/**
 * Helper methods.
 *
 * @package Phone_Login_WC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PLWC_Helpers.
 */
class PLWC_Helpers {

	/**
	 * Countries list.
	 *
	 * @return array<string,string>
	 */
	public static function get_countries() {
		$countries = array(
			'BD' => '+880',
			'IN' => '+91',
			'PK' => '+92',
			'US' => '+1',
			'GB' => '+44',
			'AE' => '+971',
		);

		return apply_filters( 'plwc_countries_list', $countries );
	}

	/**
	 * Get settings.
	 *
	 * @return array<string,string>
	 */
	public static function get_settings() {
		$defaults = array(
			'enabled'                => 'yes',
			'default_country'        => 'BD',
			'validation_pattern'     => '/^\\+?[0-9]{10,15}$/',
			'show_email_field'       => 'no',
			'phone_css_class'        => 'plwc-phone-input',
			'enable_security_q'      => 'no',
			'reset_method'           => 'display_link',
			'generic_error_messages' => 'yes',
		);
		$settings = get_option( 'plwc_settings', array() );

		return wp_parse_args( $settings, $defaults );
	}

	/**
	 * Normalize phone.
	 *
	 * @param string $phone Raw phone input.
	 * @return string
	 */
	public static function normalize_phone( $phone ) {
		$phone = wp_strip_all_tags( (string) $phone );
		$phone = preg_replace( '/[^0-9+]/', '', $phone );
		$phone = preg_replace( '/(?!^)\+/', '', $phone );

		if ( 0 === strpos( $phone, '00' ) ) {
			$phone = '+' . substr( $phone, 2 );
		}

		if ( 0 === strpos( $phone, '880' ) && '+' !== substr( $phone, 0, 1 ) ) {
			$phone = '+' . $phone;
		}

		if ( 0 === strpos( $phone, '01' ) ) {
			$phone = '+88' . $phone;
		}

		return $phone;
	}

	/**
	 * Validate phone.
	 *
	 * @param string $phone Phone number.
	 * @return bool
	 */
	public static function is_valid_phone( $phone ) {
		$settings = self::get_settings();
		$pattern  = $settings['validation_pattern'];
		$phone    = self::normalize_phone( $phone );

		$is_valid = (bool) preg_match( $pattern, $phone );
		$is_valid = $is_valid && strlen( preg_replace( '/\D/', '', $phone ) ) >= 10 && strlen( preg_replace( '/\D/', '', $phone ) ) <= 15;

		return (bool) apply_filters( 'plwc_phone_format_valid', $is_valid, $phone );
	}

	/**
	 * Build dummy email from phone.
	 *
	 * @param string $phone Phone.
	 * @return string
	 */
	public static function dummy_email_from_phone( $phone ) {
		$domain = apply_filters( 'plwc_dummy_email_domain', 'phoneuser.local' );
		$local  = preg_replace( '/\D/', '', self::normalize_phone( $phone ) );
		$domain = strtolower( trim( (string) $domain ) );
		$domain = preg_replace( '/[^a-z0-9.-]/', '', $domain );
		$email  = sanitize_email( $local . '@' . $domain );

		if ( empty( $email ) ) {
			$email = sanitize_email( $local . '@phoneuser.com' );
		}

		return $email;
	}

	/**
	 * Find user by phone.
	 *
	 * @param string $phone Phone.
	 * @return WP_User|false
	 */
	public static function get_user_by_phone( $phone ) {
		$phone  = self::normalize_phone( $phone );
		$digits = preg_replace( '/\D/', '', $phone );

		// Build Bangladesh-friendly variants:
		// +8801XXXXXXXXX, 01XXXXXXXXX, 1XXXXXXXXX.
		$bd_variants = array();
		if ( 0 === strpos( $digits, '8801' ) && strlen( $digits ) >= 13 ) {
			$local = substr( $digits, 2 ); // 01XXXXXXXXX.
			$bd_variants[] = '+' . $digits;
			$bd_variants[] = $local;
			$bd_variants[] = substr( $local, 1 ); // 1XXXXXXXXX.
		} elseif ( 0 === strpos( $digits, '01' ) && strlen( $digits ) >= 11 ) {
			$bd_variants[] = '+88' . $digits;
			$bd_variants[] = $digits;
			$bd_variants[] = substr( $digits, 1 ); // 1XXXXXXXXX.
		} elseif ( 0 === strpos( $digits, '1' ) && 10 === strlen( $digits ) ) {
			$bd_variants[] = '+880' . $digits;
			$bd_variants[] = '0' . $digits;
			$bd_variants[] = $digits;
		}

		$queries = array_unique(
			array_filter(
				array(
					$phone,
					'+' . $digits,
					$digits,
					( 0 === strpos( $digits, '88' ) ? '+' . $digits : '' ),
					( 0 === strpos( $digits, '01' ) ? '+88' . $digits : '' ),
					...$bd_variants,
				)
			)
		);

		foreach ( $queries as $candidate ) {
			$users = get_users(
				array(
					'number'     => 1,
					'meta_key'   => 'login_phone',
					'meta_value' => $candidate,
				)
			);
			if ( ! empty( $users ) ) {
				return $users[0];
			}
		}

		return false;
	}

	/**
	 * Get current user ip.
	 *
	 * @return string
	 */
	public static function get_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return substr( $ip, 0, 45 );
	}

	/**
	 * Formatted phone for display.
	 *
	 * @param string $phone Raw phone.
	 * @return string
	 */
	public static function mask_phone_display( $phone ) {
		$digits = preg_replace( '/\D/', '', $phone );
		if ( strlen( $digits ) >= 11 && '88' === substr( $digits, 0, 2 ) ) {
			$digits = substr( $digits, 2 );
		}

		return $digits;
	}
}
