<?php
/**
 * Baseline tests for readme_parser() caching, wrapper output, and key render paths.
 *
 * @package Artiss-README-Parser
 */

use WpReadmeParser\Tests\Support\ExpectedKeys;
use WpReadmeParser\Tests\Support\WpState;

test( 'readme_parser caches the full wrapper string with the default 60 minute TTL', function () {
	WpState::reset();

	$output = readme_parser( '', 'Missing Plugin' );
	$key    = ExpectedKeys::readme( array(), 'Missing Plugin' );

	expect( array_keys( WpState::$transients ) )->toBe( array( $key ) );
	expect( $key )->toStartWith( 'arp_' );
	expect( WpState::$transients[ $key ]['ttl'] )->toBe( 216000 );
	expect( WpState::$transients[ $key ]['value'] )->toBe( $output );

	$expected = "<!-- Plugin README Parser v" . constant( 'artiss_readme_parser_version' ) . " -->\n"
		. '<div class="np-notepad"><p style="color: #f00;font-weight: bold">Plugin README Parser: README file could not be found or is malformed - Missing Plugin</p>' . "\n"
		. "</div>\n"
		. "<!-- End of Plugin README Parser code -->\n";

	expect( $output )->toBe( $expected );
} );

test( 'readme_parser uses a custom cache TTL and returns the cached wrapper on a cache hit', function () {
	$output = readme_parser( array( 'cache' => '15' ), 'Fixture Plugin' );
	$key    = ExpectedKeys::readme( array( 'cache' => '15' ), 'Fixture Plugin' );

	expect( array_keys( WpState::$transients ) )->toBe( array( $key ) );
	expect( WpState::$transients[ $key ]['ttl'] )->toBe( 54000 );
	expect( WpState::$transients[ $key ]['value'] )->toBe( $output );
	expect( $output )->toStartWith( "<!-- Plugin README Parser v" . constant( 'artiss_readme_parser_version' ) . " -->\n<div class=\"np-notepad\">" );
	expect( $output )->toEndWith( "</div>\n<!-- End of Plugin README Parser code -->\n" );

	WpState::$httpRequests = array();
	$second = readme_parser( array( 'cache' => '15' ), 'Fixture Plugin' );

	expect( $second )->toBe( $output );
	expect( WpState::$httpRequests )->toBeEmpty();
} );

test( 'readme_parser cache key includes every declared attribute using raw pre-normalised values', function () {
	$variants = array(
		array( 'assets' => 'yes' ),
		array( 'exclude' => 'META' ),
		array( 'ext' => 'PNG' ),
		array( 'hide' => 'Changelog' ),
		array( 'include' => 'description' ),
		array( 'scr_url' => 'https://example.com/reveal/' ),
		array( 'scr_ext' => 'gif' ),
		array( 'target' => '_self' ),
		array( 'nofollow' => 'Yes' ),
		array( 'ignore' => 'first,,second' ),
		array( 'cache' => '30' ),
		array( 'version' => '1.0' ),
		array( 'mirror' => 'https://example.com/mirror.zip' ),
		array( 'links' => 'description' ),
		array( 'name' => 'Custom Name' ),
	);

	$base_key = ExpectedKeys::readme( array(), 'Missing Plugin' );

	foreach ( $variants as $variant ) {
		WpState::reset();

		readme_parser( $variant, 'Missing Plugin' );

		$expected_key = ExpectedKeys::readme( $variant, 'Missing Plugin' );
		$cache_value  = $variant['cache'] ?? '60';

		expect( $expected_key )->not->toBe( $base_key );
		expect( array_keys( WpState::$transients ) )->toBe( array( $expected_key ) );
		expect( WpState::$transients[ $expected_key ]['ttl'] )->toBe( 3600 * (int) $cache_value );
	}
} );

test( 'readme_parser cache key includes raw content before normalisation', function () {
	$key_upper = ExpectedKeys::readme( array(), 'Missing Plugin' );
	$key_lower = ExpectedKeys::readme( array(), 'missing plugin' );

	expect( $key_upper )->not->toBe( $key_lower );

	WpState::reset();
	readme_parser( array( 'cache' => '60' ), 'Missing Plugin' );
	expect( array_keys( WpState::$transients ) )->toBe( array( $key_upper ) );

	WpState::reset();
	readme_parser( array( 'cache' => '60' ), 'missing plugin' );
	expect( array_keys( WpState::$transients ) )->toBe( array( $key_lower ) );
} );

