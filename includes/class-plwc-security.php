<?php
/**
 * Security and rate limiting.
 *
 * @package Phone_Login_WC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PLWC_Security.
 */
class PLWC_Security {

	/**
	 * Max attempts.
	 *
	 * @return int
	 */
	public static function max_attempts() {
		return (int) apply_filters( 'plwc_max_login_attempts', 5 );
	}

	/**
	 * Lockout duration in seconds.
	 *
	 * @return int
	 */
	public static function lockout_duration() {
		return (int) apply_filters( 'plwc_lockout_duration', 30 * MINUTE_IN_SECONDS );
	}

	/**
	 * Check lock status.
	 *
	 * @param string $phone Phone.
	 * @return array<string,mixed>
	 */
	public static function check_lock_status( $phone ) {
		global $wpdb;
		$table     = $wpdb->prefix . 'phone_login_attempts';
		$phone     = PLWC_Helpers::normalize_phone( $phone );
		$max       = self::max_attempts();
		$window    = gmdate( 'Y-m-d H:i:s', time() - 15 * MINUTE_IN_SECONDS );
		$lock_till = get_transient( 'plwc_lock_' . md5( $phone ) );

		if ( $lock_till && $lock_till > time() ) {
			return array(
				'locked' => true,
				'until'  => (int) $lock_till,
			);
		}

		$count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(id) FROM {$table} WHERE phone_number = %s AND status = 'failed' AND attempt_time >= %s",
				$phone,
				$window
			)
		);

		if ( $count >= $max ) {
			$until = time() + self::lockout_duration();
			set_transient( 'plwc_lock_' . md5( $phone ), $until, self::lockout_duration() );
			self::log_attempt( $phone, 'locked' );

			return array(
				'locked' => true,
				'until'  => $until,
			);
		}

		return array(
			'locked' => false,
			'until'  => 0,
		);
	}

	/**
	 * Log attempt.
	 *
	 * @param string $phone Phone.
	 * @param string $status Status.
	 * @return void
	 */
	public static function log_attempt( $phone, $status ) {
		global $wpdb;
		$table = $wpdb->prefix . 'phone_login_attempts';
		$wpdb->insert(
			$table,
			array(
				'phone_number' => PLWC_Helpers::normalize_phone( $phone ),
				'attempt_time' => current_time( 'mysql', true ),
				'ip_address'   => PLWC_Helpers::get_ip(),
				'status'       => in_array( $status, array( 'failed', 'success', 'locked' ), true ) ? $status : 'failed',
			),
			array( '%s', '%s', '%s', '%s' )
		);
	}

	/**
	 * Reset attempt history for phone.
	 *
	 * @param string $phone Phone.
	 * @return void
	 */
	public static function reset_attempts( $phone ) {
		delete_transient( 'plwc_lock_' . md5( PLWC_Helpers::normalize_phone( $phone ) ) );
	}
}
