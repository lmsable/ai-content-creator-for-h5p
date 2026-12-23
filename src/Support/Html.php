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
	 * survives wp_kses() and tag stripping instead of being cut off.
	 *
	 * @param string $text Text.
	 */
	public static function encodeStrayLt( string $text ): string {
		return (string) preg_replace( '#<(?!/?(?:p|strong|em|ul|ol|li|h2|h3|br)(?:\s[^<>]*)?/?>)#i', '&lt;', $text );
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
