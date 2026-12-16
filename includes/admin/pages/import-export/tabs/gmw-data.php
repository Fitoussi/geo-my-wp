<?php
/**
 * GEO my WP Import/Export data tab.
 *
 * @since 2.5
 *
 * @author Eyal Fitoussi
 *
 * @package geo-my-wp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Export/Import tab output
 *
 * @access public
 *
 * @since 2.5
 *
 * @author Eyal Fitoussi
 */
function gmw_import_export_data_tab() {
	?>

	<?php do_action( 'gmw_import_export_data_start' ); ?>

	<?php do_action( 'gmw_import_export_before_data_export' ); ?>

	<div class="gmw-settings-panel gmw-export-data-panel">

		<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=gmw-import-export&tab=data' ) ); ?>">

			<fieldset>

				<legend class="gmw-settings-panel-title"><?php esc_html_e( 'Export Data', 'geo-my-wp' ); ?></legend>

				<div class="gmw-settings-panel-content">

					<div class="gmw-settings-panel-description">
						<?php esc_html_e( 'Check the checkboxes of the items that you would like to export, then click the "Export" button to generate a .json file.', 'geo-my-wp' ); ?>
					</div>

					<div class="gmw-settings-panel-field">

						<div class="gmw-settings-panel-checkboxes">

							<label>
								<input type="checkbox" class="cb-export-item" name="export_item[]" value="settings" checked="checked" />

								<?php esc_html_e( 'Settings', 'geo-my-wp' ); ?>

								<em class="description">
									<?php esc_html_e( '( GEO my WP and its extensions )', 'geo-my-wp' ); ?>
								</em>
							</label>

							<label>
								<input type="checkbox" class="cb-export-item" name="export_item[]" value="licenses" checked="checked" />

								<?php esc_html_e( 'License Keys', 'geo-my-wp' ); ?>

								<em class="description">
									<?php esc_html_e( '( exported license keys should be imported back to this site only )', 'geo-my-wp' ); ?>
								</em>
							</label>
						</div>
						<p>
							<input type="hidden" name="gmw_action" value="export_data" />

							<?php wp_nonce_field( 'gmw_export_data_nonce', 'gmw_export_data_nonce' ); ?>

							<?php
							submit_button(
								esc_html__( 'Export', 'geo-my-wp' ),
								'gmw-settings-action-button button-primary',
								'submit',
								false,
								array(
									'onclick' => "if ( !jQuery('.cb-export-item').is(':checked') ) { alert('You must check at least one item that you would like to export.'); return false; }",
								)
							);
							?>
						</p>
					</div>
				</div>
			</fieldset>
		</form>
	</div>

	<?php do_action( 'gmw_import_export_before_data_import' ); ?>

	<div class="gmw-settings-panel gmw-import-data-panel">

		<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin.php?page=gmw-import-export&tab=data' ) ); ?>">

			<fieldset>

				<legend class="gmw-settings-panel-title"><?php esc_html_e( 'Import Data', 'geo-my-wp' ); ?></legend>

				<div class="gmw-settings-panel-content">

					<div class="gmw-settings-panel-description">
						<?php esc_html_e( 'Select a .json file and check the items that you would like to import.', 'geo-my-wp' ); ?>
					</div>

					<div class="gmw-settings-panel-field">

						<p><input type="file" name="import_file" /></p>

						<strong><?php esc_html_e( 'Items to import', 'geo-my-wp' ); ?></strong>

						<div class="gmw-settings-panel-checkboxes">
							<label>
								<input type="checkbox" class="cb-import-item" name="import_item[]" value="settings" checked="checked" />
								<?php esc_html_e( 'Settings', 'geo-my-wp' ); ?>
							</label>

							<label>
								<input type="checkbox" class="cb-import-item" name="import_item[]" value="licenses" checked="checked" />
								<?php esc_html_e( 'License Keys', 'geo-my-wp' ); ?>
							</label>
						</div>
						<p>
							<input type="hidden" name="gmw_action" value="import_data" />

							<?php wp_nonce_field( 'gmw_import_data_nonce', 'gmw_import_data_nonce' ); ?>

							<?php
							submit_button(
								esc_html__( 'Import', 'geo-my-wp' ),
								'gmw-settings-action-button button-primary',
								'submit',
								false,
								array(
									'onclick' => "if ( !jQuery('.cb-import-item').is(':checked') ) { alert('You must check at least one item that you would like to import.'); return false; }",
								)
							);
							?>
						</p>
					</div>

				</div>
			</fieldset>
		</form>

	</div>

	<?php do_action( 'gmw_import_export_data_end' ); ?>

	<?php
}
add_action( 'gmw_import_export_data_tab', 'gmw_import_export_data_tab' );

/**
 * Export data to json file
 *
 * @since 2.5
 *
 * @return void
 */
function gmw_export_data() {

	// make sure at lease one checkbox is checked.
	if ( empty( $_POST['export_item'] ) ) {
		wp_die( esc_html__( 'You must check at least one checkbox of an item that you would like to export.', 'geo-my-wp' ) );
	}

	// check for nonce.
	if ( empty( $_POST['gmw_export_data_nonce'] ) ) {
		wp_die( esc_html__( 'Cheatin\' eh?!', 'geo-my-wp' ) );
	}

	// varify nonce.
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['gmw_export_data_nonce'] ) ), 'gmw_export_data_nonce' ) ) { // WPCS: CSRF ok, sanitization ok.
		wp_die( esc_html__( 'Cheatin\' eh?!', 'geo-my-wp' ) );
	}

	$export = array();

	// export settings.
	if ( in_array( 'settings', $_POST['export_item'] ) && function_exists( 'gmw_get_options_group' ) ) { // WPCS: CSRF ok, sanitization ok.
		$export['options'] = gmw_get_options_group();
	}

	// export licenses.
	if ( in_array( 'licenses', $_POST['export_item'] ) ) { // WPCS: CSRF ok, sanitization ok.
		$export['license_keys'] = get_option( 'gmw_license_keys' );
		$export['statuses']     = get_option( 'gmw_premium_plugin_status' );
	}

	ignore_user_abort( true );

	set_time_limit( 30 );

	nocache_headers();

	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=gmw-data-export-' . gmdate( 'm-d-Y' ) . '.json' );
	header( 'Expires: 0' );

	echo wp_json_encode( $export );

	exit;
}
add_action( 'gmw_export_data', 'gmw_export_data' );

