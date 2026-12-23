<?php
/**
 * Port: installed H5P libraries.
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
 * Access to the H5P libraries installed on the site.
 */
interface LibraryRegistry {

	/**
	 * Latest installed runnable version of a library.
	 *
	 * @param string $machine_name Machine name.
	 * @throws \LMSable\AiContentCreatorH5P\Exceptions\BuildException When the current user may not use the library.
	 */
	public function latestRunnable( string $machine_name ): ?LibraryRef;

	/**
	 * Exact version (runnable or not), used for sub-libraries.
	 *
	 * @param string $machine_name  Machine name.
	 * @param int    $major_version Major version.
	 * @param int    $minor_version Minor version.
	 */
	public function exactVersion( string $machine_name, int $major_version, int $minor_version ): ?LibraryRef;

	/**
	 * Raw JSON of the library's semantics translation, or null.
	 *
	 * @param LibraryRef $library       Library.
	 * @param string     $language_code Language code.
	 */
	public function translationJson( LibraryRef $library, string $language_code ): ?string;
}
