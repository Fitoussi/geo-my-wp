<?php
/**
 * GEO my WP Geocoders Cache tools tab.
 *
 * @since  4.1
 *
 * @author Eyal Fitoussi
 *
 * @package geo-my-wp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * GEO my WP Cache tab output.
 *
 * @access public
 *
 * @since 4.1
 *
 * @author Eyal Fitoussi
 */
function gmw_output_internal_cache_tab() {

	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	?>

	<?php do_action( 'gmw_internal_cache_tab_top' ); ?>

	<div class="gmw-settings-panel gmw-enable-internal-cache-panel">

		<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=gmw-tools&tab=internal_cache' ) ); ?>">

			<fieldset>

				<legend class="gmw-settings-panel-title"><?php esc_html_e( 'GEO my WP Internal Cache Status', 'geo-my-wp' ); ?></legend>

				<div class="gmw-settings-panel-content">

					<!--<div class="gmw-settings-panel-description">
						<?php esc_html_e( 'Check this checkbox to enable the internal cache of GEO my WP.', 'geo-my-wp' ); ?>
					</div> -->

					<div class="gmw-settings-panel-field">

						<div class="gmw-settings-panel-checkboxes">

							<label>

								<?php $cache_status = get_option( 'gmw_internal_cache_status' ); ?>

								<span style="margin:0;font-size:14px;font-weight:bold;">
									<?php esc_attr_e( 'Cache Status:', 'geo-my-wp' ); ?>
								</span>

								<?php if ( ! empty( $cache_status ) ) { ?>

									<span style="margin:0;font-size:14px;color:green" class="gmw-icon-ok">
										<?php esc_attr_e( 'Enabled', 'geo-my-wp' ); ?>
									</span>

									<br />
									<?php
									submit_button(
										esc_html__( 'Disable Cache', 'geo-my-wp' ),
										'gmw-settings-action-button button-secondary',
										'submit',
										false,
									);
									?>
									<input type="hidden" name="cache_action" value="disable" />

								<?php } else { ?>

									<span style="margin:0;font-size:14px;color:red" class="gmw-icon-cancel">
										<?php esc_attr_e( 'Disabled', 'geo-my-wp' ); ?>
									</span>

									<input type="hidden" name="cache_action" value="enable" />

									<br />
									<?php
									submit_button(
										esc_html__( 'Enable Cache', 'geo-my-wp' ),
										'gmw-settings-action-button button-primary',
										'submit',
										false,
									);
									?>
								<?php } ?>

							</label>

						</div>

						<input type="hidden" name="gmw_action" value="update_cache_status" />

						<?php wp_nonce_field( 'gmw_update_cache_status_nonce', 'gmw_update_cache_status_nonce' ); ?>

					</div>
				</div>
			</fieldset>
		</form>

	</div>

	<div class="gmw-settings-panel gmw-clear-internal-cache-panel">

		<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=gmw-tools&tab=internal_cache' ) ); ?>">

			<fieldset>

				<legend class="gmw-settings-panel-title"><?php esc_html_e( 'Clear Internal Cache', 'geo-my-wp' ); ?></legend>

				<div class="gmw-settings-panel-content">

					<div class="gmw-settings-panel-description">
						<?php esc_html_e( 'Check the cache items that you would like to clear.', 'geo-my-wp' ); ?>
					</div>

					<div class="gmw-settings-panel-field">

						<?php $count = gmw_get_cache_count(); ?>

						<div class="gmw-settings-panel-checkboxes">

							<input type="hidden" name="gmw_action" value="clear_cache" />

							<label>
								<input type="checkbox" class="gmw-cache-item" name="cache_items[]" value="search_queries" />
								<?php
								/* translators: %s: Number of cached search queries. */
								printf( esc_html__( 'Search queries ( %s entries )', 'geo-my-wp' ), esc_html( $count['search_queries'] ) );
								?>
							</label>

							<label>
								<input type="checkbox" class="gmw-cache-item" name="cache_items[]" value="geocoded_data" />
								<?php
								/* translators: %s: Number of cached geocoding results. */
								printf( esc_html__( 'Geocoded data ( %s entries )', 'geo-my-wp' ), esc_html( $count['geocoded_data'] ) );
								?>
							</label>

						</div>

						<?php
						submit_button(
							esc_html__( 'Clear Cache', 'geo-my-wp' ),
							'gmw-settings-action-button button-primary',
							'submit',
							false,
							array(
								'onclick' => "if ( !jQuery('.gmw-cache-item').is(':checked') ) { alert('You must check at least one cache item that you would like to clear.'); return false; }",
							)
						);
						?>
						<?php wp_nonce_field( 'gmw_clear_cache_nonce', 'gmw_clear_cache_nonce' ); ?>

						<!-- <input type="submit" class="button-secondary" value="<?php esc_attr_e( 'Clear cache', 'geo-my-wp' ); ?>" /> -->

						<?php if ( ! empty( $_GET['gmw_notice'] ) && ! empty( $_GET['count'] ) && 'transients_deleted' === $_GET['gmw_notice'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended, CSRF ok. ?>
							<p style="color: green;"><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['count'] ) ) ); ?> <?php echo esc_html__( 'transients deleted', 'geo-my-wp' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, CSRF ok. ?></p>
						<?php } ?>

					</div>
				</div>
			</fieldset>
		</form>
	</div>

	<?php do_action( 'gmw_internal_cache_tab_bottom' ); ?>
	<?php
}
add_action( 'gmw_tools_internal_cache_tab', 'gmw_output_internal_cache_tab' );

