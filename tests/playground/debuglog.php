<?php
/**
 * Test harness only: prints wp-content/debug.log (or nothing) and, with ?clear=1, empties it.
 *
 * @package AiContentCreatorForH5P
 */

$log = '/wordpress/wp-content/debug.log';
header( 'Content-Type: text/plain; charset=utf-8' );
if ( isset( $_GET['clear'] ) ) {
	file_put_contents( $log, '' );
}
echo file_exists( $log ) ? file_get_contents( $log ) : '';
