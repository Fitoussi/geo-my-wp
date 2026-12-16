<?php
/**
 * GEO my WP Map Icons manager page.
 *
 * Requires the Premium Settings extension.
 *
 * @since  4.0
 *
 * @author Eyal Fitoussi
 *
 * @package geo-my-wp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Get the locator identifiers supported by the icon manager.
 *
 * @since 4.5.5.8
 *
 * @return string[]
 */
function gmw_map_icon_locators() {

	return [
		'posts_locator',
		'members_locator',
		'bp_groups_locator',
		'users_locator',
	];
}

/**
 * Check access to the premium icon manager.
 *
 * @since 4.5.5.8
 *
 * @return bool
 */
function gmw_can_manage_map_icons() {

	return current_user_can( 'manage_options' ) && current_user_can( 'upload_files' ) && gmw_is_addon_active( 'premium_settings' );
}

/**
 * Resolve a registered locator's icon directory without creating it.
 *
 * @since 4.5.5.8
 *
 * @param string $addon Locator identifier.
 *
 * @return array|false Icon directory details, or false for an unavailable target.
 */
function gmw_get_map_icon_target( $addon ) {

	if ( ! gmw_can_manage_map_icons() || ! in_array( $addon, gmw_map_icon_locators(), true ) || ! gmw_is_addon_active( $addon ) ) {
		return false;
	}

	$data = gmw_get_addon_data( $addon );

	if ( ! isset( $data['slug'], $data['name'] ) || $addon !== $data['slug'] ) {
		return false;
	}

	$folder  = ! empty( $data['templates_folder'] ) ? $data['templates_folder'] : $data['slug'];
	$uploads = wp_get_upload_dir();

	if ( ! is_string( $folder ) || ! preg_match( '/\A[a-zA-Z0-9_-]+\z/', $folder ) || ! empty( $uploads['error'] ) || empty( $uploads['basedir'] ) ) {
		return false;
	}

	$parts = [
		'geo-my-wp',
		$folder,
		'map-icons',
	];
	$path  = untrailingslashit( $uploads['basedir'] );

	foreach ( $parts as $part ) {
		$path .= '/' . $part;

		if ( is_link( $path ) || ( file_exists( $path ) && ! is_dir( $path ) ) ) {
			return false;
		}
	}

	$subdir = '/' . implode( '/', $parts );

	return [
		'addon'  => $data,
		'path'   => $path,
		'url'    => untrailingslashit( $uploads['baseurl'] ) . $subdir,
		'subdir' => $subdir,
	];
}

/**
 * Get the image types supported by the icon manager.
 *
 * @since 4.5.5.8
 *
 * @return array
 */
function gmw_map_icon_mime_types() {

	return [
		'jpg|jpeg|jpe' => 'image/jpeg',
		'gif'          => 'image/gif',
		'png'          => 'image/png',
		'svg'          => 'image/svg+xml',
	];
}

/**
 * List the regular icon files available to both the renderer and deletion handler.
 *
 * @since 4.5.5.8
 *
 * @param string $directory Validated icon directory.
 *
 * @return array Absolute paths keyed by exact file name.
 */
function gmw_list_map_icons( $directory ) {

	if ( ! is_dir( $directory ) || ! is_readable( $directory ) || is_link( $directory ) ) {
		return [];
	}

	$icons = [];
	$mimes = gmw_map_icon_mime_types();
	$names = scandir( $directory );

	if ( false === $names ) {
		return [];
	}

	foreach ( $names as $name ) {
		$path = $directory . '/' . $name;
		$type = wp_check_filetype( $name, $mimes );

		if ( '.' !== $name[0] && $type['type'] && ! is_link( $path ) && is_file( $path ) ) {
			$icons[ $name ] = $path;
		}
	}

	return $icons;
}

/**
 * Generate a map icons section for one active locator.
 *
 * @since 4.0
 *
 * @param string $addon Locator identifier.
 *
 * @return void
 */
