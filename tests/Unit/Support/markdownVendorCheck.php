<?php
/**
 * Verify vendor PHP Markdown Extra output against committed goldens.
 *
 * Run in a fresh PHP process that loads only vendor/autoload.php to verify the
 * Composer-packaged Michelf classes match the committed goldens.
 *
 * Usage: php tests/Unit/Support/markdownVendorCheck.php <project-root>
 *
 * @package Artiss-README-Parser
 */

if ( PHP_SAPI !== 'cli' ) {
	exit( 1 );
}

$root = isset( $argv[1] ) ? rtrim( $argv[1], '/\\' ) : dirname( __DIR__, 3 );

require_once $root . '/vendor/autoload.php';

$cases = require $root . '/tests/Unit/fixtures/markdown/cases.php';
$outputs = array();

foreach ( $cases as $name => $markdown ) {
	$outputs[ $name ] = base64_encode( \Michelf\MarkdownExtra::defaultTransform( $markdown ) );
}

$reflection = new ReflectionClass( \Michelf\MarkdownExtra::class );

echo json_encode(
	array(
		'version' => \Michelf\Markdown::MARKDOWNLIB_VERSION,
		'source'  => $reflection->getFileName(),
		'outputs' => $outputs,
	)
);
