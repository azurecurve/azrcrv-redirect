<?php
/*
	manage redirects tab output
*/

/**
 * Declare the Namespace.
 */
namespace azurecurve\Redirect;

global $wpdb;

$options = get_option_with_defaults( PLUGIN_HYPHEN );

// -------------------------------------------------------------------------
// Notices
// -------------------------------------------------------------------------
// phpcs:disable WordPress.Security.NonceVerification.Recommended
if ( isset( $_GET['redirect-added'] ) ) {
	echo '<div class="notice notice-success is-dismissible"><p><strong>' . esc_html__( 'Redirect has been added.', 'azrcrv-r' ) . '</strong></p></div>';
} elseif ( isset( $_GET['cannot-redirect-home'] ) ) {
	echo '<div class="notice notice-error is-dismissible"><p><strong>' . esc_html__( 'Redirect cannot be added for the site home page.', 'azrcrv-r' ) . '</strong></p></div>';
} elseif ( isset( $_GET['missing-urls'] ) ) {
	echo '<div class="notice notice-error is-dismissible"><p><strong>' . esc_html__( 'Source or destination URL is empty.', 'azrcrv-r' ) . '</strong></p></div>';
} elseif ( isset( $_GET['already-exists'] ) ) {
	echo '<div class="notice notice-error is-dismissible"><p><strong>' . esc_html__( 'A redirect already exists for the supplied source URL.', 'azrcrv-r' ) . '</strong></p></div>';
} elseif ( isset( $_GET['invalid-type'] ) ) {
	echo '<div class="notice notice-error is-dismissible"><p><strong>' . esc_html__( 'Invalid redirect type specified.', 'azrcrv-r' ) . '</strong></p></div>';
} elseif ( isset( $_GET['not-relative'] ) ) {
	echo '<div class="notice notice-error is-dismissible"><p><strong>' . esc_html__( 'Only relative URLs can be used as the source.', 'azrcrv-r' ) . '</strong></p></div>';
} elseif ( isset( $_GET['deleted'] ) ) {
	echo '<div class="notice notice-success is-dismissible"><p><strong>' . esc_html__( 'Redirect has been deleted.', 'azrcrv-r' ) . '</strong></p></div>';
} elseif ( isset( $_GET['redirect-edited'] ) ) {
	echo '<div class="notice notice-success is-dismissible"><p><strong>' . esc_html__( 'Redirect has been updated.', 'azrcrv-r' ) . '</strong></p></div>';
}
// phpcs:enable

// -------------------------------------------------------------------------
// Add / Edit form
// -------------------------------------------------------------------------

if ( $options['default-redirect'] == 301 ) {
	$redirect_301 = 'selected=selected';
	$redirect_302 = '';
} else {
	$redirect_301 = '';
	$redirect_302 = 'selected=selected';
}

$form_heading    = esc_html__( 'Add New Redirect', 'azrcrv-r' );
$id              = 0;
$source_url      = '';
$destination_url = '';

// phpcs:ignore WordPress.Security.NonceVerification.Missing
if ( isset( $_POST['id'] ) && ! empty( $_POST ) && check_admin_referer( PLUGIN_HYPHEN . '-mr-edit', PLUGIN_HYPHEN . '-mr-edit-nonce' ) ) {
	$id  = (int) $_POST['id'];
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT source_url, redirect_type, destination_url FROM {$wpdb->prefix}azrcrv_redirects WHERE id = %d LIMIT 0,1", $id ) );

	if ( $row ) {
		$form_heading = esc_html__( 'Edit Redirect', 'azrcrv-r' );
		$source_url   = $row->source_url;
		if ( $row->redirect_type == 301 ) {
			$redirect_301 = 'selected=selected';
			$redirect_302 = '';
		} else {
			$redirect_301 = '';
			$redirect_302 = 'selected=selected';
		}
		$destination_url = $row->destination_url;
	} else {
		$id = 0;
	}
}

$button_text = ( $id === 0 ) ? esc_attr__( 'Add redirect', 'azrcrv-r' ) : esc_attr__( 'Save redirect', 'azrcrv-r' );

?>

