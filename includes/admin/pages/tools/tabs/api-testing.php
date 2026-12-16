<?php
/**
 * GEO my WP Geocoders testing tools tab.
 *
 * @since  3.2
 *
 * @author Eyal Fitoussi
 *
 * @package geo-my-wp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * API Testing tab output.
 *
 * @access public
 *
 * @since 3.2
 *
 * @author Eyal Fitoussi
 */
function gmw_output_api_testing_tab() {

	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	?>
	<?php do_action( 'gmw_geocoders_testing_tab_top' ); ?>

	<?php gmw_google_server_key_test(); ?>

	<div class="gmw-settings-panel gmw-tools-api-testing-panel">

		<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=gmw-tools&tab=api_testing' ) ); ?>">

			<fieldset>

				<legend class="gmw-settings-panel-title"><?php esc_html_e( 'Google Maps Server API Key Test', 'geo-my-wp' ); ?></legend>

				<div class="gmw-settings-panel-content">

					<div class="gmw-settings-panel-description">
						<?php esc_html_e( 'To test your Google Maps server API key, the plugin will try to geocode a default address and will return a success or failed message.', 'geo-my-wp' ); ?>
					</div>

					<div class="gmw-settings-panel-field">
						<input type="submit" class="gmw-settings-action-button button-primary" value="<?php esc_attr_e( 'Test Google Maps Server API Key', 'geo-my-wp' ); ?>" />
						<input type="hidden" name="gmw_action" value="google_server_key_test" />
					</div>

				</div>
			</fieldset>

			<?php wp_nonce_field( 'gmw_google_server_key_test_nonce', 'gmw_google_server_key_test_nonce' ); ?>
		</form>
	</div>

	<?php do_action( 'gmw_geocoders_testing_tab_bottom' ); ?>

	<?php
}
add_action( 'gmw_tools_api_testing_tab', 'gmw_output_api_testing_tab' );

/**
 * Test the Google server API key when the diagnostics tab is displayed.
 *
 * @since 3.2
 */
function gmw_google_server_key_test() {

	if ( ! gmw_verify_google_server_key_test_nonce() ) {
		return;
	}

	$geocoder = new GMW_Google_Maps_Geocoder();
	$result   = $geocoder->geocode( 'Manhattan New York US', [], true );

	if ( ! is_array( $result ) || ! isset( $result['lat'], $result['lng'] ) || isset( $result['error'] ) ) {

		// Provider and transport error text can include request details. Display only known statuses.
		$status   = is_array( $result ) ? ( $result['error'] ?? '' ) : '';
		$messages = [
			'REQUEST_DENIED'   => __( 'Check your server API key, its restrictions and access to the Geocoding API.', 'geo-my-wp' ),
			'OVER_DAILY_LIMIT' => __( 'Check your API key, billing settings and daily usage limit.', 'geo-my-wp' ),
			'OVER_QUERY_LIMIT' => __( 'Check your Geocoding API quota and try again later.', 'geo-my-wp' ),
			'INVALID_REQUEST'  => __( 'Google could not process the test request.', 'geo-my-wp' ),
			'ZERO_RESULTS'     => __( 'Google could not find the test address.', 'geo-my-wp' ),
			'UNKNOWN_ERROR'    => __( 'Google encountered a temporary error. Try again later.', 'geo-my-wp' ),
		];

		if ( is_string( $status ) && isset( $messages[ $status ] ) ) {
			$message = $status . ' — ' . $messages[ $status ];
		} else {
			$message = __( 'The server could not verify the API key. Check the connection to Google and try again.', 'geo-my-wp' );
		}

		?>
		<div class="gmw-settings-panel gmw-admin-notice-box gmw-admin-notice-error">
			<h3 class="gmw-admin-notice-title"><?php esc_attr_e( 'Geocoder Failed!', 'geo-my-wp' ); ?></h3>
			<div class="gmw-admin-notice-content">
				<div class="gmw-admin-notice-description">
					<?php echo esc_html( $message ); ?>
				</div>
			</div>
		</div>

		<?php

	} else {
		?>
		<div class=" gmw-settings-panel gmw-admin-notice-box gmw-admin-notice-success">
			<h3 class="gmw-admin-notice-title"><?php esc_html_e( 'Geocoder success!', 'geo-my-wp' ); ?></h3>
			<div class="gmw-admin-notice-content">
				<div class="gmw-admin-notice-description">
					<?php esc_html_e( 'Your Google Maps server API key appears to be working properly.', 'geo-my-wp' ); ?>
				</div>
			</div>
		</div>
		<?php
	}
}

/**
 * Verify the server key test for both the action hook and the tab renderer.
 *
 * @since 3.2
 *
 * @return bool Whether this request should run the test.
 */
function gmw_verify_google_server_key_test_nonce() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to test the server API key.', 'geo-my-wp' ), 403 );
	}

	if ( ! isset( $_SERVER['REQUEST_METHOD'], $_POST['gmw_action'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] || 'google_server_key_test' !== $_POST['gmw_action'] ) {
		return false;
	}

	if (
		! isset( $_POST['gmw_google_server_key_test_nonce'] )
		|| ! is_string( $_POST['gmw_google_server_key_test_nonce'] )
		|| ! wp_verify_nonce( wp_unslash( $_POST['gmw_google_server_key_test_nonce'] ), 'gmw_google_server_key_test_nonce' ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verify the exact token without normalizing invalid input.
	) {
		wp_die( esc_html__( 'The server API key test could not be verified.', 'geo-my-wp' ), 403 );
	}

	return true;
}
add_action( 'gmw_google_server_key_test', 'gmw_verify_google_server_key_test_nonce' );
