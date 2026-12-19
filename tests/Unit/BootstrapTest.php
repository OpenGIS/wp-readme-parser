<?php
/**
 * Bootstrap and WordPress stub checks.
 *
 * @package Artiss-README-Parser
 */

use WpReadmeParser\Tests\Support\WpState;

test( 'ABSPATH is defined before plugin loading with a trailing slash', function () {
	expect( defined( 'ABSPATH' ) )->toBeTrue();
	expect( ABSPATH )->toEndWith( '/' );
	expect( is_file( ABSPATH . 'wp-admin/includes/plugin.php' ) )->toBeTrue();
} );

test( 'the plugin bootstrap loads its public functions, shortcodes, and vendor Michelf library', function () {
	expect( defined( 'artiss_readme_parser_version' ) )->toBeTrue();
	expect( constant( 'artiss_readme_parser_version' ) )->toBe( '2.0.0' );

	foreach ( array(
		'readme_parser',
		'readme_banner',
		'readme_info',
		'readme_parser_get_readme',
		'readme_parser_get_file',
		'readme_parser_is_it_excluded',
		'readme_parser_get_section_name',
		'readme_parser_get_list',
		'readme_parser_strip_list',
		'readme_parser_display_links',
		'readme_parser_report_error',
		'readme_parser_check_img_exists',
		'readme_parser_set_plugin_meta',
	) as $function ) {
		expect( function_exists( $function ) )->toBeTrue();
	}

	expect( array_keys( WpState::$shortcodes ) )->toBe( array( 'readme', 'readme_banner', 'readme_info' ) );
	expect( WpState::$shortcodes['readme'] )->toBe( 'readme_parser' );
	expect( WpState::$shortcodes['readme_banner'] )->toBe( 'readme_banner' );
	expect( WpState::$shortcodes['readme_info'] )->toBe( 'readme_info' );

	expect( class_exists( '\\Michelf\\MarkdownExtra' ) )->toBeTrue();
	expect( \Michelf\Markdown::MARKDOWNLIB_VERSION )->toBe( '2.0.0' );
	$reflection = new ReflectionClass( \Michelf\MarkdownExtra::class );
	expect( $reflection->getFileName() )->toContain( '/vendor/michelf/php-markdown/' );
} );

test( 'hook capture supports priorities, accepted arguments, actions, and filters', function () {
	$order = array();

	add_filter(
		'test_filter',
		static function ( $value ) use ( &$order ) {
			$order[] = 'late';
			return $value . '-late';
		},
		20
	);
	add_filter(
		'test_filter',
		static function ( $value, $suffix ) use ( &$order ) {
			$order[] = 'early';
			return $value . '-early-' . $suffix;
		},
		10,
		2
	);

	expect( apply_filters( 'test_filter', 'start', 'arg' ) )->toBe( 'start-early-arg-late' );
	expect( $order )->toBe( array( 'early', 'late' ) );

	add_action(
		'test_action',
		static function ( $one, $two ) use ( &$order ) {
			$order[] = $one . $two;
		},
		10,
		2
	);
	do_action( 'test_action', 'A', 'B' );
	expect( $order )->toBe( array( 'early', 'late', 'AB' ) );
} );

test( 'shortcode_atts applies defaults, preserves pair order, and drops unknown attributes', function () {
	$pairs = array(
		'assets' => '',
		'cache'  => '60',
		'target' => '_blank',
	);

	expect( shortcode_atts( $pairs, '' ) )->toBe( $pairs );
	expect( shortcode_atts( $pairs, array( 'cache' => '15', 'unknown' => 'ignored', 'target' => '_self' ) ) )->toBe(
		array(
			'assets' => '',
			'cache'  => '15',
			'target' => '_self',
		)
	);
} );

