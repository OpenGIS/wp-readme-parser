<?php
/**
 * Baseline tests for the admin plugin meta filter.
 *
 * @package Artiss-README-Parser
 */

use WpReadmeParser\Tests\Support\WpState;

test( 'readme_parser_set_plugin_meta appends the support link only for this plugin', function () {
	$links = array( '<a href="https://example.com/existing">Existing</a>' );

	expect( readme_parser_set_plugin_meta( $links, 'wp-readme-parser/wp-readme-parser.php' ) )->toBe(
		array(
			'<a href="https://example.com/existing">Existing</a>',
			'<a href="https://wordpress.org/support/plugin/wp-readme-parser">Support</a>',
		)
	);
	expect( readme_parser_set_plugin_meta( $links, 'other-plugin/other-plugin.php' ) )->toBe( $links );
} );

test( 'the plugin_row_meta filter is registered with two accepted arguments', function () {
	expect( isset( WpState::$hooks['plugin_row_meta'][10] ) )->toBeTrue();

	$matching = array_values(
		array_filter(
			WpState::$hooks['plugin_row_meta'][10],
			static fn ( $entry ) => 'readme_parser_set_plugin_meta' === $entry['callback']
		)
	);

	expect( $matching )->toHaveCount( 1 );
	expect( $matching[0]['accepted_args'] )->toBe( 2 );

	$filtered = apply_filters( 'plugin_row_meta', array(), 'wp-readme-parser/wp-readme-parser.php' );
	expect( $filtered )->toBe( array( '<a href="https://wordpress.org/support/plugin/wp-readme-parser">Support</a>' ) );
} );
