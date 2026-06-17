<?php
/*
	style functions
*/

/**
 * Declare the Namespace.
 */
namespace azurecurve\Redirect;

/**
 * Register admin styles.
 */
function register_admin_styles() {
	wp_register_style( 'azrcrv-admin-standard-css', esc_url_raw( plugins_url( '../assets/css/admin-standard.css', __FILE__ ) ), array(), '2.0.0' );
	wp_register_style( 'azrcrv-admin-pluginmenu-css', esc_url_raw( plugins_url( '../assets/css/admin-pluginmenu.css', __FILE__ ) ), array(), '2.0.0' );
	wp_register_style( 'azrcrv-r-admin-css', esc_url_raw( plugins_url( '../assets/css/admin.css', __FILE__ ) ), array(), '2.0.0' );
}

/**
 * Enqueue admin styles.
 */
function enqueue_admin_styles() {
	global $pagenow;

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['page'] ) && ( $_GET['page'] == PLUGIN_HYPHEN || $_GET['page'] == PLUGIN_HYPHEN . '-mr' || $_GET['page'] == 'azrcrv-plugin-menu' ) ) {
		wp_enqueue_style( 'azrcrv-admin-standard-css' );
		wp_enqueue_style( 'azrcrv-admin-pluginmenu-css' );
		wp_enqueue_style( 'azrcrv-r-admin-css' );
	}
}
