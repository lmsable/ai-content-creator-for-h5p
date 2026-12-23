<?php
/**
 * Builder: H5P.MultiChoice.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace LMSable\AiContentCreatorH5P\Build;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One multiple choice question. Single or multiple answer mode is picked by the library
 * itself (behaviour.type "auto") from the number of correct answers.
 */
final class MultiChoice {

	/**
	 * Builds the content.
	 *
	 * @param array  $data   Validated h5p-ai/v1 data.
	 * @param string $lang   Content language.
	 * @param string $locale UI locale for messages.
	 */
	public static function build( array $data, string $lang = 'en', string $locale = 'en' ): BuiltContent {
		$row = Libs::requireLib( 'H5P.MultiChoice', $locale );
		return new BuiltContent( $row, Params::paramsMultichoice( $data, $row, $lang ) );
	}
}
