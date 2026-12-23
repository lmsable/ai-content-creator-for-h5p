<?php
/**
 * Service locator for the platform ports.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace LMSable\AiContentCreatorH5P;

use LMSable\AiContentCreatorH5P\Contracts\ContentStore;
use LMSable\AiContentCreatorH5P\Contracts\HtmlSanitizer;
use LMSable\AiContentCreatorH5P\Contracts\LibraryRegistry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The WordPress adapter registers the ports once (plugin bootstrap); the library code reads them here.
 */
final class H5pAi {

	/**
	 * Library registry.
	 *
	 * @var LibraryRegistry|null
	 */
	private static $registry = null;

	/**
	 * HTML sanitizer.
	 *
	 * @var HtmlSanitizer|null
	 */
	private static $sanitizer = null;

	/**
	 * Content store.
	 *
	 * @var ContentStore|null
	 */
	private static $store = null;

	/**
	 * Registers the ports.
	 *
	 * @param LibraryRegistry $registry  Library registry.
	 * @param HtmlSanitizer   $sanitizer HTML sanitizer.
	 * @param ContentStore    $store     Content store.
	 */
	public static function boot( LibraryRegistry $registry, HtmlSanitizer $sanitizer, ContentStore $store ): void {
		self::$registry  = $registry;
		self::$sanitizer = $sanitizer;
		self::$store     = $store;
	}

	/**
	 * Library registry.
	 */
	public static function registry(): LibraryRegistry {
		if ( null === self::$registry ) {
			throw new \LogicException( 'H5pAi::boot() has not been called.' );
		}
		return self::$registry;
	}

	/**
	 * HTML sanitizer.
	 */
	public static function sanitizer(): HtmlSanitizer {
		if ( null === self::$sanitizer ) {
			throw new \LogicException( 'H5pAi::boot() has not been called.' );
		}
		return self::$sanitizer;
	}

	/**
	 * Content store.
	 */
	public static function store(): ContentStore {
		if ( null === self::$store ) {
			throw new \LogicException( 'H5pAi::boot() has not been called.' );
		}
		return self::$store;
	}
}
