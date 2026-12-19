<?php
/**
 * Markdown rendering wrapper.
 *
 * @package wp-readme-parser
 */

namespace WpReadmeParser\Readme;

defined( 'ABSPATH' ) || exit;

/**
 * Renders Markdown Extra through PHP Markdown.
 */
class Markdown {

	/**
	 * Convert Markdown Extra text to HTML.
	 *
	 * @param string $markdown Markdown text.
	 * @return string HTML output.
	 */
	public static function transform( $markdown ) {
		return \Michelf\MarkdownExtra::defaultTransform( $markdown );
	}
}
