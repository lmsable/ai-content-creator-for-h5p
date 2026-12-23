<?php
/**
 * Test harness only: creates the editor test user (?user=1), sets the "restricted"
 * flag of a library (?lib=H5P.TrueFalse&restricted=1|0) and returns the saved
 * parameters of a content (?content=N).
 *
 * @package AiContentCreatorForH5P
 */

// Runs only on the Playground test site: the test blueprint creates this marker file.
if ( ! file_exists( '/wordpress/wp-content/accfh-playground-test.flag' ) ) {
	http_response_code( 403 );
	exit;
}

require_once '/wordpress/wp-load.php';
header( 'Content-Type: application/json' );
$out = array();
if ( isset( $_GET['user'] ) && ! username_exists( 'accfh_editor' ) ) {
	$out['user'] = wp_insert_user(
		array(
			'user_login' => 'accfh_editor',
			'user_pass'  => 'accfh-editor-pass',
			'user_email' => 'editor@example.com',
			'role'       => 'editor',
		)
	);
}
if ( isset( $_GET['lib'] ) ) {
	global $wpdb;
	$out['updated'] = $wpdb->update(
		$wpdb->prefix . 'h5p_libraries',
		array( 'restricted' => empty( $_GET['restricted'] ) ? 0 : 1 ),
		array( 'name' => (string) $_GET['lib'] )
	);
}
if ( isset( $_GET['content'] ) ) {
	global $wpdb;
	$out['params'] = json_decode( (string) $wpdb->get_var( $wpdb->prepare( "SELECT parameters FROM {$wpdb->prefix}h5p_contents WHERE id = %d", (int) $_GET['content'] ) ), true );
}
$editor             = get_user_by( 'login', 'accfh_editor' );
$out['editor_caps'] = $editor ? array(
	'edit_h5p_contents'    => user_can( $editor, 'edit_h5p_contents' ),
	'manage_h5p_libraries' => user_can( $editor, 'manage_h5p_libraries' ),
) : null;
echo wp_json_encode( $out );
