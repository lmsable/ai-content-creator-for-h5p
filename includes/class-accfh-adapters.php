<?php
/**
 * WordPress adapters of the library ports: library registry ($wpdb on the H5P tables),
 * HTML sanitizer (wp_kses) and content store (H5P core API).
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use LMSable\AiContentCreatorH5P\Contracts\ContentStore;
use LMSable\AiContentCreatorH5P\Contracts\HtmlSanitizer;
use LMSable\AiContentCreatorH5P\Contracts\LibraryRegistry;
use LMSable\AiContentCreatorH5P\Exceptions\BuildException;
use LMSable\AiContentCreatorH5P\LibraryRef;
use LMSable\AiContentCreatorH5P\Support\Text;

/**
 * Installed H5P libraries, read from the tables of the H5P plugin.
 */
class ACCFH_Library_Registry implements LibraryRegistry {

	/**
	 * Request cache.
	 *
	 * @var array
	 */
	private $cache = array();

	/**
	 * Latest installed runnable version.
	 *
	 * Respects H5P's "restricted" content types (H5P Content > Libraries): only users with
	 * H5P's CREATE_RESTRICTED permission (manage_h5p_libraries in H5P 1.17) may use them.
	 *
	 * @param string $machine_name Machine name.
	 * @throws BuildException When the content type is restricted for the current user.
	 */
	public function latestRunnable( string $machine_name ): ?LibraryRef {
		$key = 'latest:' . $machine_name;
		if ( ! array_key_exists( $key, $this->cache ) ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- H5P plugin table without an API; cached per request.
			$row                 = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT id, name, major_version, minor_version, semantics, restricted FROM {$wpdb->prefix}h5p_libraries WHERE name = %s AND runnable = 1 ORDER BY major_version DESC, minor_version DESC LIMIT 1",
					$machine_name
				)
			);
			$this->cache[ $key ] = $row ? $this->ref( $row ) : null;
			if ( $row && '1' === (string) $row->restricted && ! $this->mayCreateRestricted() ) {
				$this->cache[ $key ] = false;
			}
		}
		if ( false === $this->cache[ $key ] ) {
			$message = sprintf(
				/* translators: %s: H5P library machine name, e.g. H5P.TrueFalse */
				__( 'The content type %s is restricted on this site. Only users who may manage H5P libraries can create it. Ask an administrator.', 'lmsable-ai-content-creator-for-h5p' ),
				$machine_name
			);
			throw new BuildException( BuildException::LIB_RESTRICTED, $message ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Not output here; escaped where it is displayed.
		}
		return $this->cache[ $key ];
	}

	/**
	 * Whether the current user may create restricted content types (H5P's own permission check).
	 */
	private function mayCreateRestricted(): bool {
		if ( class_exists( 'H5P_Plugin' ) && class_exists( 'H5PPermission' ) ) {
			$interface = H5P_Plugin::get_instance()->get_h5p_instance( 'interface' );
			return (bool) $interface->hasPermission( H5PPermission::CREATE_RESTRICTED );
		}
		return current_user_can( 'manage_h5p_libraries' );
	}

	/**
	 * Exact version (runnable or not).
	 *
	 * @param string $machine_name  Machine name.
	 * @param int    $major_version Major version.
	 * @param int    $minor_version Minor version.
	 */
	public function exactVersion( string $machine_name, int $major_version, int $minor_version ): ?LibraryRef {
		$key = 'exact:' . $machine_name . ' ' . $major_version . '.' . $minor_version;
		if ( ! array_key_exists( $key, $this->cache ) ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- H5P plugin table without an API; cached per request.
			$row                 = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT id, name, major_version, minor_version, semantics FROM {$wpdb->prefix}h5p_libraries WHERE name = %s AND major_version = %d AND minor_version = %d LIMIT 1",
					$machine_name,
					$major_version,
					$minor_version
				)
			);
			$this->cache[ $key ] = $row ? $this->ref( $row ) : null;
		}
		return $this->cache[ $key ];
	}

	/**
	 * Semantics translation of a library (raw JSON) or null.
	 *
	 * @param LibraryRef $library       Library.
	 * @param string     $language_code Language code.
	 */
	public function translationJson( LibraryRef $library, string $language_code ): ?string {
		$key = 'tr:' . $library->id . ':' . $language_code;
		if ( ! array_key_exists( $key, $this->cache ) ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- H5P plugin table without an API; cached per request.
			$json                = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT translation FROM {$wpdb->prefix}h5p_libraries_languages WHERE library_id = %d AND language_code = %s LIMIT 1",
					$library->id,
					$language_code
				)
			);
			$this->cache[ $key ] = $json ? (string) $json : null;
		}
		return $this->cache[ $key ];
	}

	/**
	 * Row -> LibraryRef.
	 *
	 * @param object $row Database row.
	 */
	private function ref( $row ): LibraryRef {
		return new LibraryRef( (int) $row->id, (string) $row->name, (int) $row->major_version, (int) $row->minor_version, (string) $row->semantics );
	}
}

