<?php
/**
 * Verify compatibility wrappers work after plugin load before plugins_loaded fires.
 *
 * Run in a fresh PHP process so the plugin bootstrap has scheduled its hooks
 * but plugins_loaded has not yet run.
 *
 * Usage: php tests/Unit/Support/compatBeforeHooks.php <project-root>
 *
 * @package Artiss-README-Parser
 */

if ( PHP_SAPI !== 'cli' ) {
	exit( 1 );
}

$root = isset( $argv[1] ) ? rtrim( $argv[1], '/\\' ) : dirname( __DIR__, 3 );

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', $root . '/tests/Unit/stubs/' );
}

require_once $root . '/vendor/autoload.php';
require_once $root . '/tests/Unit/stubs/wp-stubs.php';
require_once $root . '/tests/Unit/stubs/wp-admin/includes/plugin.php';

\WpReadmeParser\Tests\Support\WpState::reset();
require_once $root . '/wp-readme-parser.php';

$hooks      = array_keys( \WpReadmeParser\Tests\Support\WpState::$hooks );
$shortcodes = array_keys( \WpReadmeParser\Tests\Support\WpState::$shortcodes );

$parser = readme_parser( array( 'cache' => '' ), 'Fixture Plugin' );
$banner = readme_banner( '', 'Banner Png Large' );
$info   = readme_info(
	array(
		'name'  => 'Fixture Plugin',
		'data'  => 'version',
		'cache' => '',
	),
	''
);

echo json_encode(
	array(
		'hooks'      => $hooks,
		'shortcodes' => $shortcodes,
		'parser'     => false !== strpos( $parser, '<h2>Description</h2>' ),
		'banner'     => $banner,
		'info'       => $info,
	)
);
