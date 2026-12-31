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
 * Answer for a user without the capability.
 */
function accfh_ajax_denied() {
	wp_send_json_error( array( 'message' => __( 'You are not allowed to create H5P content.', 'lmsable-ai-content-creator-for-h5p' ) ), 403 );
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
	if ( ! accfh_user_can() ) {
		accfh_ajax_denied();
	}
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
	if ( ! accfh_user_can() ) {
		accfh_ajax_denied();
	}
	if ( ! check_ajax_referer( 'accfh_admin', 'nonce', false ) ) {
		accfh_ajax_expired();
	}
	if ( ! accfh_h5p_active() ) {
		wp_send_json_error( array( 'message' => __( 'The H5P plugin is not active.', 'lmsable-ai-content-creator-for-h5p' ) ), 400 );
	}
	// The JSON is validated and every field is sanitized before it is saved (see Validator and builders).
	$raw = isset( $_POST['payload'] ) && is_string( $_POST['payload'] ) ? wp_unslash( $_POST['payload'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	if ( '' === trim( $raw ) ) {
		wp_send_json_error(
			array(
				'message' => __( 'Paste the JSON answer from the chat first.', 'lmsable-ai-content-creator-for-h5p' ),
				'invalid' => true,
			),
			400
		);
	}
	$lang = accfh_sanitize_lang( isset( $_POST['lang'] ) ? sanitize_text_field( wp_unslash( $_POST['lang'] ) ) : '' );

	/*
	 * The browser sends the same request ID when it repeats an answer: after a lost connection, an
	 * error reported after saving, or a second click. For an hour the content saved for it is
	 * returned instead of a second copy. While the first request is still being saved, the second
	 * one is refused.
	 */
	$request = isset( $_POST['request'] ) ? sanitize_key( wp_unslash( $_POST['request'] ) ) : '';
	$marker  = 'accfh_saved_' . md5( get_current_user_id() . '|' . $request );
	$store   = \LMSable\AiContentCreatorH5P\H5pAi::store();
	if ( '' !== $request && $store instanceof ACCFH_Content_Store ) {
		$saved = get_transient( $marker );
		if ( 'pending' === $saved ) {
			wp_send_json_error( array( 'message' => __( 'This answer is being saved right now. Wait a moment and try again.', 'lmsable-ai-content-creator-for-h5p' ) ), 409 );
		}
		$title = $saved ? $store->savedTitle( (int) $saved['id'] ) : null;
		if ( null !== $title ) {
			wp_send_json_success( array( 'existing' => true ) + accfh_ajax_created( (int) $saved['id'], $title ) + $saved );
		}
		set_transient( $marker, 'pending', MINUTE_IN_SECONDS );
		add_action(
			'accfh_content_created',
			function ( $content_id ) use ( $marker ) {
				set_transient( $marker, array( 'id' => (int) $content_id ), HOUR_IN_SECONDS );
			},
			PHP_INT_MIN // Before other listeners, so an error in one of them does not lose the marker.
		);
	}

	$result = accfh_create_from_json( $raw, $lang );
	if ( is_wp_error( $result ) ) {
		delete_transient( $marker );
		wp_send_json_error(
			array(
				'message' => $result->get_error_message(),
				'invalid' => 'validation' === $result->get_error_code(),
				'errors'  => (array) $result->get_error_data( 'validation' ),
			),
			400
		);
	}

	$id      = (int) $result['id'];
	$warning = '';
	if ( $store instanceof ACCFH_Content_Store ) {
		if ( $store->filteringFailed( $id ) ) {
			$warning = __( 'Saved, but H5P could not prepare the preview. Check the preview before importing again.', 'lmsable-ai-content-creator-for-h5p' );
		}
		if ( $store->listenerFailed( $id ) ) {
			$result['notes'][] = __( 'Another plugin reported an error after the content was saved. Its own follow-up steps may be missing.', 'lmsable-ai-content-creator-for-h5p' );
		}
	}
	$response = array(
		'warning' => $warning,
		'notes'   => $result['notes'],
	) + accfh_ajax_created( $id, $result['title'] );
	if ( '' !== $request ) {
		set_transient( $marker, $response, HOUR_IN_SECONDS );
	}
	wp_send_json_success( $response );
}
add_action( 'wp_ajax_accfh_create', 'accfh_ajax_create' );

/**
 * Data about saved content for the creator screen.
 *
 * @param int    $id    Content ID.
 * @param string $title Title.
 * @return array<string, int|string>
 */
function accfh_ajax_created( $id, $title ) {
	return array(
		'id'        => $id,
		'title'     => $title,
		'shortcode' => '[h5p id="' . $id . '"]',
		'edit_url'  => admin_url( 'admin.php?page=h5p_new&id=' . $id ),
		'view_url'  => admin_url( 'admin.php?page=h5p&task=show&id=' . $id ),
	);
}
