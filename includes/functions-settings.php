<?php
/*
	settings functions
*/

/**
 * Declare the Namespace.
 */
namespace azurecurve\Redirect;

/**
 * Get options including defaults.
 */
function get_option_with_defaults( $option_name ) {

	$defaults = array(
		'default-redirect'           => 301,
		'redirect-permalink-changes' => 0,
	);

	$options = get_option( $option_name, $defaults );
	$options = recursive_parse_args( $options, $defaults );

	return $options;
}

/**
 * Recursively parse options to merge with defaults.
 */
function recursive_parse_args( $args, $defaults ) {
	$new_args = (array) $defaults;

	foreach ( $args as $key => $value ) {
		if ( is_array( $value ) && isset( $new_args[ $key ] ) ) {
			$new_args[ $key ] = recursive_parse_args( $value, $new_args[ $key ] );
		} else {
			$new_args[ $key ] = $value;
		}
	}

	return $new_args;
}

/**
 * Save Settings.
 */
function save_options() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permissions to perform this action', 'azrcrv-r' ) );
	}

	if ( ! empty( $_POST ) && check_admin_referer( PLUGIN_HYPHEN, PLUGIN_HYPHEN . '-nonce' ) ) {

		$options         = get_option( PLUGIN_HYPHEN );
		$default_options = get_option_with_defaults( PLUGIN_HYPHEN );

		$option_name = 'default-redirect';
		if ( isset( $_POST[ $option_name ] ) && (int) $_POST[ $option_name ] === 301 ) {
			$options[ $option_name ] = 301;
		} else {
			$options[ $option_name ] = 302;
		}

		$option_name = 'redirect-permalink-changes';
		if ( isset( $_POST[ $option_name ] ) ) {
			$options[ $option_name ] = 1;
		} else {
			$options[ $option_name ] = 0;
		}

		update_option( PLUGIN_HYPHEN, $options );

		wp_safe_redirect( add_query_arg( 'page', PLUGIN_HYPHEN . '&settings-updated', admin_url( 'admin.php' ) ) );
		exit;
	}
}

/**
 * Display Settings page.
 */
function display_options() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'azrcrv-r' ) );
	}

	$options = get_option_with_defaults( PLUGIN_HYPHEN );

	echo '<div id="azrcrv-r-general" class="wrap">';

	echo '<h1>';
	echo '<a href="https://development.azurecurve.co.uk/classicpress-plugins/"><img src="' . esc_url_raw( plugins_url( '../assets/images/logo.svg', __FILE__ ) ) . '" style="padding-right: 6px; height: 20px; width: 20px;" alt="azurecurve" /></a>';
	echo esc_html( get_admin_page_title() );
	echo '</h1>';

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['settings-updated'] ) ) {
		echo '<div class="notice notice-success is-dismissible"><p><strong>' . esc_html__( 'Settings have been saved.', 'azrcrv-r' ) . '</strong></p></div>';
	}

	// Import result notices (redirected back from import handler).
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['import-error'] ) ) {
		$import_error_map = array(
			'upload'   => esc_html__( 'File upload failed. Please try again.', 'azrcrv-r' ),
			'filetype' => esc_html__( 'Invalid file type. Please upload a CSV file.', 'azrcrv-r' ),
			'read'     => esc_html__( 'Could not read the uploaded file.', 'azrcrv-r' ),
			'header'   => esc_html__( 'The CSV file appears to be empty.', 'azrcrv-r' ),
			'columns'  => esc_html__( 'The CSV file is missing required column headers (source_url, redirect_type, destination_url, status).', 'azrcrv-r' ),
		);
		$error_key = sanitize_key( $_GET['import-error'] );
		$error_msg = isset( $import_error_map[ $error_key ] ) ? $import_error_map[ $error_key ] : esc_html__( 'Import failed.', 'azrcrv-r' );
		echo '<div class="notice notice-error is-dismissible"><p><strong>' . $error_msg . '</strong></p></div>';
	} elseif ( isset( $_GET['import-results'] ) ) {
		$added           = (int) ( $_GET['added'] ?? 0 );
		$updated         = (int) ( $_GET['updated'] ?? 0 );
		$skipped_dup     = (int) ( $_GET['skipped-dup'] ?? 0 );
		$skipped_invalid = (int) ( $_GET['skipped-invalid'] ?? 0 );
		$warnings        = (int) ( $_GET['warnings'] ?? 0 );
		echo '<div class="notice notice-success is-dismissible"><p>';
		echo '<strong>' . esc_html__( 'Import complete.', 'azrcrv-r' ) . '</strong> ';
		echo sprintf( esc_html__( 'Added: %d', 'azrcrv-r' ), $added ) . ' &mdash; ';
		echo sprintf( esc_html__( 'Updated: %d', 'azrcrv-r' ), $updated ) . ' &mdash; ';
		echo sprintf( esc_html__( 'Skipped (duplicate): %d', 'azrcrv-r' ), $skipped_dup ) . ' &mdash; ';
		echo sprintf( esc_html__( 'Skipped (invalid): %d', 'azrcrv-r' ), $skipped_invalid );
		if ( $warnings > 0 ) {
			echo ' &mdash; ' . sprintf( esc_html__( 'Warnings (invalid type/status defaulted): %d', 'azrcrv-r' ), $warnings );
		}
		echo '</p></div>';
	}
	// phpcs:enable

	require_once dirname( __FILE__ ) . '/tab-settings.php';
	require_once dirname( __FILE__ ) . '/tab-export-import.php';
	require_once dirname( __FILE__ ) . '/tab-instructions.php';
	require_once dirname( __FILE__ ) . '/tab-other-plugins.php';
	require_once dirname( __FILE__ ) . '/tabs-output.php';

	echo '</div>';
}