test( 'readme_parser disables caching for an empty or non-numeric cache attribute', function () {
	foreach ( array( '', 'never' ) as $cache_value ) {
		WpState::reset();

		$output = readme_parser( array( 'cache' => $cache_value ), 'Fixture Plugin' );

		expect( WpState::$transients )->toBeEmpty();
		expect( $output )->toContain( '<div class="np-notepad">' );
		expect( $output )->toContain( '<h2>Description</h2>' );
		expect( WpState::$httpRequests )->not->toBeEmpty();
	}
} );

test( 'readme_parser returns a cached value before checking conflicting include and exclude attributes', function () {
	$atts    = array(
		'include' => 'description',
		'exclude' => 'meta',
		'cache'   => '60',
	);
	$key     = ExpectedKeys::readme( $atts, 'Fixture Plugin' );
	WpState::setTransient( $key, '<p>Cached result</p>' );

	$output = readme_parser( $atts, 'Fixture Plugin' );

	expect( $output )->toBe( '<p>Cached result</p>' );
	expect( WpState::$httpRequests )->toBeEmpty();
	expect( WpState::$transients[ $key ]['value'] )->toBe( '<p>Cached result</p>' );
} );

test( 'readme_parser rejects conflicting include and exclude attributes without caching or fetching', function () {
	foreach ( array( '', '60' ) as $cache_value ) {
		WpState::reset();

		$output = readme_parser(
			array(
				'include' => 'description',
				'exclude' => 'meta',
				'cache'   => $cache_value,
			),
			'Fixture Plugin'
		);

		expect( $output )->toBe( '<p style="color: #f00; font-weight: bold;">Plugin README Parser: INCLUDE and EXCLUDE parameters cannot both be specified</p>' . "\n" );
		expect( WpState::$transients )->toBeEmpty();
		expect( WpState::$httpRequests )->toBeEmpty();
	}
} );

test( 'readme_parser wraps a rendered fixture README with comments and section markup', function () {
	$output = readme_parser( array( 'cache' => '' ), 'Fixture Plugin' );

	expect( $output )->toStartWith( "<!-- Plugin README Parser v" . constant( 'artiss_readme_parser_version' ) . " -->\n<div class=\"np-notepad\">" );
	expect( $output )->toEndWith( "</div>\n<!-- End of Plugin README Parser code -->\n" );
	expect( $output )->toContain( '<div class="np-head">' );
	expect( $output )->toContain( '<h2>Description</h2>' );
	expect( $output )->toContain( '<div class="np-description">' );
	expect( $output )->toContain( '<div class="np-installation">' );
	expect( $output )->toContain( '<div class="np-screenshots">' );
	expect( $output )->toContain( '<div class="np-changelog">' );
	expect( $output )->toContain( '<div class="np-links">' );
	expect( $output )->toContain( '<li>First feature</li>' );
	expect( $output )->toContain( '<li>Second feature</li>' );
	expect( $output )->not->toContain( '<h1' );
	expect( $output )->toContain( '<img src="http://plugins.svn.wordpress.org/fixture-plugin/tags/1.0.0/assets/screenshot-1.png" alt="Fixture Plugin Screenshot 1" title="Fixture Plugin Screenshot 1" class="np-screenshot1" />' );
	expect( $output )->toContain( '<a class="np-download-link" href="http://downloads.wordpress.org/plugin/fixture-plugin.1.0.0.zip" target="_blank">Download the latest version</a> (1.0.0)' );
	expect( strpos( $output, '<div class="np-changelog">' ) )->toBeLessThan( strpos( $output, '<div class="np-links">' ) );
} );

test( 'readme_parser links meta values and builds the download and screenshot URLs', function () {
	$output = readme_parser( array( 'cache' => '' ), 'Meta Plugin' );

	expect( $output )->toContain( 'Contributors: <a href="http://profiles.wordpress.org/users/alice" target="_blank">alice</a>, <a href="http://profiles.wordpress.org/users/bob" target="_blank">bob</a><br />' );
	expect( $output )->toContain( 'Donate link: <a href="https://example.com/donate">https://example.com/donate</a><br />' );
	expect( $output )->toContain( 'Tags: <a href="http://wordpress.org/extend/plugins/tags/alpha" target="_blank">alpha</a>, <a href="http://wordpress.org/extend/plugins/tags/beta" target="_blank">beta</a><br />' );
	expect( $output )->toContain( 'Requires PHP: 8.0<br />' );
	expect( $output )->toContain( 'Stable tag: <a href="http://downloads.wordpress.org/plugin/meta-plugin.4.2.0.zip" style="max-width: 100%">4.2.0</a><br />' );
	expect( $output )->toContain( 'License URI: <a href="https://www.gnu.org/licenses/gpl-3.0.html">https://www.gnu.org/licenses/gpl-3.0.html</a><br />' );
	expect( $output )->toContain( '<img src="http://plugins.svn.wordpress.org/meta-plugin/tags/4.2.0/assets/screenshot-1.png" alt="Meta Plugin Screenshot 1" title="Meta Plugin Screenshot 1" class="np-screenshot1" />' );
	expect( $output )->toContain( '<a class="np-download-link" href="http://downloads.wordpress.org/plugin/meta-plugin.4.2.0.zip" target="_blank">Download the latest version</a> (4.2.0)' );
} );

