<?php
/**
 * Exercise native location cache deletion on an explicitly isolated WP-CLI site.
 *
 * @package GeoMyWP\Tests
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wpdb;

$test_site   = getenv( 'GMW_LOCATION_CACHE_TEST_SITE' );
$test_source = getenv( 'GMW_LOCATION_CACHE_TEST_SOURCE' );

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! $test_site || realpath( $test_site ) !== realpath( ABSPATH ) || 0 !== strpos( $wpdb->prefix, 'gmw_cache_' ) || '127.0.0.1' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
	throw new RuntimeException( 'Use an explicitly isolated loopback site with a gmw_cache_ table prefix.' );
}

$source = ( new ReflectionClass( 'GMW_Location' ) )->getFileName();

if ( ! $test_source || realpath( $test_source ) !== realpath( $source ) || wp_using_ext_object_cache() ) {
	throw new RuntimeException( 'Verify the exact source checkout and use an isolated nonpersistent object cache.' );
}

$checks = 0;
$assert = static function ( bool $valid, string $message ) use ( &$checks ): void {
	if ( ! $valid ) {
		throw new RuntimeException( esc_html( $message ) );
	}

	++$checks;
};
$cases  = [
	'default'      => 0,
	'other-type'   => 0,
	'missing-type' => 0,
	'nondefault'   => 7,
];

foreach ( $cases as $case => $location_type ) {
	$post_data       = [
		'post_title'  => 'Owned location cache regression ' . wp_generate_uuid4(),
		'post_status' => 'draft',
	];
	$fixture_post_id = wp_insert_post( $post_data, true );
	$ids             = [];
	$assert( ! is_wp_error( $fixture_post_id ) && $fixture_post_id > 0, 'Create an owned post.' );
	$identity = [
		'object_type'   => 'post',
		'object_id'     => $fixture_post_id,
		'location_type' => $location_type,
	];
	$data     = $identity + [
		'user_id'   => 1,
		'latitude'  => 21.3,
		'longitude' => -157.8,
		'address'   => 'Owned initial location',
	];
	$key      = 'post_' . $fixture_post_id . '_' . $location_type;
	$other_id = 0;

	try {
		$location_id = gmw_insert_location( $data );
		$ids[]       = $location_id;
		$assert( $location_id > 0 && GMW_Location::exists( $location_id ), 'Initial location exists in the database.' );
		$assert( (int) wp_cache_get( $key, 'gmw_location' )->ID === (int) $location_id, 'Native insertion populates the typed cache key.' );
		$assert( (int) gmw_get_location_by_object_data( $identity )->ID === (int) $location_id, 'Native typed lookup reads the location.' );

		if ( 'other-type' === $case ) {
			$other_data                  = $data;
			$other_data['location_type'] = 7;
			$other_data['address']       = 'Retained other location';
			$other_id                    = gmw_insert_location( $other_data );
			$ids[]                       = $other_id;
			$assert( $other_id > 0 && $other_id !== $location_id, 'A separate location type exists.' );
		}

		if ( 'missing-type' === $case ) {
			$location = clone gmw_get_location_by_object_data( $identity );
			unset( $location->location_type );
			$deleted = GMW_Location::delete( $location );
		} else {
			$deleted = gmw_delete_location_by_object_data( $identity );
		}

		$assert( (bool) $deleted && ! GMW_Location::exists( $location_id ), 'Native deletion removes the actual row.' );
		$cached_after_delete = wp_cache_get( $key, 'gmw_location' );
		$data['address']     = 'Owned recreated location';
		$recreated           = 0 === $location_type ? gmw_update_location_data( $data ) : gmw_insert_location( $data );
		$ids[]               = $recreated;
		$table               = GMW_Location::get_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Verify actual rows in the guarded disposable table, independent of caches.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE ID = %d", $recreated ) );
		$assert( $row && $recreated > 0 && $recreated !== $location_id, 'Recreation inserts a new database row instead of updating the deleted ID.' );
		$assert( (int) $row->object_id === (int) $fixture_post_id && 'post' === $row->object_type && (int) $row->location_type === $location_type, 'The recreated location belongs to the same post and location type.' );
		$assert( 'Owned recreated location' === $row->address, 'The recreated database row contains the new address.' );
		$assert( false === $cached_after_delete, 'Deletion invalidates the typed cache entry, including the default fallback.' );
		$assert( (int) gmw_get_location_by_object_data( $identity )->ID === (int) $recreated, 'Native typed lookup returns the recreated row.' );

		if ( $other_id ) {
			$other_identity                  = $identity;
			$other_identity['location_type'] = 7;
			$other                           = gmw_get_location_by_object_data( $other_identity, OBJECT, false );
			$assert( $other && (int) $other->ID === (int) $other_id && 'Retained other location' === $other->address, 'Deleting the default location preserves the other location type in the database.' );
			$assert( (int) wp_cache_get( 'post_' . $fixture_post_id . '_7', 'gmw_location' )->ID === (int) $other_id, 'Deletion preserves the other typed cache key.' );
		}
	} finally {
		$remaining_locations = GMW_Location::get_locations( 'post', $fixture_post_id, OBJECT, false );

		foreach ( (array) $remaining_locations as $location ) {
			GMW_Location::delete( $location );
		}

		foreach ( $ids as $owned_id ) {
			wp_cache_delete( $owned_id, 'gmw_location' );
		}

		wp_cache_delete( 'post_' . $fixture_post_id . '_0', 'gmw_location' );
		wp_cache_delete( 'post_' . $fixture_post_id . '_7', 'gmw_location' );
		wp_delete_post( $fixture_post_id, true );
	}
}

$result = [
	'assertions' => $checks,
	'php'        => PHP_VERSION,
	'source'     => $source,
	'sha256'     => hash_file( 'sha256', $source ),
];
WP_CLI::success( wp_json_encode( $result ) );
