<?php
/**
 * Port: HTML sanitizer.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace LMSable\AiContentCreatorH5P\Contracts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sanitizes HTML of content fields to the h5p-ai/v1 whitelist:
 * p, strong, em, ul, ol, li, h2, h3, br.
 */
interface HtmlSanitizer {

	/**
	 * Sanitizes HTML.
	 *
	 * @param string $html Raw HTML.
	 * @return string
	 */
	public function sanitize( string $html ): string;
}
