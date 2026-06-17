<?php
/*
	script functions
*/

/**
 * Declare the Namespace.
 */
namespace azurecurve\Redirect;

/**
 * Register admin scripts.
 */
function register_admin_scripts() {
	wp_register_script( 'azrcrv-admin-standard-js', esc_url_raw( plugins_url( '../assets/js/admin-standard.js', __FILE__ ) ), array(), '2.0.0', true );
	wp_register_script( 'azrcrv-r-manage-redirects-js', esc_url_raw( plugins_url( '../assets/js/admin-manage-redirects.js', __FILE__ ) ), array(), '2.0.0', true );
}

/**
 * Enqueue admin scripts.
 */
function enqueue_admin_scripts() {

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['page'] ) && ( $_GET['page'] == PLUGIN_HYPHEN || $_GET['page'] == PLUGIN_HYPHEN . '-mr' || $_GET['page'] == 'azrcrv-plugin-menu' ) ) {
		wp_enqueue_script( 'azrcrv-admin-standard-js' );
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['page'] ) && $_GET['page'] == PLUGIN_HYPHEN . '-mr' ) {
		wp_enqueue_script( 'azrcrv-r-manage-redirects-js' );
		wp_localize_script(
			'azrcrv-r-manage-redirects-js',
			'azrcrvR',
			array(
				'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
				'toggleNonce'   => wp_create_nonce( PLUGIN_HYPHEN . '-ajax-toggle' ),
				'deleteNonce'   => wp_create_nonce( PLUGIN_HYPHEN . '-ajax-delete' ),
				'confirmDelete' => esc_html__( 'Are you sure you want to delete this redirect?', 'azrcrv-r' ),
				'labelEnabled'  => esc_html__( 'Enabled', 'azrcrv-r' ),
				'labelDisabled' => esc_html__( 'Disabled', 'azrcrv-r' ),
				'classEnabled'  => 'azrcrv-r-enabled',
				'classDisabled' => 'azrcrv-r-disabled',
			)
		);
	}
}
