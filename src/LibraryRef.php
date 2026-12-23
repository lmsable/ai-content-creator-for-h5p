<?php
/**
 * Installed H5P library reference.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace LMSable\AiContentCreatorH5P;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * DTO of a row of the h5p_libraries table.
 */
final class LibraryRef {

	/**
	 * Library ID.
	 *
	 * @var int
	 */
	public $id;

	/**
	 * Machine name, e.g. H5P.MultiChoice.
	 *
	 * @var string
	 */
	public $machineName;

	/**
	 * Major version.
	 *
	 * @var int
	 */
	public $majorVersion;

	/**
	 * Minor version.
	 *
	 * @var int
	 */
	public $minorVersion;

	/**
	 * Raw JSON of the semantics column.
	 *
	 * @var string
	 */
	public $semanticsJson;

	/**
	 * Constructor.
	 *
	 * @param int    $id             Library ID.
	 * @param string $machine_name   Machine name.
	 * @param int    $major_version  Major version.
	 * @param int    $minor_version  Minor version.
	 * @param string $semantics_json Semantics JSON.
	 */
	public function __construct( int $id, string $machine_name, int $major_version, int $minor_version, string $semantics_json ) {
		$this->id            = $id;
		$this->machineName   = $machine_name;
		$this->majorVersion  = $major_version;
		$this->minorVersion  = $minor_version;
		$this->semanticsJson = $semantics_json;
	}

	/**
	 * Versioned name as used in semantics options and sub-content, e.g. "H5P.AdvancedText 1.1".
	 */
	public function versionedName(): string {
		return sprintf( '%s %d.%d', $this->machineName, $this->majorVersion, $this->minorVersion );
	}
}
