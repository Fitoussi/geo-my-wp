<?php
/**
 * GEO my WP System Info page.
 *
 * @since 2.5
 *
 * @author Eyal Fitoussi
 * @package geo-my-wp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Display and download the System Info report.
 *
 * Originally developed for System Snapshot Report by Reaktiv Studios.
 * Modified by Eyal Fitoussi for GEO my WP.
 *
 * @since 3.0
 */
class GMW_System_Info {

	/**
	 * Register the existing download action.
	 */
	public function __construct() {
		add_action( 'gmw_download_system_info', [ $this, 'generate_system_info_file' ] );
		add_filter( 'gmw_localize_options', [ $this, 'filter_script_settings' ] );
	}

	/**
	 * Keep unrelated settings out of the shared script on the System Info tab.
	 *
	 * @since 4.5.5.8
	 *
	 * @param array $options Values prepared for the core script.
	 * @return array
	 */
	public function filter_script_settings( $options ) {

		if ( ! is_admin() || ! isset( $_GET['page'] ) || 'gmw-tools' !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only page selection.
			return $options;
		}

		$tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'system_info'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Match the Tools tab selection.

		if ( 'system_info' !== $tab ) {
			return $options;
		}

		// Core expects both groups even on pages without maps or geocoding.
		$general             = $options['settings']['general'] ?? [];
		$allowed             = [ 'country_code', 'language_code', 'smartbox_library' ];
		$options['settings'] = [
			'general' => [],
			'api'     => [],
		];

		foreach ( $allowed as $key ) {

			if ( isset( $general[ $key ] ) && is_string( $general[ $key ] ) ) {
				$options['settings']['general'][ $key ] = $general[ $key ];
			}
		}

		return $options;
	}

	/**
	 * Preserve the legacy conversion helper for existing callers.
	 *
	 * @param string $v Value with a size suffix.
	 * @return string|int|float
	 */
	public function num_convt( $v ) {
		$units = [ 'P', 'T', 'G', 'M', 'K' ];
		$value = substr( $v, 0, -1 );

		if ( in_array( strtoupper( substr( $v, -1 ) ), $units, true ) ) {
			$value *= 1024;
		}

		return $value;
	}

	/**
	 * Keep each diagnostic value on one line and skip unexpected data types.
	 *
	 * @param mixed $value Selected diagnostic value.
	 * @return string
	 */
	private function report_value( $value ) {

		if ( ! is_scalar( $value ) ) {
			return 'n/a';
		}

		$value = wp_strip_all_tags( (string) $value, true );

		return '' === $value ? 'n/a' : $value;
	}

	/**
	 * List only plugin names and versions, without paths or other metadata.
	 *
	 * @param array $plugins Plugin headers for one activation scope.
	 * @return string
	 */
	private function plugin_list( $plugins ) {
		$lines = [];

		foreach ( $plugins as $plugin ) {
			$lines[] = '- ' . $this->report_value( $plugin['Name'] ?? '' ) . ' ' . $this->report_value( $plugin['Version'] ?? '' );
		}

		return implode( "\n", $lines );
	}

	/**
	 * Build the same plain-text report for the screen and the download.
	 *
	 * @return string
	 */
	private function get_report() {
		global $wpdb;

		$theme      = wp_get_theme();
		$plugins    = get_plugins();
		$active     = array_intersect_key( $plugins, array_flip( (array) get_option( 'active_plugins', [] ) ) );
		$extensions = array_keys( (array) gmw_get_addons_status(), 'active', true );
		$configured = __( 'Configured', 'geo-my-wp' );
		$not_set    = __( 'Not configured', 'geo-my-wp' );
		$enabled    = __( 'Enabled', 'geo-my-wp' );
		$disabled   = __( 'Disabled', 'geo-my-wp' );
		$sections   = [
			'GEO my WP Data'    => [
				'Version'                => GMW_VERSION,
				'Database version'       => get_option( 'gmw_db_version' ),
				'Maps provider'          => gmw_get_option( 'api_providers', 'maps_provider' ),
				'Geocoding provider'     => gmw_get_option( 'api_providers', 'geocoding_provider' ),
				'Google browser API key' => gmw_get_option( 'api_providers', 'google_maps_client_side_api_key' ) ? $configured : $not_set,
				'Google server API key'  => gmw_get_option( 'api_providers', 'google_maps_server_side_api_key' ) ? $configured : $not_set,
				'Nominatim contact'      => gmw_get_option( 'api_providers', 'nominatim_email' ) ? $configured : $not_set,
				'Default region'         => gmw_get_option( 'general_settings', 'country_code' ),
				'Default language'       => gmw_get_option( 'general_settings', 'language_code' ),
				'Internal cache'         => get_option( 'gmw_internal_cache_status' ) ? $enabled : $disabled,
				'Active extensions'      => implode( ', ', $extensions ),
			],
			'WORDPRESS DATA'    => [
				'WP Version'      => get_bloginfo( 'version' ),
				'Multisite'       => is_multisite() ? $enabled : $disabled,
				'Active Theme'    => $theme->get( 'Name' ),
				'Theme Version'   => $theme->get( 'Version' ),
				'WP_DEBUG'        => WP_DEBUG ? $enabled : $disabled,
				'WP Memory Limit' => WP_MEMORY_LIMIT,
				'Show On Front'   => get_option( 'show_on_front' ),
				'Page On Front'   => absint( get_option( 'page_on_front' ) ),
				'Page For Posts'  => absint( get_option( 'page_for_posts' ) ),
			],
			'SERVER DATA'       => [
				'PHP Version'   => PHP_VERSION,
				'MySQL Version' => $wpdb->db_version(),
				'cURL'          => function_exists( 'curl_init' ) ? $enabled : $disabled,
				'OpenSSL'       => extension_loaded( 'openssl' ) ? $enabled : $disabled,
			],
			'PHP CONFIGURATION' => [
				'Memory Limit'   => ini_get( 'memory_limit' ),
				'Upload Max'     => ini_get( 'upload_max_filesize' ),
				'Post Max'       => ini_get( 'post_max_size' ),
				'Time Limit'     => ini_get( 'max_execution_time' ),
				'Max Input Vars' => ini_get( 'max_input_vars' ),
				'Display Errors' => ini_get( 'display_errors' ) ? $enabled : $disabled,
			],
		];
		$lines      = [ '### Begin System Info ###' ];

		foreach ( $sections as $heading => $fields ) {
			$lines[] = "\n** " . $heading . ' **';

			foreach ( $fields as $label => $value ) {
				$lines[] = $label . ': ' . $this->report_value( $value );
			}
		}

		$lines[] = "\n** Active Plugins **";
		$lines[] = $this->plugin_list( $active );

		if ( is_multisite() ) {
			$network = array_intersect_key( $plugins, (array) get_site_option( 'active_sitewide_plugins', [] ) );
			$lines[] = "\n** Network Active Plugins **";
			$lines[] = $this->plugin_list( $network );
		}

		$lines[] = "\n** Must-Use Plugins **";
		$lines[] = $this->plugin_list( get_mu_plugins() );
		$lines[] = "\n### End System Info ###";

		return implode( "\n", $lines );
	}