test( 'do_shortcode expands registered shortcodes with quoted, single-quoted, and empty attributes', function () {
	$received = null;
	add_shortcode(
		'test_shortcode',
		static function ( $atts, $content ) use ( &$received ) {
			$received = array( $atts, $content );
			return '[' . ( $atts['empty'] ?? 'missing' ) . '|' . $atts['single'] . '|' . $atts['double'] . '|' . $content . ']';
		}
	);

	$output = do_shortcode( '[test_shortcode empty="" single=\'one\' double="two words"]Body[/test_shortcode]' );

	expect( $output )->toBe( '[|one|two words|Body]' );
	expect( $received[0] )->toBe(
		array(
			'empty'  => '',
			'single' => 'one',
			'double' => 'two words',
		)
	);
	expect( do_shortcode( '[unknown]text[/unknown]' ) )->toBe( '[unknown]text[/unknown]' );
} );

test( 'transients store values and TTLs and can be deleted', function () {
	expect( get_transient( 'missing' ) )->toBeFalse();
	set_transient( 'sample', array( 'value' => 1 ), 120 );
	expect( get_transient( 'sample' ) )->toBe( array( 'value' => 1 ) );
	expect( WpState::$transients['sample']['ttl'] )->toBe( 120 );
	delete_transient( 'sample' );
	expect( get_transient( 'sample' ) )->toBeFalse();
} );

test( 'remote retrieval helpers return response fields and handle WP_Error', function () {
	$response = WpState::response( 200, 'body text', array( 'content-type' => 'text/plain' ) );
	expect( wp_remote_retrieve_response_code( $response ) )->toBe( 200 );
	expect( wp_remote_retrieve_response_message( $response ) )->toBe( 'OK' );
	expect( wp_remote_retrieve_body( $response ) )->toBe( 'body text' );
	expect( wp_remote_retrieve_headers( $response ) )->toBe( array( 'content-type' => 'text/plain' ) );

	$error = new WP_Error( 'http_request_failed', 'Offline' );
	expect( is_wp_error( $error ) )->toBeTrue();
	expect( $error->get_error_message() )->toBe( 'Offline' );
	expect( wp_remote_retrieve_response_code( $error ) )->toBe( '' );
	expect( wp_remote_retrieve_response_message( $error ) )->toBe( '' );
	expect( wp_remote_retrieve_body( $error ) )->toBe( '' );
	expect( wp_remote_retrieve_headers( $error ) )->toBe( array() );
} );

test( 'escaping and kses helpers match WordPress semantics for common plugin markup', function () {
	expect( esc_html( 'A <b> & "quote" \'single\'' ) )->toBe( 'A &lt;b&gt; &amp; &quot;quote&quot; &#039;single&#039;' );
	expect( esc_attr( 'A <b> & "quote"' ) )->toBe( 'A &lt;b&gt; &amp; &quot;quote&quot;' );
	expect( esc_html( 'Already &amp; encoded' ) )->toBe( 'Already &amp; encoded' );

	expect( esc_url( 'https://example.com/path?a=1&b=2' ) )->toBe( 'https://example.com/path?a=1&#038;b=2' );
	expect( esc_url( 'javascript:alert(1)' ) )->toBe( '' );
	expect( esc_url( '  /relative path' ) )->toBe( '/relative%20path' );
	expect( esc_url( 'example.com/no-scheme' ) )->toBe( 'http://example.com/no-scheme' );

	expect( wp_kses_post( '<div class="np"><script>alert(1)</script><p style="color: red;">Text</p></div>' ) )
		->toBe( '<div class="np">alert(1)<p style="color: red">Text</p></div>' );
	expect( wp_kses_post( '<a href="javascript:alert(1)" onclick="bad()" target="_blank">Link</a>' ) )
		->toBe( '<a href="alert(1)" target="_blank">Link</a>' );
	expect( wp_kses_post( '<p style="background: url(javascript:alert(1))">x</p>' ) )->toBe( '<p>x</p>' );

	expect( wp_strip_all_tags( '<style>body{}</style><p>Hello <strong>there</strong></p>', true ) )->toBe( 'Hello there' );
} );
