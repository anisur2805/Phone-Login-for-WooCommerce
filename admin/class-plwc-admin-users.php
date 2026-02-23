<?php
/**
 * Admin users enhancements.
 *
 * @package Phone_Login_WC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PLWC_Admin_Users.
 */
class PLWC_Admin_Users {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_filter( 'manage_users_columns', array( $this, 'add_phone_column' ) );
		add_filter( 'manage_users_custom_column', array( $this, 'render_phone_column' ), 10, 3 );
		add_action( 'pre_user_query', array( $this, 'enable_phone_search' ) );
		add_filter( 'bulk_actions-users', array( $this, 'add_export_bulk_action' ) );
		add_filter( 'handle_bulk_actions-users', array( $this, 'handle_export_bulk_action' ), 10, 3 );
		add_action( 'admin_notices', array( $this, 'export_notice' ) );
	}

	/**
	 * Add phone column.
	 *
	 * @param array<string,string> $columns Columns.
	 * @return array<string,string>
	 */
	public function add_phone_column( $columns ) {
		$columns['plwc_phone'] = __( 'Phone', 'phone-login-wc' );
		return $columns;
	}

	/**
	 * Render phone column.
	 *
	 * @param string $output Output.
	 * @param string $column_name Column.
	 * @param int    $user_id User id.
	 * @return string
	 */
	public function render_phone_column( $output, $column_name, $user_id ) {
		if ( 'plwc_phone' !== $column_name ) {
			return $output;
		}
		return esc_html( (string) get_user_meta( $user_id, 'login_phone', true ) );
	}

	/**
	 * Make users searchable by phone.
	 *
	 * @param WP_User_Query $query Query.
	 * @return void
	 */
	public function enable_phone_search( $query ) {
		global $pagenow;
		if ( 'users.php' !== $pagenow || ! is_admin() ) {
			return;
		}
		if ( empty( $query->query_vars['search'] ) ) {
			return;
		}

		$search = trim( $query->query_vars['search'], '*' );
		if ( ! preg_match( '/[0-9\+]/', $search ) ) {
			return;
		}

		$query->query_vars['meta_query'] = array(
			'relation' => 'OR',
			array(
				'key'     => 'login_phone',
				'value'   => $search,
				'compare' => 'LIKE',
			),
			array(
				'key'     => 'billing_phone',
				'value'   => $search,
				'compare' => 'LIKE',
			),
		);
	}

	/**
	 * Add export action.
	 *
	 * @param array<string,string> $actions Actions.
	 * @return array<string,string>
	 */
	public function add_export_bulk_action( $actions ) {
		$actions['plwc_export_phones'] = __( 'Export phones (CSV)', 'phone-login-wc' );
		return $actions;
	}

	/**
	 * Handle export action.
	 *
	 * @param string $redirect Redirect.
	 * @param string $doaction Action.
	 * @param array  $user_ids IDs.
	 * @return string
	 */
	public function handle_export_bulk_action( $redirect, $doaction, $user_ids ) {
		if ( 'plwc_export_phones' !== $doaction ) {
			return $redirect;
		}

		header( 'Content-Type: text/csv' );
		header( 'Content-Disposition: attachment; filename="plwc-users-' . gmdate( 'Ymd-His' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'user_id', 'username', 'phone' ) );
		foreach ( $user_ids as $user_id ) {
			$user = get_user_by( 'id', $user_id );
			if ( ! $user ) {
				continue;
			}
			fputcsv(
				$out,
				array(
					(int) $user_id,
					$user->user_login,
					(string) get_user_meta( $user_id, 'login_phone', true ),
				)
			);
		}
		fclose( $out );
		exit;
	}

	/**
	 * Export notice placeholder.
	 *
	 * @return void
	 */
	public function export_notice() {
		// Kept for future admin notices.
	}
}
