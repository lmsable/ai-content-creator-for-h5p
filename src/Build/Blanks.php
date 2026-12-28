<?php
/**
 * Builder: H5P.Blanks.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace LMSable\AiContentCreatorH5P\Build;

use LMSable\AiContentCreatorH5P\Semantics\Defaults;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fill in the blanks: each text block becomes one item of the questions list.
 */
final class Blanks {

	/**
	 * Builds the content.
	 *
	 * @param array  $data   Validated h5p-ai/v1 data: instruction? + blocks[].text_with_blanks.
	 * @param string $lang   Content language.
	 * @param string $locale UI locale for messages.
	 */
	public static function build( array $data, string $lang = 'en', string $locale = 'en' ): BuiltContent {
		$row = Libs::requireLib( 'H5P.Blanks', $locale );

		$questions = array();
		foreach ( (array) $data['blocks'] as $block ) {
			$questions[] = Params::blanksQuestionHtml( $block['text_with_blanks'] );
		}

		$params = array(
			'questions'       => $questions,
			'overallFeedback' => Params::overallFeedback(),
		);
		if ( '' !== (string) ( $data['instruction'] ?? '' ) ) {
			$params['text'] = Params::paragraph( $data['instruction'] );
		}

		return new BuiltContent( $row, Defaults::merge( Defaults::of( $row, $lang ), $params ) );
	}
}