/**
 * Update cache status.
 *
 * @since 4.1
 */
function gmw_update_cache_status() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to manage the cache.', 'geo-my-wp' ), 403 );
	}

	if ( ! isset( $_SERVER['REQUEST_METHOD'], $_POST['gmw_action'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] || 'update_cache_status' !== $_POST['gmw_action'] ) {
		return;
	}

	if (
		! isset( $_POST['gmw_update_cache_status_nonce'] )
		|| ! is_string( $_POST['gmw_update_cache_status_nonce'] )
		|| ! wp_verify_nonce( wp_unslash( $_POST['gmw_update_cache_status_nonce'] ), 'gmw_update_cache_status_nonce' ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verify the exact token without normalizing invalid input.
	) {
		wp_die( esc_html__( 'The cache request could not be verified.', 'geo-my-wp' ), 403 );
	}

	if ( ! isset( $_POST['cache_action'] ) || ( 'enable' !== $_POST['cache_action'] && 'disable' !== $_POST['cache_action'] ) ) {
		wp_die( esc_html__( 'Select a valid cache action.', 'geo-my-wp' ), 400 );
	}

	update_option( 'gmw_internal_cache_status', 'enable' === $_POST['cache_action'] ? 1 : 0 );

	$page = 'admin.php?page=gmw-tools&tab=internal_cache&gmw_notice=&gmw_notice_status=updated';

	wp_safe_redirect( admin_url( $page ) );

	exit;
}
add_action( 'gmw_update_cache_status', 'gmw_update_cache_status' );

/**
 * Clear GEO my WP cache ( transients )
 *
 * @since 4.1
 */
function gmw_clear_cache() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to manage the cache.', 'geo-my-wp' ), 403 );
	}

	if ( ! isset( $_SERVER['REQUEST_METHOD'], $_POST['gmw_action'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] || 'clear_cache' !== $_POST['gmw_action'] ) {
		return;
	}

	if (
		! isset( $_POST['gmw_clear_cache_nonce'] )
		|| ! is_string( $_POST['gmw_clear_cache_nonce'] )
		|| ! wp_verify_nonce( wp_unslash( $_POST['gmw_clear_cache_nonce'] ), 'gmw_clear_cache_nonce' ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verify the exact token without normalizing invalid input.
	) {
		wp_die( esc_html__( 'The cache request could not be verified.', 'geo-my-wp' ), 403 );
	}

	if ( empty( $_POST['cache_items'] ) || ! is_array( $_POST['cache_items'] ) ) {
		wp_die( esc_html__( 'You must check at least one cache item that you would like to clear.', 'geo-my-wp' ), 400 );
	}

	$items   = wp_unslash( $_POST['cache_items'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only exact cache group names are accepted below.
	$allowed = [
		'search_queries',
		'geocoded_data',
	];

	foreach ( $items as $item ) {

		if ( ! in_array( $item, $allowed, true ) ) {
			wp_die( esc_html__( 'Select valid cache items to clear.', 'geo-my-wp' ), 400 );
		}
	}

	if ( count( $items ) !== count( array_unique( $items ) ) ) {
		wp_die( esc_html__( 'Select each cache item only once.', 'geo-my-wp' ), 400 );
	}

	$count = gmw_delete_transients( $items );

	if ( false === $count ) {
		wp_die( esc_html__( 'The selected cache items could not be cleared.', 'geo-my-wp' ) );
	}

	$page = 'admin.php?page=gmw-tools&tab=internal_cache&gmw_notice=transients_deleted&count=' . $count . '&gmw_notice_status=updated';

	wp_safe_redirect( admin_url( $page ) );

	exit;
}
add_action( 'gmw_clear_cache', 'gmw_clear_cache' );

/**
 * Get cache items count.
 *
 * @since 4.1
 *
 * @return array
 */
function gmw_get_cache_count() {

	global $wpdb;

	$queries = $wpdb->get_col(
		"SELECT COUNT(*)
		FROM $wpdb->options
		WHERE option_name LIKE '\_transient\_gmw%'
		AND option_name NOT LIKE '\_transient\_gmw\_geocoded%'
		AND option_name NOT LIKE '\_transient\_gmw\_verify\_license\_keys%'
		AND option_name NOT LIKE '\_transient\_gmw\_extensions\_feed%'",
		0
	); // WPCS: db call ok, cache ok.

	$geocoded = $wpdb->get_col(
		"SELECT COUNT(*)
		FROM $wpdb->options
		WHERE option_name LIKE '\_transient\_gmw\_geocoded%'",
		0
	); // WPCS: db call ok, cache ok.

	return array(
		'search_queries' => $queries[0],
		'geocoded_data'  => $geocoded[0],
	);
}

/**
 * Delete the selected cache groups and their expiration records.
 *
 * @since 4.1
 *
 * @param string[] $items Cache groups selected on the Tools screen.
 *
 * @return int|false Deleted row count, or false for an invalid selection or query failure.
 */
function gmw_delete_transients( $items ) {

	global $wpdb;

	if ( empty( $items ) || ! is_array( $items ) ) {
		return false;
	}

	$clear_queries  = in_array( 'search_queries', $items, true );
	$clear_geocoded = in_array( 'geocoded_data', $items, true );

	if ( count( $items ) !== (int) $clear_queries + (int) $clear_geocoded ) {
		return false;
	}

	// Include both cache groups by default and narrow the selection for a single group.
	$prefix = $clear_queries ? 'gmw' : 'gmw_geocoded';

	// Delete values and expiration records together, preserving license and extension data.
	return $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bulk deletion of transient rows is the cache invalidation.
		$wpdb->prepare(
			"DELETE FROM $wpdb->options
			WHERE ( option_name LIKE %s OR option_name LIKE %s )
			AND ( %d = 1 OR ( option_name NOT LIKE %s AND option_name NOT LIKE %s ) )
			AND option_name NOT LIKE %s
			AND option_name NOT LIKE %s
			AND option_name NOT LIKE %s
			AND option_name NOT LIKE %s",
			$wpdb->esc_like( '_transient_' . $prefix ) . '%',
			$wpdb->esc_like( '_transient_timeout_' . $prefix ) . '%',
			(int) $clear_geocoded,
			$wpdb->esc_like( '_transient_gmw_geocoded' ) . '%',
			$wpdb->esc_like( '_transient_timeout_gmw_geocoded' ) . '%',
			$wpdb->esc_like( '_transient_gmw_verify_license_keys' ) . '%',
			$wpdb->esc_like( '_transient_timeout_gmw_verify_license_keys' ) . '%',
			$wpdb->esc_like( '_transient_gmw_extensions_feed' ) . '%',
			$wpdb->esc_like( '_transient_timeout_gmw_extensions_feed' ) . '%'
		)
	);
}