	/**
	 * Return the escaped report in the original read-only textarea.
	 *
	 * @return string
	 */
	public function get_data() {

		if ( ! current_user_can( 'manage_options' ) ) {
			return '';
		}

		return '<textarea readonly="readonly" id="gmw-system-info-content" name="gmw_system_info_content" style="width:100%;min-height:500px;">' . esc_textarea( $this->get_report() ) . '</textarea>';
	}

	/**
	 * Download a fresh report without trusting the submitted textarea.
	 *
	 * @return void
	 */
	public function generate_system_info_file() {

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to download system information.', 'geo-my-wp' ), 403 );
		}

		if ( ! isset( $_SERVER['REQUEST_METHOD'], $_POST['gmw_action'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] || 'download_system_info' !== $_POST['gmw_action'] ) {
			return;
		}

		if (
			! isset( $_POST['gmw_download_system_info_nonce'] )
			|| ! is_string( $_POST['gmw_download_system_info_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['gmw_download_system_info_nonce'] ) ), 'gmw_download_system_info_nonce' )
		) {
			wp_die( esc_html__( 'The download request could not be verified.', 'geo-my-wp' ), 403 );
		}

		$file   = sanitize_title_with_dashes( get_bloginfo( 'name' ), '', 'save' ) . '-gmw-system-info.txt';
		$stamp  = __( 'Report Generated: ', 'geo-my-wp' ) . gmdate( 'm-d-Y @ g:i:sa' ) . ' UTC';
		$report = $this->get_report();

		nocache_headers();
		send_nosniff_header();
		header( 'Content-Type: text/plain; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="' . $file . '"' );

		// Plain-text attachment. Report values are stripped of tags when collected.
		echo $stamp . "\n\n" . $report . "\n\n" . $stamp; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * Display the System Info tab.
	 *
	 * @return void
	 */
	public function output() {

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		?>
		<form action="" method="post">
			<input type="hidden" name="gmw_action" value="download_system_info">
			<?php wp_nonce_field( 'gmw_download_system_info_nonce', 'gmw_download_system_info_nonce' ); ?>
			<?php $this->buttons(); ?>
			<p><?php echo $this->get_data(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_data() escapes the textarea content. ?></p>
			<?php $this->buttons(); ?>
		</form>
		<script>
			jQuery( function( $ ) {
				$( '.gmw-copy-system-info-button' ).on( 'click', function() {
					$( '#gmw-system-info-content' ).focus().select();
					document.execCommand( 'copy' );
					alert( '<?php echo esc_js( __( 'Copied!', 'geo-my-wp' ) ); ?>' );
				} );
			} );
		</script>
		<?php
	}

	/**
	 * Render the actions above and below the report.
	 *
	 * @return void
	 */
	private function buttons() {
		?>
		<p>
			<input type="submit" value="<?php esc_attr_e( 'Download system info file', 'geo-my-wp' ); ?>" class="button button-primary gmw-system-info-download gmw-settings-action-button" name="gmw_system_info_download">
			<input type="button" value="<?php esc_attr_e( 'Copy to clipboard', 'geo-my-wp' ); ?>" class="gmw-copy-system-info-button button button-secondary gmw-settings-action-button">
		</p>
		<?php
	}
}
