<?php
/**
 * Shared parameter helpers for builders.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace LMSable\AiContentCreatorH5P\Build;

use LMSable\AiContentCreatorH5P\H5pAi;
use LMSable\AiContentCreatorH5P\LibraryRef;
use LMSable\AiContentCreatorH5P\Semantics\Defaults;
use LMSable\AiContentCreatorH5P\Support\Html;
use LMSable\AiContentCreatorH5P\Support\Text;
use LMSable\AiContentCreatorH5P\Support\Uuid;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * HTML sanitizing, sub-content and question parameters shared by the builders.
 */
final class Params {

	/**
	 * One or more empty lines. Not \R: without the /u flag it also matches the byte 0x85,
	 * which is a part of letters such as "ą".
	 */
	private const EMPTY_LINE = '/(?>\r\n|\n|\r)\s*(?:\n|\r)/';

	/**
	 * HTML limited to the h5p-ai/v1 whitelist.
	 *
	 * @param string $html HTML.
	 */
	public static function kses( $html ): string {
		return H5pAi::sanitizer()->sanitize( (string) $html );
	}

	/**
	 * Plain text without HTML (titles, labels, card sides).
	 *
	 * @param string $value Text.
	 */
	public static function text( $value ): string {
		return Text::normalize( (string) $value );
	}

	/**
	 * Plain text or whitelisted HTML -> safe HTML. In plain text an empty line starts
	 * a new paragraph and a line break is kept.
	 *
	 * @param string $text Text.
	 */
	public static function paragraph( $text ): string {
		$text = Html::encodeStrayLt( trim( (string) $text ) );
		if ( '' === $text ) {
			return '';
		}
		if ( false === strpos( $text, '<' ) ) {
			$parts = (array) preg_split( self::EMPTY_LINE, Html::esc( $text ) );
			return '<p>' . implode( '</p><p>', array_map( array( self::class, 'lineBreaks' ), $parts ) ) . '</p>';
		}
		$html = self::kses( $text );
		return preg_match( '/^\s*<(p|ul|ol|h2|h3)\b/i', $html ) ? $html : '<p>' . $html . '</p>';
	}

	/**
	 * Line breaks of plain text as <br>.
	 *
	 * @param string $text Escaped text.
	 */
	private static function lineBreaks( string $text ): string {
		return (string) preg_replace( '/[ \t]*(?:\r\n|\n|\r)[ \t]*/', '<br>', trim( $text ) );
	}

	/**
	 * Like paragraph(), for question fields: H5P allows headings there, but not lists.
	 *
	 * @param string $text Text.
	 */
	public static function questionHtml( $text ): string {
		return self::withoutLists( self::paragraph( $text ), true );
	}

	/**
	 * Like paragraph(), centered (dialog cards). H5P allows neither lists nor headings there.
	 *
	 * @param string $text Text.
	 */
	public static function paragraphCentered( $text ): string {
		return str_ireplace( '<p>', '<p style="text-align: center;">', self::withoutLists( self::paragraph( $text ), false ) );
	}

