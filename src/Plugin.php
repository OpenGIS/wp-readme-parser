<?php
/**
 * Plugin bootstrap hooks.
 *
 * @package wp-readme-parser
 */

namespace WpReadmeParser;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the plugin's WordPress hooks.
 */
class Plugin {

	/**
	 * Register hook callbacks.
	 *
	 * Schedules shortcode registration and, for admin requests, the plugin row
	 * meta filter on the plugins_loaded action.
	 */
	public function boot() {
		add_action(
			'plugins_loaded',
			static function () {
				add_shortcode( 'readme', 'readme_parser' );
				add_shortcode( 'readme_banner', 'readme_banner' );
				add_shortcode( 'readme_info', 'readme_info' );

				if ( is_admin() ) {
					add_filter( 'plugin_row_meta', 'readme_parser_set_plugin_meta', 10, 2 );
				}
			},
			10
		);
	}
}
