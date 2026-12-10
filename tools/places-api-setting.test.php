<?php
/**
 * Standalone contracts for the Places preference and native settings lifecycle.
 *
 * Run with PHP 7.4+; option storage and unrelated activation services are isolated.
 * The actual settings, validation, save handler and activation tasks are executed.
 *
 * @package GeoMyWPTests
 */

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 'Run this test directly with PHP, outside WordPress.' );
}

define( 'ABSPATH', dirname( __DIR__ ) . '/' );

$places_test_options = [];
$places_test_writes  = [];
$places_test_checks  = 0;
$places_test_nonce   = [];

/**
 * Read isolated option storage.
 *
 * @param string $name Option name.
 * @param mixed  $default Default value.
 * @return mixed Stored value.
 */
function get_option( $name, $default = false ) {
	global $places_test_options;

	return array_key_exists( $name, $places_test_options ) ? $places_test_options[ $name ] : $default;
}

/**
 * Record isolated writes.
 *
 * @param string $name Option name.
 * @param mixed  $value Option value.
 * @return bool Whether the value changed.
 */
function update_option( $name, $value ) {
	global $places_test_options, $places_test_writes;
	$changed = ! array_key_exists( $name, $places_test_options ) || $places_test_options[ $name ] !== $value;

	$places_test_options[ $name ] = $value;
	$places_test_writes[]        = $name;

	return $changed;
}

/**
 * Retain unfiltered native definitions.
 *
 * @param string $name Hook name.
 * @param mixed  $value Filter value.
 * @return mixed Original value.
 */
function apply_filters( $name, $value ) {
	return $value;
}

/**
 * Isolate callbacks outside the native save contract under test.
 *
 * @param string $name Action name.
 * @param mixed  ...$args Action arguments.
 * @return void
 */
function do_action( $name, ...$args ) {}

/**
 * Retain translated source copy.
 *
 * @param string $text Source text.
 * @param string $domain Text domain.
 * @return string Source text.
 */
function __( $text, $domain = '' ) {
	return $text;
}

/**
 * Supply a fixed local site address.
 *
 * @param string $name Site-information field.
 * @return string Test value.
 */
function get_bloginfo( $name ) {
	return 'test@example.invalid';
}

/**
 * Supply local administration URLs without requests.
 *
 * @param string $path URL path.
 * @return string Local test URL.
 */
function admin_url( $path = '' ) {
	return 'https://example.invalid/wp-admin/' . $path;
}

/**
 * Read a native settings leaf.
 *
 * @param string $group Settings group.
 * @param string $name Leaf name.
 * @param mixed  $default Fallback value.
 * @return mixed Setting value.
 */
function gmw_get_option( $group, $name, $default = '' ) {
	$options = get_option( 'gmw_options', [] );

	return $options[ $group ][ $name ] ?? $default;
}

/**
 * Read all native options for the actual save handler.
 *
 * @return array Settings.
 */
function gmw_get_options_group() {
	return get_option( 'gmw_options', [] );
}

/**
 * Supply a deterministic page title.
 *
 * @param int $id Page identifier.
 * @return string Test title.
 */
function get_the_title( $id ) {
	return 'Test page';
}

/**
 * Isolate unrelated extension activation.
 *
 * @param string $addon Extension slug.
 * @param string $status Status value.
 * @return void
 */
function gmw_update_addon_status( $addon, $status ) {}

/**
 * Isolate unrelated cache invalidation.
 */
class GMW_Cache_Helper {

	/**
	 * Retain the activation boundary without site changes.
	 *
	 * @return void
	 */
	public static function flush_all() {}
}

/**
 * Record the actual save handler's nonce verification.
 *
 * @param string $action Nonce action.
 * @param string $name Nonce field name.
 * @return void
 */
function check_admin_referer( $action, $name ) {
	global $places_test_nonce;
	$places_test_nonce = [ $action, $name ];
}

/**
 * Retain values that contain no fixture slashes.
 *
 * @param mixed $value Submitted value.
 * @return mixed Submitted value.
 */
function wp_unslash( $value ) {
	return $value;
}

/**
 * Sanitize the fixture's scalar values.
 *
 * @param string $value Submitted scalar.
 * @return string Clean value.
 */
function sanitize_text_field( $value ) {
	return trim( strip_tags( (string) $value ) );
}