/**
 * HTML of content fields limited to the h5p-ai/v1 whitelist.
 */
class ACCFH_Kses_Sanitizer implements HtmlSanitizer {

	/**
	 * Sanitizes HTML.
	 *
	 * @param string $html HTML.
	 */
	public function sanitize( string $html ): string {
		$allowed = array(
			'p'      => array(),
			'strong' => array(),
			'em'     => array(),
			'ul'     => array(),
			'ol'     => array(),
			'li'     => array(),
			'h2'     => array(),
			'h3'     => array(),
			'br'     => array(),
		);
		return wp_kses( $html, $allowed );
	}
}

/**
 * Saves content through the H5P plugin's core API.
 */
class ACCFH_Content_Store implements ContentStore {

	/**
	 * Saved items whose parameters H5P could not filter (content ID => true).
	 *
	 * @var array
	 */
	private $filter_failures = array();

	/**
	 * Saved items for which a listener of accfh_content_created failed (content ID => true).
	 *
	 * @var array
	 */
	private $listener_failures = array();

	/**
	 * Whether H5P could not filter the parameters of an item saved in this request.
	 *
	 * @param int $id Content ID.
	 */
	public function filteringFailed( int $id ): bool {
		return isset( $this->filter_failures[ $id ] );
	}

	/**
	 * Whether another plugin failed in the accfh_content_created action for an item saved in this request.
	 *
	 * @param int $id Content ID.
	 */
	public function listenerFailed( int $id ): bool {
		return isset( $this->listener_failures[ $id ] );
	}

	/**
	 * Saves the content and pre-filters its parameters.
	 *
	 * @param LibraryRef $library  Main library.
	 * @param array      $params   Parameters.
	 * @param string     $title    Title.
	 * @param string     $language Content language.
	 * @return int Content ID.
	 * @throws BuildException When H5P is missing or saving fails.
	 */
	public function save( LibraryRef $library, array $params, string $title, string $language ): int {
		if ( ! accfh_h5p_active() ) {
			throw new BuildException( BuildException::SAVE_FAILED, __( 'The H5P plugin is not active.', 'lmsable-ai-content-creator-for-h5p' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Not output here; escaped where it is displayed.
		}
		$core  = H5P_Plugin::get_instance()->get_h5p_instance( 'core' );
		$title = Text::title( $title );

		$content_id = $core->saveContent(
			array(
				'title'    => $title,
				'library'  => array(
					'libraryId'    => $library->id,
					'machineName'  => $library->machineName,
					'majorVersion' => $library->majorVersion,
					'minorVersion' => $library->minorVersion,
				),
				'params'   => wp_json_encode( $params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
				'disable'  => $this->defaultDisable( $core ),
				'metadata' => array(
					'title'           => $title,
					'license'         => 'U',
					'defaultLanguage' => $language,
				),
			)
		);
		if ( ! $content_id ) {
			throw new BuildException( BuildException::SAVE_FAILED, __( 'Failed to save the H5P content.', 'lmsable-ai-content-creator-for-h5p' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Not output here; escaped where it is displayed.
		}

		// Warm up the filtered parameters and slug; H5P also validates the structure here.
		try {
			$loaded = $core->loadContent( $content_id );
			if ( ! is_array( $loaded ) ) {
				throw new RuntimeException( 'H5P loadContent failed.' );
			}
			$loaded['filtered'] = '';
			if ( ! $core->filterParameters( $loaded ) ) {
				throw new RuntimeException( 'H5P filterParameters failed.' );
			}
		} catch ( Throwable $e ) {
			unset( $e ); // Saved already; the creator shows a warning instead of the success message.
			$this->filter_failures[ (int) $content_id ] = true;
		}

		/**
		 * Fires after the plugin created H5P content. An exception thrown by a listener is
		 * logged and does not change the result: the content is already saved.
		 *
		 * @param int    $content_id   Content ID.
		 * @param string $machine_name Main library machine name.
		 */
		try {
			do_action( 'accfh_content_created', (int) $content_id, $library->machineName );
		} catch ( Throwable $e ) {
			$this->listener_failures[ (int) $content_id ] = true; // The creator shows a note.
			accfh_log_error( $e );
		}

		return (int) $content_id;
	}

	/**
	 * Title of saved content, null when the content does not exist (any more).
	 *
	 * @param int $id Content ID.
	 */
	public function savedTitle( int $id ): ?string {
		$content = H5P_Plugin::get_instance()->get_content( $id );
		return is_array( $content ) ? (string) $content['title'] : null;
	}

	/**
	 * Display options (frame, download, embed, copyright) of new content, as the H5P editor
	 * stores them: the site defaults from H5P's settings, not "everything enabled".
	 *
	 * @param object $core H5PCore instance.
	 */
	private function defaultDisable( $core ): int {
		if ( ! method_exists( $core, 'getDisplayOptionsForEdit' ) || ! method_exists( $core, 'getStorableDisplayOptions' ) ) {
			return 0;
		}
		$options = $core->getDisplayOptionsForEdit();
		return (int) $core->getStorableDisplayOptions( $options, 0 );
	}
}
