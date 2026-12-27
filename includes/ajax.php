<?php
/**
 * AJAX handlers: prompt generation and content creation from the pasted JSON.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Capability check for both actions.
 */
function accfh_ajax_guard() {
	if ( ! accfh_user_can() ) {
		wp_send_json_error( array( 'message' => __( 'You are not allowed to create H5P content.', 'lmsable-ai-content-creator-for-h5p' ) ), 403 );
	}
}

/**
 * Answer for a missing or expired nonce (the page was open for too long).
 */
function accfh_ajax_expired() {
	wp_send_json_error( array( 'message' => __( 'Your session has expired. Copy your text, reload the page and try again.', 'lmsable-ai-content-creator-for-h5p' ) ), 403 );
}

/**
 * Brief -> prompt to copy.
 */
function accfh_ajax_prompt() {
	accfh_ajax_guard();
	if ( ! check_ajax_referer( 'accfh_admin', 'nonce', false ) ) {
		accfh_ajax_expired();
	}

	$type = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
	if ( ! isset( \LMSable\AiContentCreatorH5P\Types::all()[ $type ] ) ) {
		wp_send_json_error( array( 'message' => __( 'Unknown content type.', 'lmsable-ai-content-creator-for-h5p' ) ), 400 );
	}
	$lang = accfh_sanitize_lang( isset( $_POST['lang'] ) ? sanitize_text_field( wp_unslash( $_POST['lang'] ) ) : '' );
	$tone = isset( $_POST['tone'] ) ? sanitize_key( wp_unslash( $_POST['tone'] ) ) : 'neutral';
	$mode = isset( $_POST['source_mode'] ) ? sanitize_key( wp_unslash( $_POST['source_mode'] ) ) : '';

	$level = isset( $_POST['level'] ) ? sanitize_key( wp_unslash( $_POST['level'] ) ) : '';

	// Free text goes only into the prompt, returned as JSON and shown in a textarea. sanitize_text_field()
	// would delete "<h1>" or "%20" from it, so accfh_clean_prompt_text() cleans it instead.
	// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$brief = array(
		'topic'         => isset( $_POST['topic'] ) ? accfh_clean_prompt_text( wp_unslash( $_POST['topic'] ) ) : '',
		'audience'      => isset( $_POST['audience'] ) ? accfh_clean_prompt_text( wp_unslash( $_POST['audience'] ) ) : '',
		'level'         => in_array( $level, array( 'basic', 'intermediate', 'advanced' ), true ) ? $level : '',
		'goal'          => isset( $_POST['goal'] ) ? accfh_clean_prompt_text( wp_unslash( $_POST['goal'] ) ) : '',
		'lang'          => $lang,
		'tone'          => in_array( $tone, array( 'neutral', 'compliance', 'sales', 'onboarding' ), true ) ? $tone : 'neutral',
		'fidelity'      => isset( $_POST['fidelity'] ) ? max( 1, min( 5, absint( $_POST['fidelity'] ) ) ) : 3,
		'count'         => isset( $_POST['count'] ) ? absint( $_POST['count'] ) : 0,
		'source_text'   => isset( $_POST['source_text'] ) ? accfh_clean_prompt_text( wp_unslash( $_POST['source_text'] ), true ) : '',
		'source_mode'   => in_array( $mode, array( 'none', 'text', 'file' ), true ) ? $mode : '',
		// Prompt in the content language when a prompt catalog exists for it, else in the UI language.
		'prompt_locale' => in_array( $lang, array( 'en', 'pl', 'cs' ), true ) ? $lang : accfh_ui_locale(),
	);
	// phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	if ( '' === $brief['topic'] ) {
		wp_send_json_error( array( 'message' => __( 'Please enter a topic. The prompt cannot be generated without it.', 'lmsable-ai-content-creator-for-h5p' ) ), 400 );
	}
	wp_send_json_success( array( 'prompt' => accfh_build_prompt( $type, $brief ) ) );
}
add_action( 'wp_ajax_accfh_prompt', 'accfh_ajax_prompt' );

/**
 * Pasted JSON -> validation -> builder -> H5P content.
 */
function accfh_ajax_create() {
	accfh_ajax_guard();
	if ( ! check_ajax_referer( 'accfh_admin', 'nonce', false ) ) {
		accfh_ajax_expired();
	}
	if ( ! accfh_h5p_active() ) {
		wp_send_json_error( array( 'message' => __( 'The H5P plugin is not active.', 'lmsable-ai-content-creator-for-h5p' ) ), 400 );
	}
	// The JSON is validated and every field is sanitized before it is saved (see Validator and builders).
	$raw = isset( $_POST['payload'] ) ? (string) wp_unslash( $_POST['payload'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	if ( '' === trim( $raw ) ) {
		wp_send_json_error( array( 'message' => __( 'Paste the JSON answer from the chat first.', 'lmsable-ai-content-creator-for-h5p' ) ), 400 );
	}
	$lang = accfh_sanitize_lang( isset( $_POST['lang'] ) ? sanitize_text_field( wp_unslash( $_POST['lang'] ) ) : '' );

	$result = accfh_create_from_json( $raw, $lang );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error(
			array(
				'message' => $result->get_error_message(),
				'errors'  => (array) $result->get_error_data( 'validation' ),
			),
			400
		);
	}

	$id      = (int) $result['id'];
	$store   = \LMSable\AiContentCreatorH5P\H5pAi::store();
	$warning = $store instanceof ACCFH_Content_Store && $store->filteringFailed( $id )
		? __( 'Saved, but H5P could not prepare the preview. Check the preview before importing again.', 'lmsable-ai-content-creator-for-h5p' )
		: '';
	wp_send_json_success(
		array(
			'id'        => $id,
			'title'     => $result['title'],
			'warning'   => $warning,
			'shortcode' => '[h5p id="' . $id . '"]',
			'edit_url'  => admin_url( 'admin.php?page=h5p_new&id=' . $id ),
			'view_url'  => admin_url( 'admin.php?page=h5p&task=show&id=' . $id ),
		)
	);
}
add_action( 'wp_ajax_accfh_create', 'accfh_ajax_create' );