function gmw_tools_generate_map_icon_section( $addon ) {

	$target = gmw_get_map_icon_target( $addon );

	if ( ! $target ) {
		return;
	}

	$addon_data = $target['addon'];
	$map_icons  = gmw_list_map_icons( $target['path'] );
	$form_url   = admin_url( 'admin.php?page=gmw-tools&tab=map_icons' );
	?>
	<div class="gmw-settings-panel gmw-tools-map-icons-panel <?php echo esc_attr( $addon_data['slug'] ); ?>-map-icons">

		<fieldset>

			<legend class="gmw-settings-panel-title">
				<?php
				$title = sprintf(
					/* translators: %s: addon name. */
					__( '%s Map Icons', 'geo-my-wp' ),
					$addon_data['name']
				);
				echo esc_html( $title );
				?>
			</legend>

			<div class="gmw-settings-panel-content">

				<div class="gmw-settings-panel-field">

					<?php if ( ! empty( $map_icons ) ) { ?>

						<form style="padding-bottom: 15px;border-bottom: 1px solid #ededed;margin-bottom: 30px;" method="post"
							enctype="multipart/form-data"
							action="<?php echo esc_url( $form_url ); ?>">

							<h3>
								<?php esc_html_e( 'Map Icons', 'geo-my-wp' ); ?>
							</h3>

							<div class="gmw-map-icons-list-wrapper"
								style="border: 1px solid #ededed;padding:5px 0px;border-radius: 5px;height: 300px;overflow-x:hidden;overflow-y: scroll;box-sizing: border-box;">
								<?php

								foreach ( array_keys( $map_icons ) as $file_name ) {

									echo '<p style="border-bottom: 1px solid #ededed;padding:10px 20px;margin:0;">';
									echo '<label style="display: flex;align-items: center;gap: 0.5rem;">';
									echo '<input type="checkbox" name="map_icons[]" value="' . esc_attr( $file_name ) . '" />'; // WPCS: XSS ok.
									echo '<img style="height: 25px;width: auto;" src="' . esc_url( $target['url'] . '/' . rawurlencode( $file_name ) ) . '" />';
									echo '<span>' . esc_html( $file_name ) . '</span>';
									echo '</label>';
									echo '</p>';
								}

								?>
							</div>

							<div style="margin-top:2rem;">

								<h3>
									<?php esc_html_e( 'Delete Map Icons', 'geo-my-wp' ); ?>
								</h3>

								<p class="gmw-settings-panel-description">
									<?php esc_html_e( 'Select the icons that you would like to delete then click the "Delete Icons" button.', 'geo-my-wp' ); ?>
								</p>
							</div>

							<p><input type="submit" class="gmw-delete-icons-button gmw-settings-action-button button-primary"
									value="<?php esc_attr_e( 'Delete Icons', 'geo-my-wp' ); ?>"></p>
							<input type="hidden" name="gmw_action" value="map_icons_delete" />
							<input type="hidden" name="map_icons_addon" value="<?php echo esc_attr( $addon_data['slug'] ); ?>">

							<?php wp_nonce_field( 'gmw_map_icons_delete_nonce', 'gmw_map_icons_delete_nonce' ); ?>
						</form>

					<?php } ?>

					<form method="post" enctype="multipart/form-data"
						action="<?php echo esc_url( $form_url ); ?>">

						<h3>
							<?php esc_html_e( 'Upload Map Icons', 'geo-my-wp' ); ?>
						</h3>

						<div class="gmw-settings-panel-description">
							<?php esc_html_e( 'Select the map icons that you wish to upload then click the "Upload Icons" button.', 'geo-my-wp' ); ?>
						</div>

						<p><input multiple type="file" name="map_icons[]" required></p>
						<p><input type="submit" class="gmw-settings-action-button button-primary"
								value="<?php esc_attr_e( 'Upload Icons', 'geo-my-wp' ); ?>"></p>

						<input type="hidden" name="gmw_action" value="map_icons_upload" />
						<input type="hidden" name="map_icons_addon" value="<?php echo esc_attr( $addon_data['slug'] ); ?>">

						<?php wp_nonce_field( 'gmw_map_icons_upload_nonce', 'gmw_map_icons_upload_nonce' ); ?>
					</form>
				</div>
			</div>
		</fieldset>
	</div>
	<?php
}

/**
 * Output the map icons tab.
 *
 * @since 4.0
 *
 * @author Eyal Fitoussi
 */
