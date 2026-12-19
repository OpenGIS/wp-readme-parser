<?php
/**
 * Pure README section and list helpers.
 *
 * @package wp-readme-parser
 */

namespace WpReadmeParser\Readme;

defined( 'ABSPATH' ) || exit;

/**
 * Pure helpers for README section names, exclusion lists, and attribute lists.
 */
class Sections {

	/**
	 * Check whether a section name appears in a comma-separated list.
	 *
	 * @param string $tofind  Section name to look for.
	 * @param string $exclude Comma-separated section list.
	 * @return bool True when the section is excluded.
	 */
	public static function isExcluded( $tofind, $exclude ) {

		$tofind = strtolower( $tofind );
		$return = true;

		if ( $tofind != $exclude ) {

			// Search in the middle.
			$pos = strpos( $exclude, ',' . $tofind . ',' );
			if ( false === $pos ) {

				// Search on the left.
				$pos = strpos( substr( $exclude, 0, strlen( $tofind ) + 1 ), $tofind . ',' );
				if ( false === $pos ) {

					// Search on the right.
					$pos = strpos( substr( $exclude, ( strlen( $tofind ) + 1 ) * -1, strlen( $tofind ) + 1 ), ',' . $tofind );
					if ( false === $pos ) {
						$return = false;
					}
				}
			}
		}

		return $return;
	}

	/**
	 * Extract the section name from a README heading line.
	 *
	 * @param string $readmeLine Line from the README.
	 * @param int    $startPos   Position of the heading marker to look from.
	 * @return string Section name.
	 */
	public static function getSectionName( $readmeLine, $startPos ) {

		$hashPos = strpos( $readmeLine, '#', $startPos + 1 );

		if ( $hashPos ) {
			$section = substr( $readmeLine, $startPos + 1, $hashPos - $startPos - 2 );
		} else {
			$section = substr( $readmeLine, $startPos + 1 );
		}

		return $section;
	}

	/**
	 * Split an input string into a one-based list with a count at index zero.
	 *
	 * @param string $input     Input string.
	 * @param string $seperator Separator string.
	 * @return array List values with the item count at index zero.
	 */
	public static function getList( $input, $seperator = '' ) {
		if ( '' == $seperator ) {
			$seperator = ',';
		}

		$comma = strpos( strtolower( $input ), $seperator );

		$item    = 0;
		$content = array();
		while ( false !== $comma ) {
			++$item;
			$content[ $item ] = substr( $input, 0, $comma );
			$input            = substr( $input, $comma + strlen( $seperator ) );
			$comma            = strpos( $input, $seperator );
		}

		if ( '' != $input ) {
			++$item;
			$content[ $item ] = substr( $input, 0 );
		}

		$content[0] = $item;
		return $content;
	}
}
