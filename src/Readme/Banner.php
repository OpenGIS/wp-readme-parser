<?php
/**
 * README banner shortcode renderer.
 *
 * @package wp-readme-parser
 */

namespace WpReadmeParser\Readme;

defined( 'ABSPATH' ) || exit;

/**
 * Renders a plugin banner from WordPress.org assets.
 */
class Banner {

	/**
	 * Render the readme_banner shortcode output.
	 *
	 * @param array|string $paras   Shortcode attributes.
	 * @param string       $content Plugin name.
	 * @return string Banner markup, empty string, or error markup.
	 */
	public static function render( $paras = '', $content = '' ) {

		$atts = shortcode_atts( array( 'nofollow' => '' ), $paras );

		$nofollow = $atts['nofollow'];

		$output = '';

		// Validate the plugin name.
		if ( '' == $content ) {

			// Report error if no name found.
			return ErrorReporter::report( __( 'No plugin name was supplied for banner', 'wp-readme-parser' ), 'Plugin README Parser', false );
		} else {

			$fileFound = true;

			$name = str_replace( ' ', '-', strtolower( $content ) );

			// Build the 1544 banner URL.
			$url = 'http://plugins.svn.wordpress.org/' . $name . '/assets/banner-1544x500.';
			$ext = 'png';

			// Check if the PNG banner exists.
			$imgCheck = Fetcher::checkImgExists( $url, $ext );

			// Check if the JPG banner exists.
			if ( ! $imgCheck ) {

				$ext      = 'jpg';
				$imgCheck = Fetcher::checkImgExists( $url, $ext );

				if ( ! $imgCheck ) {

					// Build the banner 772 URL.
					$url = 'http://plugins.svn.wordpress.org/' . $name . '/assets/banner-772x250.';
					$ext = 'png';

					// Check if the PNG banner exists.
					$imgCheck = Fetcher::checkImgExists( $url, $ext );

					// Check if the JPG banner exists.
					if ( ! $imgCheck ) {

						$ext      = 'jpg';
						$imgCheck = Fetcher::checkImgExists( $url, $ext );

						if ( ! $imgCheck ) {
							$fileFound = false;
						}
					}
				}
			}

			// If the file was found now return the correct image HTML.
			if ( $fileFound ) {

				$output = '<div style="max-width: 100%;"><img src="' . $url . $ext . '" alt="' . esc_attr( $content . ' Banner' ) . '" title="' . esc_attr( $content . ' Banner' ) . '" /></div>';
			}
		}

		return $output;
	}
}