function gmw_output_map_icons_tab() {

	if ( ! gmw_can_manage_map_icons() ) {
		return;
	}

	do_action( 'gmw_map_icons_tab_top' );
	?>
	<div class="gmw-admin-notice-box" style="grid-column: span 2;">
		<?php esc_html_e( 'Use this page to upload custom map icons that will be used instead of the core map icons provided with the plugin.', 'geo-my-wp' ); ?>
	</div>

	<?php

	foreach ( gmw_map_icon_locators() as $addon ) {
		gmw_tools_generate_map_icon_section( $addon );
	}

	do_action( 'gmw_map_icons_tab_bottom' );
	?>
	<script>
		jQuery(document).ready(function ($) {

			$('.gmw-delete-icons-button').click(function () {

				if (!jQuery(this).closest('form').find('.gmw-map-icons-list-wrapper input').is(':checked')) {

					alert("<?php echo esc_js( __( 'You need to check at least one map icon that you would like to delete.', 'geo-my-wp' ) ); ?>");
					return false;
				} else {
					return confirm("<?php echo esc_js( __( 'This action cannot be undone. Would you like to proceed?', 'geo-my-wp' ) ); ?>");
				}
			});
		});
	</script>
	<?php
}
add_action( 'gmw_tools_map_icons_tab', 'gmw_output_map_icons_tab' );

/**
 * Verify an icon request before looking at files.
 *
 * @since 4.5.5.8
 *
 * @param string $action Expected icon action.
 *
 * @return array|false Validated target or false for an unrelated request.
 */
