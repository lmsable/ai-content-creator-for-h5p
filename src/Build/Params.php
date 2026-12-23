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
	 * Plain text or whitelisted HTML -> safe HTML paragraph.
	 *
	 * @param string $text Text.
	 */
	public static function paragraph( $text ): string {
		$text = trim( (string) $text );
		if ( '' === $text ) {
			return '';
		}
		if ( false === strpos( $text, '<' ) ) {
			return '<p>' . Html::esc( $text ) . '</p>';
		}
		$html = self::kses( Html::encodeStrayLt( $text ) );
		return preg_match( '/^\s*<(p|ul|ol|h2|h3)\b/i', $html ) ? $html : '<p>' . $html . '</p>';
	}

	/**
	 * Like paragraph(), centered (dialog cards).
	 *
	 * @param string $text Text.
	 */
	public static function paragraphCentered( $text ): string {
		$text = trim( (string) $text );
		if ( '' === $text ) {
			return '';
		}
		if ( false === strpos( $text, '<' ) ) {
			return '<p style="text-align: center;">' . Html::esc( $text ) . '</p>';
		}
		$html = self::kses( Html::encodeStrayLt( $text ) );
		if ( ! preg_match( '/^\s*<(p|ul|ol|h2|h3)\b/i', $html ) ) {
			return '<p style="text-align: center;">' . $html . '</p>';
		}
		// The text already had HTML: drop a style from the first <p> and center it.
		$html = (string) preg_replace( '/^(\s*<p[^>]*?)\s+style="[^"]*"([^>]*>)/i', '\\1\\2', $html, 1 );
		return (string) preg_replace( '/^(\s*)<p([^>]*)>/i', '\\1<p style="text-align: center;"\\2>', $html, 1 );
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
			'question'        => self::paragraph( $q['question'] ),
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
			'question' => self::paragraph( $q['statement'] ),
			'correct'  => true === $q['correct'] ? 'true' : 'false',
		);
		$behaviour = array();
		if ( ! empty( $q['feedback_correct'] ) ) {
			$behaviour['feedbackOnCorrect'] = self::text( $q['feedback_correct'] );
		}
		if ( ! empty( $q['feedback_wrong'] ) ) {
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
		$parts = preg_split( '/\R{2,}/', trim( (string) $text ) );
		$html  = '';
		foreach ( (array) $parts as $part ) {
			$part = trim( Html::stripTags( Html::encodeStrayLt( (string) $part ) ) );
			if ( '' !== $part ) {
				$html .= '<p>' . Html::esc( $part ) . '</p>';
			}
		}
		return $html;
	}
}
