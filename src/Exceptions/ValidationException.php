<?php
/**
 * Validation error.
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
 * The pasted JSON did not pass h5p-ai/v1 validation.
 * getErrors() returns the full list of messages, so the user can paste it back into the chat.
 */
final class ValidationException extends \RuntimeException {

	/**
	 * Collected messages.
	 *
	 * @var string[]
	 */
	private $errors;

	/**
	 * Constructor.
	 *
	 * @param string[] $errors  Collected messages (may be empty when $message is a single error).
	 * @param string   $message Message; built from $errors when empty.
	 */
	public function __construct( array $errors, string $message = '' ) {
		$this->errors = array_values( $errors );
		parent::__construct( '' !== $message ? $message : implode( "\n", $this->errors ) );
	}

	/**
	 * Collected messages.
	 *
	 * @return string[]
	 */
	public function getErrors(): array {
		return $this->errors;
	}
}
