<?php
/*
	settings tab content
*/

/**
 * Declare the Namespace.
 */
namespace azurecurve\Redirect;

if ( $options['default-redirect'] == 301 ) {
	$redirect_301 = 'selected=selected';
	$redirect_302 = '';
} else {
	$redirect_301 = '';
	$redirect_302 = 'selected=selected';
}

$tab_settings_label = esc_html__( 'Settings', 'azrcrv-r' );

$tab_settings = '
	<form method="post" action="admin-post.php">
		<fieldset>
			<input type="hidden" name="action" value="' . PLUGIN_UNDERSCORE . '_save_options" />
			<input name="page_options" type="hidden" value="default-redirect,redirect-permalink-changes" />
			' . wp_nonce_field( PLUGIN_HYPHEN, PLUGIN_HYPHEN . '-nonce', true, false ) . '

			<table class="form-table">

				<tr>
					<th scope="row">
						' . esc_html__( 'Default Redirect Type', 'azrcrv-r' ) . '
					</th>
					<td>
						<select name="default-redirect">
							<option value="301" ' . $redirect_301 . '>301 - ' . esc_html__( 'Permanent Redirect', 'azrcrv-r' ) . '</option>
							<option value="302" ' . $redirect_302 . '>302 - ' . esc_html__( 'Temporary Redirect', 'azrcrv-r' ) . '</option>
						</select>
						<p class="description">' . esc_html__( 'Type of redirect to use as default.', 'azrcrv-r' ) . '</p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						' . esc_html__( 'Redirect Permalink Changes', 'azrcrv-r' ) . '
					</th>
					<td>
						<input name="redirect-permalink-changes" type="checkbox" id="redirect-permalink-changes" value="1" ' . checked( '1', esc_attr( $options['redirect-permalink-changes'] ), false ) . ' />
						<label for="redirect-permalink-changes"><span class="description">
							' . esc_html__( 'Monitor for permalink changes and automatically add a redirect.', 'azrcrv-r' ) . '
						</span></label>
					</td>
				</tr>

			</table>

			<input type="submit" name="btn_save" value="' . esc_attr__( 'Save Settings', 'azrcrv-r' ) . '" class="button-primary" />

		</fieldset>
	</form>';
