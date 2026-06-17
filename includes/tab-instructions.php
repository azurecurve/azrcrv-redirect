<?php
/*
	instructions tab content
*/

/**
 * Declare the Namespace.
 */
namespace azurecurve\Redirect;

$tab_instructions_label = esc_html__( 'Instructions', 'azrcrv-r' );

$tab_instructions = '
	<table class="form-table azrcrv-settings">

		<tr>
			<td scope="row" colspan="2">

				<h3>' . esc_html__( 'Settings', 'azrcrv-r' ) . '</h3>
				<p>' . esc_html__( 'The Settings tab allows you to configure the default redirect type and whether permalink changes are automatically redirected.', 'azrcrv-r' ) . '</p>
				<ul>
					<li><strong>' . esc_html__( 'Default Redirect Type', 'azrcrv-r' ) . '</strong> &mdash; ' . esc_html__( 'Choose 301 (Permanent) or 302 (Temporary) as the default when adding new redirects.', 'azrcrv-r' ) . '</li>
					<li><strong>' . esc_html__( 'Redirect Permalink Changes', 'azrcrv-r' ) . '</strong> &mdash; ' . esc_html__( 'When enabled, changing a post or page permalink will automatically create a redirect from the old URL to the new one.', 'azrcrv-r' ) . '</li>
				</ul>

				<h3>' . esc_html__( 'Manage Redirects', 'azrcrv-r' ) . '</h3>
				<p>' . esc_html__( 'The Manage Redirects page lets you add, edit, toggle and delete redirects, as well as export and import them via CSV.', 'azrcrv-r' ) . '</p>

				<h4>' . esc_html__( 'Add / Edit a Redirect', 'azrcrv-r' ) . '</h4>
				<ul>
					<li><strong>' . esc_html__( 'Source URL', 'azrcrv-r' ) . '</strong> &mdash; ' . esc_html__( 'The relative URL to redirect from (e.g. /old-page/). Must be relative and cannot be the homepage.', 'azrcrv-r' ) . '</li>
					<li><strong>' . esc_html__( 'Redirect Type', 'azrcrv-r' ) . '</strong> &mdash; ' . esc_html__( 'Select 301 (Permanent) or 302 (Temporary).', 'azrcrv-r' ) . '</li>
					<li><strong>' . esc_html__( 'Destination URL', 'azrcrv-r' ) . '</strong> &mdash; ' . esc_html__( 'The target URL to redirect to. Can be absolute or relative.', 'azrcrv-r' ) . '</li>
				</ul>

				<h4>' . esc_html__( 'Searching and Filtering Redirects', 'azrcrv-r' ) . '</h4>
				<p>' . esc_html__( 'Use the search box to filter redirects by source or destination URL. Use the Status and Type dropdowns to further narrow results. Click any column header to sort the list.', 'azrcrv-r' ) . '</p>

				<h4>' . esc_html__( 'Export / Import', 'azrcrv-r' ) . '</h4>
				<p>' . esc_html__( 'Redirects can be exported to a CSV file and imported from a CSV file. The CSV format uses four columns:', 'azrcrv-r' ) . '</p>
				<ul>
					<li><code>source_url</code></li>
					<li><code>redirect_type</code></li>
					<li><code>destination_url</code></li>
					<li><code>status</code></li>
				</ul>
				<p>' . esc_html__( 'When importing, check "Update existing redirects" to overwrite entries with matching source URLs. Otherwise duplicate source URLs will be skipped.', 'azrcrv-r' ) . '</p>

			</td>
		</tr>

	</table>';
