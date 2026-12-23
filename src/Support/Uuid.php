<?php
/**
 * UUID helper.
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
 * Sub-content IDs.
 */
final class Uuid {

	/**
	 * Random UUID v4 (wp_generate_uuid4()).
	 */
	public static function v4(): string {
		return wp_generate_uuid4();
	}
}
