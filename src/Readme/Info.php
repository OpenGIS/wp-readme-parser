<?php
/**
 * README information shortcode renderer.
 *
 * @package wp-readme-parser
 */

namespace WpReadmeParser\Readme;

defined( 'ABSPATH' ) || exit;

/**
 * Renders individual README metadata values and links.
 */
class Info {

	/**
	 * Render the readme_info shortcode output.
	 *
	 * @param array|string $paras   Shortcode attributes.
	 * @param string       $content Link label content.
	 * @return string Output after shortcode expansion.
	 */
	public static function render( $paras = '', $content = '' ) {

		$atts = shortcode_atts(
			array(
				'name'     => '',
				'target'   => '_blank',
				'nofollow' => '',
				'data'     => '',
				'cache'    => '60',
			),
			$paras
		);

		$name       = $atts['name'];
		$target     = $atts['target'];
		$nofollow   = $atts['nofollow'];
		$data       = $atts['data'];
		$cache      = $atts['cache'];
		$result     = false;
		$output     = '';
		$version    = '';
		$pluginName = '';

		$nofollowAttr = ( 'yes' === strtolower( trim( (string) $nofollow ) ) ) ? ' rel="nofollow"' : '';

		if ( ! in_array( $target, array( '_blank', '_self', '_parent', '_top' ), true ) ) {
			$target = '_blank';
		}

		// Get the cache.
		$cacheKey = '';
		if ( is_numeric( $cache ) ) {
			$cacheKey = CacheKey::info( $atts );
			$result   = get_transient( $cacheKey );
		}

		$data = strtolower( $data );

		if ( ! $result ) {

			// Get the file.
			$fileData = Fetcher::getReadme( $name );

			if ( false !== $fileData ) {

				$pluginName = isset( $fileData['name'] ) ? $fileData['name'] : '';

				// Split file into array based on CRLF.
				$fileArray = preg_split( "/((\r(?!\n))|((?<!\r)\n)|(\r\n))/", $fileData['file'] );

				// Loop through the array.
				$count = count( $fileArray );
				for ( $i = 0; $i < $count; $i++ ) {

					// Remove non-visible character from input - various characters can sneak into
					// text files and this can affect output.
					$fileArray[ $i ] = rtrim( ltrim( ltrim( $fileArray[ $i ], "\x80..\xFF" ), "\x00..\x1F" ) );

					// If first record extract plugin name.
					if ( ( '' == $pluginName ) && ( 0 == $i ) ) {

						$pos = strpos( $fileArray[0], ' ===' );
						if ( false !== $pos ) {
							$pluginName = substr( $fileArray[0], 4, $pos - 4 );
							$pluginName = str_replace( ' ', '-', strtolower( $pluginName ) );
						}
					}

					// Extract version number.
					if ( 'Stable tag:' == substr( $fileArray[ $i ], 0, 11 ) ) {
						$version = substr( $fileArray[ $i ], 12 );
					}
				}

				// Save cache.
				if ( is_numeric( $cache ) ) {
					$result = CacheKey::infoPayload( $version, $pluginName );
					set_transient( $cacheKey, $result, 3600 * $cache );
				}
			} else {

				$output = ErrorReporter::report( __( 'README file could not be found or is malformed', 'wp-readme-parser' ) . ' - ' . $name, 'Plugin README Parser', false );
			}
		} else {

			// Cache retrieved, so get information from resulting array.
			$version    = isset( $result['version'] ) ? $result['version'] : '';
			$pluginName = isset( $result['name'] ) ? $result['name'] : '';
		}

		if ( '' == $output ) {

			// If download link requested build the URL.
			if ( 'download' == $data ) {
				if ( ( '' != $pluginName ) && ( '' != $version ) ) {
					$output = '<a href="' . esc_url( 'http://downloads.wordpress.org/plugin/' . rawurlencode( $pluginName ) . '.' . rawurlencode( $version ) . '.zip' ) . '" target="' . esc_attr( $target ) . '"' . $nofollowAttr . '>' . wp_kses_post( $content ) . '</a>';
				} else {
					$output = ErrorReporter::report( __( 'The name and/or version number could not be found in the README', 'wp-readme-parser' ), 'Plugin README Parser', false );
				}
			}

			// If version number requested return it.
			if ( 'version' == $data ) {
				if ( '' != $version ) {
					$output = esc_html( $version );
				} else {
					$output = ErrorReporter::report( __( 'Version number not found in the README', 'wp-readme-parser' ), 'Plugin README Parser', false );
				}
			}

			// If forum link requested build the URL.
			if ( 'forum' == $data ) {
				if ( '' != $pluginName ) {
					$output = '<a href="' . esc_url( 'http://wordpress.org/tags/' . rawurlencode( $pluginName ) ) . '" target="' . esc_attr( $target ) . '"' . $nofollowAttr . '>' . wp_kses_post( $content ) . '</a>';
				} else {
					$output = ErrorReporter::report( __( 'Plugin name not supplied', 'wp-readme-parser' ), 'Plugin README Parser', false );
				}
			}

			// If WordPress link requested build the URL.
			if ( 'wordpress' == $data ) {
				if ( '' != $pluginName ) {
					$output = '<a href="' . esc_url( 'http://wordpress.org/extend/plugins/' . rawurlencode( $pluginName ) . '/' ) . '" target="' . esc_attr( $target ) . '"' . $nofollowAttr . '>' . wp_kses_post( $content ) . '</a>';
				} else {
					$output = ErrorReporter::report( __( 'Plugin name not supplied', 'wp-readme-parser' ), 'Plugin README Parser', false );
				}
			}

			// Report an error if the data parameter was invalid or missing.
			if ( '' == $output ) {
				$output = ErrorReporter::report( __( 'The data parameter was invalid or missing', 'wp-readme-parser' ), 'Plugin README Parser', false );
			}
		}

		return do_shortcode( $output );
	}
}
