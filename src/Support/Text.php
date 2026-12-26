<?php
/**
 * Plain text normalization.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace LMSable\AiContentCreatorH5P\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plain text fields (titles, labels, card sides).
 */
final class Text {

	/**
	 * Strips tags and collapses whitespace (WordPress sanitize_text_field()). A "<" that
	 * does not start a whitelisted tag is kept as "&lt;" instead of cutting the text.
	 *
	 * @param string $str Text.
	 */
	public static function normalize( string $str ): string {
		return sanitize_text_field( Html::encodeStrayLt( $str ) );
	}

	/**
	 * Content title: plain text stored raw, like the H5P editor stores it (H5P escapes titles
	 * on output). A bare "<" (e.g. "x < 5") is kept instead of being saved as "&lt;".
	 *
	 * @param string $str Title.
	 */
	public static function title( string $str ): string {
		return str_replace( '&lt;', '<', self::normalize( $str ) );
	}
}
