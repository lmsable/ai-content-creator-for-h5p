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
	 * Strips tags and collapses whitespace, like sanitize_text_field(), but keeps percent
	 * sequences such as "%20" (sanitize_text_field() deletes them from the text). A "<" that
	 * does not start a whitelisted tag is kept as "&lt;" instead of cutting the text.
	 *
	 * @param string $str Text.
	 */
	public static function normalize( string $str ): string {
		$text = wp_strip_all_tags( Html::spaceBlockTags( Html::encodeStrayLt( wp_check_invalid_utf8( $str ) ) ) );
		return trim( (string) preg_replace( '/[\r\n\t ]+/', ' ', $text ) );
	}

	/**
	 * Content title: plain text stored raw, like the H5P editor stores it (H5P escapes titles
	 * on output). "<" and ">" (e.g. "x < 5") are kept instead of being saved as entities.
	 *
	 * @param string $str Title.
	 */
	public static function title( string $str ): string {
		return str_replace( array( '&lt;', '&gt;' ), array( '<', '>' ), self::normalize( $str ) );
	}
}
