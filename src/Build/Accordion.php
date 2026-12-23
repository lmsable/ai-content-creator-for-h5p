<?php
/**
 * Builder: H5P.Accordion.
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
 * FAQ or topic panels; each panel holds an H5P.AdvancedText sub-content.
 */
final class Accordion {

	/**
	 * Builds the content.
	 *
	 * @param array  $data   Validated h5p-ai/v1 data.
	 * @param string $lang   Content language.
	 * @param string $locale UI locale for messages.
	 */
	public static function build( array $data, string $lang = 'en', string $locale = 'en' ): BuiltContent {
		$row = Libs::requireLib( 'H5P.Accordion', $locale );

		list( $text_versioned ) = Libs::requireSublib( $row, 'H5P.AdvancedText', $locale );

		$panels = array();
		foreach ( (array) $data['panels'] as $p ) {
			$panels[] = array(
				'title'   => Params::text( $p['title'] ),
				'content' => Params::subcontent(
					$text_versioned,
					array( 'text' => Params::paragraph( $p['content'] ) ),
					$p['title'],
					'Text'
				),
			);
		}

		$params = Defaults::merge(
			Defaults::of( $row, $lang ),
			array(
				'panels' => $panels,
				'hTag'   => 'h2',
			)
		);

		return new BuiltContent( $row, $params );
	}
}
