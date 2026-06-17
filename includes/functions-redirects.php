<?php
/*
	redirect functionality
*/

/**
 * Declare the Namespace.
 */
namespace azurecurve\Redirect;

/**
 * Create table on install of plugin.
 */
function install() {
	global $wpdb;

	$installed_ver = get_option( PLUGIN_HYPHEN . '-db-version' );

	if ( $installed_ver != DB_VERSION ) {

		$table_name      = $wpdb->prefix . 'azrcrv_redirects';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE $table_name (
			id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
			source_url MEDIUMTEXT NOT NULL,
			redirect_count INT(10) UNSIGNED NOT NULL DEFAULT '0',
			last_redirect DATETIME NOT NULL DEFAULT '1970-01-01 00:00:00',
			last_redirect_utc DATETIME NOT NULL DEFAULT '1970-01-01 00:00:00',
			status ENUM('enabled','disabled') NOT NULL DEFAULT 'enabled',
			redirect_type INT(11) UNSIGNED NOT NULL,
			destination_url MEDIUMTEXT NOT NULL,
			added DATETIME NOT NULL DEFAULT '1970-01-01 00:00:00',
			added_utc DATETIME NOT NULL DEFAULT '1970-01-01 00:00:00',
			PRIMARY KEY (id) USING BTREE,
			INDEX source_url (source_url (191)) USING BTREE,
			INDEX destination_url (source_url (191)) USING BTREE,
			INDEX status (status) USING BTREE
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		update_option( PLUGIN_HYPHEN . '-db-version', DB_VERSION );
	}
}

/**
 * Identify redirect from url.
 *
 * Callers are responsible for sanitising $url before passing it in.
 * $wpdb->prepare() with %s handles SQL safety; applying esc_url_raw() here
 * would transform the value and cause it to diverge from what is stored in
 * the database, preventing legitimate duplicate detection.
 */
function check_for_redirect( $url ) {
	global $wpdb;

	$redirect = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT id, destination_url, redirect_type, status FROM {$wpdb->prefix}azrcrv_redirects WHERE source_url = %s LIMIT 0,1",
			$url
		)
	);

	return $redirect;
}

/**
 * Redirect incoming url.
 */
function redirect_incoming() {
	global $wpdb;

	$url          = trailingslashit( strtok( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), '?' ) );
	$query_string = sanitize_text_field( wp_unslash( $_SERVER['QUERY_STRING'] ) );

	$redirect = check_for_redirect( $url );

	if ( $redirect ) {
		if ( $redirect->status === 'enabled' ) {

			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->prefix}azrcrv_redirects SET redirect_count = redirect_count + 1, last_redirect = NOW(), last_redirect_utc = UTC_TIMESTAMP() WHERE id = %d",
					$redirect->id
				)
			);

			if ( strlen( $query_string ) > 0 ) {
				$query_string = '?' . esc_html( $query_string );
			}

			// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
			wp_redirect( $redirect->destination_url . $query_string, $redirect->redirect_type );
			exit;
		}
	}
}

/**
 * Store previous permalink before post update.
 */
function pre_post_update( $post_id, $data ) {
	$options = get_option_with_defaults( PLUGIN_HYPHEN );

	if ( $options['redirect-permalink-changes'] == 1 ) {
		set_transient( PLUGIN_HYPHEN . '-' . $post_id, get_permalink( $post_id ), 60 );
	}
}

/**
 * Add redirect when permalink changes.
 */
function add_redirect_for_changed_permalink( $post_id, $post_after, $post_before ) {
	global $wpdb;

	$options = get_option_with_defaults( PLUGIN_HYPHEN );

	if ( $options['redirect-permalink-changes'] == 1 ) {

		$before = trailingslashit( wp_parse_url( get_transient( PLUGIN_HYPHEN . '-' . $post_id ), PHP_URL_PATH ) );
		$after  = trailingslashit( wp_parse_url( get_permalink( $post_id ), PHP_URL_PATH ) );

		if ( $before != $after && $before != '/' ) {

			$redirect = check_for_redirect( $before );

			if ( $redirect ) {
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE {$wpdb->prefix}azrcrv_redirects SET destination_url = %s WHERE id = %d",
						$after,
						$redirect->id
					)
				);
			} else {
				$wpdb->query(
					$wpdb->prepare(
						"INSERT INTO {$wpdb->prefix}azrcrv_redirects (source_url, status, redirect_type, destination_url, added, added_utc) VALUES (%s, 'enabled', %d, %s, NOW(), UTC_TIMESTAMP())",
						$before,
						esc_attr( $options['default-redirect'] ),
						$after
					)
				);
			}
		}
	}
}

/**
 * Add or edit a redirect.
 */
