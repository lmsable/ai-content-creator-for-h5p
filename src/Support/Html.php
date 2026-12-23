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
	 * Removes all tags, including script/style blocks with their content.
	 *
	 * @param string $text Text.
	 */
	public static function stripTags( string $text ): string {
		return wp_strip_all_tags( $text );
	}
}