	/**
	 * Rewrites lists (and optionally headings) as paragraphs. H5P deletes tags that a field's
	 * semantics do not allow and keeps their text, so "<li>one</li><li>two</li>" would be
	 * shown as "onetwo".
	 *
	 * @param string $html          Sanitized HTML (tags without attributes).
	 * @param bool   $keep_headings Whether the field allows h2 and h3.
	 */
	private static function withoutLists( string $html, bool $keep_headings ): string {
		if ( ! preg_match( '#<(?:ul|ol|li|h2|h3)>#i', $html ) ) {
			return $html;
		}
		// Innermost lists first, so nested lists are converted too.
		do {
			$html = (string) preg_replace_callback(
				'#<(ul|ol)>((?:(?!<(?:ul|ol)>).)*?)</\1>#is',
				static function ( array $m ): string {
					$out    = '';
					$number = 0;
					foreach ( (array) preg_split( '#</?li>#i', $m[2] ) as $item ) {
						$item = trim( (string) preg_replace( '#^\s*<p>#i', '', (string) $item ) );
						if ( '' === $item ) {
							continue;
						}
						++$number;
						$out .= '<p>' . ( 'ol' === strtolower( $m[1] ) ? $number . '. ' : '• ' ) . $item . '</p>';
					}
					return $out;
				},
				$html,
				-1,
				$count
			);
		} while ( $count > 0 );

		if ( ! $keep_headings ) {
			$html = (string) preg_replace( '#<(h2|h3)>(.*?)</\1>#is', '<p><strong>$2</strong></p>', $html );
		}

		// Every run of text becomes one paragraph; leftovers of unclosed lists only separate runs.
		$out   = '';
		$parts = preg_split( '#(<(?:h2|h3)>.*?</(?:h2|h3)>)|</?(?:p|ul|ol|li)>#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY );
		foreach ( (array) $parts as $part ) {
			$part = trim( (string) $part );
			if ( '' !== $part ) {
				$out .= preg_match( '#^<h[23]>#i', $part ) ? $part : '<p>' . $part . '</p>';
			}
		}
		return $out;
	}

	/**
	 * H5P sub-content: { library, params, subContentId, metadata }.
	 *
	 * @param string $versioned    Versioned library name from the parent's semantics.
	 * @param array  $params       Parameters.
	 * @param string $title        Metadata title.
	 * @param string $content_type Metadata content type.
	 * @return array
	 */
	public static function subcontent( $versioned, array $params, $title, $content_type ): array {
		return array(
			'library'      => $versioned,
			'params'       => $params,
			'subContentId' => Uuid::v4(),
			'metadata'     => array(
				'contentType' => $content_type,
				'license'     => 'U',
				'title'       => self::text( $title ),
			),
		);
	}

	/**
	 * Default overall feedback range.
	 *
	 * The list itself, not wrapped in a key of the same name: H5P flattens single-field
	 * groups, and "overallFeedback" is a single-field group in these libraries.
	 *
	 * @return array
	 */
	public static function overallFeedback(): array {
		return array(
			array(
				'from' => 0,
				'to'   => 100,
			),
		);
	}

	/**
	 * H5P.MultiChoice parameters from { question, answers: [ { text, correct, feedback? } ] }.
	 *
	 * @param array      $q    Validated question.
	 * @param LibraryRef $lib  Library.
	 * @param string     $lang Content language.
	 * @return array
	 */
	public static function paramsMultichoice( array $q, LibraryRef $lib, $lang = 'en' ): array {
		$answers = array();
		foreach ( (array) $q['answers'] as $a ) {
			$answers[] = array(
				'text'            => '<div>' . Html::esc( self::text( $a['text'] ) ) . '</div>',
				'correct'         => true === $a['correct'],
				'tipsAndFeedback' => array(
					'tip'               => '',
					'chosenFeedback'    => isset( $a['feedback'] ) ? self::text( $a['feedback'] ) : '',
					'notChosenFeedback' => '',
				),
			);
		}
		$params = array(
			'question'        => self::questionHtml( $q['question'] ),
			'answers'         => $answers,
			'overallFeedback' => self::overallFeedback(),
		);
		return Defaults::merge( Defaults::of( $lib, $lang ), $params );
	}

	/**
	 * H5P.TrueFalse parameters from { statement, correct, feedback_correct?, feedback_wrong? }.
	 *
	 * @param array      $q    Validated statement.
	 * @param LibraryRef $lib  Library.
	 * @param string     $lang Content language.
	 * @return array
	 */
	public static function paramsTruefalse( array $q, LibraryRef $lib, $lang = 'en' ): array {
		$params    = array(
			'question' => self::questionHtml( $q['statement'] ),
			'correct'  => true === $q['correct'] ? 'true' : 'false',
		);
		$behaviour = array();
		if ( '' !== self::text( $q['feedback_correct'] ?? '' ) ) {
			$behaviour['feedbackOnCorrect'] = self::text( $q['feedback_correct'] );
		}
		if ( '' !== self::text( $q['feedback_wrong'] ?? '' ) ) {
			$behaviour['feedbackOnWrong'] = self::text( $q['feedback_wrong'] );
		}
		if ( $behaviour ) {
			$params['behaviour'] = $behaviour;
		}
		return Defaults::merge( Defaults::of( $lib, $lang ), $params );
	}

	/**
	 * Text with blanks: escape HTML, keep the *answer* notation and paragraph breaks.
	 *
	 * @param string $text Text with blanks.
	 */
	public static function blanksQuestionHtml( $text ): string {
		$html = '';
		foreach ( (array) preg_split( self::EMPTY_LINE, self::blanksPlainText( $text ) ) as $part ) {
			$part = trim( (string) $part );
			if ( '' !== $part ) {
				$html .= '<p>' . self::lineBreaks( Html::esc( $part ) ) . '</p>';
			}
		}
		return $html;
	}

	/**
	 * Text with blanks without tags: paragraphs are separated by an empty line, <br> is a space.
	 * The validator checks the *answer* notation in this form, the one that is saved.
	 *
	 * @param string $text Text with blanks.
	 */
	public static function blanksPlainText( $text ): string {
		$text = Html::encodeStrayLt( trim( (string) $text ) );
		$text = (string) preg_replace( '#</(?:p|ul|ol|li|h2|h3)\s*>#i', "\n\n", $text );
		return trim( Html::stripTags( Html::spaceBlockTags( $text ) ) );
	}
}