/**
 * Import data from a json file
 *
 * @since 2.5
 *
 * @return void
 */
  function gmw_import_data() {

	if (
		! current_user_can( 'manage_options' )
		|| empty( $_POST['gmw_import_data_nonce'] )
		|| ! is_string( $_POST['gmw_import_data_nonce'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['gmw_import_data_nonce'] ) ), 'gmw_import_data_nonce' )
	) {
		wp_die( esc_html__( 'You do not have permission to import data.', 'geo-my-wp' ), '', [ 'response' => 403 ] );
	}

	$items   = isset( $_POST['import_item'] ) ? wp_unslash( $_POST['import_item'] ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Strictly checked against supported items below.
	$file    = $_FILES['import_file'] ?? []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verify the original PHP upload before reading.
	$options = gmw_get_data_import_options( $items, $file );
	$changed = false;
	$failed  = empty( $options );

	foreach ( $options as $name => $value ) {
		$current = get_option( $name );

		// WordPress can return a stored false value as an empty string.
		if ( $current === $value || ( false === $value && '' === $current ) ) {
			continue;
		}

		update_option( $name, $value );

		if ( get_option( $name ) === $value ) {
			$changed = true;
		} else {
			$failed = true;
		}
	}

	if ( $failed && $changed ) {
		$notice = 'data_import_partial';
		$status = 'warning';
	} elseif ( $failed ) {
		$notice = 'data_import_failed';
		$status = 'error';
	} elseif ( ! $changed ) {
		$notice = 'data_unchanged';
		$status = 'info';
	} else {
		$notice = 'data_imported';
		$status = 'updated';
	}

	wp_safe_redirect( admin_url( "admin.php?page=gmw-import-export&tab=data&gmw_notice={$notice}&gmw_notice_status={$status}" ) );
	exit;
}
add_action( 'gmw_import_data', 'gmw_import_data' );

/**
 * Validate the whole selection before returning any option replacements.
 *
 * @param mixed $items Requested categories.
 * @param mixed $file  PHP upload information.
 *
 * @return array Option values keyed by name, or an empty array on failure.
 */
function gmw_get_data_import_options( $items, $file ) {

	if ( ! is_array( $items ) || ! $items || ! is_array( $file ) ) {
		return [];
	}

	$path = $file['tmp_name'] ?? '';
	$name = $file['name'] ?? '';

	if (
		UPLOAD_ERR_OK !== ( $file['error'] ?? null )
		|| ! is_string( $name )
		|| 'json' !== strtolower( pathinfo( $name, PATHINFO_EXTENSION ) )
		|| ! is_string( $path )
		|| ! is_uploaded_file( $path )
	) {
		return [];
	}

	$size = filesize( $path );

	if ( ! $size || $size > min( 5 * MB_IN_BYTES, wp_max_upload_size() ) ) {
		return [];
	}

	$json = file_get_contents( $path, false, null, 0, $size ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Bounded local upload.

	if ( false === $json || strlen( $json ) !== $size ) {
		return [];
	}

	$data = json_decode( $json, true );

	if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $data ) ) {
		return [];
	}

	$options = [];

	foreach ( $items as $item ) {

		if ( 'settings' !== $item && 'licenses' !== $item ) {
			return [];
		}
	}

	if ( in_array( 'settings', $items, true ) ) {
		$settings    = $data['options'] ?? null;
		$core_groups = [
			'general_settings',
			'api_providers',
			'styles',
		];

		if ( ! is_array( $settings ) || ! $settings ) {
			return [];
		}

		// Validate the core groups without imposing a schema on extension values.
		foreach ( $settings as $group => $value ) {

			if ( ! is_string( $group ) || '' === $group || ( in_array( $group, $core_groups, true ) && ! is_array( $value ) ) ) {
				return [];
			}
		}

		$options['gmw_options'] = $settings;
	}

	if ( in_array( 'licenses', $items, true ) ) {
		$license_options = [
			'license_keys' => 'gmw_license_keys',
			'statuses'     => 'gmw_premium_plugin_status',
		];
		$licenses        = array_intersect_key( $data, $license_options );

		// Older exports can contain just one of the two license entries.
		if ( ! $licenses ) {
			return [];
		}

		foreach ( $licenses as $key => $value ) {

			// Unset legacy license options may be false or an empty string.
			if ( ! is_array( $value ) && false !== $value && '' !== $value ) {
				return [];
			}

			$options[ $license_options[ $key ] ] = $value;
		}
	}

	return $options;
}

/**
 * Add General Data outcomes without changing the shared CSV notices.
 *
 * @param array $messages Admin notice messages.
 *
 * @return array
 */
function gmw_data_import_notices( $messages ) {

	$messages['data_unchanged']      = __( 'The selected items already match this backup. No changes were needed.', 'geo-my-wp' );
	$messages['data_import_partial'] = __( 'Some changes were saved, but others failed. Review the saved settings and license information before trying again.', 'geo-my-wp' );

	return $messages;
}
add_filter( 'gmw_admin_notices_messages', 'gmw_data_import_notices' );