/**
 * Stop the real save handler after its write, before exit.
 *
 * @param string $url Redirect target.
 * @return void
 * @throws RuntimeException When the handler reaches its redirect.
 */
function wp_safe_redirect( $url ) {
	throw new RuntimeException( 'Saved settings redirect.' );
}

/**
 * Fail on unexpected deprecated-definition paths.
 *
 * @param string $message Error description.
 * @return void
 * @throws RuntimeException For an unexpected native error.
 */
function gmw_trigger_error( $message ) {
	throw new RuntimeException( $message );
}

require dirname( __DIR__ ) . '/includes/admin/pages/class-gmw-settings.php';
require dirname( __DIR__ ) . '/includes/class-gmw-installer.php';

/**
 * Exercise the native API settings tab without constructor hooks.
 */
class GMW_Places_Test_Settings extends GMW_Settings {

	/**
	 * Avoid registering administration hooks in the isolated runner.
	 */
	public function __construct() {}

	/**
	 * Select the native API tab.
	 *
	 * @return string Tab slug.
	 */
	public function get_current_tab() {
		return 'api_providers';
	}

	/**
	 * Select the same parent tab.
	 *
	 * @return string Parent slug.
	 */
	public function get_parent_tab() {
		return 'api_providers';
	}
}

/**
 * Assert an actual lifecycle contract.
 *
 * @param bool   $condition Expected condition.
 * @param string $message Failure description.
 * @return void
 * @throws RuntimeException For a failed contract.
 */