test( 'readme_parser handles exclude mode for meta, head, sections, and links', function () {
	$no_meta = readme_parser( array( 'cache' => '', 'exclude' => 'meta' ), 'Fixture Plugin' );
	expect( $no_meta )->not->toContain( 'Contributors:' );
	expect( $no_meta )->not->toContain( 'Requires at least:' );
	expect( $no_meta )->toContain( '<div class="np-head">' );
	expect( $no_meta )->toContain( 'A deterministic readme used by the end-to-end tests.' );

	$no_head = readme_parser( array( 'cache' => '', 'exclude' => 'head' ), 'Fixture Plugin' );
	expect( $no_head )->not->toContain( '<div class="np-head">' );
	expect( $no_head )->not->toContain( 'A deterministic readme used by the end-to-end tests.' );
	expect( $no_head )->toContain( '<h2>Description</h2>' );

	$no_changelog = readme_parser( array( 'cache' => '', 'exclude' => 'changelog' ), 'Fixture Plugin' );
	expect( $no_changelog )->not->toContain( '<div class="np-changelog">' );
	expect( $no_changelog )->toContain( '<div class="np-description">' );
	expect( $no_changelog )->toContain( '<div class="np-links">' );

	$no_links = readme_parser( array( 'cache' => '', 'exclude' => 'links' ), 'Fixture Plugin' );
	expect( $no_links )->not->toContain( '<div class="np-links">' );
	expect( $no_links )->toContain( '<div class="np-changelog">' );

	$no_meta_bits = readme_parser( array( 'cache' => '', 'exclude' => 'contributors,donate' ), 'Meta Plugin' );
	expect( $no_meta_bits )->not->toContain( 'Contributors:' );
	expect( $no_meta_bits )->not->toContain( 'Donate link:' );
	expect( $no_meta_bits )->toContain( 'Tags: <a href="http://wordpress.org/extend/plugins/tags/alpha"' );
} );

test( 'readme_parser handles include, ignore, and links placement', function () {
	$included = readme_parser( array( 'cache' => '', 'include' => 'description,changelog' ), 'Fixture Plugin' );
	expect( $included )->toContain( '<div class="np-description">' );
	expect( $included )->toContain( '<div class="np-changelog">' );
	expect( $included )->not->toContain( '<div class="np-head">' );
	expect( $included )->not->toContain( '<div class="np-installation">' );
	expect( $included )->not->toContain( '<div class="np-screenshots">' );
	expect( $included )->not->toContain( '<div class="np-links">' );

	$ignored = readme_parser( array( 'cache' => '', 'ignore' => 'First feature' ), 'Fixture Plugin' );
	expect( $ignored )->not->toContain( 'First feature' );
	expect( $ignored )->toContain( 'Second feature' );
	expect( $ignored )->toContain( '<div class="np-changelog">' );
	expect( $ignored )->toContain( '<div class="np-links">' );

	$links_inline = readme_parser( array( 'cache' => '', 'links' => 'description' ), 'Fixture Plugin' );
	expect( substr_count( $links_inline, '<div class="np-links">' ) )->toBe( 1 );
	$description_pos = strpos( $links_inline, '<div class="np-description">' );
	$links_pos       = strpos( $links_inline, '<div class="np-links">' );
	$heading_pos     = strpos( $links_inline, '<h2>Description</h2>' );
	expect( $description_pos )->toBeLessThan( $links_pos );
	expect( $links_pos )->toBeLessThan( $heading_pos );
} );

