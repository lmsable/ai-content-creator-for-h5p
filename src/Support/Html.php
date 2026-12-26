<?php
/**
 * HTML helpers.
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
 * Small HTML helpers (thin wrappers over WordPress functions).
 */
final class Html {

	/**
	 * Escapes text for HTML output without double-encoding existing entities.
	 *
	 * @param string $text Text.
	 */
	public static function esc( string $text ): string {
		return esc_html( $text );
	}

	/**
	 * Encodes every "<" that does not start a whitelisted h5p-ai/v1 tag
	 * (p, strong, em, ul, ol, li, h2, h3, br), so text such as "x<5" or "< 8 characters"
	 * survives wp_kses() and tag stripping instead of being cut off. A tag without its pair
	 * ("What does <strong> do?") is text about HTML, not formatting, so it is encoded too.
	 *
	 * @param string $text Text.
	 */
	public static function encodeStrayLt( string $text ): string {
		$text = (string) preg_replace( '#<(?!/?(?:p|strong|em|ul|ol|li|h2|h3|br)(?:\s[^<>]*)?/?>)#i', '&lt;', $text );
		foreach ( array( 'strong', 'em', 'ul', 'ol', 'h2', 'h3', 'p', 'li' ) as $tag ) {
			$opening = preg_match( '#<' . $tag . '(?:\s[^<>]*)?>#i', $text );
			$closing = preg_match( '#</' . $tag . '\s*>#i', $text );
			if ( $opening === $closing ) {
				continue;
			}
			// HTML allows <p> and <li> without the closing tag: a field that starts with <p>, a list.
			if ( ( 'p' === $tag && preg_match( '#^\s*<p[\s>]#i', $text ) ) || ( 'li' === $tag && preg_match( '#<[uo]l[\s>]#i', $text ) ) ) {
				continue;
			}
			$text = (string) preg_replace( '#<(?=/?' . $tag . '(?:\s[^<>]*)?>)#i', '&lt;', $text );
		}
		return $text;
	}

	/**
	 * A short field that consists only of tags (the answer "<p>" to a question about HTML)
	 * is meant literally: its tags are encoded. Other text is returned unchanged.
	 *
	 * @param string $text Text.
	 */
	public static function literalTags( string $text ): string {
		return '' !== trim( $text ) && '' === trim( self::visibleText( $text ) ) ? str_replace( '<', '&lt;', $text ) : $text;
	}

	/**
	 * Puts a space in place of block tags and <br>, so that removing the tags
	 * does not join words ("one<br>two" -> "one two").
	 *
	 * @param string $text Text.
	 */
	public static function spaceBlockTags( string $text ): string {
		return (string) preg_replace( '#</?(?:p|ul|ol|li|h2|h3|br)(?:\s[^<>]*)?/?>#i', ' ', $text );
	}

	/**
	 * Visible text of a field (whitelisted tags removed, entities decoded); used for length checks.
	 *
	 * @param string $text Text.
	 */
	public static function visibleText( string $text ): string {
		return html_entity_decode( wp_strip_all_tags( self::encodeStrayLt( $text ) ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Removes all tags, including script/style blocks with their content.
	 *
	 * @param string $text Text.
	 */
	public static function stripTags( string $text ): string {
		return wp_strip_all_tags( $text );
	}
}
