<?php
/**
 * Plugin Name:       AI Content Creator for H5P
 * Plugin URI:        https://lmsable.com/h5p-wordpress-plugin
 * Description:       Create H5P content with your own ChatGPT, Claude or other chatbot: fill in a short brief, copy the prompt, paste the JSON answer back and get ready H5P content (Multiple Choice, True/False, Fill in the Blanks, Dialog Cards, Accordion).
 * Version:           1.0.2
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  h5p
 * Author:            LMSable
 * Author URI:        https://lmsable.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ai-content-creator-for-h5p
 * Domain Path:       /languages
 *
 * @package AiContentCreatorForH5P
 */

/*
 * AI Content Creator for H5P
 * Copyright (C) 2026 LMSable
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ACCFH_VERSION', '1.0.2' );
define( 'ACCFH_FILE', __FILE__ );
define( 'ACCFH_DIR', plugin_dir_path( __FILE__ ) );
define( 'ACCFH_URL', plugin_dir_url( __FILE__ ) );

/**
 * Loads the translations bundled in /languages.
 */
function accfh_load_textdomain() {
	// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Still needed for the bundled /languages files on older WordPress: 6.5 does not load them by itself.
	load_plugin_textdomain( 'ai-content-creator-for-h5p', false, dirname( plugin_basename( ACCFH_FILE ) ) . '/languages' );
}
add_action( 'init', 'accfh_load_textdomain' );

/*
 * PSR-4 autoloader for the bundled library (src/).
 */
spl_autoload_register(
	function ( $class_name ) {
		$prefix = 'LMSable\\AiContentCreatorH5P\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$relative = str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) );
		if ( ! preg_match( '#^[A-Za-z0-9/]+$#', $relative ) ) {
			return;
		}
		$path = ACCFH_DIR . 'src/' . $relative . '.php';
		if ( file_exists( $path ) ) {
			require_once $path;
		}
	}
);

require_once ACCFH_DIR . 'includes/class-accfh-adapters.php';
require_once ACCFH_DIR . 'includes/functions.php';
require_once ACCFH_DIR . 'includes/ajax.php';
require_once ACCFH_DIR . 'includes/admin-page.php';

\LMSable\AiContentCreatorH5P\H5pAi::boot(
	new ACCFH_Library_Registry(),
	new ACCFH_Kses_Sanitizer(),
	new ACCFH_Content_Store()
);
