<?php
/**
 * Test harness only: publishes a post with [h5p id="N"] and redirects to it.
 *
 * @package AiContentCreatorForH5P
 */

// Runs only on the Playground test site: the test blueprint creates this marker file.
if ( ! file_exists( '/wordpress/wp-content/accfh-playground-test.flag' ) ) {
	http_response_code( 403 );
	exit;
}

require_once '/wordpress/wp-load.php';
$id   = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
$post = wp_insert_post(
	array(
		'post_title'   => 'H5P test ' . $id,
		'post_content' => '[h5p id="' . $id . '"]',
		'post_status'  => 'publish',
		'post_author'  => 1,
	)
);
wp_safe_redirect( get_permalink( $post ) );
exit;
