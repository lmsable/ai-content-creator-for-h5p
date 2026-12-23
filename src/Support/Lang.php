<?php
/**
 * Message and prompt catalogs.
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
 * Loads per-locale PHP catalogs from resources/ and picks plural forms.
 * Catalog locales: en (default), pl, cs.
 */
final class Lang {

	/**
	 * Loaded catalogs.
	 *
	 * @var array<string, array>
	 */
	private static $cache = array();

	/**
	 * Allowed catalog locales (also guards the include path).
	 */
	const LOCALES = array( 'en', 'pl', 'cs' );

	/**
	 * Message catalog (resources/lang/{locale}/{file}.php).
	 *
	 * @param string $locale Catalog locale.
	 * @param string $file   Catalog name.
	 * @return array
	 */
	public static function load( string $locale, string $file ): array {
		return self::read( 'lang', $locale, $file );
	}

	/**
	 * Prompt catalog (resources/prompts/{locale}/{file}.php).
	 *
	 * @param string $locale Catalog locale.
	 * @param string $file   Catalog name.
	 * @return array
	 */
	public static function loadPrompt( string $locale, string $file ): array {
		return self::read( 'prompts', $locale, $file );
	}

	/**
	 * Reads a catalog; unknown locales and names return an empty array.
	 *
	 * @param string $dir    Subdirectory of resources/.
	 * @param string $locale Locale.
	 * @param string $file   Catalog name.
	 * @return array
	 */
	private static function read( string $dir, string $locale, string $file ): array {
		if ( ! in_array( $locale, self::LOCALES, true ) || ! preg_match( '/^[a-z0-9-]+$/', $file ) ) {
			return array();
		}
		$key = $dir . '::' . $locale . '::' . $file;
		if ( ! isset( self::$cache[ $key ] ) ) {
			$path = dirname( __DIR__, 2 ) . '/resources/' . $dir . '/' . $locale . '/' . $file . '.php';
			$data = file_exists( $path ) ? require $path : array();

			self::$cache[ $key ] = is_array( $data ) ? $data : array();
		}
		return self::$cache[ $key ];
	}

	/**
	 * Plural form for the locale: en = one/other, pl and cs = one/few/many.
	 *
	 * @param string      $locale Locale.
	 * @param int         $n      Number.
	 * @param string      $one    Form for 1.
	 * @param string      $few    Form for 2-4 (pl, cs) or plural (en).
	 * @param string|null $many   Form for 5+ (pl, cs).
	 */
	public static function plural( string $locale, int $n, string $one, string $few, ?string $many = null ): string {
		if ( 1 === $n ) {
			return $one;
		}
		$many = null === $many ? $few : $many;
		$d    = $n % 10;
		$h    = $n % 100;
		if ( 'pl' === $locale ) {
			return ( $d >= 2 && $d <= 4 && ( $h < 12 || $h > 14 ) ) ? $few : $many;
		}
		if ( 'cs' === $locale ) {
			return ( $n >= 2 && $n <= 4 ) ? $few : $many;
		}
		return $few;
	}
}
