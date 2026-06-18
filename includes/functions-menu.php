<?php
/*
	menu functions
*/

/**
 * Declare the Namespace.
 */
namespace azurecurve\Redirect;

/**
 * Add admin menu.
 */
function create_admin_menu() {

	// Top-level menu.
	add_menu_page(
		esc_html__( 'Redirect', 'azrcrv-r' ),
		esc_html__( 'Redirect', 'azrcrv-r' ),
		'manage_options',
		PLUGIN_HYPHEN . '-mr',
		__NAMESPACE__ . '\\display_manage_redirects',
		'dashicons-migrate',
		50
	);

	// Manage Redirects submenu.
	add_submenu_page(
		PLUGIN_HYPHEN . '-mr',
		esc_html__( 'Manage Redirects', 'azrcrv-r' ),
		esc_html__( 'Manage Redirects', 'azrcrv-r' ),
		'manage_options',
		PLUGIN_HYPHEN . '-mr',
		__NAMESPACE__ . '\\display_manage_redirects'
	);

	// Settings submenu (mirrors the top-level page).
	add_submenu_page(
		PLUGIN_HYPHEN . '-mr',
		esc_html__( 'Redirect Settings', 'azrcrv-r' ),
		esc_html__( 'Settings', 'azrcrv-r' ),
		'manage_options',
		PLUGIN_HYPHEN,
		__NAMESPACE__ . '\\display_options'
	);

	// Entry under the shared azurecurve menu.
	add_submenu_page(
		'azrcrv-plugin-menu',
		esc_html__( 'Redirect Settings', 'azrcrv-r' ),
		esc_html__( 'Redirect', 'azrcrv-r' ),
		'manage_options',
		PLUGIN_HYPHEN,
		__NAMESPACE__ . '\\display_options'
	);
}

/**
 * Add plugin action link on Plugins screen.
 */
function add_plugin_action_link( $links, $file ) {

	$this_plugin = PLUGIN_SLUG . '/' . PLUGIN_SLUG . '.php';

	if ( $file == $this_plugin ) {
		$settings_link = '<a href="' . esc_url_raw( admin_url( 'admin.php?page=' . PLUGIN_HYPHEN ) ) . '"><img src="' . esc_url_raw( plugins_url( '../assets/images/logo.svg', __FILE__ ) ) . '" style="padding-top: 2px; margin-right: -5px; height: 16px; width: 16px;" alt="azurecurve" />' . esc_html__( 'Settings', 'azrcrv-r' ) . '</a>';
		array_unshift( $links, $settings_link );
	}

	return $links;
}
