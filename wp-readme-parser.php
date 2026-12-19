<?php
/**
 * Plugin Name: Plugin README Parser
 * Plugin URI: https://wordpress.org/plugins/wp-readme-parser/
 * Description: Display a WordPress plugin's README file in XHTML format, for embedding on a post or page.
 * Version: 2.0.1
 * Requires at least: 4.6
 * Requires PHP: 7.4
 * Author: Joe Hawes
 * Author URI: https://www.morehawes.ca/
 * Text Domain: wp-readme-parser
 * License: GPLv2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package Artiss-README-Parser
 */

defined( 'ABSPATH' ) || exit;

define( 'artiss_readme_parser_version', '2.0.1' );

$readme_parser_autoloader = __DIR__ . '/vendor/autoload.php';

if ( file_exists( $readme_parser_autoloader ) ) {
	require_once $readme_parser_autoloader;
}

require_once __DIR__ . '/includes/compat.php';

if ( class_exists( \WpReadmeParser\Plugin::class ) ) {
	( new \WpReadmeParser\Plugin() )->boot();
}
