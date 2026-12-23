<?php
/**
 * Parameter defaults from library semantics.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace LMSable\AiContentCreatorH5P\Semantics;

use LMSable\AiContentCreatorH5P\H5pAi;
use LMSable\AiContentCreatorH5P\LibraryRef;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default parameters derived from a library's semantics, with the library's own
 * translation for the content language laid over them (positional mirror, the same
 * way the H5P editor merges translations). Lists, libraries and media are skipped:
 * the builder fills the content fields and H5P fills in the rest when it filters
 * the parameters.
 */
final class Defaults {

	/**
	 * Cache per library ID and language.
	 *
	 * @var array<string, array>
	 */
	private static $cache = array();

	/**
	 * Defaults of a library for a content language.
	 *
	 * @param LibraryRef $lib  Library.
	 * @param string     $lang Content language code.
	 * @return array
	 */
	public static function of( LibraryRef $lib, $lang = 'en' ): array {
		$key = $lib->id . '::' . $lang;
		if ( ! isset( self::$cache[ $key ] ) ) {
			$sem = json_decode( $lib->semanticsJson );
			$sem = is_array( $sem ) ? $sem : array();

			$trans = null;
			if ( 'en' !== $lang ) {
				$json = H5pAi::registry()->translationJson( $lib, (string) $lang );
				if ( $json ) {
					$t = json_decode( $json );
					if ( $t && isset( $t->semantics ) && is_array( $t->semantics ) ) {
						$trans = $t->semantics;
					}
				}
			}

			self::$cache[ $key ] = self::walk( $sem, $trans );
		}
		return self::$cache[ $key ];
	}

	/**
	 * Recursive collection of defaults.
	 *
	 * @param array      $fields Semantics fields.
	 * @param array|null $trans  Positional translation mirror or null.
	 * @return array
	 */
	private static function walk( $fields, $trans ) {
		$out = array();
		foreach ( (array) $fields as $i => $f ) {
			if ( ! is_object( $f ) || empty( $f->name ) || empty( $f->type ) ) {
				continue;
			}
			$t = ( is_array( $trans ) && isset( $trans[ $i ] ) && is_object( $trans[ $i ] ) ) ? $trans[ $i ] : null;
			switch ( $f->type ) {
				case 'group':
					$sub = self::walk(
						isset( $f->fields ) ? $f->fields : array(),
						( $t && isset( $t->fields ) && is_array( $t->fields ) ) ? $t->fields : null
					);
					if ( ! empty( $sub ) ) {
						$out[ $f->name ] = $sub;
					}
					break;
				case 'text':
				case 'select':
				case 'number':
				case 'boolean':
					$def = null;
					if ( $t && isset( $t->default ) && is_scalar( $t->default ) ) {
						$def = $t->default;
					} elseif ( isset( $f->default ) && is_scalar( $f->default ) ) {
						$def = $f->default;
					}
					if ( null !== $def ) {
						$out[ $f->name ] = $def;
					}
					break;
				default:
					// list / library / image / video / audio: skipped.
					break;
			}
		}
		return $out;
	}

	/**
	 * Recursive merge: builder values override defaults, associative arrays are merged deeply.
	 *
	 * @param array $defaults Defaults.
	 * @param array $values   Builder values.
	 * @return array
	 */
	public static function merge( array $defaults, array $values ) {
		foreach ( $values as $k => $v ) {
			if ( is_array( $v ) && isset( $defaults[ $k ] ) && is_array( $defaults[ $k ] )
				&& array_keys( $v ) !== range( 0, count( $v ) - 1 ) ) {
				$defaults[ $k ] = self::merge( $defaults[ $k ], $v );
			} else {
				$defaults[ $k ] = $v;
			}
		}
		return $defaults;
	}
}
