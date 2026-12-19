<?php
/**
 * Verify vendor PHP Markdown Extra matches the committed Markdown goldens.
 *
 * @package Artiss-README-Parser
 */

test( 'vendor michelf/php-markdown 2.0.0 matches the committed Markdown Extra goldens byte for byte', function () {
	$root       = dirname( __DIR__, 2 );
	$cases      = require __DIR__ . '/fixtures/markdown/cases.php';
	$golden_dir = __DIR__ . '/fixtures/markdown/golden';
	$helper     = __DIR__ . '/Support/markdownVendorCheck.php';

	expect( $cases )->toHaveKeys(
		array(
			'headers',
			'lists',
			'emphasis',
			'links',
			'images',
			'blockquote',
			'table',
			'fenced_code',
			'footnotes',
			'raw_markdown_div',
			'pre_code_html',
		)
	);

	$command = escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $helper ) . ' ' . escapeshellarg( $root );
	$lines   = array();
	$status  = 0;
	exec( $command . ' 2>&1', $lines, $status );

	expect( $status )->toBe( 0 );
	$data = json_decode( implode( "\n", $lines ), true, 512, JSON_THROW_ON_ERROR );

	expect( $data['version'] )->toBe( '2.0.0' );
	expect( $data['source'] )->toContain( '/vendor/michelf/php-markdown/' );
	expect( array_keys( $data['outputs'] ) )->toBe( array_keys( $cases ) );

	foreach ( $cases as $name => $markdown ) {
		$golden_path = $golden_dir . '/' . $name . '.html';
		expect( is_file( $golden_path ) )->toBeTrue();

		$expected = file_get_contents( $golden_path );
		$actual   = base64_decode( $data['outputs'][ $name ], true );

		expect( $actual )->toBe( $expected );
	}
} );
