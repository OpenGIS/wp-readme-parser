<?php
/**
 * Cache key and payload builders for README shortcodes.
 *
 * @package wp-readme-parser
 */

namespace WpReadmeParser\Readme;

defined( 'ABSPATH' ) || exit;

/**
 * Builds transient keys and cached info payloads for the shortcodes.
 */
class CacheKey {

	/**
	 * Build the readme shortcode transient key.
	 *
	 * @param array  $atts    Shortcode attributes including defaults.
	 * @param string $content Shortcode content.
	 * @return string Transient key.
	 */
	public static function readme( $atts, $content ) {
		$cacheAtts            = $atts;
		$cacheAtts['content'] = $content;
		ksort( $cacheAtts );

		return 'arp_' . md5( serialize( $cacheAtts ) );
	}

	/**
	 * Build the readme_info shortcode transient key.
	 *
	 * @param array $atts Shortcode attributes including defaults.
	 * @return string Transient key.
	 */
	public static function info( $atts ) {
		$cacheAtts = $atts;
		ksort( $cacheAtts );

		return 'arp_info_' . md5( serialize( $cacheAtts ) );
	}

	/**
	 * Build the cached readme_info payload.
	 *
	 * @param string $version Version number.
	 * @param string $name    Plugin name.
	 * @return array Payload containing the version then name keys.
	 */
	public static function infoPayload( $version, $name ) {
		return array(
			'version' => $version,
			'name'    => $name,
		);
	}
}
