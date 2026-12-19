<?php
/**
 * Baseline tests for the 1.3.16 helper functions.
 *
 * @package Artiss-README-Parser
 */

use WpReadmeParser\Tests\Support\WpState;

test( 'readme_parser_is_it_excluded matches sections in every list position', function () {
	expect( readme_parser_is_it_excluded( 'meta', 'meta' ) )->toBeTrue();
	expect( readme_parser_is_it_excluded( 'description', 'description,changelog' ) )->toBeTrue();
	expect( readme_parser_is_it_excluded( 'changelog', 'description,changelog,links' ) )->toBeTrue();
	expect( readme_parser_is_it_excluded( 'links', 'description,changelog,links' ) )->toBeTrue();

	expect( readme_parser_is_it_excluded( 'META', 'meta,links' ) )->toBeTrue();
	expect( readme_parser_is_it_excluded( 'meta', 'links' ) )->toBeFalse();
	expect( readme_parser_is_it_excluded( 'meta', '' ) )->toBeFalse();
	expect( readme_parser_is_it_excluded( 'install', 'installation' ) )->toBeFalse();
	expect( readme_parser_is_it_excluded( 'tag', 'tags' ) )->toBeFalse();
	expect( readme_parser_is_it_excluded( 'link', 'links' ) )->toBeFalse();
	expect( readme_parser_is_it_excluded( 'meta', 'metadata' ) )->toBeFalse();
	expect( readme_parser_is_it_excluded( 'changelog', 'meta, changelog' ) )->toBeFalse();
} );

test( 'readme_parser_get_section_name extracts heading text with and without closing hashes', function () {
	expect( readme_parser_get_section_name( '# Description #', 1 ) )->toBe( 'Description' );
	expect( readme_parser_get_section_name( '## Installation ##', 2 ) )->toBe( 'Installation' );
	expect( readme_parser_get_section_name( '# Description', 1 ) )->toBe( 'Description' );
	expect( readme_parser_get_section_name( '## Installation', 2 ) )->toBe( 'Installation' );
	expect( readme_parser_get_section_name( '## Frequently Asked Questions ##', 2 ) )->toBe( 'Frequently Asked Questions' );
	expect( readme_parser_get_section_name( '# A #', 1 ) )->toBe( 'A' );
	expect( readme_parser_get_section_name( '# Foo # Bar', 1 ) )->toBe( 'Foo' );
} );

test( 'readme_parser_get_list returns a count at index zero and one-based items', function () {
	expect( readme_parser_get_list( '' ) )->toBe( array( 0 => 0 ) );
	expect( readme_parser_get_list( 'one' ) )->toBe( array( 1 => 'one', 0 => 1 ) );
	expect( readme_parser_get_list( 'one,two,three' ) )->toBe(
		array(
			1 => 'one',
			2 => 'two',
			3 => 'three',
			0 => 3,
		)
	);

	expect( readme_parser_get_list( 'one,two,' ) )->toBe(
		array(
			1 => 'one',
			2 => 'two',
			0 => 2,
		)
	);
	expect( readme_parser_get_list( ',one' ) )->toBe(
		array(
			1 => '',
			2 => 'one',
			0 => 2,
		)
	);
	expect( readme_parser_get_list( 'one,,two' ) )->toBe(
		array(
			1 => 'one',
			2 => '',
			3 => 'two',
			0 => 3,
		)
	);
	expect( readme_parser_get_list( 'one, ' ) )->toBe(
		array(
			1 => 'one',
			2 => ' ',
			0 => 2,
		)
	);
} );

test( 'readme_parser_get_list supports custom separators such as double commas and pipes', function () {
	expect( readme_parser_get_list( 'one,,two,three,,four', ',,' ) )->toBe(
		array(
			1 => 'one',
			2 => 'two,three',
			3 => 'four',
			0 => 3,
		)
	);
	expect( readme_parser_get_list( 'a|b|c', '|' ) )->toBe(
		array(
			1 => 'a',
			2 => 'b',
			3 => 'c',
			0 => 3,
		)
	);
	expect( readme_parser_get_list( 'A|B', '|' ) )->toBe(
		array(
			1 => 'A',
			2 => 'B',
			0 => 2,
		)
	);
	expect( readme_parser_get_list( '|a', '|' ) )->toBe(
		array(
			1 => '',
			2 => 'a',
			0 => 2,
		)
	);
	expect( readme_parser_get_list( 'a|', '|' ) )->toBe( array( 1 => 'a', 0 => 1 ) );
} );

