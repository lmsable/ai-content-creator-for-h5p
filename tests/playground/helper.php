<?php
/**
 * Test harness only: creates the editor and subscriber test users (?user=1), sets the "restricted"
 * flag of a library (?lib=H5P.TrueFalse&restricted=1|0) and returns the saved
 * parameters of a content (?content=N). ?delete=N deletes a content. ?unreadable=1|0 switches a
 * must-use plugin that makes H5P fail to read back a content whose pasted JSON contains
 * "ACCFH-UNREADABLE" and fails in accfh_content_created for "ACCFH-LISTENER".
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
if ( isset( $_GET['user'] ) && ! username_exists( 'accfh_subscriber' ) ) {
	wp_insert_user(
		array(
			'user_login' => 'accfh_subscriber',
			'user_pass'  => 'accfh-subscriber-pass',
			'user_email' => 'subscriber@example.com',
			'role'       => 'subscriber',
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
if ( isset( $_GET['unreadable'] ) ) {
	$mu_file = WPMU_PLUGIN_DIR . '/accfh-unreadable.php';
	if ( empty( $_GET['unreadable'] ) ) {
		// Emptied, not deleted: Playground with several workers may fail to create a deleted file again.
		file_put_contents( $mu_file, "<?php\n" );
	} else {
		wp_mkdir_p( WPMU_PLUGIN_DIR );
		file_put_contents(
			$mu_file,
			<<<'PHP'
<?php
add_filter(
	'query',
	function ( $query ) {
		$unreadable = isset( $_POST['payload'] ) && false !== strpos( $_POST['payload'], 'ACCFH-UNREADABLE' );
		return $unreadable && preg_match( '/^\s*SELECT\s+hc\.id\s.*hc\.parameters/is', $query ) ? 'SELECT 1 AS id WHERE 1 = 0' : $query;
	}
);
add_action(
	'accfh_content_created',
	function () {
		if ( isset( $_POST['payload'] ) && false !== strpos( $_POST['payload'], 'ACCFH-LISTENER' ) ) {
			throw new RuntimeException( 'Test listener.' );
		}
	}
);
PHP
		);
	}
	$out['unreadable'] = false !== strpos( (string) file_get_contents( $mu_file ), 'ACCFH-UNREADABLE' );
}
if ( isset( $_GET['delete'] ) ) {
	global $wpdb;
	$out['deleted'] = $wpdb->delete( $wpdb->prefix . 'h5p_contents', array( 'id' => (int) $_GET['delete'] ) );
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
