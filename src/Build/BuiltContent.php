<?php
/**
 * Builder result.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace LMSable\AiContentCreatorH5P\Build;

use LMSable\AiContentCreatorH5P\LibraryRef;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Library plus complete parameters, ready for the content store.
 */
final class BuiltContent {

	/**
	 * Main library.
	 *
	 * @var LibraryRef
	 */
	public $library;

	/**
	 * Content parameters.
	 *
	 * @var array
	 */
	public $params;

	/**
	 * Constructor.
	 *
	 * @param LibraryRef $library Main library.
	 * @param array      $params  Content parameters.
	 */
	public function __construct( LibraryRef $library, array $params ) {
		$this->library = $library;
		$this->params  = $params;
	}
}
