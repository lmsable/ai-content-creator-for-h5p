<?php
/**
 * Test harness only: installs the H5P library packages from ./libs/*.h5p
 * the same way the H5P plugin's "Upload Libraries" form does.
 *
 * @package AiContentCreatorForH5P
 */

// Runs only on the Playground test site: the test blueprint creates this marker file.
if ( ! file_exists( '/wordpress/wp-content/accfh-playground-test.flag' ) ) {
	http_response_code( 403 );
	exit;
}

ini_set( 'display_errors', '1' );
require_once '/wordpress/wp-load.php';
wp_set_current_user( 1 );

$plugin    = H5P_Plugin::get_instance();
$interface = $plugin->get_h5p_instance( 'interface' );
$validator = $plugin->get_h5p_instance( 'validator' );
$storage   = $plugin->get_h5p_instance( 'storage' );
$out       = array();

foreach ( glob( __DIR__ . '/libs/*.h5p' ) as $file ) {
	$path = $interface->getUploadedH5pPath();
	wp_mkdir_p( dirname( $path ) );
	copy( $file, $path );
	if ( $validator->isValidPackage( true, false ) ) {
		$storage->savePackage( null, null, true );
		$out[ basename( $file ) ] = 'installed';
	} else {
		$out[ basename( $file ) ] = 'invalid: ' . implode( ' | ', (array) $interface->getMessages( 'error' ) );
	}
	$interface->getUploadedH5pPath( '' );
	$interface->getUploadedH5pFolderPath( '' );
}

global $wpdb;
$out['runnable'] = $wpdb->get_col( "SELECT CONCAT(name, ' ', major_version, '.', minor_version) FROM {$wpdb->prefix}h5p_libraries WHERE runnable = 1 ORDER BY name" );
file_put_contents( '/wordpress/accfh-libs.json', wp_json_encode( $out ) );
echo wp_json_encode( $out );
