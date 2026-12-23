<?php
/**
 * Supported content types.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace LMSable\AiContentCreatorH5P;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Content types of the h5p-ai/v1 format: schema slug => H5P library machine name.
 */
final class Types {

	/**
	 * Map of supported types.
	 *
	 * @return array<string, string>
	 */
	public static function all(): array {
		return array(
			'multichoice'  => 'H5P.MultiChoice',
			'truefalse'    => 'H5P.TrueFalse',
			'blanks'       => 'H5P.Blanks',
			'dialog-cards' => 'H5P.Dialogcards',
			'accordion'    => 'H5P.Accordion',
		);
	}

	/**
	 * Count bounds per type: array( min, max, default ) of the main repeated element
	 * (answers, statements, text blocks, cards, panels).
	 *
	 * @param string $type Type slug.
	 * @return int[]
	 */
	public static function countBounds( string $type ): array {
		$bounds = array(
			'multichoice'  => array( 2, 5, 4 ),
			'truefalse'    => array( 1, 1, 1 ),
			'blanks'       => array( 1, 10, 3 ),
			'dialog-cards' => array( 4, 50, 10 ),
			'accordion'    => array( 2, 15, 5 ),
		);
		if ( ! isset( $bounds[ $type ] ) ) {
			throw new \InvalidArgumentException( 'Unknown type: ' . $type ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Not output here; escaped where it is displayed.
		}
		return $bounds[ $type ];
	}

	/**
	 * Builder class per type.
	 *
	 * @return array<string, class-string>
	 */
	public static function builders(): array {
		return array(
			'multichoice'  => Build\MultiChoice::class,
			'truefalse'    => Build\TrueFalse::class,
			'blanks'       => Build\Blanks::class,
			'dialog-cards' => Build\DialogCards::class,
			'accordion'    => Build\Accordion::class,
		);
	}
}