test( 'readme_parser_strip_list links contributor and tag lists with target and nofollow attributes', function () {
	expect( readme_parser_strip_list( 'alice, bob', 'c', '_blank', '' ) )->toBe(
		'<a href="http://profiles.wordpress.org/users/alice" target="_blank">alice</a>, <a href="http://profiles.wordpress.org/users/bob" target="_blank">bob</a>'
	);

	expect( readme_parser_strip_list( ' alpha , beta ', 't', '_self', ' Yes ' ) )->toBe(
		'<a href="http://wordpress.org/extend/plugins/tags/alpha" target="_self" rel="nofollow">alpha</a>, <a href="http://wordpress.org/extend/plugins/tags/beta" target="_self" rel="nofollow">beta</a>'
	);

	expect( readme_parser_strip_list( 'gamma', 'x', 'bogus', 'no' ) )->toBe(
		'<a href="http://wordpress.org/extend/plugins/tags/gamma" target="_blank">gamma</a>'
	);

	foreach ( array( '_blank', '_self', '_parent', '_top' ) as $target ) {
		expect( readme_parser_strip_list( 'alice', 'c', $target, '' ) )->toContain( 'target="' . $target . '"' );
	}

	expect( readme_parser_strip_list( '', 't', '_top', 'yes' ) )->toBe(
		'<a href="http://wordpress.org/extend/plugins/tags/" target="_top" rel="nofollow"></a>'
	);
} );

test( 'readme_parser_display_links builds the links markdown block with download and site links', function () {
	$expected = '<div markdown="1" class="np-links">' . "\r\n"
		. '## Links ##' . "\r\n" . "\r\n"
		. '<a class="np-download-link" href="https://example.com/download.zip" target="_blank">Download the latest version</a> (1.2.3)<br /><br />' . "\r\n"
		. '<a href="http://wordpress.org/extend/plugins/Fixture%20Plugin/" target="_blank">Visit the official WordPress plugin page</a><br />' . "\r\n"
		. '<a href="http://wordpress.org/tags/Fixture%20Plugin" target="_blank">View for WordPress forum for this plugin</a><br />' . "\r\n"
		. '</div>' . "\r\n";

	expect( readme_parser_display_links( 'https://example.com/download.zip', '_blank', '', '1.2.3', array( 0 => 0 ), 'Fixture Plugin' ) )
		->toBe( $expected );
} );

test( 'readme_parser_display_links renders mirrors with validated target and nofollow attributes', function () {
	$mirror = array(
		0 => 2,
		1 => 'https://mirror.example/one.zip',
		2 => 'https://mirror.example/two.zip',
	);

	$expected = '<div markdown="1" class="np-links">' . "\r\n"
		. '## Links ##' . "\r\n" . "\r\n"
		. '<a class="np-download-link" href="https://example.com/download.zip" target="_self" rel="nofollow">Download the latest version</a> (2.0)<br /><br />' . "\r\n"
		. '<a class="np-download-link" href="https://mirror.example/one.zip" target="_self" rel="nofollow">Download from mirror 1</a><br />' . "\r\n"
		. '<a class="np-download-link" href="https://mirror.example/two.zip" target="_self" rel="nofollow">Download from mirror 2</a><br />' . "\r\n"
		. '<br />'
		. '<a href="http://wordpress.org/extend/plugins/my-plugin/" target="_self" rel="nofollow">Visit the official WordPress plugin page</a><br />' . "\r\n"
		. '<a href="http://wordpress.org/tags/my-plugin" target="_self" rel="nofollow">View for WordPress forum for this plugin</a><br />' . "\r\n"
		. '</div>' . "\r\n";

	expect( readme_parser_display_links( 'https://example.com/download.zip', '_self', ' YES ', '2.0', $mirror, 'my-plugin' ) )
		->toBe( $expected );
} );

test( 'readme_parser_display_links reports a missing version and falls back to a blank target', function () {
	$output = readme_parser_display_links( 'https://example.com/download.zip', 'bogus', 'no', '', array( 0 => 1, 1 => 'https://mirror.example/x.zip' ), 'Fixture Plugin' );

	expect( $output )->toContain( '<span class="np-download-link" style="color: #f00;">No download link is available as the version number could not be found</span><br /><br />' . "\r\n" );
	expect( $output )->not->toContain( 'download.zip' );
	expect( $output )->not->toContain( 'mirror.example' );
	expect( $output )->toContain( 'href="http://wordpress.org/extend/plugins/Fixture%20Plugin/" target="_blank"' );
} );

