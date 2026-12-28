<?php
/**
 * Validation of the pasted h5p-ai/v1 JSON.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace LMSable\AiContentCreatorH5P\Validate;

use LMSable\AiContentCreatorH5P\Build\Params;
use LMSable\AiContentCreatorH5P\Exceptions\ValidationException;
use LMSable\AiContentCreatorH5P\Support\Html;
use LMSable\AiContentCreatorH5P\Support\Lang;
use LMSable\AiContentCreatorH5P\Support\Text;
use LMSable\AiContentCreatorH5P\Types;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Strips markdown fences, decodes the JSON and validates it per type.
 * All problems are collected (not only the first one), so the user can paste the
 * list back into the chat and ask for a corrected answer.
 */
final class Validator {

	const MAX_INPUT = 1048576; // 1 MB.
	const SCHEMA    = 'h5p-ai/v1';

	/**
	 * Longest title that the H5P editor accepts, in bytes.
	 */
	const MAX_TITLE_BYTES = 255;

	/**
	 * Messages of the current locale.
	 *
	 * @var array
	 */
	private static $messages = array();

	/**
	 * Current locale.
	 *
	 * @var string
	 */
	private static $locale = 'en';

	/**
	 * Finds the JSON object in the pasted chat answer and decodes it.
	 *
	 * Looked up in order: ```json fenced blocks, then every {...} object after the last fenced
	 * h5p-ai block (or in the whole text). The last h5p-ai object wins, because a corrected answer
	 * comes after the first one. Without any, the first thing that decodes is returned (so the
	 * caller can report the missing schema).
	 *
	 * @param string $raw Pasted text.
	 * @return array|null Decoded object or null when nothing decodes.
	 */
	private static function decode( string $raw ): ?array {
		$raw    = trim( $raw );
		$first  = null;
		$found  = null;
		$offset = 0;
		if ( preg_match_all( '/```(?:json)?\s*(\{.*?\})\s*```/is', $raw, $m, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $m[1] as $index => $match ) {
				$data = json_decode( $match[0], true );
				if ( ! is_array( $data ) ) {
					continue;
				}
				if ( self::SCHEMA === ( $data['schema'] ?? null ) ) {
					$found  = $data;
					$offset = $m[0][ $index ][1] + strlen( $m[0][ $index ][0] );
				}
				$first = $first ?? $data;
			}
		}
		// The last call finds an object with another schema, so that the message names the schema.
		$found = self::lastObject( substr( $raw, $offset ) ) ?? $found ?? $first ?? self::lastObject( $raw, true );
		if ( null !== $found ) {
			return $found;
		}

		$candidates = array( $raw );
		$start      = strpos( $raw, '{' );
		$end        = strrpos( $raw, '}' );
		if ( false !== $start && false !== $end && $end > $start ) {
			array_unshift( $candidates, (string) self::balancedObject( $raw, $start ), substr( $raw, $start, $end - $start + 1 ) );
		}
		foreach ( $candidates as $candidate ) {
			$data = json_decode( $candidate, true );
			if ( is_array( $data ) ) {
				return $data;
			}
		}
		return null;
	}

	/**
	 * The last h5p-ai object in the text. Braces that do not open a JSON object ("{title}")
	 * are skipped.
	 *
	 * @param string $raw        Text.
	 * @param bool   $any_schema Accept any "schema" value, not only h5p-ai/v1.
	 * @return array|null Decoded object or null.
	 */
	private static function lastObject( string $raw, bool $any_schema = false ): ?array {
		$found  = null;
		$offset = 0;
		// The budget only protects against text with thousands of unclosed objects. It counts the
		// characters read, not the objects: a rejected draft with 50 flashcards has 51 of them.
		$budget = 8 * self::MAX_INPUT;
		while ( $budget > 0 && preg_match( '/\{\s*"/', $raw, $m, PREG_OFFSET_CAPTURE, $offset ) ) {
			$start   = $m[0][1];
			$object  = self::balancedObject( $raw, $start );
			$budget -= null === $object ? strlen( $raw ) - $start : strlen( $object );
			$data    = null === $object ? null : json_decode( $object, true );
			if ( is_array( $data ) ) {
				$schema = $data['schema'] ?? null;
				$found  = self::SCHEMA === $schema || ( $any_schema && null !== $schema ) ? $data : $found;
				$offset = $start + strlen( (string) $object );
			} else {
				$offset = $start + 1;
			}
		}
		return $found;
	}

