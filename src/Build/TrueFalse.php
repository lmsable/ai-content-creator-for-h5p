<?php
/**
 * Builder: H5P.TrueFalse.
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
 * One true/false statement.
 */
final class TrueFalse {

	/**
	 * Builds the content.
	 *
	 * @param array  $data   Validated h5p-ai/v1 data.
	 * @param string $lang   Content language.
	 * @param string $locale UI locale for messages.
	 */
	public static function build( array $data, string $lang = 'en', string $locale = 'en' ): BuiltContent {
		$row = Libs::requireLib( 'H5P.TrueFalse', $locale );
		return new BuiltContent( $row, Params::paramsTruefalse( $data, $row, $lang ) );
	}
}