test( 'readme_parser_display_links escapes output and drops unsafe download URLs', function () {
	$output = readme_parser_display_links( 'javascript:alert(1)', 'x" onmouseover="alert(2)', '', '<1.0>', array( 0 => 0 ), 'Plugin & Co' );

	expect( $output )->toContain( '<a class="np-download-link" href="" target="_blank">Download the latest version</a> (&lt;1.0&gt;)' );
	expect( $output )->toContain( 'href="http://wordpress.org/extend/plugins/Plugin%20%26%20Co/" target="_blank"' );
	expect( $output )->not->toContain( 'onmouseover' );
	expect( $output )->not->toContain( 'javascript:' );
} );

test( 'readme_parser_report_error returns escaped markup or echoes kses-filtered markup', function () {
	$error    = 'Bad <tag> & \'quote\'';
	$name     = 'Plugin & "Co"';
	$returned = readme_parser_report_error( $error, $name, false );

	expect( $returned )->toBe( '<p style="color: #f00; font-weight: bold;">Plugin &amp; &quot;Co&quot;: Bad &lt;tag&gt; &amp; &#039;quote&#039;</p>' . "\n" );

	ob_start();
	$echo_return = readme_parser_report_error( $error, $name );
	$echoed      = ob_get_clean();

	expect( $echo_return )->toBeTrue();
	expect( $echoed )->toBe( '<p style="color: #f00;font-weight: bold">Plugin &amp; &quot;Co&quot;: Bad &lt;tag&gt; &amp; &#039;quote&#039;</p>' . "\n" );

	ob_start();
	$truthy_return = readme_parser_report_error( 'Plain error', 'Plugin README Parser', 1 );
	$truthy_echoed = ob_get_clean();

	expect( $truthy_return )->toBeTrue();
	expect( $truthy_echoed )->toBe( '<p style="color: #f00;font-weight: bold">Plugin README Parser: Plain error</p>' . "\n" );
} );

test( 'readme_parser_check_img_exists returns the extension only for a successful HTTP HEAD request', function () {
	$url = 'http://plugins.svn.wordpress.org/banner-png-large/assets/banner-1544x500.';

	expect( readme_parser_check_img_exists( $url, 'png' ) )->toBe( 'png' );

	expect( WpState::$httpRequests )->toHaveCount( 1 );
	expect( WpState::$httpRequests[0] )->toMatchArray(
		array(
			'method' => 'HEAD',
			'url'    => $url . 'png',
			'args'   => array(
				'timeout'     => 10,
				'redirection' => 3,
			),
			'safe'   => true,
		)
	);

	expect( readme_parser_check_img_exists( 'http://plugins.svn.wordpress.org/no-such-plugin/assets/missing.', 'gif' ) )->toBe( '' );
} );

test( 'readme_parser_check_img_exists handles WP_Error, non-200 responses, and non-HTTP schemes', function () {
	$error_url = 'https://example.com/error.';
	WpState::route( 'HEAD', $error_url . 'jpg', new WP_Error( 'http_request_failed', 'Mocked failure.' ) );
	expect( readme_parser_check_img_exists( $error_url, 'jpg' ) )->toBe( '' );

	$not_found_url = 'https://example.com/not-found.';
	WpState::route( 'HEAD', $not_found_url . 'png', WpState::response( 204 ) );
	expect( readme_parser_check_img_exists( $not_found_url, 'png' ) )->toBe( '' );

	WpState::$httpRequests = array();
	expect( readme_parser_check_img_exists( 'ftp://example.com/image.', 'png' ) )->toBe( '' );
	expect( readme_parser_check_img_exists( 'example.com/image.', 'png' ) )->toBe( '' );
	expect( WpState::$httpRequests )->toBeEmpty();
} );

test( 'readme_parser_get_file fetches a successful GET body and response details', function () {
	$url = 'https://example.com/readme.txt';
	WpState::route( 'GET', $url, WpState::response( 200, "=== Example ===\n" ) );

	$result = readme_parser_get_file( $url );

	expect( $result )->toBe(
		array(
			'file'     => "=== Example ===\n",
			'error'    => '',
			'rc'       => 0,
			'response' => 200,
		)
	);
	expect( WpState::$httpRequests )->toHaveCount( 1 );
	expect( WpState::$httpRequests[0] )->toMatchArray(
		array(
			'method' => 'GET',
			'url'    => $url,
			'args'   => array(
				'timeout'     => 10,
				'redirection' => 3,
			),
			'safe'   => true,
		)
	);
} );