function gmw_verify_map_icon_request( $action ) {

	if ( ! gmw_can_manage_map_icons() ) {
		wp_die( esc_html__( 'You are not allowed to manage map icons.', 'geo-my-wp' ), 403 );
	}

	if ( ! isset( $_SERVER['REQUEST_METHOD'], $_POST['gmw_action'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] || $action !== $_POST['gmw_action'] ) {
		return false;
	}

	$nonce = 'gmw_' . $action . '_nonce';

	if (
		! isset( $_POST[ $nonce ] )
		|| ! is_string( $_POST[ $nonce ] )
		|| ! wp_verify_nonce( wp_unslash( $_POST[ $nonce ] ), $nonce ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verify the exact token.
	) {
		wp_die( esc_html__( 'The map icon request could not be verified.', 'geo-my-wp' ), 403 );
	}

	$addon  = isset( $_POST['map_icons_addon'] ) ? wp_unslash( $_POST['map_icons_addon'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Must match a registered, active locator exactly.
	$target = gmw_get_map_icon_target( $addon );

	if ( ! $target ) {
		wp_die( esc_html__( 'The selected locator or its map icon folder is unavailable.', 'geo-my-wp' ), 400 );
	}

	return $target;
}

/**
 * Modify the upload directory for map icons.
 *
 * @since 4.4.0.3
 *
 * @param array $dir WordPress upload directory information.
 *
 * @return array
 */
function gmw_modify_map_icons_upload_dir( $dir ) {

	global $gmw_custom_dirname;

	$dir['path']   = untrailingslashit( $dir['basedir'] ) . $gmw_custom_dirname;
	$dir['url']    = untrailingslashit( $dir['baseurl'] ) . $gmw_custom_dirname;
	$dir['subdir'] = $gmw_custom_dirname;

	return $dir;
}

/**
 * Validate the entire batch before moving the first file.
 *
 * @since 4.5.5.8
 *
 * @param array $uploads Multiple file upload from PHP.
 *
 * @return array Valid uploads, or an empty list for an invalid batch.
 */
function gmw_prepare_map_icon_uploads( $uploads ) {

	if ( ! is_array( $uploads ) || empty( $uploads['name'] ) || ! is_array( $uploads['name'] ) ) {
		return [];
	}

	$files  = [];
	$mimes  = gmw_map_icon_mime_types();
	$fields = [
		'name',
		'type',
		'tmp_name',
		'error',
		'size',
	];

	foreach ( $fields as $field ) {

		if ( ! isset( $uploads[ $field ] ) || ! is_array( $uploads[ $field ] ) || array_keys( $uploads['name'] ) !== array_keys( $uploads[ $field ] ) ) {
			return [];
		}
	}

	foreach ( $uploads['name'] as $index => $name ) {
		$tmp = $uploads['tmp_name'][ $index ];

		if (
			UPLOAD_ERR_OK !== $uploads['error'][ $index ]
			|| ! is_string( $uploads['type'][ $index ] )
			|| ! is_int( $uploads['size'][ $index ] ) || $uploads['size'][ $index ] <= 0
			|| ! is_string( $name ) || '' === $name || wp_basename( $name ) !== $name
			|| ! is_string( $tmp ) || ! is_uploaded_file( $tmp )
		) {
			return [];
		}

		$name    = sanitize_file_name( $name );
		$icon    = wp_check_filetype( $name, $mimes );
		$allowed = wp_check_filetype( $name );

		if ( ! $icon['type'] || $allowed['type'] !== $icon['type'] ) {
			return [];
		}

		// SVG remains subject to the site's upload policy and any installed sanitization filters.
		if ( 'image/svg+xml' === $icon['type'] ) {
			$actual = function_exists( 'mime_content_type' ) ? mime_content_type( $tmp ) : false;
		} else {
			$actual = wp_get_image_mime( $tmp );
		}

		if ( $actual !== $icon['type'] ) {
			return [];
		}

		$files[] = [
			'name'     => $name,
			'type'     => $actual,
			'tmp_name' => $tmp,
			'error'    => UPLOAD_ERR_OK,
			'size'     => $uploads['size'][ $index ],
		];
	}

	return $files;
}

/**
 * Upload map icons.
 *
 * @since 4.0
 *
 * @return void
 */
function gmw_map_icons_upload() {

	global $gmw_custom_dirname;

	$target = gmw_verify_map_icon_request( 'map_icons_upload' );

	if ( ! $target ) {
		return;
	}

	$files = gmw_prepare_map_icon_uploads( $_FILES['map_icons'] ?? [] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verified above. The helper validates PHP upload data and sanitizes each filename.

	if ( ! $files ) {
		wp_die( esc_html__( 'Select valid map icon images allowed by this site.', 'geo-my-wp' ), 400 );
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';

	$previous           = $gmw_custom_dirname ?? null;
	$gmw_custom_dirname = $target['subdir'];
	$completed          = 0;

	add_filter( 'upload_dir', 'gmw_modify_map_icons_upload_dir' );

	try {

		foreach ( $files as $file ) {
			$result = wp_handle_upload( $file, [ 'test_form' => false ] );

			if (
				! empty( $result['error'] ) || empty( $result['file'] )
				|| wp_normalize_path( dirname( $result['file'] ) ) !== wp_normalize_path( $target['path'] )
				|| is_link( $result['file'] ) || ! is_file( $result['file'] )
			) {
				break;
			}

			++$completed;
		}
	} finally {
		remove_filter( 'upload_dir', 'gmw_modify_map_icons_upload_dir' );
		$gmw_custom_dirname = $previous;
	}

	gmw_finish_map_icon_request( $completed, count( $files ) );
}
add_action( 'gmw_map_icons_upload', 'gmw_map_icons_upload' );

/**
 * Delete only files present in the selected locator's current icon list.
 *
 * @since 4.0
 *
 * @return void
 */
function gmw_map_icons_delete() {

	$target = gmw_verify_map_icon_request( 'map_icons_delete' );

	if ( ! $target ) {
		return;
	}

	$names = isset( $_POST['map_icons'] ) ? wp_unslash( $_POST['map_icons'] ) : []; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verified above and matched to exact server-side names below.

	if ( empty( $names ) || ! is_array( $names ) ) {
		wp_die( esc_html__( 'Select at least one map icon to delete.', 'geo-my-wp' ), 400 );
	}

	$available = gmw_list_map_icons( $target['path'] );
	$selected  = [];

	foreach ( $names as $name ) {

		if ( ! is_string( $name ) || ! isset( $available[ $name ] ) || isset( $selected[ $name ] ) ) {
			wp_die( esc_html__( 'The map icon selection is invalid. Refresh the page and try again.', 'geo-my-wp' ), 400 );
		}

		$selected[ $name ] = $available[ $name ];
	}

	$completed = 0;

	foreach ( $selected as $path ) {

		if ( is_link( $path ) || ! wp_delete_file_from_directory( $path, $target['path'] ) || file_exists( $path ) ) {
			break;
		}

		++$completed;
	}

	gmw_finish_map_icon_request( $completed, count( $selected ) );
}
add_action( 'gmw_map_icons_delete', 'gmw_map_icons_delete' );

/**
 * Refresh changed icons and redirect only after a successful batch.
 *
 * @since 4.5.5.8
 *
 * @param int $completed Number of files changed.
 * @param int $total     Number of requested changes.
 *
 * @return void
 */
function gmw_finish_map_icon_request( $completed, $total ) {

	if ( $completed && function_exists( 'gmw_ps_collect_icons' ) ) {
		gmw_ps_collect_icons();
	}

	if ( $completed !== $total ) {
		wp_die( esc_html__( 'Some map icons could not be updated. Refresh the page to check which changes were applied.', 'geo-my-wp' ), 500 );
	}

	$page = 'admin.php?page=gmw-tools&tab=map_icons&gmw_notice=&gmw_notice_status=updated';

	wp_safe_redirect( admin_url( $page ) );

	exit;
}
