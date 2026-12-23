<?php
/**
 * Test harness only: prints wp-content/debug.log (or nothing) and, with ?clear=1, empties it.
 *
 * @package AiContentCreatorForH5P
 */

// Runs only on the Playground test site: the test blueprint creates this marker file.
if ( ! file_exists( '/wordpress/wp-content/accfh-playground-test.flag' ) ) {
	http_response_code( 403 );
	exit;
}

$log = '/wordpress/wp-content/debug.log';
header( 'Content-Type: text/plain; charset=utf-8' );
if ( isset( $_GET['clear'] ) ) {
	file_put_contents( $log, '' );
}
echo file_exists( $log ) ? file_get_contents( $log ) : '';