	/**
	 * Whether the text contains the prompt from step 1, and what follows it.
	 *
	 * @param string $raw Pasted text.
	 * @return string|null Text after the prompt, null when there is no prompt in it.
	 */
	private static function afterPrompt( string $raw ): ?string {
		foreach ( Lang::LOCALES as $locale ) {
			$prompt = Lang::loadPrompt( $locale, 'common' );
			$start  = strrpos( $raw, '## ' . $prompt['example_header'] );
			if ( false === $start || false === strpos( $raw, '## ' . $prompt['schema_header'] ) ) {
				continue;
			}
			// The prompt ends with the example in a fenced block.
			return preg_match( '/```json.*?```(.*)$/is', substr( $raw, $start ), $m ) ? $m[1] : '';
		}
		return null;
	}

	/**
	 * The {...} object that starts at $start, up to its matching closing brace
	 * (braces inside JSON strings are ignored), or null when it is not closed.
	 *
	 * @param string $text  Text.
	 * @param int    $start Position of the opening brace.
	 */
	private static function balancedObject( string $text, int $start ): ?string {
		$depth     = 0;
		$in_string = false;
		$length    = strlen( $text );
		for ( $i = $start; $i < $length; $i++ ) {
			$char = $text[ $i ];
			if ( $in_string ) {
				if ( '\\' === $char ) {
					++$i;
				} elseif ( '"' === $char ) {
					$in_string = false;
				}
			} elseif ( '"' === $char ) {
				$in_string = true;
			} elseif ( '{' === $char ) {
				++$depth;
			} elseif ( '}' === $char ) {
				--$depth;
				if ( 0 === $depth ) {
					return substr( $text, $start, $i - $start + 1 );
				}
			}
		}
		return null;
	}

	/**
	 * Message key that names the most likely reason why the JSON cannot be read.
	 *
	 * @param string $raw Pasted text.
	 */
	private static function parseErrorKey( string $raw ): string {
		if ( ! preg_match( '/\{\s*["\x{201C}-\x{201F}]/u', $raw, $m, PREG_OFFSET_CAPTURE ) ) {
			return 'json_parse_error';
		}
		if ( '"' !== substr( $m[0][0], -1 ) ) {
			return 'json_curly_quotes';
		}
		$object = self::balancedObject( $raw, $m[0][1] );
		if ( null === $object ) {
			return 'json_incomplete';
		}
		if ( preg_match( '/["\]}el\d]\s*,\s*[}\]]/', $object ) ) {
			return 'json_trailing_comma';
		}
		return preg_match( '/"\s*[:,]\s*[\x{201C}-\x{201F}]|[\[{]\s*[\x{201C}-\x{201F}]/u', $object ) ? 'json_curly_quotes' : 'json_parse_error';
	}

	/**
	 * Message by key (current locale, English fallback).
	 *
	 * @param string $key Key.
	 */
	private static function msg( string $key ): string {
		if ( isset( self::$messages[ $key ] ) ) {
			return (string) self::$messages[ $key ];
		}
		$fallback = Lang::load( 'en', 'validator' );
		return isset( $fallback[ $key ] ) ? (string) $fallback[ $key ] : $key;
	}

