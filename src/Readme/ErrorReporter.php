<?php
/**
 * README error markup reporter.
 *
 * @package wp-readme-parser
 */

namespace WpReadmeParser\Readme;

defined( 'ABSPATH' ) || exit;

/**
 * Formats README parser errors for echoing or returning.
 */
class ErrorReporter {

	/**
	 * Report an error as markup.
	 *
	 * @param string $error      Error message.
	 * @param string $pluginName Plugin or parser name.
	 * @param bool   $shouldEcho Whether to echo the escaped result instead of returning it.
	 * @return string|bool Markup string when not echoing, or true after echoing.
	 */
	public static function report( $error, $pluginName, $shouldEcho = true ) {

		$output = sprintf( '<p style="color: #f00; font-weight: bold;">%s: %s</p>' . "\n", esc_html( $pluginName ), esc_html( $error ) );

		if ( $shouldEcho ) {
			echo wp_kses_post( $output );
			return true;
		}

		return $output;
	}
}