function add_redirect() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permissions to perform this action', 'azrcrv-r' ) );
	}

	if ( ! empty( $_POST ) && check_admin_referer( PLUGIN_HYPHEN . '-ar', PLUGIN_HYPHEN . '-ar-nonce' ) ) {

		global $wpdb;

		if ( isset( $_POST['btn_add'] ) ) {

			$id = 0;
			if ( isset( $_POST['id'] ) ) {
				$id = (int) $_POST['id'];
			}

			$before = '';
			if ( isset( $_POST['source-url'] ) ) {
				$before = trailingslashit( wp_parse_url( sanitize_text_field( wp_unslash( $_POST['source-url'] ) ), PHP_URL_PATH ) );
			}

			$redirect_type = 0;
			if ( isset( $_POST['redirect-type'] ) ) {
				$redirect_type = (int) $_POST['redirect-type'];
			}

			$after = '';
			if ( isset( $_POST['destination-url'] ) ) {
				$after = trailingslashit( sanitize_url( wp_unslash( $_POST['destination-url'] ) ) );
			}

			$redirect = null;
			if ( $id === 0 ) {
				$redirect = check_for_redirect( $before );
			}

			if ( $redirect && $id === 0 ) {
				$message = 'already-exists';
			} elseif ( $before === '/' ) {
				$message = 'cannot-redirect-home';
			} elseif ( $before === '' || $after === '' ) {
				$message = 'missing-urls';
			} elseif ( $redirect_type !== 301 && $redirect_type !== 302 ) {
				$message = 'invalid-type';
			} elseif ( wp_make_link_relative( $before ) !== $before ) {
				$message = 'not-relative';
			} else {
				if ( $id === 0 ) {
					$wpdb->query(
						$wpdb->prepare(
							"INSERT INTO {$wpdb->prefix}azrcrv_redirects (source_url, status, redirect_type, destination_url, added, added_utc) VALUES (%s, 'enabled', %d, %s, NOW(), UTC_TIMESTAMP())",
							$before,
							$redirect_type,
							$after
						)
					);
					$message = 'redirect-added';
				} else {
					$wpdb->query(
						$wpdb->prepare(
							"UPDATE {$wpdb->prefix}azrcrv_redirects SET source_url = %s, redirect_type = %d, destination_url = %s WHERE id = %d",
							$before,
							$redirect_type,
							$after,
							$id
						)
					);
					$message = 'redirect-edited';
				}
			}
		}

		wp_safe_redirect( add_query_arg( 'page', PLUGIN_HYPHEN . '-mr&' . $message, admin_url( 'admin.php' ) ) );
		exit;
	}
}

/**
 * Toggle status or delete a redirect.
 */
function manage_redirects() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permissions to perform this action', 'azrcrv-r' ) );
	}

	if ( ! empty( $_POST ) && check_admin_referer( PLUGIN_HYPHEN . '-mr', PLUGIN_HYPHEN . '-mr-nonce' ) ) {

		global $wpdb;

		if ( isset( $_POST['button_action'] ) && isset( $_POST['id'] ) && (int) $_POST['id'] > 0 ) {

			$id = (int) $_POST['id'];

			if ( $_POST['button_action'] === 'delete' ) {
				$wpdb->delete( $wpdb->prefix . 'azrcrv_redirects', array( 'id' => $id ) );
				wp_safe_redirect( add_query_arg( 'page', PLUGIN_HYPHEN . '-mr&deleted', admin_url( 'admin.php' ) ) );
			} else {
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE {$wpdb->prefix}azrcrv_redirects SET status = CASE WHEN status = 'enabled' THEN 'disabled' ELSE 'enabled' END WHERE id = %d",
						$id
					)
				);
				wp_safe_redirect( add_query_arg( 'page', PLUGIN_HYPHEN . '-mr&refresh', admin_url( 'admin.php' ) ) );
			}
		}
		exit;
	}
}

/**
 * Display Manage Redirects page.
 */
function display_manage_redirects() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'azrcrv-r' ) );
	}

	$options = get_option_with_defaults( PLUGIN_HYPHEN );

	echo '<div id="azrcrv-r-general" class="wrap">';

	echo '<h1>';
	echo '<a href="https://development.azurecurve.co.uk/classicpress-plugins/"><img src="' . esc_url_raw( plugins_url( '../assets/images/logo.svg', __FILE__ ) ) . '" style="padding-right: 6px; height: 20px; width: 20px;" alt="azurecurve" /></a>';
	echo esc_html( get_admin_page_title() );
	echo '</h1>';

	require_once dirname( __FILE__ ) . '/tab-manage-redirects.php';

	echo '</div>';
}

/**
 * AJAX handler — toggle redirect status.
 */
function ajax_toggle_redirect() {
	check_ajax_referer( PLUGIN_HYPHEN . '-ajax-toggle', 'nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Unauthorised.', 'azrcrv-r' ) ), 403 );
	}

	$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
	if ( $id <= 0 ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Invalid ID.', 'azrcrv-r' ) ), 400 );
	}

	global $wpdb;

	$wpdb->query(
		$wpdb->prepare(
			"UPDATE {$wpdb->prefix}azrcrv_redirects SET status = CASE WHEN status = 'enabled' THEN 'disabled' ELSE 'enabled' END WHERE id = %d",
			$id
		)
	);

	$row = $wpdb->get_row( $wpdb->prepare( "SELECT status FROM {$wpdb->prefix}azrcrv_redirects WHERE id = %d", $id ) );

	wp_send_json_success( array( 'status' => $row->status ) );
}

/**
 * AJAX handler — delete a redirect.
 */
function ajax_delete_redirect() {
	check_ajax_referer( PLUGIN_HYPHEN . '-ajax-delete', 'nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Unauthorised.', 'azrcrv-r' ) ), 403 );
	}

	$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
	if ( $id <= 0 ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Invalid ID.', 'azrcrv-r' ) ), 400 );
	}

	global $wpdb;

	$wpdb->delete( $wpdb->prefix . 'azrcrv_redirects', array( 'id' => $id ) );

	wp_send_json_success();
}
