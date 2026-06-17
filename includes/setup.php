<?php
/*
	setup registration of activation hook, actions and filters
*/

/**
 * Declare the Namespace.
 */
namespace azurecurve\Redirect;

/**
 * Activation hook.
 */
register_activation_hook( PLUGIN_FILE, __NAMESPACE__ . '\\install' );

/**
 * Register actions.
 */
add_action( 'plugins_loaded', __NAMESPACE__ . '\\install' );
add_action( 'plugins_loaded', __NAMESPACE__ . '\\load_languages' );
add_action( 'admin_menu', __NAMESPACE__ . '\\create_admin_menu' );
add_action( 'admin_init', __NAMESPACE__ . '\\register_admin_styles' );
add_action( 'admin_init', __NAMESPACE__ . '\\register_admin_scripts' );
add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\\enqueue_admin_styles' );
add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\\enqueue_admin_scripts' );
add_action( 'init', __NAMESPACE__ . '\\redirect_incoming' );
add_action( 'pre_post_update', __NAMESPACE__ . '\\pre_post_update', 10, 2 );
add_action( 'post_updated', __NAMESPACE__ . '\\add_redirect_for_changed_permalink', 10, 3 );
add_action( 'admin_post_' . PLUGIN_UNDERSCORE . '_save_options', __NAMESPACE__ . '\\save_options' );
add_action( 'admin_post_' . PLUGIN_UNDERSCORE . '_add_redirect', __NAMESPACE__ . '\\add_redirect' );
add_action( 'admin_post_' . PLUGIN_UNDERSCORE . '_manage_redirects', __NAMESPACE__ . '\\manage_redirects' );
add_action( 'admin_post_' . PLUGIN_UNDERSCORE . '_export_redirects', __NAMESPACE__ . '\\export_redirects' );
add_action( 'admin_post_' . PLUGIN_UNDERSCORE . '_import_redirects', __NAMESPACE__ . '\\import_redirects' );

/**
 * Register filters.
 */
add_filter( 'plugin_action_links', __NAMESPACE__ . '\\add_plugin_action_link', 10, 2 );

/**
 * Register UpdateClient image filters (slug-specific).
 */
$plugin_slug_for_um = plugin_basename( trim( PLUGIN_FILE ) );
add_filter( 'codepotent_update_manager_' . $plugin_slug_for_um . '_image_path', __NAMESPACE__ . '\\custom_image_path' );
add_filter( 'codepotent_update_manager_' . $plugin_slug_for_um . '_image_url', __NAMESPACE__ . '\\custom_image_url' );

/**
 * Register AJAX handlers for toggle and delete (no page reload).
 */
add_action( 'wp_ajax_' . PLUGIN_UNDERSCORE . '_toggle_redirect', __NAMESPACE__ . '\\ajax_toggle_redirect' );
add_action( 'wp_ajax_' . PLUGIN_UNDERSCORE . '_delete_redirect', __NAMESPACE__ . '\\ajax_delete_redirect' );