<div id="azrcrv-r-mr-wrap">

	<!-- ------------------------------------------------------------------ -->
	<!-- Add / Edit form                                                      -->
	<!-- ------------------------------------------------------------------ -->
	<div id="azrcrv-r-mr-form">
		<h2><?php echo esc_html( $form_heading ); ?></h2>

		<form method="post" action="admin-post.php">
			<input type="hidden" name="action" value="<?php echo esc_attr( PLUGIN_UNDERSCORE ); ?>_add_redirect" />
			<input type="hidden" name="id" value="<?php echo esc_attr( $id ); ?>" />
			<?php wp_nonce_field( PLUGIN_HYPHEN . '-ar', PLUGIN_HYPHEN . '-ar-nonce' ); ?>

			<table class="form-table azrcrv-r-form-table">
				<tr>
					<th scope="row">
						<label for="source-url"><?php esc_html_e( 'Source URL', 'azrcrv-r' ); ?></label>
					</th>
					<td>
						<input name="source-url" type="text" id="source-url"
							value="<?php echo esc_attr( $source_url ); ?>"
							class="large-text"
							placeholder="<?php esc_attr_e( 'Relative URL to redirect from, e.g. /old-page/', 'azrcrv-r' ); ?>" />
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Redirect Type', 'azrcrv-r' ); ?></th>
					<td>
						<select name="redirect-type">
							<option value="301" <?php echo $redirect_301; ?>>301 – <?php esc_html_e( 'Permanent Redirect', 'azrcrv-r' ); ?></option>
							<option value="302" <?php echo $redirect_302; ?>>302 – <?php esc_html_e( 'Temporary Redirect', 'azrcrv-r' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="destination-url"><?php esc_html_e( 'Destination URL', 'azrcrv-r' ); ?></label>
					</th>
					<td>
						<input name="destination-url" type="text" id="destination-url"
							value="<?php echo esc_attr( $destination_url ); ?>"
							class="large-text"
							placeholder="<?php esc_attr_e( 'Destination URL for the redirect', 'azrcrv-r' ); ?>" />
					</td>
				</tr>
			</table>

			<input type="submit" name="btn_add" value="<?php echo $button_text; ?>" class="button-primary" />

		</form>
	</div>

	<!-- ------------------------------------------------------------------ -->
	<!-- Redirects table                                                      -->
	<!-- ------------------------------------------------------------------ -->
	<div id="azrcrv-r-mr-list">
		<h2><?php esc_html_e( 'Current Redirects', 'azrcrv-r' ); ?></h2>

		<!-- Search + filter bar -->
		<div id="azrcrv-r-table-controls">
			<input type="search" id="azrcrv-r-search"
				placeholder="<?php esc_attr_e( 'Search source or destination URL…', 'azrcrv-r' ); ?>"
				aria-label="<?php esc_attr_e( 'Search redirects', 'azrcrv-r' ); ?>" />

			<select id="azrcrv-r-filter-status" aria-label="<?php esc_attr_e( 'Filter by status', 'azrcrv-r' ); ?>">
				<option value=""><?php esc_html_e( 'All Statuses', 'azrcrv-r' ); ?></option>
				<option value="enabled"><?php esc_html_e( 'Enabled', 'azrcrv-r' ); ?></option>
				<option value="disabled"><?php esc_html_e( 'Disabled', 'azrcrv-r' ); ?></option>
			</select>

			<select id="azrcrv-r-filter-type" aria-label="<?php esc_attr_e( 'Filter by redirect type', 'azrcrv-r' ); ?>">
				<option value=""><?php esc_html_e( 'All Types', 'azrcrv-r' ); ?></option>
				<option value="301">301</option>
				<option value="302">302</option>
			</select>

			<span id="azrcrv-r-result-count"></span>
		</div>

		<?php
		$date_format = '%Y-%m-%d';
		$resultset   = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, source_url, redirect_count, DATE_FORMAT(last_redirect, %s) AS last_redirect, status, redirect_type, destination_url FROM {$wpdb->prefix}azrcrv_redirects ORDER BY source_url",
				$date_format
			)
		);
		?>

		<table class="azrcrv-r widefat" id="azrcrv-r-table">
			<thead>
				<tr>
					<th class="sortable" data-col="source" aria-sort="ascending">
						<?php esc_html_e( 'Source URL', 'azrcrv-r' ); ?> <span class="sort-indicator" aria-hidden="true">▲</span>
					</th>
					<th class="sortable" data-col="count">
						<?php esc_html_e( 'Redirects', 'azrcrv-r' ); ?> <span class="sort-indicator" aria-hidden="true"></span>
					</th>
					<th class="sortable" data-col="last">
						<?php esc_html_e( 'Last Redirect', 'azrcrv-r' ); ?> <span class="sort-indicator" aria-hidden="true"></span>
					</th>
					<th class="sortable" data-col="status">
						<?php esc_html_e( 'Status', 'azrcrv-r' ); ?> <span class="sort-indicator" aria-hidden="true"></span>
					</th>
					<th class="sortable" data-col="type">
						<?php esc_html_e( 'Type', 'azrcrv-r' ); ?> <span class="sort-indicator" aria-hidden="true"></span>
					</th>
					<th class="sortable" data-col="dest">
						<?php esc_html_e( 'Destination URL', 'azrcrv-r' ); ?> <span class="sort-indicator" aria-hidden="true"></span>
					</th>
					<th><?php esc_html_e( 'Actions', 'azrcrv-r' ); ?></th>
				</tr>
			</thead>
			<tbody>

				<?php if ( empty( $resultset ) ) : ?>
				<tr class="azrcrv-r-no-results">
					<td colspan="7"><?php esc_html_e( 'No redirects have been added yet.', 'azrcrv-r' ); ?></td>
				</tr>
				<?php else : ?>
				<?php foreach ( $resultset as $result ) :

					$is_enabled   = ( $result->status === 'enabled' );
					$status_label = $is_enabled ? esc_html__( 'Enabled', 'azrcrv-r' ) : esc_html__( 'Disabled', 'azrcrv-r' );
					$status_class = $is_enabled ? 'azrcrv-r-enabled' : 'azrcrv-r-disabled';
					$type_label   = ( $result->redirect_type == 301 )
						? sprintf( esc_html__( '%d – permanent', 'azrcrv-r' ), 301 )
						: sprintf( esc_html__( '%d – temporary', 'azrcrv-r' ), 302 );
				?>
				<tr
					data-source="<?php echo esc_attr( strtolower( $result->source_url ) ); ?>"
					data-dest="<?php echo esc_attr( strtolower( $result->destination_url ) ); ?>"
					data-status="<?php echo esc_attr( $result->status ); ?>"
					data-type="<?php echo esc_attr( $result->redirect_type ); ?>"
					data-count="<?php echo esc_attr( $result->redirect_count ); ?>"
					data-last="<?php echo esc_attr( $result->last_redirect ); ?>"
				>
					<td><a href="<?php echo esc_attr( $result->source_url ); ?>"><?php echo esc_html( $result->source_url ); ?></a></td>
					<td><?php echo esc_html( $result->redirect_count ); ?></td>
					<td><?php echo esc_html( $result->last_redirect ); ?></td>
					<td class="<?php echo esc_attr( $status_class ); ?>"><?php echo esc_html( $status_label ); ?></td>
					<td><?php echo esc_html( $type_label ); ?></td>
					<td><a href="<?php echo esc_attr( $result->destination_url ); ?>"><?php echo esc_html( $result->destination_url ); ?></a></td>
					<td class="azrcrv-r-actions">

						<!-- Toggle: plain button, handled entirely by JS + AJAX -->
						<button
							type="button"
							class="button-link azrcrv-r-action-btn azrcrv-r-toggle-btn"
							data-id="<?php echo esc_attr( $result->id ); ?>"
							title="<?php esc_attr_e( 'Toggle Status', 'azrcrv-r' ); ?>"
							aria-label="<?php esc_attr_e( 'Toggle Status', 'azrcrv-r' ); ?>">
							<img src="<?php echo esc_url( plugins_url( '../assets/images/toggle.svg', __FILE__ ) ); ?>"
								alt="<?php esc_attr_e( 'Toggle', 'azrcrv-r' ); ?>" width="20" height="20" />
						</button>

						<!-- Edit: form POST (needs nonce in body, full reload is fine) -->
						<form method="post" action="admin.php?page=<?php echo esc_attr( PLUGIN_HYPHEN ); ?>-mr" class="azrcrv-r-action-form" style="display:inline;">
							<input type="hidden" name="id" value="<?php echo esc_attr( $result->id ); ?>" />
							<?php wp_nonce_field( PLUGIN_HYPHEN . '-mr-edit', PLUGIN_HYPHEN . '-mr-edit-nonce' ); ?>
							<button type="submit" class="button-link azrcrv-r-action-btn"
								title="<?php esc_attr_e( 'Edit', 'azrcrv-r' ); ?>"
								aria-label="<?php esc_attr_e( 'Edit', 'azrcrv-r' ); ?>">
								<img src="<?php echo esc_url( plugins_url( '../assets/images/edit.svg', __FILE__ ) ); ?>"
									alt="<?php esc_attr_e( 'Edit', 'azrcrv-r' ); ?>" width="20" height="20" />
							</button>
						</form>

						<!-- Delete: plain button, handled entirely by JS + AJAX -->
						<button
							type="button"
							class="button-link azrcrv-r-action-btn azrcrv-r-delete-btn"
							data-id="<?php echo esc_attr( $result->id ); ?>"
							title="<?php esc_attr_e( 'Delete', 'azrcrv-r' ); ?>"
							aria-label="<?php esc_attr_e( 'Delete', 'azrcrv-r' ); ?>">
							<img src="<?php echo esc_url( plugins_url( '../assets/images/delete.svg', __FILE__ ) ); ?>"
								alt="<?php esc_attr_e( 'Delete', 'azrcrv-r' ); ?>" width="20" height="20" />
						</button>

					</td>
				</tr>
				<?php endforeach; ?>
				<?php endif; ?>

				<!-- JS-powered empty state row (hidden by default) -->
				<tr id="azrcrv-r-no-match" style="display:none;">
					<td colspan="7"><?php esc_html_e( 'No redirects match your search.', 'azrcrv-r' ); ?></td>
				</tr>

			</tbody>
		</table>

	</div><!-- /#azrcrv-r-mr-list -->

</div><!-- /#azrcrv-r-mr-wrap -->
