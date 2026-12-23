<?php
/**
 * Builder: H5P.Dialogcards.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace LMSable\AiContentCreatorH5P\Build;

use LMSable\AiContentCreatorH5P\Semantics\Defaults;
use LMSable\AiContentCreatorH5P\Support\Html;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Flashcards with a front, a back and an optional tip.
 */
final class DialogCards {

	/**
	 * Builds the content.
	 *
	 * @param array  $data   Validated h5p-ai/v1 data.
	 * @param string $lang   Content language.
	 * @param string $locale UI locale for messages.
	 */
	public static function build( array $data, string $lang = 'en', string $locale = 'en' ): BuiltContent {
		$row = Libs::requireLib( 'H5P.Dialogcards', $locale );

		$dialogs = array();
		foreach ( (array) $data['cards'] as $card ) {
			$dialogs[] = array(
				'text'   => Params::paragraphCentered( $card['front'] ),
				'answer' => Params::paragraphCentered( $card['back'] ),
				'tips'   => array(
					'front' => ! empty( $card['tip'] ) ? Params::text( $card['tip'] ) : '',
					'back'  => '',
				),
			);
		}

		$params = Defaults::merge(
			Defaults::of( $row, $lang ),
			array(
				'title'       => '<p style="text-align: center;">' . Html::esc( Params::text( $data['title'] ) ) . '</p>',
				'description' => ! empty( $data['description'] ) ? Params::paragraphCentered( $data['description'] ) : '',
				'dialogs'     => $dialogs,
			)
		);

		return new BuiltContent( $row, $params );
	}
}
