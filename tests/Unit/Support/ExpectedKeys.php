<?php
/**
 * Expected cache key helpers for unit tests.
 *
 * @package Artiss-README-Parser
 */

namespace WpReadmeParser\Tests\Support;

/**
 * Independently computes the cache keys used by the plugin shortcode handlers.
 */
class ExpectedKeys {

	/**
	 * Default readme shortcode attributes in declaration order.
	 *
	 * @return array<string, string>
	 */
	public static function readmeDefaults(): array {
		return array(
			'assets'   => '',
			'exclude'  => '',
			'ext'      => '',
			'hide'     => '',
			'include'  => '',
			'scr_url'  => '',
			'scr_ext'  => '',
			'target'   => '_blank',
			'nofollow' => '',
			'ignore'   => '',
			'cache'    => '60',
			'version'  => '',
			'mirror'   => '',
			'links'    => 'bottom',
			'name'     => '',
		);
	}

	/**
	 * Default readme_info shortcode attributes in declaration order.
	 *
	 * @return array<string, string>
	 */
	public static function infoDefaults(): array {
		return array(
			'name'     => '',
			'target'   => '_blank',
			'nofollow' => '',
			'data'     => '',
			'cache'    => '60',
		);
	}

	/**
	 * Build the expected readme transient key.
	 *
	 * @param array  $overrides Attribute overrides as supplied to the shortcode.
	 * @param string $content   Shortcode content.
	 * @return string
	 */
	public static function readme( array $overrides, string $content ): string {
		$defaults = self::readmeDefaults();
		$atts     = array_merge( $defaults, array_intersect_key( $overrides, $defaults ) );
		$atts['content'] = $content;
		ksort( $atts );

		return 'arp_' . md5( serialize( $atts ) );
	}

	/**
	 * Build the expected readme_info transient key.
	 *
	 * @param array $overrides Attribute overrides as supplied to the shortcode.
	 * @return string
	 */
	public static function info( array $overrides ): string {
		$defaults = self::infoDefaults();
		$atts     = array_merge( $defaults, array_intersect_key( $overrides, $defaults ) );
		ksort( $atts );

		return 'arp_info_' . md5( serialize( $atts ) );
	}
}
