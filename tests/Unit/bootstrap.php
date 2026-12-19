<?php
/**
 * Pest bootstrap for unit tests.
 *
 * ABSPATH is defined before any class autoloading or plugin include so the
 * direct-access guards pass. Composer's autoloader loads the namespaced
 * classes and vendor PHP Markdown Extra. The plugin bootstrap schedules its
 * hooks on plugins_loaded, which is fired here in admin mode so the baseline
 * contains the registered shortcodes and plugin row meta filter.
 *
 * @package Artiss-README-Parser
 */

use WpReadmeParser\Tests\Support\WpState;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/stubs/' );
}

require_once dirname( __DIR__, 2 ) . '/vendor/autoload.php';
require_once __DIR__ . '/stubs/wp-stubs.php';
require_once __DIR__ . '/stubs/wp-admin/includes/plugin.php';

WpState::reset();

WpState::$isAdmin = true;
require_once dirname( __DIR__, 2 ) . '/wp-readme-parser.php';
do_action( 'plugins_loaded' );
WpState::captureBaseline();
WpState::reset();
