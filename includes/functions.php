<?php
/**
 * Helpers shared by the admin page and the AJAX handlers.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use LMSable\AiContentCreatorH5P\Exceptions\BuildException;
use LMSable\AiContentCreatorH5P\Exceptions\ValidationException;
use LMSable\AiContentCreatorH5P\H5pAi;
use LMSable\AiContentCreatorH5P\Prompt\PromptBuilder;
use LMSable\AiContentCreatorH5P\Types;
use LMSable\AiContentCreatorH5P\Validate\Validator;

/**
 * Whether the official H5P plugin is active.
 */
function accfh_h5p_active() {
	return class_exists( 'H5P_Plugin' );
}

/**
 * Whether the current user may use the creator (H5P's own "create content" capability).
 */
function accfh_user_can() {
	/**
	 * Filters whether the current user may use the creator.
	 *
	 * @param bool $can Default: current_user_can( 'edit_h5p_contents' ).
	 */
	return (bool) apply_filters( 'accfh_user_can', current_user_can( 'edit_h5p_contents' ) );
}

/**
 * Content type labels shown in the UI.
 *
 * @return array<string, string>
 */
function accfh_type_labels() {
	return array(
		'multichoice'  => __( 'Multiple Choice', 'lmsable-ai-content-creator-for-h5p' ),
		'truefalse'    => __( 'True/False Question', 'lmsable-ai-content-creator-for-h5p' ),
		'blanks'       => __( 'Fill in the Blanks', 'lmsable-ai-content-creator-for-h5p' ),
		'dialog-cards' => __( 'Flashcards (Dialog Cards)', 'lmsable-ai-content-creator-for-h5p' ),
		'accordion'    => __( 'Accordion', 'lmsable-ai-content-creator-for-h5p' ),
	);
}

/**
 * Content languages offered in the UI: H5P language code => label.
 *
 * @return array<string, string>
 */
function accfh_content_languages() {
	return array(
		'en'    => __( 'English', 'lmsable-ai-content-creator-for-h5p' ),
		'pl'    => __( 'Polish', 'lmsable-ai-content-creator-for-h5p' ),
		'cs'    => __( 'Czech', 'lmsable-ai-content-creator-for-h5p' ),
		'de'    => __( 'German', 'lmsable-ai-content-creator-for-h5p' ),
		'es'    => __( 'Spanish', 'lmsable-ai-content-creator-for-h5p' ),
		'fr'    => __( 'French', 'lmsable-ai-content-creator-for-h5p' ),
		'it'    => __( 'Italian', 'lmsable-ai-content-creator-for-h5p' ),
		'nl'    => __( 'Dutch', 'lmsable-ai-content-creator-for-h5p' ),
		'nb'    => __( 'Norwegian (Bokmal)', 'lmsable-ai-content-creator-for-h5p' ),
		'pt-br' => __( 'Portuguese (Brazil)', 'lmsable-ai-content-creator-for-h5p' ),
		'sv'    => __( 'Swedish', 'lmsable-ai-content-creator-for-h5p' ),
		'uk'    => __( 'Ukrainian', 'lmsable-ai-content-creator-for-h5p' ),
	);
}

/**
 * Normalizes a content language code; unknown codes fall back to English.
 *
 * @param string $lang Code.
 */
function accfh_sanitize_lang( $lang ) {
	$lang = strtolower( (string) $lang );
	return isset( accfh_content_languages()[ $lang ] ) ? $lang : 'en';
}

/**
 * Content types that cannot be created now: type slug => reason ("missing" or "restricted").
 *
 * @return array<string, string>
 */
function accfh_unavailable_types() {
	$unavailable = array();
	foreach ( Types::all() as $slug => $machine_name ) {
		try {
			if ( null === H5pAi::registry()->latestRunnable( $machine_name ) ) {
				$unavailable[ $slug ] = 'missing';
			}
		} catch ( BuildException $e ) {
			$unavailable[ $slug ] = 'restricted';
		}
	}
	return $unavailable;
}

/**
 * Catalog locale of the user interface (validation messages): en, pl or cs.
 */