test( 'readme_parser_get_file handles empty bodies, HTTP error codes, and WP_Error failures', function () {
	$empty_url = 'https://example.com/empty.txt';
	WpState::route( 'GET', $empty_url, WpState::response( 200, '' ) );
	expect( readme_parser_get_file( $empty_url ) )->toBe(
		array(
			'file'     => '',
			'error'    => '',
			'rc'       => 0,
			'response' => 200,
		)
	);

	$not_found_url = 'https://example.com/missing.txt';
	WpState::route( 'GET', $not_found_url, WpState::response( 404 ) );
	expect( readme_parser_get_file( $not_found_url ) )->toBe(
		array(
			'error'    => 'Body: HTTP 404',
			'rc'       => -1,
			'response' => 404,
		)
	);

	$error_url = 'https://example.com/error.txt';
	WpState::route( 'GET', $error_url, WpState::response( 500 ) );
	expect( readme_parser_get_file( $error_url ) )->toBe(
		array(
			'error'    => 'Body: HTTP 500',
			'rc'       => -1,
			'response' => 500,
		)
	);

	$offline_url = 'https://example.com/offline.txt';
	WpState::route( 'GET', $offline_url, new WP_Error( 'http_request_failed', 'Mocked offline failure.' ) );
	expect( readme_parser_get_file( $offline_url ) )->toBe(
		array(
			'error' => 'Body: Mocked offline failure.',
			'rc'    => -1,
		)
	);
} );

test( 'readme_parser_get_file rejects invalid schemes before making a request', function () {
	foreach ( array( 'ftp://example.com/readme.txt', 'readme.txt', 'javascript:alert(1)', '', '//example.com/readme.txt' ) as $url ) {
		expect( readme_parser_get_file( $url ) )->toBeFalse();
		expect( readme_parser_get_file( $url, true ) )->toBeFalse();
	}

	expect( WpState::$httpRequests )->toBeEmpty();
} );

test( 'readme_parser_get_file follows safe redirects and rejects redirects to private addresses', function () {
	$old_url = 'https://example.com/old-readme.txt';
	$new_url = 'https://example.com/new-readme.txt';
	WpState::route( 'GET', $old_url, WpState::response( 302, '', array( 'Location' => $new_url ) ) );
	WpState::route( 'GET', $new_url, WpState::response( 200, "Redirected body\n" ) );

	expect( readme_parser_get_file( $old_url ) )->toBe(
		array(
			'file'     => "Redirected body\n",
			'error'    => '',
			'rc'       => 0,
			'response' => 200,
		)
	);
	expect( array_column( WpState::$httpRequests, 'url' ) )->toBe( array( $old_url, $new_url ) );

	WpState::$httpRequests = array();
	$redirect_url = 'https://example.com/redirect-private.txt';
	WpState::route( 'GET', $redirect_url, WpState::response( 302, '', array( 'Location' => 'http://127.0.0.1/secret' ) ) );

	expect( readme_parser_get_file( $redirect_url ) )->toBe(
		array(
			'error' => 'Body: A valid URL was not provided.',
			'rc'    => -1,
		)
	);
	expect( WpState::$httpRequests )->toHaveCount( 1 );
	expect( WpState::$httpRequests[0]['url'] )->toBe( $redirect_url );
} );

test( 'readme_parser_get_file rejects private network URLs through safe requests', function () {
	expect( readme_parser_get_file( 'http://127.0.0.1:11001/wp-json/' ) )->toBe(
		array(
			'error' => 'Body: A valid URL was not provided.',
			'rc'    => -1,
		)
	);
	expect( WpState::$httpRequests )->toBeEmpty();

	expect( readme_parser_get_file( 'http://127.0.0.1:11001/wp-json/', true ) )->toBe(
		array(
			'error' => 'Header: A valid URL was not provided.',
			'rc'    => -1,
		)
	);
	expect( WpState::$httpRequests )->toBeEmpty();
} );