test( 'readme_parser validates targets and applies nofollow attributes to generated links', function () {
	$output = readme_parser(
		array(
			'cache'    => '',
			'target'   => 'x" onmouseover="alert(2)',
			'nofollow' => ' yes ',
		),
		'Fixture Plugin'
	);

	expect( $output )->not->toContain( 'onmouseover' );
	expect( $output )->toContain( '<a class="np-download-link" href="http://downloads.wordpress.org/plugin/fixture-plugin.1.0.0.zip" target="_blank" rel="nofollow">Download the latest version</a> (1.0.0)' );
	expect( $output )->toContain( '<a href="http://profiles.wordpress.org/users/fixture" target="_blank" rel="nofollow">fixture</a>' );
} );

test( 'readme_parser resolves screenshot extensions in priority order and reports a missing image', function () {
	$output = readme_parser( array( 'cache' => '' ), 'Screens Plugin' );

	expect( $output )->toContain( 'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-1.png' );
	expect( $output )->toContain( 'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-2.gif' );
	expect( $output )->toContain( 'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-3.jpg' );
	expect( $output )->toContain( 'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-4.jpeg' );
	expect( $output )->toContain( '<p style="color: #f00;font-weight: bold">Plugin README Parser: Could not find screenshot-5 image file</p>' );
	expect( $output )->toContain( 'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-6.png' );
} );

test( 'readme_parser uses the assets URL, trunk assets path, and notranslate code and pre markup', function () {
	$assets = readme_parser( array( 'cache' => '', 'assets' => 'yes' ), 'Fixture Plugin' );
	expect( $assets )->toContain( 'http://plugins.svn.wordpress.org/fixture-plugin/assets/screenshot-1.png' );
	expect( $assets )->not->toContain( 'fixture-plugin/tags/1.0.0/assets/screenshot-1.png' );

	$trunk = readme_parser( array( 'cache' => '' ), 'Trunk Plugin' );
	expect( $trunk )->toContain( 'http://plugins.svn.wordpress.org/trunk-plugin/trunk/assets/screenshot-1.png' );

	$rich = readme_parser( array( 'cache' => '' ), 'Rich Plugin' );
	expect( $rich )->toContain( '<pre class="notranslate"><code class="php">' );
	expect( $rich )->toContain( '<code class="notranslate">inline code</code>' );
	expect( $rich )->toContain( '<table>' );
	expect( $rich )->toContain( '<blockquote>' );
} );

test( 'readme_parser sanitises malicious README markup and URL protocols', function () {
	$output = readme_parser( array( 'cache' => '' ), 'Malicious Plugin' );

	expect( $output )->not->toContain( '<script' );
	expect( $output )->not->toContain( 'onclick' );
	expect( $output )->not->toContain( 'href="javascript:' );
	expect( $output )->toContain( '<h2>Description</h2>' );
	expect( $output )->toContain( 'Injected raw link' );
	expect( $output )->toContain( 'Injected attribute' );
	expect( $output )->toContain( 'Donate link: <a href="">javascript:alert(4)</a>' );
} );

test( 'readme_parser integrates with Content Reveal using heading, state, and screenshot arguments', function () {
	WpState::$activePlugins = array( 'simple-content-reveal/simple-content-reveal.php' );

	$output = readme_parser(
		array(
			'cache'   => '',
			'hide'    => 'Changelog',
			'scr_url' => 'https://example.com/reveal/',
			'scr_ext' => 'png',
		),
		'Fixture Plugin'
	);

	$starts = array_values(
		array_filter(
			WpState::$contentRevealCalls,
			static fn ( $call ) => 'acr_start' === $call['function']
		)
	);
	$ends = array_values(
		array_filter(
			WpState::$contentRevealCalls,
			static fn ( $call ) => 'acr_end' === $call['function']
		)
	);

	expect( $starts )->toHaveCount( 5 );
	expect( $ends )->toHaveCount( 5 );
	expect( substr_count( $output, 'acr-stub-start' ) )->toBe( 5 );
	expect( substr_count( $output, 'acr-stub-end' ) )->toBe( 5 );
	expect( array_column( array_column( $starts, 'args' ), 1 ) )->toBe( array( 'Description', 'Installation', 'Screenshots', 'Changelog', 'Links' ) );
	expect( $starts[0]['args'] )->toBe( array( '<h2>%image% Description</h2>', 'Description', 'show', 'https://example.com/reveal/', 'png' ) );
	expect( $starts[3]['args'] )->toBe( array( '<h2>%image% Changelog</h2>', 'Changelog', 'hide', 'https://example.com/reveal/', 'png' ) );
	expect( $output )->not->toContain( 'data-title="Fixture Plugin"' );
} );
