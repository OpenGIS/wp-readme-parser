<?php
/**
 * Stub for wp-admin/includes/plugin.php.
 *
 * Defining is_plugin_active() keeps the renderer's conditional include
 * harmless in unit tests.
 *
 * @package Artiss-README-Parser
 */

use WpReadmeParser\Tests\Support\WpState;

if ( ! function_exists( 'is_plugin_active' ) ) {
	/**
	 * Check whether a plugin basename is active.
	 *
	 * @param string $plugin Plugin basename.
	 * @return bool
	 */
	function is_plugin_active( $plugin ) {
		return in_array( (string) $plugin, WpState::$activePlugins, true );
	}
}
