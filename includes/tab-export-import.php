<?php
/*
	export / import tab content
*/

/**
 * Declare the Namespace.
 */
namespace azurecurve\Redirect;

$tab_export_import_label = esc_html__( 'Export / Import', 'azrcrv-r' );

$tab_export_import = '
<table class="form-table azrcrv-settings">
	<tr>
		<td scope="row" colspan="2">

			<div id="azrcrv-r-export-import-panels">

				<div class="azrcrv-r-export-import-panel">
					<h3>' . esc_html__( 'Export', 'azrcrv-r' ) . '</h3>
					<p>' . esc_html__( 'Download all redirects as a CSV file with columns: source_url, redirect_type, destination_url, status.', 'azrcrv-r' ) . '</p>
					<form method="post" action="admin-post.php">
						<input type="hidden" name="action" value="' . esc_attr( PLUGIN_UNDERSCORE ) . '_export_redirects" />
						' . wp_nonce_field( PLUGIN_HYPHEN . '-export', PLUGIN_HYPHEN . '-export-nonce', true, false ) . '
						<input type="submit" name="btn_export"
							value="' . esc_attr__( 'Export Redirects (CSV)', 'azrcrv-r' ) . '"
							class="button-secondary" />
					</form>
				</div>

				<div class="azrcrv-r-export-import-panel">
					<h3>' . esc_html__( 'Import', 'azrcrv-r' ) . '</h3>
					<p>' . esc_html__( 'Upload a CSV file to import redirects. Required columns: source_url, redirect_type, destination_url, status.', 'azrcrv-r' ) . '</p>
					<form method="post" action="admin-post.php" enctype="multipart/form-data">
						<input type="hidden" name="action" value="' . esc_attr( PLUGIN_UNDERSCORE ) . '_import_redirects" />
						' . wp_nonce_field( PLUGIN_HYPHEN . '-import', PLUGIN_HYPHEN . '-import-nonce', true, false ) . '
						<p>
							<label for="import-file">' . esc_html__( 'CSV File', 'azrcrv-r' ) . '</label><br />
							<input type="file" name="import-file" id="import-file" accept=".csv,text/csv" />
						</p>
						<p>
							<label>
								<input type="checkbox" name="import-update-existing" value="1" />
								' . esc_html__( 'Update existing redirects (matched by Source URL)', 'azrcrv-r' ) . '
							</label>
						</p>
						<input type="submit" name="btn_import"
							value="' . esc_attr__( 'Import Redirects', 'azrcrv-r' ) . '"
							class="button-secondary" />
					</form>
				</div>

			</div>

		</td>
	</tr>
</table>';