test( 'readme_parser_get_file handles HEAD requests, including legacy non-fatal response codes', function () {
	$url = 'https://example.com/readme.txt';
	WpState::route( 'HEAD', $url, WpState::response( 200, 'ignored body' ) );

	expect( readme_parser_get_file( $url, true ) )->toBe(
		array(
			'error'    => '',
			'rc'       => 0,
			'response' => 200,
		)
	);
	expect( WpState::$httpRequests[0]['method'] )->toBe( 'HEAD' );

	$not_found_url = 'https://example.com/missing.txt';
	WpState::route( 'HEAD', $not_found_url, WpState::response( 404 ) );
	expect( readme_parser_get_file( $not_found_url, true ) )->toBe(
		array(
			'error'    => '',
			'rc'       => 0,
			'response' => 404,
		)
	);

	$offline_url = 'https://example.com/offline.txt';
	WpState::route( 'HEAD', $offline_url, new WP_Error( 'http_request_failed', 'Mocked offline failure.' ) );
	expect( readme_parser_get_file( $offline_url, true ) )->toBe(
		array(
			'error' => 'Header: Mocked offline failure.',
			'rc'    => -1,
		)
	);
} );

test( 'readme_parser_get_readme converts plugin names into WordPress.org URLs', function () {
	$expected_body = file_get_contents( dirname( __DIR__, 2 ) . '/fixtures/fixture-readme.txt' );

	$result = readme_parser_get_readme( 'Fixture Plugin' );

	expect( $result )->toBe(
		array(
			'name' => 'fixture-plugin',
			'file' => $expected_body,
		)
	);
	expect( WpState::$httpRequests[0]['url'] )->toBe( 'http://plugins.svn.wordpress.org/fixture-plugin/trunk/readme.txt' );

	$custom_url  = 'http://plugins.svn.wordpress.org/my-plugin/trunk/readme.txt';
	$custom_body = "=== My Plugin ===\nStable tag: 1.0\n";
	WpState::route( 'GET', $custom_url, WpState::response( 200, $custom_body ) );
	expect( readme_parser_get_readme( 'My Plugin' ) )->toBe(
		array(
			'name' => 'my-plugin',
			'file' => $custom_body,
		)
	);
} );

test( 'readme_parser_get_readme resolves numeric version tags and treats non-numeric versions as trunk', function () {
	$tagged_body = file_get_contents( dirname( __DIR__, 2 ) . '/fixtures/fixture-readme-1.0.txt' );
	$trunk_body  = file_get_contents( dirname( __DIR__, 2 ) . '/fixtures/fixture-readme.txt' );

	expect( readme_parser_get_readme( 'Fixture Plugin', '1.0' ) )->toBe(
		array(
			'name' => 'fixture-plugin',
			'file' => $tagged_body,
		)
	);
	expect( WpState::$httpRequests[0]['url'] )->toBe( 'http://plugins.svn.wordpress.org/fixture-plugin/tags/1.0/readme.txt' );

	WpState::$httpRequests = array();
	expect( readme_parser_get_readme( 'Fixture Plugin', '1.0.0' ) )->toBe(
		array(
			'name' => 'fixture-plugin',
			'file' => $trunk_body,
		)
	);
	expect( WpState::$httpRequests[0]['url'] )->toBe( 'http://plugins.svn.wordpress.org/fixture-plugin/trunk/readme.txt' );

	WpState::$httpRequests = array();
	expect( readme_parser_get_readme( 'Fixture Plugin', '2.0' ) )->toBeFalse();
	expect( WpState::$httpRequests[0]['url'] )->toBe( 'http://plugins.svn.wordpress.org/fixture-plugin/tags/2.0/readme.txt' );
} );

test( 'readme_parser_get_readme accepts HTTP URL content without deriving a name', function () {
	$url           = 'https://plugins.svn.wordpress.org/fixture-plugin/trunk/readme.txt';
	$expected_body = file_get_contents( dirname( __DIR__, 2 ) . '/fixtures/fixture-readme.txt' );

	expect( readme_parser_get_readme( $url ) )->toBe( array( 'file' => $expected_body ) );
	expect( WpState::$httpRequests[0]['url'] )->toBe( $url );
} );

test( 'readme_parser_get_readme returns false for malformed, missing, failed, or non-HTTP READMEs', function () {
	foreach ( array(
		'Doctype Plugin',
		'No Newline Plugin',
		'Empty Plugin',
		'Http500 Plugin',
		'Offline Plugin',
		'Missing Plugin',
	) as $plugin_name ) {
		expect( readme_parser_get_readme( $plugin_name ) )->toBeFalse();
	}

	WpState::$httpRequests = array();
	expect( readme_parser_get_readme( 'ftp://example.com/readme.txt' ) )->toBeFalse();
	expect( readme_parser_get_readme( 'javascript://example.com/readme.txt' ) )->toBeFalse();
	expect( WpState::$httpRequests )->toBeEmpty();
} );
