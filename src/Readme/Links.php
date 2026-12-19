<?php
/**
 * README links and list markup helpers.
 *
 * @package wp-readme-parser
 */

namespace WpReadmeParser\Readme;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the README links block and linked contributor or tag lists.
 */
class Links {

	/**
	 * Build the download and WordPress.org links block.
	 *
	 * @param string $download   Download URL.
	 * @param string $target     Link target.
	 * @param string $nofollow   nofollow attribute setting.
	 * @param string $version    Version number.
	 * @param array  $mirror     Mirror list with the count at index zero.
	 * @param string $pluginName Plugin name.
	 * @return string Links markup.
	 */
	public static function display( $download, $target, $nofollow, $version, $mirror, $pluginName ) {

		$crlf = "\r\n";

		if ( ! in_array( $target, array( '_blank', '_self', '_parent', '_top' ), true ) ) {
			$target = '_blank';
		}

		$nofollowAttr = ( 'yes' === strtolower( trim( (string) $nofollow ) ) ) ? ' rel="nofollow"' : '';

		$output = '<div markdown="1" class="np-links">' . $crlf . '## Links ##' . $crlf . $crlf;

		if ( '' != $version ) {
			$output .= '<a class="np-download-link" href="' . esc_url( $download ) . '" target="' . esc_attr( $target ) . '"' . $nofollowAttr . '>Download the latest version</a> (' . esc_html( $version ) . ')<br /><br />' . $crlf;

			// If mirrors exist, add them to the output.
			if ( isset( $mirror[0] ) && $mirror[0] > 0 ) {
				for ( $m = 1; $m <= $mirror[0]; $m++ ) {
					$output .= '<a class="np-download-link" href="' . esc_url( $mirror[ $m ] ) . '" target="' . esc_attr( $target ) . '"' . $nofollowAttr . '>Download from mirror ' . $m . '</a><br />' . $crlf;
				}
				$output .= '<br />';
			}
		} else {
			$output .= '<span class="np-download-link" style="color: #f00;">No download link is available as the version number could not be found</span><br /><br />' . $crlf;
		}

		$output .= '<a href="' . esc_url( 'http://wordpress.org/extend/plugins/' . rawurlencode( $pluginName ) . '/' ) . '" target="' . esc_attr( $target ) . '"' . $nofollowAttr . '>Visit the official WordPress plugin page</a><br />' . $crlf;
		$output .= '<a href="' . esc_url( 'http://wordpress.org/tags/' . rawurlencode( $pluginName ) ) . '" target="' . esc_attr( $target ) . '"' . $nofollowAttr . '>View for WordPress forum for this plugin</a><br />' . $crlf . '</div>' . $crlf;

		return $output;
	}

	/**
	 * Convert a comma-separated contributor or tag list into links.
	 *
	 * @param string $listText Provided list.
	 * @param string $type     List type: c for contributors, otherwise tags.
	 * @param string $target   Link target.
	 * @param string $nofollow nofollow attribute setting.
	 * @return string Linked list markup.
	 */
	public static function stripList( $listText, $type, $target, $nofollow ) {

		if ( 'c' == $type ) {
			$url = 'http://profiles.wordpress.org/users/';
		} else {
			$url = 'http://wordpress.org/extend/plugins/tags/';
		}

		if ( ! in_array( $target, array( '_blank', '_self', '_parent', '_top' ), true ) ) {
			$target = '_blank';
		}

		$nofollowAttr = ( 'yes' === strtolower( trim( (string) $nofollow ) ) ) ? ' rel="nofollow"' : '';

		$startPos = 0;
		$number   = 0;
		$endPos   = strpos( $listText, ',', 0 );
		$return   = '';

		while ( false !== $endPos ) {
			++$number;
			$name = trim( substr( $listText, $startPos, $endPos - $startPos ) );
			if ( $number > 1 ) {
				$return .= ', ';
			}
			$return  .= '<a href="' . esc_url( $url . $name ) . '" target="' . esc_attr( $target ) . '"' . $nofollowAttr . '>' . esc_html( $name ) . '</a>';
			$startPos = $endPos + 1;
			$endPos   = strpos( $listText, ',', $startPos );
		}

		$name = trim( substr( $listText, $startPos ) );
		if ( $number > 0 ) {
			$return .= ', ';
		}
		$return .= '<a href="' . esc_url( $url . $name ) . '" target="' . esc_attr( $target ) . '"' . $nofollowAttr . '>' . esc_html( $name ) . '</a>';

		return $return;
	}
}
