<?php
/**
 * Library lookup for builders.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace LMSable\AiContentCreatorH5P\Build;

use LMSable\AiContentCreatorH5P\Exceptions\BuildException;
use LMSable\AiContentCreatorH5P\H5pAi;
use LMSable\AiContentCreatorH5P\LibraryRef;
use LMSable\AiContentCreatorH5P\Semantics\SublibResolver;
use LMSable\AiContentCreatorH5P\Support\Lang;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A content type that is not installed ends in a readable message, not a fatal error.
 */
final class Libs {

	/**
	 * Message from the builders catalog in the UI locale.
	 *
	 * @param string $locale UI locale.
	 * @param string $key    Message key.
	 */
	private static function message( string $locale, string $key ): string {
		$texts = Lang::load( $locale, 'builders' );
		if ( ! isset( $texts[ $key ] ) ) {
			$texts = Lang::load( 'en', 'builders' );
		}
		return isset( $texts[ $key ] ) ? (string) $texts[ $key ] : $key;
	}

	/**
	 * Latest runnable version of a library or BuildException.
	 *
	 * @param string $machine_name Machine name.
	 * @param string $locale       UI locale of the message.
	 */
	public static function requireLib( string $machine_name, string $locale = 'en' ): LibraryRef {
		$row = H5pAi::registry()->latestRunnable( $machine_name );
		if ( ! $row ) {
			$message = sprintf( self::message( $locale, 'lib_missing' ), $machine_name );
			throw new BuildException( BuildException::LIB_MISSING, $message ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Not output here; escaped where it is displayed.
		}
		return $row;
	}

	/**
	 * Sub-library allowed by the parent's semantics; returns array( versioned name, LibraryRef ).
	 *
	 * @param LibraryRef $parent       Parent library.
	 * @param string     $machine_name Sub-library machine name.
	 * @param string     $locale       UI locale of the message.
	 * @return array
	 */
	public static function requireSublib( LibraryRef $parent, string $machine_name, string $locale = 'en' ): array {
		$options = SublibResolver::options( $parent );
		if ( empty( $options[ $machine_name ] ) ) {
			$message = sprintf( self::message( $locale, 'sublib_not_allowed' ), $machine_name, $parent->machineName );
			throw new BuildException( BuildException::SUBLIB_MISSING, $message ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Not output here; escaped where it is displayed.
		}
		$row = null;
		if ( preg_match( '/^([A-Za-z0-9.\-]+) (\d+)\.(\d+)$/', $options[ $machine_name ], $m ) ) {
			$row = H5pAi::registry()->exactVersion( $m[1], (int) $m[2], (int) $m[3] );
		}
		if ( ! $row ) {
			$message = sprintf( self::message( $locale, 'sublib_missing' ), $options[ $machine_name ] );
			throw new BuildException( BuildException::SUBLIB_MISSING, $message ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Not output here; escaped where it is displayed.
		}
		return array( $options[ $machine_name ], $row );
	}
}
