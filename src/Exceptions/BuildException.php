<?php
/**
 * Build/save error.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace LMSable\AiContentCreatorH5P\Exceptions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Content could not be built or saved (missing library, save failed). The message is user-facing.
 */
final class BuildException extends \RuntimeException {

	const LIB_MISSING    = 'lib_missing';
	const SUBLIB_MISSING = 'sublib_missing';
	const SAVE_FAILED    = 'save_failed';
	const LIB_RESTRICTED = 'lib_restricted';

	/**
	 * Machine-readable error code.
	 *
	 * @var string
	 */
	private $error_code;

	/**
	 * Constructor.
	 *
	 * @param string $error_code Error code.
	 * @param string $message    User-facing message.
	 */
	public function __construct( string $error_code, string $message ) {
		$this->error_code = $error_code;
		parent::__construct( $message );
	}

	/**
	 * Error code.
	 */
	public function getErrorCode(): string {
		return $this->error_code;
	}
}
