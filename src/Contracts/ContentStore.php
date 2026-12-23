<?php
/**
 * Port: content store.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace LMSable\AiContentCreatorH5P\Contracts;

use LMSable\AiContentCreatorH5P\LibraryRef;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Saves built parameters as native H5P content.
 */
interface ContentStore {

	/**
	 * Saves the content.
	 *
	 * @param LibraryRef $library  Main library.
	 * @param array      $params   Content parameters.
	 * @param string     $title    Content title.
	 * @param string     $language Content language code.
	 * @return int Content ID.
	 * @throws \LMSable\AiContentCreatorH5P\Exceptions\BuildException When saving fails.
	 */
	public function save( LibraryRef $library, array $params, string $title, string $language ): int;
}
