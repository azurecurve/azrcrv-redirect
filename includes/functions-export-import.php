<?php
/*
	export and import functions
*/

/**
 * Declare the Namespace.
 */
namespace azurecurve\Redirect;

/**
 * Export redirects to CSV.
 */
function export_redirects() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permissions to perform this action', 'azrcrv-r' ) );
	}

	if ( ! check_admin_referer( PLUGIN_HYPHEN . '-export', PLUGIN_HYPHEN . '-export-nonce' ) ) {
		wp_die( esc_html__( 'Security check failed.', 'azrcrv-r' ) );
	}

	global $wpdb;

	$results = $wpdb->get_results(
		"SELECT source_url, redirect_type, destination_url, status FROM {$wpdb->prefix}azrcrv_redirects ORDER BY source_url",
		ARRAY_A
	);

	$filename = 'azrcrv-redirects-export-' . gmdate( 'Y-m-d' ) . '.csv';

	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
	header( 'Pragma: no-cache' );
	header( 'Expires: 0' );

	$output = fopen( 'php://output', 'w' );

	// Write BOM for UTF-8 compatibility with Excel.
	fputs( $output, "\xEF\xBB\xBF" );

	// Write header row.
	fputcsv( $output, array( 'source_url', 'redirect_type', 'destination_url', 'status' ), ',', '"', '\\' );

	// Write data rows.
	foreach ( $results as $row ) {
		fputcsv( $output, array(
			$row['source_url'],
			$row['redirect_type'],
			$row['destination_url'],
			$row['status'],
		), ',', '"', '\\' );
	}

	fclose( $output );
	exit;
}

/**
 * Import redirects from CSV.
 */
function import_redirects() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permissions to perform this action', 'azrcrv-r' ) );
	}

	if ( ! check_admin_referer( PLUGIN_HYPHEN . '-import', PLUGIN_HYPHEN . '-import-nonce' ) ) {
		wp_die( esc_html__( 'Security check failed.', 'azrcrv-r' ) );
	}

	global $wpdb;

	$options       = get_option_with_defaults( PLUGIN_HYPHEN );
	$update_existing = isset( $_POST['import-update-existing'] ) ? true : false;

	// Validate file upload.
	if ( ! isset( $_FILES['import-file'] ) || $_FILES['import-file']['error'] !== UPLOAD_ERR_OK ) {
		wp_safe_redirect( add_query_arg( 'page', PLUGIN_HYPHEN . '&import-error=upload', admin_url( 'admin.php' ) ) );
		exit;
	}

	$file_tmp  = $_FILES['import-file']['tmp_name'];
	$file_name = sanitize_file_name( $_FILES['import-file']['name'] );
	$file_ext  = strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) );

	if ( $file_ext !== 'csv' ) {
		wp_safe_redirect( add_query_arg( 'page', PLUGIN_HYPHEN . '&import-error=filetype', admin_url( 'admin.php' ) ) );
		exit;
	}

	$handle = fopen( $file_tmp, 'r' );
	if ( $handle === false ) {
		wp_safe_redirect( add_query_arg( 'page', PLUGIN_HYPHEN . '&import-error=read', admin_url( 'admin.php' ) ) );
		exit;
	}

	// Strip UTF-8 BOM if present.
	$bom = fread( $handle, 3 );
	if ( $bom !== "\xEF\xBB\xBF" ) {
		rewind( $handle );
	}

	// Read and map header row (case-insensitive).
	$raw_header = fgetcsv( $handle );
	if ( $raw_header === false ) {
		fclose( $handle );
		wp_safe_redirect( add_query_arg( 'page', PLUGIN_HYPHEN . '&import-error=header', admin_url( 'admin.php' ) ) );
		exit;
	}

	$header = array_map( 'strtolower', array_map( 'trim', $raw_header ) );

	$required_columns = array( 'source_url', 'redirect_type', 'destination_url', 'status' );
	$col_map          = array();

	foreach ( $required_columns as $col ) {
		$pos = array_search( $col, $header );
		if ( $pos === false ) {
			fclose( $handle );
			wp_safe_redirect( add_query_arg( 'page', PLUGIN_HYPHEN . '&import-error=columns', admin_url( 'admin.php' ) ) );
			exit;
		}
		$col_map[ $col ] = $pos;
	}

	$count_added            = 0;
	$count_updated          = 0;
	$count_skipped_dup      = 0;
	$count_skipped_invalid  = 0;
	$count_warnings         = 0;

	while ( ( $row = fgetcsv( $handle ) ) !== false ) {
		// Skip blank rows.
		if ( empty( array_filter( $row ) ) ) {
			continue;
		}

		$source_url      = isset( $row[ $col_map['source_url'] ] ) ? trim( $row[ $col_map['source_url'] ] ) : '';
		$redirect_type   = isset( $row[ $col_map['redirect_type'] ] ) ? (int) trim( $row[ $col_map['redirect_type'] ] ) : 0;
		$destination_url = isset( $row[ $col_map['destination_url'] ] ) ? trim( $row[ $col_map['destination_url'] ] ) : '';
		$status          = isset( $row[ $col_map['status'] ] ) ? strtolower( trim( $row[ $col_map['status'] ] ) ) : 'enabled';

		// Normalise source_url.
		$source_url = trailingslashit( wp_parse_url( sanitize_text_field( $source_url ), PHP_URL_PATH ) );

		// Skip homepage and empty source/destination.
		if ( empty( $source_url ) || $source_url === '/' || empty( $destination_url ) ) {
			++$count_skipped_invalid;
			continue;
		}

		// Normalise redirect_type — warn and fall back to default if not 301/302.
		if ( $redirect_type !== 301 && $redirect_type !== 302 ) {
			$redirect_type = (int) $options['default-redirect'];
			++$count_warnings;
		}

		// Normalise status — warn and fall back to enabled if unrecognised.
		if ( $status !== 'enabled' && $status !== 'disabled' ) {
			$status = 'enabled';
			++$count_warnings;
		}

		// Normalise destination_url.
		$destination_url = trailingslashit( sanitize_url( $destination_url ) );

		$existing = check_for_redirect( $source_url );

		if ( $existing ) {
			if ( $update_existing ) {
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE {$wpdb->prefix}azrcrv_redirects SET redirect_type = %d, destination_url = %s, status = %s WHERE id = %d",
						$redirect_type,
						$destination_url,
						$status,
						$existing->id
					)
				);
				++$count_updated;
			} else {
				++$count_skipped_dup;
			}
		} else {
			$wpdb->query(
				$wpdb->prepare(
					"INSERT INTO {$wpdb->prefix}azrcrv_redirects (source_url, status, redirect_type, destination_url, added, added_utc) VALUES (%s, %s, %d, %s, NOW(), UTC_TIMESTAMP())",
					$source_url,
					$status,
					$redirect_type,
					$destination_url
				)
			);
			++$count_added;
		}
	}

	fclose( $handle );

	// Delete the temporary file.
	@unlink( $file_tmp );

	$redirect_args = array(
		'page'             => PLUGIN_HYPHEN,
		'import-results'   => 1,
		'added'            => $count_added,
		'updated'          => $count_updated,
		'skipped-dup'      => $count_skipped_dup,
		'skipped-invalid'  => $count_skipped_invalid,
		'warnings'         => $count_warnings,
	);

	wp_safe_redirect( add_query_arg( $redirect_args, admin_url( 'admin.php' ) ) );
	exit;
}
