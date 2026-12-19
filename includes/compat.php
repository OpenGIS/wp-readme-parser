<?php
/**
 * Compatibility wrappers for the legacy public functions.
 *
 * Preserves the 1.3.16 global function API by delegating to the namespaced
 * classes under src/.
 *
 * @package Artiss-README-Parser
 */

defined( 'ABSPATH' ) || exit;

/**
 * Output the README.
 *
 * @param array|string $paras   Shortcode attributes.
 * @param string       $content README name or URL.
 * @return string Output or error markup.
 */
function readme_parser( $paras = '', $content = '' ) {
	return \WpReadmeParser\Readme\Renderer::render( $paras, $content );
}

/**
 * Display a README banner.
 *
 * @param array|string $paras   Shortcode attributes.
 * @param string       $content Plugin name.
 * @return string Banner markup, empty string, or error markup.
 */
function readme_banner( $paras = '', $content = '' ) {
	return \WpReadmeParser\Readme\Banner::render( $paras, $content );
}

/**
 * Output requested README information.
 *
 * @param array|string $paras   Shortcode attributes.
 * @param string       $content Link label content.
 * @return string Rendered output or error markup.
 */
function readme_info( $paras = '', $content = '' ) {
	return \WpReadmeParser\Readme\Info::render( $paras, $content );
}

/**
 * Fetch a README file by plugin name or URL.
 *
 * @param string $plugin_url README name or URL.
 * @param string $version    Optional version tag.
 * @return array|bool Array containing the README and plugin name, or false.
 */
function readme_parser_get_readme( $plugin_url, $version = '' ) {
	return \WpReadmeParser\Readme\Fetcher::getReadme( $plugin_url, $version );
}

/**
 * Check whether a section is excluded.
 *
 * @param string $tofind  Section name.
 * @param string $exclude Comma-separated list of excluded sections.
 * @return bool True when the section is excluded.
 */
function readme_parser_is_it_excluded( $tofind, $exclude ) {
	return \WpReadmeParser\Readme\Sections::isExcluded( $tofind, $exclude );
}

/**
 * Extract a README section name from a heading line.
 *
 * @param string $readme_line Line from the README.
 * @param int    $start_pos   Position of the heading marker to look from.
 * @return string Section name.
 */
function readme_parser_get_section_name( $readme_line, $start_pos ) {
	return \WpReadmeParser\Readme\Sections::getSectionName( $readme_line, $start_pos );
}

/**
 * Build the README links section.
 *
 * @param string $download    Download URL.
 * @param string $target      Link target.
 * @param string $nofollow    nofollow attribute setting.
 * @param string $version     Version number.
 * @param array  $mirror      Mirror list with the count at index zero.
 * @param string $plugin_name Plugin name.
 * @return string Links markup.
 */
function readme_parser_display_links( $download, $target, $nofollow, $version, $mirror, $plugin_name ) {
	return \WpReadmeParser\Readme\Links::display( $download, $target, $nofollow, $version, $mirror, $plugin_name );
}

/**
 * Check whether a remote image exists with a specific extension.
 *
 * @param string $filename Base image URL without extension.
 * @param string $ext      File extension to check.
 * @return string Valid extension or an empty string.
 */
function readme_parser_check_img_exists( $filename, $ext ) {
	return \WpReadmeParser\Readme\Fetcher::checkImgExists( $filename, $ext );
}

/**
 * Convert a contributor or tag list into linked markup.
 *
 * @param string $list     Provided list.
 * @param string $type     List type: c for contributors, otherwise tags.
 * @param string $target   Link target.
 * @param string $nofollow nofollow attribute setting.
 * @return string Linked list markup.
 */
function readme_parser_strip_list( $list, $type, $target, $nofollow ) {
	return \WpReadmeParser\Readme\Links::stripList( $list, $type, $target, $nofollow );
}

/**
 * Fetch a remote file and its response details.
 *
 * @param string $filein File URL to fetch.
 * @param bool   $header Whether to request headers only.
 * @return array|bool Response data array, or false for an invalid URL scheme.
 */
function readme_parser_get_file( $filein, $header = false ) {
	return \WpReadmeParser\Readme\Fetcher::getFile( $filein, $header );
}

/**
 * Split an input string into a one-based list with a count at index zero.
 *
 * @param string $input     Input string.
 * @param string $seperator Separator string.
 * @return array List values with the item count at index zero.
 */
function readme_parser_get_list( $input, $seperator = '' ) {
	return \WpReadmeParser\Readme\Sections::getList( $input, $seperator );
}

/**
 * Report an error as markup or echo it.
 *
 * @param string $error       Error message.
 * @param string $plugin_name Plugin or parser name.
 * @param bool   $echo        Whether to echo the escaped result instead of returning it.
 * @return string|bool Markup string when not echoing, or true after echoing.
 */
function readme_parser_report_error( $error, $plugin_name, $echo = true ) {
	return \WpReadmeParser\Readme\ErrorReporter::report( $error, $plugin_name, $echo );
}

/**
 * Append the support link to this plugin's row meta.
 *
 * @param array  $links Current plugin row meta links.
 * @param string $file  Plugin file being rendered.
 * @return array Updated plugin row meta links.
 */
function readme_parser_set_plugin_meta( $links, $file ) {
	return \WpReadmeParser\Admin\PluginRowMeta::setPluginMeta( $links, $file );
}