	/**
	 * Full parse and validation.
	 *
	 * @param string $raw    Pasted text.
	 * @param string $locale Message locale (en, pl, cs).
	 * @return array Normalized data.
	 * @throws ValidationException When the JSON is invalid.
	 */
	public static function parse( string $raw, string $locale = 'en' ): array {
		self::$locale   = in_array( $locale, Lang::LOCALES, true ) ? $locale : 'en';
		self::$messages = Lang::load( self::$locale, 'validator' );

		if ( strlen( $raw ) > self::MAX_INPUT ) {
			throw new ValidationException( array(), self::msg( 'json_too_large' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Not output here; escaped where it is displayed.
		}
		$answer = self::afterPrompt( $raw );
		if ( null !== $answer && '' === trim( $answer ) ) {
			throw new ValidationException( array(), self::msg( 'prompt_pasted' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Not output here; escaped where it is displayed.
		}
		$answer = $answer ?? $raw;
		$data   = self::decode( $answer );
		if ( null === $data ) {
			throw new ValidationException( array(), self::msg( self::parseErrorKey( $answer ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Not output here; escaped where it is displayed.
		}
		if ( ! isset( $data['schema'] ) || self::SCHEMA !== $data['schema'] ) {
			throw new ValidationException( array(), self::msg( 'schema_missing' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Not output here; escaped where it is displayed.
		}
		$types = Types::all();
		$type  = isset( $data['type'] ) && is_string( $data['type'] ) ? $data['type'] : '';
		if ( ! isset( $types[ $type ] ) ) {
			throw new ValidationException( array(), sprintf( self::msg( 'type_invalid' ), implode( ', ', array_keys( $types ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Not output here; escaped where it is displayed.
		}

		$errors = array();
		$title  = self::vString( $data, 'title', 3, 150, $errors, self::msg( 'lbl_title' ) );
		$saved  = Text::title( $title );
		if ( ! $errors && strlen( $saved ) > self::MAX_TITLE_BYTES ) {
			// The H5P editor counts bytes, so a Cyrillic title may be too long with 130 letters.
			$fits     = mb_strlen( (string) preg_replace( '/[\x00-\x7F\xC0-\xFF][\x80-\xBF]*$/D', '', substr( $saved, 0, self::MAX_TITLE_BYTES + 1 ) ), 'UTF-8' );
			$errors[] = sprintf( self::msg( 'title_too_long_editor' ), self::msg( 'lbl_title' ), $fits );
		}

		switch ( $type ) {
			case 'multichoice':
				$clean = self::vMultichoice( $data, $errors, self::msg( 'lbl_question_bare' ) );
				break;
			case 'truefalse':
				$clean = self::validateTruefalse( $data, $errors );
				break;
			case 'blanks':
				$clean = self::validateBlanks( $data, $errors );
				break;
			case 'dialog-cards':
				$clean = self::validateDialogCards( $data, $errors );
				break;
			default:
				$clean = self::validateAccordion( $data, $errors );
				break;
		}

		if ( $errors ) {
			$message = self::msg( 'errors_intro' ) . "\n- " . implode( "\n- ", $errors ) . "\n" . self::msg( 'errors_outro' );
			throw new ValidationException( $errors, $message ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Not output here; escaped where it is displayed.
		}
		$clean['schema'] = self::SCHEMA;
		$clean['type']   = $type;
		$clean['title']  = $saved;
		return $clean;
	}

	/**
	 * Required or optional string with length limits (measured without HTML).
	 *
	 * @param array    $data     Source.
	 * @param string   $key      Key.
	 * @param int      $min      Minimum length.
	 * @param int      $max      Maximum length.
	 * @param string[] $errors   Collected errors.
	 * @param string   $label    Field label.
	 * @param bool     $required Required.
	 */
	private static function vString( array $data, $key, $min, $max, array &$errors, $label, $required = true ): string {
		$val = isset( $data[ $key ] ) ? $data[ $key ] : '';
		if ( $required && ( is_bool( $val ) || is_array( $val ) ) ) {
			$errors[] = sprintf( self::msg( 'field_not_text' ), $label );
			return '';
		}
		// Chatbots write numeric answers without quotes ("text": 42).
		$val = is_string( $val ) || is_int( $val ) || is_float( $val ) ? trim( (string) $val ) : '';
		$len = mb_strlen( Html::visibleText( $val ) );
		if ( '' === $val ) {
			if ( $required ) {
				$errors[] = sprintf( self::msg( 'field_required' ), $label );
			}
			return '';
		}
		if ( $len < $min ) {
			$form     = Lang::plural( self::$locale, $min, self::msg( 'char_sing' ), self::msg( 'char_few' ), self::msg( 'char_many' ) );
			$errors[] = sprintf( self::msg( 'field_too_short' ), $label, $min, $form );
		} elseif ( $len > $max ) {
			$form     = Lang::plural( self::$locale, $len, self::msg( 'char_sing' ), self::msg( 'char_few' ), self::msg( 'char_many' ) );
			$errors[] = sprintf( self::msg( 'field_too_long' ), $label, $len, $form, $max );
		}
		return $val;
	}

	/**
	 * Source with a field that consists only of tags taken literally (the answer "<p>").
	 *
	 * @param array  $data Source.
	 * @param string $key  Key.
	 * @return array
	 */
	private static function literal( array $data, string $key ): array {
		if ( isset( $data[ $key ] ) && is_string( $data[ $key ] ) ) {
			$data[ $key ] = Html::literalTags( $data[ $key ] );
		}
		return $data;
	}

	/**
	 * List with item count limits.
	 *
	 * @param array    $data   Source.
	 * @param string   $key    Key.
	 * @param int      $min    Minimum items.
	 * @param int      $max    Maximum items.
	 * @param string[] $errors Collected errors.
	 * @param string   $label  Field label.
	 * @return array
	 */
	private static function vList( array $data, $key, $min, $max, array &$errors, $label ): array {
		$list = isset( $data[ $key ] ) && is_array( $data[ $key ] ) ? array_values( $data[ $key ] ) : array();
		if ( count( $list ) < $min ) {
			$errors[] = sprintf( self::msg( 'list_too_few' ), $label, count( $list ), $min );
		} elseif ( count( $list ) > $max ) {
			$errors[] = sprintf( self::msg( 'list_too_many' ), $label, count( $list ), $max );
		}
		return $list;
	}

	/**
	 * Boolean field: true/false, the strings "true"/"false" (in any case, e.g. "True" as in
	 * Python) or the numbers 1/0.
	 * Anything else is an error; a missing key gives $default.
	 *
	 * @param array    $data    Source.
	 * @param string   $key     Key.
	 * @param string[] $errors  Collected errors.
	 * @param string   $where   Location label.
	 * @param bool     $default Value when the key is missing.
	 */
	private static function vBool( array $data, $key, array &$errors, $where, $default = false ): bool {
		if ( ! array_key_exists( $key, $data ) ) {
			return $default;
		}
		$v = is_string( $data[ $key ] ) ? strtolower( trim( $data[ $key ] ) ) : $data[ $key ];
		if ( is_bool( $v ) ) {
			return $v;
		}
		if ( 'true' === $v || 1 === $v ) {
			return true;
		}
		if ( 'false' === $v || 0 === $v ) {
			return false;
		}
		$errors[] = sprintf( self::msg( 'correct_invalid' ), $where );
		return false;
	}

	/**
	 * Optional string with a maximum length (measured without HTML); other types count as empty.
	 *
	 * @param array    $data   Source.
	 * @param string   $key    Key.
	 * @param int      $max    Maximum length.
	 * @param string[] $errors Collected errors.
	 * @param string   $label  Field label.
	 */
	private static function vOptional( array $data, $key, $max, array &$errors, $label ): string {
		return self::vString( $data, $key, 1, $max, $errors, $label, false );
	}

	/**
	 * Blank notation: at least one *answer*, paired asterisks and no accidental blanks.
	 * Checks the text as it will be saved, without tags.
	 *
	 * @param string   $text   Text with blanks.
	 * @param string[] $errors Collected errors.
	 * @param string   $where  Location label.
	 */
	private static function vBlanksNotation( $text, array &$errors, $where ): void {
		if ( '' === $text ) {
			return;
		}
		$text = Params::blanksPlainText( $text );
		if ( false !== strpos( $text, '**' ) ) {
			// Markdown bold or an empty blank: H5P would render stray asterisks.
			$errors[] = sprintf( self::msg( 'blanks_notation_double' ), $where );
			return;
		}
		if ( ! preg_match( '/\*[^*]+\*/', $text ) ) {
			$errors[] = sprintf( self::msg( 'blanks_notation_missing' ), $where );
		} elseif ( 0 !== substr_count( $text, '*' ) % 2 ) {
			$errors[] = sprintf( self::msg( 'blanks_notation_unmatched' ), $where );
		} else {
			preg_match_all( '/(\d?)\*([^*]+)\*/', $text, $m, PREG_SET_ORDER );
			foreach ( $m as list( , $digit_before, $blank ) ) {
				if ( preg_match( '#^[\s/]*(?::|$)#', $blank ) ) {
					$errors[] = sprintf( self::msg( 'blanks_answer_empty' ), $where, $blank );
				} elseif ( preg_match( '/^\s|[\r\n]/', $blank ) || ( '' !== $digit_before && preg_match( '/^\d/', $blank ) ) ) {
					// A bullet ("* item") or a multiplication ("2 * 3", "2*3"), not a blank.
					$errors[] = sprintf( self::msg( 'blanks_asterisk_misuse' ), $where, trim( $blank ) );
				} elseif ( self::hasSeparatorInAnswer( $blank ) ) {
					$errors[] = sprintf( self::msg( 'blanks_answer_separator' ), $where, $blank );
				} elseif ( preg_match( '~(?:^|/)\s*(?:/|$)~', explode( ':', $blank )[0] ) ) {
					// "/home" or "yes/": H5P would accept an empty field.
					$errors[] = sprintf( self::msg( 'blanks_answer_part_empty' ), $where, $blank );
				}
			}
		}
	}

	/**
	 * Whether ":" or "/" is clearly part of the answer: a time (8:30, 9:00-17:00) or ratio, a web
	 * address, a drive (C:\), a fraction or date (1/2), a unit (km/h, W/m2) or a fixed name (TCP/IP).
	 * H5P reads everything after the first ":" as the hint and splits the rest at "/", so the
	 * learner could never enter such an answer correctly. Other uses are the hint and alternatives
	 * notation. The lists hold common cases only.
	 *
	 * @param string $blank Text between the asterisks.
	 */
	private static function hasSeparatorInAnswer( string $blank ): bool {
		// Only the first ":" splits the answer, so a time in the hint (*noon:12:00*) is correct.
		// "C:/dir" is a drive, but *x:/ks/* is a letter with its pronunciation as the hint.
		if ( preg_match( '~^\s*\d+:\d+\s*(?:[ap]\.?m\.?)?\s*(?:$|[:/])~i', $blank ) || preg_match( '~^\s*(?:https?://|mailto:|[a-z]:(?:\\\\|/(?![^/\s]+/(?:\s|$))|\s*$))|^[^:]*(?<!\d)\d{1,2}:[0-5]\d(?!\d)~i', $blank ) ) {
			return true;
		}
		$answers = explode( ':', $blank )[0];
		if ( preg_match( '~^\s*[gl]/[gm]\s*$~', $answers ) ) {
			return false; // Rather letters to choose from than a unit; remarks() lists them.
		}
		return 1 === preg_match( '~^\s*\d+(?:/\d+)+\s*$~', $answers )
			|| 1 === preg_match( '~^\s*(?:TCP/IP|AC/DC|CI/CD|I/O|N/A|and/or|HTTP/\d(?:\.\d)?|PL/SQL|OS/\d|C\+\+/CLI|w/o|c/o)\s*$~i', $answers )
			|| 1 === preg_match( '~(?:^|[\s\d/])(?:(?:km|m|cm|mm|mi|ft)/(?:h|s|min|s2|s²)|(?:m2|m3|m²|m³|kg|g|mg|µg|ng|l|ml|bit|kbit|Mbit|Gbit|kB|MB|GB|kb|Mb|Gb|mol|mmol|µmol|IU|J|kJ|kcal|N|kN|W|kW|kWh|zł|PLN|EUR|USD|€|\$)/(?:h|s|min|kg|g|mol|l|ml|dl|m|cm2|cm3|dm3|m2|m3|cm²|cm³|dm³|m²|m³|szt))(?=$|[\s/.])~u', $answers );
	}

	/**
	 * Remarks about valid data that is saved anyway: a question with correct answers only, and
	 * blanks whose "/" may be a part of the answer. H5P always reads it as "or", so for *A/B* the
	 * learner has to enter "A" or "B".
	 *
	 * @param array  $data   Data returned by parse().
	 * @param string $locale Message locale (en, pl, cs).
	 * @return string[]
	 */
	public static function remarks( array $data, string $locale = 'en' ): array {
		self::$messages = Lang::load( in_array( $locale, Lang::LOCALES, true ) ? $locale : 'en', 'validator' );
		if ( 'multichoice' === ( $data['type'] ?? '' ) ) {
			return in_array( false, array_column( $data['answers'], 'correct' ), true ) ? array() : array( self::msg( 'all_answers_correct' ) );
		}
		if ( 'blanks' !== ( $data['type'] ?? '' ) ) {
			return array();
		}
		$remarks        = array();
		foreach ( (array) $data['blocks'] as $i => $block ) {
			preg_match_all( '/\*([^*:]+)(?::[^*]*)?\*/', Params::blanksPlainText( $block['text_with_blanks'] ), $m );
			foreach ( $m[1] as $answer ) {
				$parts = explode( '/', trim( $answer ) );
				// "colour/color", "he/she" and "cat / dog" are clearly alternatives; "A/B" or "USA/US" may be one answer.
				if ( count( $parts ) > 1 && preg_match( '~^(?:.{1,2}|[\p{Lu}\d]+)(?:/(?:.{1,2}|[\p{Lu}\d]+))+$~u', trim( $answer ) ) && ! preg_match( '~\s/|/\s~', $answer ) ) {
					$remarks[] = sprintf( self::msg( 'blanks_remark_alternatives' ), sprintf( self::msg( 'lbl_n_block' ), $i + 1 ), trim( $answer ), implode( ', ', array_map( 'trim', $parts ) ) );
				}
			}
		}
		return $remarks;
	}

	/**
	 * Multiple choice question: question + 2-5 different answers, at least one correct.
	 *
	 * @param array    $q      Source.
	 * @param string[] $errors Collected errors.
	 * @param string   $where  Location label.
	 * @return array
	 */
	private static function vMultichoice( array $q, array &$errors, $where ): array {
		$clean             = array();
		$clean['question'] = self::vString( $q, 'question', 3, 300, $errors, $where . self::msg( 'lbl_sub_question' ) );
		$answers           = self::vList( $q, 'answers', 2, 5, $errors, $where . self::msg( 'lbl_sub_answers' ) );
		$correct           = 0;
		$clean['answers']  = array();
		$seen              = array(); // Answer as it will be saved => its number.
		foreach ( $answers as $j => $a ) {
			if ( ! is_array( $a ) ) {
				$errors[] = sprintf( self::msg( 'answer_not_object' ), $where, $j + 1 );
				continue;
			}
			$text = self::vString( self::literal( $a, 'text' ), 'text', 1, 200, $errors, sprintf( self::msg( 'lbl_sub_n_answer' ), $where, $j + 1 ) );
			$is   = self::vBool( $a, 'correct', $errors, sprintf( self::msg( 'lbl_sub_n_answer' ), $where, $j + 1 ) );
			if ( $is ) {
				++$correct;
			}
			$saved = (string) preg_replace( '/\s+/u', ' ', Params::paragraph( $text ) );
			if ( isset( $seen[ $saved ] ) ) {
				$errors[] = sprintf( self::msg( 'answers_repeated' ), $where, $seen[ $saved ], $j + 1 );
			} elseif ( '' !== $saved ) {
				$seen[ $saved ] = $j + 1;
			}
			$clean['answers'][] = array(
				'text'     => $text,
				'correct'  => $is,
				'feedback' => self::vOptional( $a, 'feedback', 500, $errors, sprintf( self::msg( 'lbl_sub_n_answer' ), $where, $j + 1 ) . self::msg( 'lbl_sub_feedback' ) ),
			);
		}
		if ( count( $clean['answers'] ) >= 2 && 0 === $correct ) {
			$errors[] = sprintf( self::msg( 'no_correct_answer' ), $where );
		}
		return $clean;
	}

	/**
	 * True/false: statement + correct + optional feedback.
	 *
	 * @param array    $data   Source.
	 * @param string[] $errors Collected errors.
	 * @return array
	 */
	private static function validateTruefalse( array $data, array &$errors ): array {
		$clean = array(
			'statement' => self::vString( $data, 'statement', 3, 300, $errors, self::msg( 'lbl_statement' ) ),
			'correct'   => self::vBool( $data, 'correct', $errors, self::msg( 'lbl_question_bare' ) ),
		);
		if ( ! array_key_exists( 'correct', $data ) ) {
			$errors[] = self::msg( 'truefalse_correct_required' );
		}
		foreach ( array( 'feedback_correct', 'feedback_wrong' ) as $key ) {
			$value = self::vOptional( $data, $key, 500, $errors, self::msg( 'lbl_' . $key ) );
			if ( '' !== $value ) {
				$clean[ $key ] = $value;
			}
		}
		return $clean;
	}

	/**
	 * Fill in the blanks: 1-10 text blocks in *answer* notation.
	 *
	 * @param array    $data   Source.
	 * @param string[] $errors Collected errors.
	 * @return array
	 */
	private static function validateBlanks( array $data, array &$errors ): array {
		$blocks = self::vList( $data, 'blocks', 1, 10, $errors, self::msg( 'lbl_blocks' ) );
		$clean  = array(
			'instruction' => self::vOptional( $data, 'instruction', 300, $errors, self::msg( 'lbl_instruction' ) ),
			'blocks'      => array(),
		);
		foreach ( $blocks as $i => $b ) {
			$where = sprintf( self::msg( 'lbl_n_block' ), $i + 1 );
			if ( ! is_array( $b ) ) {
				$errors[] = sprintf( self::msg( 'block_not_object' ), $where );
				continue;
			}
			$text = self::vString( $b, 'text_with_blanks', 5, 900, $errors, $where . self::msg( 'lbl_sub_text_blanks' ) );
			self::vBlanksNotation( $text, $errors, $where );
			$clean['blocks'][] = array( 'text_with_blanks' => $text );
		}
		return $clean;
	}

	/**
	 * Dialog cards: 4-50 cards with front, back and optional tip.
	 *
	 * @param array    $data   Source.
	 * @param string[] $errors Collected errors.
	 * @return array
	 */
	private static function validateDialogCards( array $data, array &$errors ): array {
		$cards = self::vList( $data, 'cards', 4, 50, $errors, self::msg( 'lbl_cards' ) );
		$clean = array(
			'description' => self::vOptional( $data, 'description', 500, $errors, self::msg( 'lbl_description' ) ),
			'cards'       => array(),
		);
		foreach ( $cards as $i => $c ) {
			$where = sprintf( self::msg( 'lbl_n_card' ), $i + 1 );
			if ( ! is_array( $c ) ) {
				$errors[] = sprintf( self::msg( 'card_not_object' ), $where );
				continue;
			}
			$c                = self::literal( self::literal( $c, 'front' ), 'back' );
			$clean['cards'][] = array(
				'front' => self::vString( $c, 'front', 1, 150, $errors, $where . self::msg( 'lbl_sub_front' ) ),
				'back'  => self::vString( $c, 'back', 1, 300, $errors, $where . self::msg( 'lbl_sub_back' ) ),
				'tip'   => self::vOptional( $c, 'tip', 300, $errors, $where . self::msg( 'lbl_sub_tip' ) ),
			);
		}
		return $clean;
	}

	/**
	 * Accordion: 2-15 panels with title and content.
	 *
	 * @param array    $data   Source.
	 * @param string[] $errors Collected errors.
	 * @return array
	 */
	private static function validateAccordion( array $data, array &$errors ): array {
		$panels = self::vList( $data, 'panels', 2, 15, $errors, self::msg( 'lbl_panels' ) );
		$clean  = array( 'panels' => array() );
		foreach ( $panels as $i => $p ) {
			$where = sprintf( self::msg( 'lbl_n_panel' ), $i + 1 );
			if ( ! is_array( $p ) ) {
				$errors[] = sprintf( self::msg( 'panel_not_object' ), $where );
				continue;
			}
			$clean['panels'][] = array(
				'title'   => self::vString( self::literal( $p, 'title' ), 'title', 2, 150, $errors, $where . self::msg( 'lbl_sub_title' ) ),
				'content' => self::vString( $p, 'content', 3, 2000, $errors, $where . self::msg( 'lbl_sub_content' ) ),
			);
		}
		return $clean;
	}
}