function places_test_check( $condition, $message ) {
	global $places_test_checks;
	++$places_test_checks;

	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

$key = 'google_maps_legacy_places';

// Fresh install follows the actual activation path and stays New by default.
GMW_Installer::activation_tasks();
places_test_check( '' === get_option( 'gmw_options' )['api_providers'][ $key ], 'Fresh activation must default to New.' );
places_test_check( 'US' === get_option( 'gmw_options' )['general_settings']['country_code'], 'Fresh native defaults were skipped.' );
update_option( 'gmw_version', '4.5.5.8' );
GMW_Installer::activation_tasks();
places_test_check( '' === get_option( 'gmw_options' )['api_providers'][ $key ], 'Reactivation changed the fresh-install preference.' );

$places_test_options = [ 'gmw_version' => '4.0' ];
GMW_Installer::activation_tasks();
places_test_check( 1 === get_option( 'gmw_options' )['api_providers'][ $key ], 'Existing version history must retain Legacy even without saved options.' );
places_test_check( 'US' === get_option( 'gmw_options' )['general_settings']['country_code'], 'Existing empty options must still receive native defaults.' );

$places_test_options = [ 'gmw_options' => [ 'general_settings' => [ 'custom' => 'keep' ] ] ];
GMW_Settings::maybe_preserve_legacy_places_api();
places_test_check( 1 === get_option( 'gmw_options' )['api_providers'][ $key ], 'Existing options without an API group must retain Legacy.' );
places_test_check( 'keep' === get_option( 'gmw_options' )['general_settings']['custom'], 'Migration overwrote another group.' );

$original = [
	'general_settings' => [ 'country_code' => 'GB', 'custom' => 'preserve' ],
	'api_providers'    => [ 'maps_provider' => 'google_maps', 'google_maps_client_side_api_key' => 'test-only-key', 'google_maps_legacy_marker' => '' ],
	'extension_data'   => [ 'nested' => [ 'keep' => true ] ],
];

foreach ( [ '', '4.0', '4.5.5.8' ] as $version ) {
	$places_test_options = [ 'gmw_options' => $original, 'gmw_version' => $version ];
	$places_test_writes  = [];
	GMW_Settings::maybe_preserve_legacy_places_api();
	$expected = $original;
	$expected['api_providers'][ $key ] = 1;
	places_test_check( $expected === get_option( 'gmw_options' ), 'Existing settings must change only the missing preference.' );
	places_test_check( [ 'gmw_options' ] === $places_test_writes, 'Migration must write exactly one option once.' );
	GMW_Settings::maybe_preserve_legacy_places_api();
	places_test_check( [ 'gmw_options' ] === $places_test_writes, 'Migration must be idempotent.' );
}

foreach ( [ '', 0, '0', false, 1, '1' ] as $choice ) {
	$places_test_options = [ 'gmw_options' => $original, 'gmw_version' => '4.0' ];
	$places_test_options['gmw_options']['api_providers'][ $key ] = $choice;
	$places_test_writes = [];
	GMW_Settings::maybe_preserve_legacy_places_api();
	places_test_check( $choice === get_option( 'gmw_options' )['api_providers'][ $key ], 'A saved checked or unchecked choice changed.' );
	places_test_check( [] === $places_test_writes, 'Existing preference must not be rewritten.' );
	GMW_Settings::setup_defaults();
	places_test_check( $choice === get_option( 'gmw_options' )['api_providers'][ $key ], 'Default fill overwrote a saved choice.' );
}

// Existing installations with no saved options still retain all activation defaults.
$places_test_options = [ 'gmw_version' => '4.0' ];
GMW_Installer::activation_tasks();
places_test_check( 1 === get_option( 'gmw_options' )['api_providers'][ $key ], 'Version-only upgrade must retain Legacy.' );
places_test_check( 'US' === get_option( 'gmw_options' )['general_settings']['country_code'], 'Version-only upgrade lost native defaults.' );

// Opening Settings before a version migration must not turn an old site into New.
$places_test_options = [ 'gmw_options' => $original, 'gmw_version' => '4.0' ];
GMW_Settings::setup_defaults();
places_test_check( 1 === get_option( 'gmw_options' )['api_providers'][ $key ], 'Settings-first upgrade must retain Legacy.' );
places_test_check( 'preserve' === get_option( 'gmw_options' )['general_settings']['custom'], 'Default fill lost an unrelated setting.' );

foreach ( [ 'invalid', [ 'api_providers' => 'invalid' ] ] as $invalid ) {
	$places_test_options = [ 'gmw_options' => $invalid, 'gmw_version' => '4.0' ];
	$places_test_writes = [];
	GMW_Settings::maybe_preserve_legacy_places_api();
	places_test_check( $invalid === get_option( 'gmw_options' ) && [] === $places_test_writes, 'Migration must not overwrite malformed storage.' );
}

$places_test_options = [ 'gmw_options' => $original, 'gmw_version' => '4.0' ];
$settings = new GMW_Places_Test_Settings();
$groups = $settings->settings_groups();
$field = $groups['api_providers']['fields']['google_maps_options']['fields'][ $key ];
places_test_check( 'checkbox' === $field['type'] && '' === $field['default'], 'Native checkbox/default contract changed.' );
places_test_check( 'Use Legacy Places API' === $field['label'], 'Native checkbox label is missing.' );

// Run the actual nonce/validation/update/redirect path for both checkbox states.
foreach ( [ true, false, true, false ] as $checked ) {
	$current = get_option( 'gmw_options' );
	$current['api_providers'][ $key ] = $checked ? 1 : '';
	$values = $current;

	if ( ! $checked ) {
		unset( $values['api_providers'][ $key ] );
	}

	$_POST = [ 'gmw_settings_save_nonce' => 'fixture', 'gmw_options' => $values ];
	$_SERVER['QUERY_STRING'] = 'page=gmw-settings&tab=api_providers';

	try {
		$settings->update_settings();
		throw new RuntimeException( 'The native handler did not redirect after saving.' );
	} catch ( RuntimeException $error ) {
		places_test_check( 'Saved settings redirect.' === $error->getMessage(), $error->getMessage() );
	}

	places_test_check( [ 'gmw_settings_save', 'gmw_settings_save_nonce' ] === $places_test_nonce, 'Save did not verify its existing nonce.' );
	places_test_check( ( $checked ? 1 : '' ) === get_option( 'gmw_options' )['api_providers'][ $key ], 'Checkbox did not save through native validation.' );
	places_test_check( $original['extension_data'] === get_option( 'gmw_options' )['extension_data'], 'Saving changed another settings group.' );
	GMW_Installer::activation_tasks();
	GMW_Settings::setup_defaults();
	places_test_check( ( $checked ? 1 : '' ) === get_option( 'gmw_options' )['api_providers'][ $key ], 'Upgrade/default fill changed the saved choice.' );
}

$_POST = [];
$places_test_writes = [];
places_test_check( false === $settings->update_settings(), 'Missing nonce must not enter the save handler.' );
places_test_check( [] === $places_test_writes, 'Missing nonce must not write settings.' );

echo 'PASS: ' . $places_test_checks . " Places preference contracts.\n";
