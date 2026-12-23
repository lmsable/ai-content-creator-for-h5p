<?php
/**
 * Allowed sub-libraries of a library.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace LMSable\AiContentCreatorH5P\Semantics;

use LMSable\AiContentCreatorH5P\LibraryRef;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Map machineName => "H5P.X major.minor" from all library fields in the parent's semantics
 * (for example the panel content library of H5P.Accordion).
 */
final class SublibResolver {

	/**
	 * Cache per library ID.
	 *
	 * @var array<int, array>
	 */
	private static $cache = array();

	/**
	 * Allowed sub-libraries.
	 *
	 * @param LibraryRef $lib Parent library.
	 * @return array<string, string>
	 */
	public static function options( LibraryRef $lib ): array {
		if ( isset( self::$cache[ $lib->id ] ) ) {
			return self::$cache[ $lib->id ];
		}
		$sem = json_decode( $lib->semanticsJson );
		$sem = is_array( $sem ) ? $sem : array();

		$map  = array();
		$walk = function ( $fields ) use ( &$walk, &$map ) {
			foreach ( (array) $fields as $f ) {
				if ( ! is_object( $f ) || ! isset( $f->type ) ) {
					continue;
				}
				if ( 'library' === $f->type && ! empty( $f->options ) ) {
					foreach ( (array) $f->options as $opt ) {
						$machine = preg_replace( '/ .*/', '', (string) $opt );
						if ( ! isset( $map[ $machine ] ) ) {
							$map[ $machine ] = (string) $opt;
						}
					}
				} elseif ( 'group' === $f->type && ! empty( $f->fields ) ) {
					$walk( $f->fields );
				} elseif ( 'list' === $f->type && ! empty( $f->field ) ) {
					$walk( array( $f->field ) );
				}
			}
		};
		$walk( $sem );
		self::$cache[ $lib->id ] = $map;
		return $map;
	}
}
