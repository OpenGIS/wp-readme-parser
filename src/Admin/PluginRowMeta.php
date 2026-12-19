<?php
/**
 * Admin plugin row meta filter.
 *
 * @package wp-readme-parser
 */

namespace WpReadmeParser\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Adds plugin support and metadata links to the plugin row.
 */
class PluginRowMeta {

	/**
	 * Append the support link to this plugin's row meta.
	 *
	 * @param array  $links Current plugin row meta links.
	 * @param string $file  Plugin file being rendered.
	 * @return array Updated plugin row meta links.
	 */
	public static function setPluginMeta( $links, $file ) {
		if ( strpos( $file, 'wp-readme-parser.php' ) !== false ) {
			$links = array_merge( $links, array( '<a href="https://wordpress.org/support/plugin/wp-readme-parser">' . __( 'Support', 'wp-readme-parser' ) . '</a>' ) );
		}

		return $links;
	}
}