function accfh_ui_locale() {
	$prefix = substr( (string) get_user_locale(), 0, 2 );
	return in_array( $prefix, array( 'pl', 'cs' ), true ) ? $prefix : 'en';
}

/**
 * Default content language from the user's locale.
 */
function accfh_default_content_lang() {
	$locale = strtolower( str_replace( '_', '-', (string) get_user_locale() ) );
	if ( 'pt-br' === $locale ) {
		return 'pt-br';
	}
	return accfh_sanitize_lang( substr( $locale, 0, 2 ) );
}

/**
 * Cleans free text for the prompt: valid UTF-8 without control characters. Tags, "<" and "%"
 * are kept, because the text may be about HTML, code or formulas. Not for HTML output.
 *
 * @param mixed $value     Unslashed input.
 * @param bool  $multiline Keep line breaks and indentation.
 */
function accfh_clean_prompt_text( $value, $multiline = false ) {
	if ( ! is_string( $value ) ) {
		return '';
	}
	$text = str_replace( array( "\r\n", "\r" ), "\n", wp_check_invalid_utf8( $value ) );
	$text = (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text );
	if ( ! $multiline ) {
		$text = (string) preg_replace( '/\s+/', ' ', $text );
	}
	return trim( $text );
}

/**
 * Brief -> prompt.
 *
 * @param string $type  Type slug.
 * @param array  $brief Brief.
 */
function accfh_build_prompt( $type, array $brief ) {
	return PromptBuilder::build( (string) $type, $brief );
}

/**
 * Pasted JSON -> validated data -> saved H5P content.
 *
 * @param string $raw  Pasted JSON.
 * @param string $lang Content language.
 * @return array|WP_Error array( id, title, notes ) or error with the message (and 'validation' data).
 */
function accfh_create_from_json( $raw, $lang ) {
	$locale = accfh_ui_locale();
	try {
		$data     = Validator::parse( (string) $raw, $locale );
		$builders = Types::builders();
		$built    = call_user_func( array( $builders[ $data['type'] ], 'build' ), $data, $lang, $locale );
		$id       = H5pAi::store()->save( $built->library, $built->params, $data['title'], $lang );
	} catch ( ValidationException $e ) {
		$err = new WP_Error( 'validation', $e->getMessage() );
		$err->add_data( $e->getErrors(), 'validation' );
		return $err;
	} catch ( BuildException $e ) {
		return new WP_Error( $e->getErrorCode(), $e->getMessage() );
	} catch ( Throwable $e ) {
		accfh_log_error( $e );
		return new WP_Error( 'unexpected', __( 'The content could not be created because of an unexpected error. Please try again; if it keeps happening, check that the H5P plugin and its content types are up to date.', 'lmsable-ai-content-creator-for-h5p' ) );
	}

	$notes = Validator::remarks( $data, $locale );
	if ( 'en' !== $lang && null === H5pAi::registry()->translationJson( $built->library, $lang ) ) {
		$notes[] = sprintf(
			/* translators: 1: content type, e.g. Flashcards (Dialog Cards), 2: language, e.g. Polish */
			__( 'H5P has no translation of "%1$s" for this language: %2$s. The buttons of the exercise are in English. You can change their texts in the H5P editor.', 'lmsable-ai-content-creator-for-h5p' ),
			accfh_type_labels()[ $data['type'] ],
			accfh_content_languages()[ $lang ] ?? $lang
		);
	}
	return array(
		'id'    => $id,
		'title' => $data['title'],
		'notes' => $notes,
	);
}

/**
 * Logs an exception when WP_DEBUG is on, so the failure can be diagnosed.
 *
 * @param Throwable $e Exception.
 */
function accfh_log_error( Throwable $e ) {
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Only with WP_DEBUG.
		error_log( 'lmsable-ai-content-creator-for-h5p: ' . get_class( $e ) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() );
	}
}

/**
 * Loads the translations bundled in /languages.
 */
function accfh_load_textdomain() {
	// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Still needed for the bundled /languages files on older WordPress: 6.5 does not load them by itself.
	load_plugin_textdomain( 'lmsable-ai-content-creator-for-h5p', false, dirname( plugin_basename( ACCFH_FILE ) ) . '/languages' );
}
add_action( 'init', 'accfh_load_textdomain' );
