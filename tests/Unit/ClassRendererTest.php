<?php
/**
 * Tests for the namespaced README renderer.
 *
 * @package Artiss-README-Parser
 */

use WpReadmeParser\Readme\Renderer;
use WpReadmeParser\Tests\Support\Diagnostics;
use WpReadmeParser\Tests\Support\ExpectedKeys;
use WpReadmeParser\Tests\Support\WpState;

/**
 * Render with the readme_parser() compatibility wrapper.
 *
 * @param array|string $paras   Shortcode attributes.
 * @param string       $content Shortcode content.
 * @return string Wrapper output.
 */
function renderWithCompatReadmeParser( $paras, $content ) {
	return readme_parser( $paras, $content );
}

test( 'Renderer::render caches the full wrapper with the default 60 minute TTL', function () {
	$captured = Diagnostics::capture(
		static function () {
			return Renderer::render( '', 'Missing Plugin' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();

	$output = $captured['result'];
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

test( 'Renderer::render uses a custom TTL and returns the cached wrapper on a cache hit', function () {
	$captured = Diagnostics::capture(
		static function () {
			return Renderer::render( array( 'cache' => '15' ), 'Fixture Plugin' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();

	$output = $captured['result'];
	$key    = ExpectedKeys::readme( array( 'cache' => '15' ), 'Fixture Plugin' );

	expect( array_keys( WpState::$transients ) )->toBe( array( $key ) );
	expect( WpState::$transients[ $key ]['ttl'] )->toBe( 54000 );
	expect( WpState::$transients[ $key ]['value'] )->toBe( $output );
	expect( $output )->toStartWith( "<!-- Plugin README Parser v" . constant( 'artiss_readme_parser_version' ) . " -->\n<div class=\"np-notepad\">" );
	expect( $output )->toEndWith( "</div>\n<!-- End of Plugin README Parser code -->\n" );
	expect( $output )->toContain( '<div class="np-head">' . "\r\n" );

	WpState::$httpRequests = array();
	$second                = Diagnostics::capture(
		static function () {
			return Renderer::render( array( 'cache' => '15' ), 'Fixture Plugin' );
		}
	);

	expect( $second['diagnostics'] )->toBeEmpty();
	expect( $second['result'] )->toBe( $output );
	expect( WpState::$httpRequests )->toBeEmpty();
} );

test( 'Renderer cache keys include every declared attribute using raw pre-normalised values', function () {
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

		$captured = Diagnostics::capture(
			static function () use ( $variant ) {
				return Renderer::render( $variant, 'Missing Plugin' );
			}
		);

		$expected_key = ExpectedKeys::readme( $variant, 'Missing Plugin' );
		$cache_value  = $variant['cache'] ?? '60';

		expect( $captured['diagnostics'] )->toBeEmpty();
		expect( $expected_key )->not->toBe( $base_key );
		expect( array_keys( WpState::$transients ) )->toBe( array( $expected_key ) );
		expect( WpState::$transients[ $expected_key ]['ttl'] )->toBe( 3600 * (int) $cache_value );
		expect( WpState::$transients[ $expected_key ]['value'] )->toBe( $captured['result'] );
	}
} );

test( 'Renderer cache keys include raw content before normalisation', function () {
	$key_upper = ExpectedKeys::readme( array(), 'Missing Plugin' );
	$key_lower = ExpectedKeys::readme( array(), 'missing plugin' );

	expect( $key_upper )->not->toBe( $key_lower );

	WpState::reset();
	Renderer::render( array( 'cache' => '60' ), 'Missing Plugin' );
	expect( array_keys( WpState::$transients ) )->toBe( array( $key_upper ) );

	WpState::reset();
	Renderer::render( array( 'cache' => '60' ), 'missing plugin' );
	expect( array_keys( WpState::$transients ) )->toBe( array( $key_lower ) );
} );

test( 'Renderer does not pass a shortcode name to shortcode_atts', function () {
	$filter_called = false;

	add_filter(
		'shortcode_atts_readme',
		static function ( $out ) use ( &$filter_called ) {
			$filter_called = true;
			return $out;
		}
	);

	$captured = Diagnostics::capture(
		static function () {
			return Renderer::render( array( 'cache' => '' ), 'Missing Plugin' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( $filter_called )->toBeFalse();
	expect( $captured['result'] )->toContain( 'README file could not be found or is malformed - Missing Plugin' );
} );

test( 'Renderer disables caching for an empty or non-numeric cache attribute', function () {
	foreach ( array( '', 'never' ) as $cache_value ) {
		WpState::reset();

		$captured = Diagnostics::capture(
			static function () use ( $cache_value ) {
				return Renderer::render( array( 'cache' => $cache_value ), 'Fixture Plugin' );
			}
		);

		expect( $captured['diagnostics'] )->toBeEmpty();
		expect( WpState::$transients )->toBeEmpty();
		expect( $captured['result'] )->toContain( '<div class="np-notepad">' );
		expect( $captured['result'] )->toContain( '<h2>Description</h2>' );
		expect( WpState::$httpRequests )->not->toBeEmpty();
	}
} );

test( 'Renderer returns a cached value before checking conflicting include and exclude attributes', function () {
	$atts = array(
		'include' => 'description',
		'exclude' => 'meta',
		'cache'   => '60',
	);
	$key  = ExpectedKeys::readme( $atts, 'Fixture Plugin' );
	WpState::setTransient( $key, '<p>Cached result</p>' );

	$captured = Diagnostics::capture(
		static function () use ( $atts ) {
			return Renderer::render( $atts, 'Fixture Plugin' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( $captured['result'] )->toBe( '<p>Cached result</p>' );
	expect( WpState::$httpRequests )->toBeEmpty();
	expect( WpState::$transients[ $key ]['value'] )->toBe( '<p>Cached result</p>' );
} );

test( 'Renderer rejects conflicting include and exclude attributes without caching or fetching', function () {
	foreach ( array( '', '60' ) as $cache_value ) {
		WpState::reset();

		$captured = Diagnostics::capture(
			static function () use ( $cache_value ) {
				return Renderer::render(
					array(
						'include' => 'description',
						'exclude' => 'meta',
						'cache'   => $cache_value,
					),
					'Fixture Plugin'
				);
			}
		);

		expect( $captured['diagnostics'] )->toBeEmpty();
		expect( $captured['result'] )->toBe(
			'<p style="color: #f00; font-weight: bold;">Plugin README Parser: INCLUDE and EXCLUDE parameters cannot both be specified</p>' . "\n"
		);
		expect( WpState::$transients )->toBeEmpty();
		expect( WpState::$httpRequests )->toBeEmpty();
	}
} );

test( 'Renderer wraps a rendered fixture README with comments and section markup', function () {
	$captured = Diagnostics::capture(
		static function () {
			return Renderer::render( array( 'cache' => '' ), 'Fixture Plugin' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();

	$output = $captured['result'];

	expect( $output )->toStartWith( "<!-- Plugin README Parser v" . constant( 'artiss_readme_parser_version' ) . " -->\n<div class=\"np-notepad\">" );
	expect( $output )->toEndWith( "</div>\n<!-- End of Plugin README Parser code -->\n" );
	expect( $output )->toContain( '<div class="np-head">' . "\r\n" );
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
	expect( $output )->toBe( renderWithCompatReadmeParser( array( 'cache' => '' ), 'Fixture Plugin' ) );
} );

test( 'Renderer links meta values and builds the download and screenshot URLs', function () {
	$captured = Diagnostics::capture(
		static function () {
			return Renderer::render( array( 'cache' => '' ), 'Meta Plugin' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();

	$output = $captured['result'];

	expect( $output )->toContain( 'Contributors: <a href="http://profiles.wordpress.org/users/alice" target="_blank">alice</a>, <a href="http://profiles.wordpress.org/users/bob" target="_blank">bob</a><br />' );
	expect( $output )->toContain( 'Donate link: <a href="https://example.com/donate">https://example.com/donate</a><br />' );
	expect( $output )->toContain( 'Tags: <a href="http://wordpress.org/extend/plugins/tags/alpha" target="_blank">alpha</a>, <a href="http://wordpress.org/extend/plugins/tags/beta" target="_blank">beta</a><br />' );
	expect( $output )->toContain( 'Requires at least: 6.1<br />' );
	expect( $output )->toContain( 'Tested up to: 6.8<br />' );
	expect( $output )->toContain( 'Requires PHP: 8.0<br />' );
	expect( $output )->toContain( 'Stable tag: <a href="http://downloads.wordpress.org/plugin/meta-plugin.4.2.0.zip" style="max-width: 100%">4.2.0</a><br />' );
	expect( $output )->toContain( 'License: GPLv3<br />' );
	expect( $output )->toContain( 'License URI: <a href="https://www.gnu.org/licenses/gpl-3.0.html">https://www.gnu.org/licenses/gpl-3.0.html</a><br />' );
	expect( $output )->toContain( '<img src="http://plugins.svn.wordpress.org/meta-plugin/tags/4.2.0/assets/screenshot-1.png" alt="Meta Plugin Screenshot 1" title="Meta Plugin Screenshot 1" class="np-screenshot1" />' );
	expect( $output )->toContain( '<a class="np-download-link" href="http://downloads.wordpress.org/plugin/meta-plugin.4.2.0.zip" target="_blank">Download the latest version</a> (4.2.0)' );
	expect( $output )->toBe( renderWithCompatReadmeParser( array( 'cache' => '' ), 'Meta Plugin' ) );
} );

test( 'Renderer handles exclude mode for meta, head, sections, links, and individual meta fields', function () {
	$cases = array(
		array( 'meta', array( 'Contributors:', 'Donate link:', 'Tags:', 'Requires at least:', 'Tested up to:', 'Requires PHP:', 'Stable tag:', 'License:', 'License URI:' ), array( 'Meta fixture description.', 'Meta fixture body.', 'http://downloads.wordpress.org/plugin/meta-plugin.4.2.0.zip', 'http://plugins.svn.wordpress.org/meta-plugin/tags/4.2.0/assets/screenshot-1.png' ) ),
		array( 'head', array( 'Meta fixture description.', 'Contributors:' ), array( '<h2>Description</h2>', 'http://downloads.wordpress.org/plugin/meta-plugin.4.2.0.zip', 'http://plugins.svn.wordpress.org/meta-plugin/tags/4.2.0/assets/screenshot-1.png' ) ),
		array( 'changelog', array( '<div class="np-changelog">', 'Meta release.' ), array( '<div class="np-description">', '<div class="np-links">' ) ),
		array( 'links', array( '<div class="np-links">', 'Download the latest version' ), array( '<div class="np-changelog">', 'Meta release.' ) ),
		array( 'contributors', array( 'Contributors:', 'profiles.wordpress.org/users/alice' ), array( 'Donate link:', 'Tags:', 'Requires PHP: 8.0' ) ),
		array( 'tags', array( 'Tags:', 'extend/plugins/tags/alpha' ), array( 'Contributors:', 'Donate link:', 'License URI:' ) ),
		array( 'donate', array( 'Donate link:', 'example.com/donate' ), array( 'Contributors:', 'Tags:', 'License URI:' ) ),
		array( 'requires', array( 'Requires at least:', 'Requires at least: 6.1' ), array( 'Requires PHP: 8.0', 'Tested up to: 6.8' ) ),
		array( 'tested', array( 'Tested up to:', 'Tested up to: 6.8' ), array( 'Requires at least: 6.1', 'Requires PHP: 8.0' ) ),
		array( 'license uri', array( 'License URI:', 'https://www.gnu.org/licenses/gpl-3.0.html' ), array( 'License: GPLv3', 'Stable tag:' ) ),
		array( 'stable', array( 'Stable tag:', 'Stable tag: 4.2.0' ), array( 'License URI:', 'http://downloads.wordpress.org/plugin/meta-plugin.4.2.0.zip', 'http://plugins.svn.wordpress.org/meta-plugin/tags/4.2.0/assets/screenshot-1.png' ) ),
		array( 'contributors,donate', array( 'Contributors:', 'Donate link:' ), array( 'Tags: <a href="http://wordpress.org/extend/plugins/tags/alpha"' ) ),
	);

	foreach ( $cases as $case ) {
		WpState::reset();

		$captured = Diagnostics::capture(
			static function () use ( $case ) {
				return Renderer::render( array( 'cache' => '', 'exclude' => $case[0] ), 'Meta Plugin' );
			}
		);

		expect( $captured['diagnostics'] )->toBeEmpty();
		$output = $captured['result'];

		foreach ( $case[1] as $absent ) {
			expect( $output )->not->toContain( $absent );
		}
		foreach ( $case[2] as $present ) {
			expect( $output )->toContain( $present );
		}
		expect( $output )->toBe( renderWithCompatReadmeParser( array( 'cache' => '', 'exclude' => $case[0] ), 'Meta Plugin' ) );
	}
} );

test( 'Renderer handles include, ignore, and links placement quirks', function () {
	$included = Diagnostics::capture(
		static function () {
			return Renderer::render( array( 'cache' => '', 'include' => 'description,changelog' ), 'Meta Plugin' );
		}
	);

	expect( $included['diagnostics'] )->toBeEmpty();
	expect( $included['result'] )->toContain( '<div class="np-description">' );
	expect( $included['result'] )->toContain( '<div class="np-changelog">' );
	expect( $included['result'] )->not->toContain( '<div class="np-head">' );
	expect( $included['result'] )->not->toContain( '<div class="np-installation">' );
	expect( $included['result'] )->not->toContain( '<div class="np-screenshots">' );
	expect( $included['result'] )->not->toContain( '<div class="np-links">' );
	expect( $included['result'] )->toBe( renderWithCompatReadmeParser( array( 'cache' => '', 'include' => 'description,changelog' ), 'Meta Plugin' ) );

	WpState::reset();
	$include_links = Diagnostics::capture(
		static function () {
			return Renderer::render( array( 'cache' => '', 'include' => 'description,links' ), 'Meta Plugin' );
		}
	);

	expect( $include_links['diagnostics'] )->toBeEmpty();
	expect( substr_count( $include_links['result'], '<div class="np-links">' ) )->toBe( 1 );
	expect( strpos( $include_links['result'], '<div class="np-description">' ) )->toBeLessThan( strpos( $include_links['result'], '<div class="np-links">' ) );
	expect( $include_links['result'] )->not->toContain( '<div class="np-head">' );
	expect( $include_links['result'] )->toBe( renderWithCompatReadmeParser( array( 'cache' => '', 'include' => 'description,links' ), 'Meta Plugin' ) );

	WpState::reset();
	$include_links_only = Diagnostics::capture(
		static function () {
			return Renderer::render( array( 'cache' => '', 'include' => 'links' ), 'Meta Plugin' );
		}
	);

	expect( $include_links_only['diagnostics'] )->toBeEmpty();
	expect( $include_links_only['result'] )->toContain( '<div class="np-notepad"><p></div></p>' . "\r\n" . '<div class="np-links">' );
	expect( $include_links_only['result'] )->toContain( '<h2>Links</h2>' );
	expect( $include_links_only['result'] )->toContain( 'http://downloads.wordpress.org/plugin/meta-plugin.4.2.0.zip' );
	expect( $include_links_only['result'] )->toBe( renderWithCompatReadmeParser( array( 'cache' => '', 'include' => 'links' ), 'Meta Plugin' ) );

	WpState::reset();
	$include_meta = Diagnostics::capture(
		static function () {
			return Renderer::render( array( 'cache' => '', 'include' => 'meta' ), 'Meta Plugin' );
		}
	);

	expect( $include_meta['diagnostics'] )->toBeEmpty();
	expect( $include_meta['result'] )->toBe(
		"<!-- Plugin README Parser v" . constant( 'artiss_readme_parser_version' ) . " -->\n<div class=\"np-notepad\"><p></div></p>\r\n</div>\n<!-- End of Plugin README Parser code -->\n"
	);
	expect( $include_meta['result'] )->toBe( renderWithCompatReadmeParser( array( 'cache' => '', 'include' => 'meta' ), 'Meta Plugin' ) );

	WpState::reset();
	$include_head = Diagnostics::capture(
		static function () {
			return Renderer::render( array( 'cache' => '', 'include' => 'head' ), 'Meta Plugin' );
		}
	);

	expect( $include_head['diagnostics'] )->toBeEmpty();
	expect( $include_head['result'] )->toContain( '<div class="np-head">' );
	expect( $include_head['result'] )->toContain( 'Meta fixture description.' );
	expect( $include_head['result'] )->not->toContain( 'Meta fixture body.' );
	expect( $include_head['result'] )->not->toContain( '<div class="np-links">' );
	expect( $include_head['result'] )->toBe( renderWithCompatReadmeParser( array( 'cache' => '', 'include' => 'head' ), 'Meta Plugin' ) );

	WpState::reset();
	$ignored = Diagnostics::capture(
		static function () {
			return Renderer::render( array( 'cache' => '', 'ignore' => 'Contributors: alice, bob,,Meta fixture body.,,Install the meta plugin.' ), 'Meta Plugin' );
		}
	);

	expect( $ignored['diagnostics'] )->toBeEmpty();
	expect( $ignored['result'] )->not->toContain( 'Contributors:' );
	expect( $ignored['result'] )->toContain( 'Donate link: <a href="https://example.com/donate">https://example.com/donate</a>' );
	expect( $ignored['result'] )->toContain( 'Tags: <a href="http://wordpress.org/extend/plugins/tags/alpha"' );
	expect( $ignored['result'] )->not->toContain( 'Meta fixture body.' );
	expect( $ignored['result'] )->not->toContain( 'Install the meta plugin.' );
	expect( $ignored['result'] )->toContain( 'Meta screenshot one.' );
	expect( $ignored['result'] )->toContain( 'Meta release.' );
	expect( $ignored['result'] )->toContain( 'Download the latest version' );
	expect( $ignored['result'] )->toBe( renderWithCompatReadmeParser( array( 'cache' => '', 'ignore' => 'Contributors: alice, bob,,Meta fixture body.,,Install the meta plugin.' ), 'Meta Plugin' ) );

	WpState::reset();
	$ignored_transform = Diagnostics::capture(
		static function () {
			return Renderer::render( array( 'cache' => '', 'ignore' => '## Description' ), 'Fixture Plugin' );
		}
	);

	expect( $ignored_transform['diagnostics'] )->toBeEmpty();
	expect( $ignored_transform['result'] )->toContain( '<div class="np-description">' );
	expect( $ignored_transform['result'] )->toContain( 'This is the fixture description.' );
	expect( $ignored_transform['result'] )->not->toContain( '<h2>Description</h2>' );
	expect( $ignored_transform['result'] )->toBe( renderWithCompatReadmeParser( array( 'cache' => '', 'ignore' => '## Description' ), 'Fixture Plugin' ) );

	WpState::reset();
	$links_inline = Diagnostics::capture(
		static function () {
			return Renderer::render( array( 'cache' => '', 'links' => 'description' ), 'Fixture Plugin' );
		}
	);

	expect( $links_inline['diagnostics'] )->toBeEmpty();
	expect( substr_count( $links_inline['result'], '<div class="np-links">' ) )->toBe( 1 );
	$description_pos = strpos( $links_inline['result'], '<div class="np-description">' );
	$links_pos       = strpos( $links_inline['result'], '<div class="np-links">' );
	$heading_pos     = strpos( $links_inline['result'], '<h2>Description</h2>' );
	expect( $description_pos )->toBeLessThan( $links_pos );
	expect( $links_pos )->toBeLessThan( $heading_pos );
	expect( $links_inline['result'] )->toBe( renderWithCompatReadmeParser( array( 'cache' => '', 'links' => 'description' ), 'Fixture Plugin' ) );

	foreach ( array( 'head', 'top' ) as $links_placement ) {
		WpState::reset();
		$captured = Diagnostics::capture(
			static function () use ( $links_placement ) {
				return Renderer::render( array( 'cache' => '', 'links' => $links_placement ), 'Fixture Plugin' );
			}
		);

		expect( $captured['diagnostics'] )->toBeEmpty();
		expect( $captured['result'] )->not->toContain( '<div class="np-links">' );
		expect( $captured['result'] )->toBe( renderWithCompatReadmeParser( array( 'cache' => '', 'links' => $links_placement ), 'Fixture Plugin' ) );
	}

	foreach ( array(
		array( array( 'cache' => '', 'exclude' => 'links' ), 0 ),
		array( array( 'cache' => '', 'exclude' => 'description' ), 1 ),
		array( array( 'cache' => '', 'include' => 'description' ), 0 ),
		array( array( 'cache' => '', 'include' => 'links' ), 1 ),
		array( array( 'cache' => '', 'include' => 'description,links' ), 1 ),
	) as $links_case ) {
		WpState::reset();
		$captured = Diagnostics::capture(
			static function () use ( $links_case ) {
				return Renderer::render( $links_case[0], 'Fixture Plugin' );
			}
		);

		expect( $captured['diagnostics'] )->toBeEmpty();
		expect( substr_count( $captured['result'], '<div class="np-links">' ) )->toBe( $links_case[1] );
		expect( $captured['result'] )->toBe( renderWithCompatReadmeParser( $links_case[0], 'Fixture Plugin' ) );
	}
} );

test( 'Renderer validates targets and applies nofollow and mirror link attributes', function () {
	$captured = Diagnostics::capture(
		static function () {
			return Renderer::render(
				array(
					'cache'    => '',
					'target'   => 'x" onmouseover="alert(2)',
					'nofollow' => ' yes ',
				),
				'Fixture Plugin'
			);
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( $captured['result'] )->not->toContain( 'onmouseover' );
	expect( $captured['result'] )->toContain( '<a class="np-download-link" href="http://downloads.wordpress.org/plugin/fixture-plugin.1.0.0.zip" target="_blank" rel="nofollow">Download the latest version</a> (1.0.0)' );
	expect( $captured['result'] )->toContain( '<a href="http://profiles.wordpress.org/users/fixture" target="_blank" rel="nofollow">fixture</a>' );
	expect( $captured['result'] )->toBe(
		renderWithCompatReadmeParser(
			array(
				'cache'    => '',
				'target'   => 'x" onmouseover="alert(2)',
				'nofollow' => ' yes ',
			),
			'Fixture Plugin'
		)
	);

	WpState::reset();
	$mirrors = Diagnostics::capture(
		static function () {
			return Renderer::render(
				array(
					'cache'    => '',
					'target'   => '_self',
					'nofollow' => 'Yes',
					'mirror'   => 'https://example.com/mirror-one.zip,,https://example.com/mirror-two.zip',
				),
				'Meta Plugin'
			);
		}
	);

	expect( $mirrors['diagnostics'] )->toBeEmpty();
	expect( $mirrors['result'] )->toContain( '<a class="np-download-link" href="https://example.com/mirror-one.zip" target="_self" rel="nofollow">Download from mirror 1</a><br />' );
	expect( $mirrors['result'] )->toContain( '<a class="np-download-link" href="https://example.com/mirror-two.zip" target="_self" rel="nofollow">Download from mirror 2</a><br />' );
	expect( $mirrors['result'] )->toContain( '<a href="http://profiles.wordpress.org/users/alice" target="_self" rel="nofollow">alice</a>' );
	expect( $mirrors['result'] )->toContain( '<a href="https://example.com/donate">https://example.com/donate</a>' );
	expect( $mirrors['result'] )->toContain( 'Stable tag: <a href="http://downloads.wordpress.org/plugin/meta-plugin.4.2.0.zip" style="max-width: 100%">4.2.0</a>' );
	expect( $mirrors['result'] )->toContain( '<a class="np-download-link" href="http://downloads.wordpress.org/plugin/meta-plugin.4.2.0.zip" target="_self" rel="nofollow">Download the latest version</a> (4.2.0)' );
	expect( $mirrors['result'] )->toBe(
		renderWithCompatReadmeParser(
			array(
				'cache'    => '',
				'target'   => '_self',
				'nofollow' => 'Yes',
				'mirror'   => 'https://example.com/mirror-one.zip,,https://example.com/mirror-two.zip',
			),
			'Meta Plugin'
		)
	);
} );

test( 'Renderer resolves screenshot extensions in priority order and reports missing images', function () {
	$captured = Diagnostics::capture(
		static function () {
			return Renderer::render( array( 'cache' => '' ), 'Screens Plugin' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();

	$output = $captured['result'];

	expect( $output )->toContain( 'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-1.png' );
	expect( $output )->toContain( 'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-2.gif' );
	expect( $output )->toContain( 'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-3.jpg' );
	expect( $output )->toContain( 'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-4.jpeg' );
	expect( $output )->toContain( '<p style="color: #f00;font-weight: bold">Plugin README Parser: Could not find screenshot-5 image file</p>' );
	expect( $output )->toContain( 'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-6.png' );
	expect( $output )->toContain( '<br /><br /><img src="http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-2.gif"' );
	expect( $output )->toContain( 'After the missing file.' );

	$head_urls = array_values(
		array_map(
			static fn ( $request ) => $request['url'],
			array_filter(
				WpState::$httpRequests,
				static fn ( $request ) => 'HEAD' === $request['method']
			)
		)
	);

	expect( $head_urls )->toBe(
		array(
			'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-1.png',
			'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-2.png',
			'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-2.gif',
			'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-3.png',
			'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-3.gif',
			'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-3.jpg',
			'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-4.png',
			'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-4.gif',
			'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-4.jpg',
			'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-4.jpeg',
			'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-5.png',
			'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-5.gif',
			'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-5.jpg',
			'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-5.jpeg',
			'http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-6.png',
		)
	);
	expect( $output )->toBe( renderWithCompatReadmeParser( array( 'cache' => '' ), 'Screens Plugin' ) );
} );

test( 'Renderer uses assets, trunk, tagged versions, and reports missing tags', function () {
	$assets = Renderer::render( array( 'cache' => '', 'assets' => 'yes' ), 'Fixture Plugin' );
	expect( $assets )->toContain( 'http://plugins.svn.wordpress.org/fixture-plugin/assets/screenshot-1.png' );
	expect( $assets )->not->toContain( 'fixture-plugin/tags/1.0.0/assets/screenshot-1.png' );

	$trunk = Renderer::render( array( 'cache' => '' ), 'Trunk Plugin' );
	expect( $trunk )->toContain( 'http://plugins.svn.wordpress.org/trunk-plugin/trunk/assets/screenshot-1.png' );
	expect( $trunk )->toContain( 'Stable tag: <a href="http://downloads.wordpress.org/plugin/trunk-plugin.trunk.zip" style="max-width: 100%">trunk</a><br />' );

	WpState::reset();
	$tagged = Renderer::render( array( 'cache' => '', 'version' => '1.0' ), 'Fixture Plugin' );
	expect( $tagged )->toContain( 'This is the tagged 1.0 fixture description.' );
	expect( $tagged )->not->toContain( 'This is the fixture description.' );
	expect( $tagged )->toContain( 'Stable tag: <a href="http://downloads.wordpress.org/plugin/fixture-plugin.1.0.zip" style="max-width: 100%">1.0</a>' );
	expect( $tagged )->toContain( 'http://downloads.wordpress.org/plugin/fixture-plugin.1.0.zip' );
	expect( $tagged )->toContain( 'http://plugins.svn.wordpress.org/fixture-plugin/tags/1.0/assets/screenshot-1.png' );
	expect( $tagged )->toBe( renderWithCompatReadmeParser( array( 'cache' => '', 'version' => '1.0' ), 'Fixture Plugin' ) );

	WpState::reset();
	$non_numeric = Renderer::render( array( 'cache' => '', 'version' => '1.0.0' ), 'Fixture Plugin' );
	expect( $non_numeric )->toContain( 'This is the fixture description.' );
	expect( $non_numeric )->not->toContain( 'This is the tagged 1.0 fixture description.' );
	expect( $non_numeric )->toContain( 'Stable tag: <a href="http://downloads.wordpress.org/plugin/fixture-plugin.1.0.0.zip" style="max-width: 100%">1.0.0</a>' );
	expect( $non_numeric )->toContain( 'http://downloads.wordpress.org/plugin/fixture-plugin.1.0.0.zip' );
	expect( $non_numeric )->toContain( 'http://plugins.svn.wordpress.org/fixture-plugin/tags/1.0.0/assets/screenshot-1.png' );
	expect( $non_numeric )->toBe( renderWithCompatReadmeParser( array( 'cache' => '', 'version' => '1.0.0' ), 'Fixture Plugin' ) );

	WpState::reset();
	$captured = Diagnostics::capture(
		static function () {
			return Renderer::render( array( 'cache' => '', 'version' => '2.0' ), 'Fixture Plugin' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( $captured['result'] )->toContain( 'README file could not be found or is malformed' );
	expect( $captured['result'] )->toContain( 'Fixture Plugin' );
	expect( $captured['result'] )->not->toContain( '<div class="np-description">' );
	expect( $captured['result'] )->toBe( renderWithCompatReadmeParser( array( 'cache' => '', 'version' => '2.0' ), 'Fixture Plugin' ) );
} );

test( 'Renderer handles URL content with and without a name attribute', function () {
	$with_name = Diagnostics::capture(
		static function () {
			return Renderer::render(
				array(
					'cache' => '',
					'name'  => 'Fixture Plugin',
				),
				'https://plugins.svn.wordpress.org/fixture-plugin/trunk/readme.txt'
			);
		}
	);

	expect( $with_name['diagnostics'] )->toBeEmpty();
	expect( $with_name['result'] )->toContain( 'This is the fixture description.' );
	expect( $with_name['result'] )->toContain( 'href="http://downloads.wordpress.org/plugin/Fixture%20Plugin.1.0.0.zip"' );
	expect( $with_name['result'] )->toContain( 'href="http://wordpress.org/extend/plugins/Fixture%20Plugin/"' );
	expect( $with_name['result'] )->toContain( 'href="http://wordpress.org/tags/Fixture%20Plugin"' );
	expect( $with_name['result'] )->toContain( 'Plugin README Parser: Could not find screenshot-1 image file' );
	expect( $with_name['result'] )->not->toContain( 'np-screenshot1' );
	expect( $with_name['result'] )->toBe(
		renderWithCompatReadmeParser(
			array(
				'cache' => '',
				'name'  => 'Fixture Plugin',
			),
			'https://plugins.svn.wordpress.org/fixture-plugin/trunk/readme.txt'
		)
	);

	WpState::reset();
	$without_name = Diagnostics::capture(
		static function () {
			return Renderer::render( array( 'cache' => '' ), 'https://plugins.svn.wordpress.org/fixture-plugin/trunk/readme.txt' );
		}
	);

	expect( $without_name['diagnostics'] )->toBeEmpty();
	expect( $without_name['result'] )->toContain( 'http://plugins.svn.wordpress.org/fixture-plugin/tags/1.0.0/assets/screenshot-1.png' );
	expect( $without_name['result'] )->toContain( 'http://downloads.wordpress.org/plugin/fixture-plugin.1.0.0.zip' );
	expect( $without_name['result'] )->toContain( 'href="http://wordpress.org/extend/plugins/fixture-plugin/"' );
	expect( $without_name['result'] )->toBe(
		renderWithCompatReadmeParser( array( 'cache' => '' ), 'https://plugins.svn.wordpress.org/fixture-plugin/trunk/readme.txt' )
	);
} );

test( 'Renderer handles a no-stable-tag README and a screenshots section without a stable tag without warnings', function () {
	$captured = Diagnostics::capture(
		static function () {
			return Renderer::render( array( 'cache' => '' ), 'No Stable Plugin' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( $captured['result'] )->not->toContain( 'Stable tag:' );
	expect( $captured['result'] )->toContain( '<span class="np-download-link" style="color: #f00">No download link is available as the version number could not be found</span>' );
	expect( $captured['result'] )->toBe( renderWithCompatReadmeParser( array( 'cache' => '' ), 'No Stable Plugin' ) );

	WpState::reset();
	$url  = 'http://plugins.svn.wordpress.org/no-stable-shot/trunk/readme.txt';
	$body = "=== No Stable Shot ===\n\n== Screenshots ==\n\n1. Missing image.\n";
	WpState::route( 'GET', $url, WpState::response( 200, $body ) );

	$shot = Diagnostics::capture(
		static function () {
			return Renderer::render( array( 'cache' => '' ), 'No Stable Shot' );
		}
	);

	expect( $shot['diagnostics'] )->toBeEmpty();
	expect( $shot['result'] )->toContain( 'Missing image.' );
	expect( $shot['result'] )->not->toContain( 'Could not find screenshot-1 image file' );
	expect( $shot['result'] )->toBe( renderWithCompatReadmeParser( array( 'cache' => '' ), 'No Stable Shot' ) );
} );

test( 'Renderer converts one-line, multiline, and inline code blocks with legacy quirks', function () {
	$url  = 'http://plugins.svn.wordpress.org/code-plugin/trunk/readme.txt';
	$body = "=== Code Plugin ===\nStable tag: 1.0\n\n== Description ==\n\n<p><code>one line</code></p>\n\n<p>prefix <code>inline</code></p>\n\n<code>leading</code>\n\n<p><code>multi\nline</code></p>\n";
	WpState::route( 'GET', $url, WpState::response( 200, $body ) );

	$captured = Diagnostics::capture(
		static function () {
			return Renderer::render( array( 'cache' => '' ), 'Code Plugin' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	$output = $captured['result'];

	expect( $output )->toContain( '<p><pre class="notranslate">one line</pre></p>' );
	expect( $output )->toContain( '<p>prefix <code class="notranslate">inline</code></p>' );
	expect( $output )->toContain( '<p><pre class="notranslate">leading</pre></p>' );
	expect( $output )->toContain( '<p><pre class="notranslate">multi' . "\r\n" . 'line</pre></p>' );
	expect( $output )->not->toContain( "\r\n\r\n" );
	expect( $output )->toBe( renderWithCompatReadmeParser( array( 'cache' => '' ), 'Code Plugin' ) );
} );

test( 'Renderer renders rich Markdown blocks and notranslate code markup', function () {
	$captured = Diagnostics::capture(
		static function () {
			return Renderer::render( array( 'cache' => '' ), 'Rich Plugin' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	$output = $captured['result'];

	expect( $output )->toContain( '<pre class="notranslate"><code class="php">' );
	expect( $output )->toContain( '<code class="notranslate">inline code</code>' );
	expect( $output )->toContain( '<table>' );
	expect( $output )->toContain( '<blockquote>' );
	expect( $output )->toContain( 'http://plugins.svn.wordpress.org/rich-plugin/tags/2.4.0/assets/screenshot-1.png' );
	expect( $output )->toContain( 'http://plugins.svn.wordpress.org/rich-plugin/tags/2.4.0/assets/screenshot-2.jpg' );
	expect( $output )->toContain( 'Plugin README Parser: Could not find screenshot-3 image file' );
	expect( $output )->toBe( renderWithCompatReadmeParser( array( 'cache' => '' ), 'Rich Plugin' ) );
} );

test( 'Renderer sanitises malicious README markup and URL protocols', function () {
	$captured = Diagnostics::capture(
		static function () {
			return Renderer::render( array( 'cache' => '' ), 'Malicious Plugin' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	$output = $captured['result'];

	expect( $output )->not->toContain( '<script' );
	expect( $output )->not->toContain( 'onclick' );
	expect( $output )->not->toContain( 'href="javascript:' );
	expect( $output )->toContain( '<h2>Description</h2>' );
	expect( $output )->toContain( 'Injected raw link' );
	expect( $output )->toContain( 'Injected attribute' );
	expect( $output )->toContain( 'Donate link: <a href="">javascript:alert(4)</a>' );
	expect( $output )->toBe( renderWithCompatReadmeParser( array( 'cache' => '' ), 'Malicious Plugin' ) );
} );

test( 'Renderer reports malformed or missing READMEs inside the wrapper', function () {
	foreach ( array(
		'Doctype Plugin',
		'No Newline Plugin',
		'Empty Plugin',
		'Http500 Plugin',
		'Offline Plugin',
		'Missing Plugin',
		'ftp://example.com/readme.txt',
	) as $plugin_name ) {
		WpState::reset();

		$captured = Diagnostics::capture(
			static function () use ( $plugin_name ) {
				return Renderer::render( array( 'cache' => '' ), $plugin_name );
			}
		);

		expect( $captured['diagnostics'] )->toBeEmpty();
		expect( $captured['result'] )->toStartWith( "<!-- Plugin README Parser v" . constant( 'artiss_readme_parser_version' ) . " -->\n<div class=\"np-notepad\"><p style=\"color: #f00;font-weight: bold\">Plugin README Parser: README file could not be found or is malformed - " );
		expect( $captured['result'] )->toEndWith( "</div>\n<!-- End of Plugin README Parser code -->\n" );
		expect( $captured['result'] )->not->toContain( '<div class="np-head">' );
		expect( $captured['result'] )->not->toContain( '<div class="np-description">' );
		expect( $captured['result'] )->not->toContain( '<div class="np-links">' );
		expect( $captured['result'] )->toBe( renderWithCompatReadmeParser( array( 'cache' => '' ), $plugin_name ) );
	}
} );

test( 'Renderer integrates with Content Reveal using exact heading, state, and screenshot arguments', function () {
	WpState::$activePlugins = array( 'simple-content-reveal/simple-content-reveal.php' );

	$captured = Diagnostics::capture(
		static function () {
			return Renderer::render(
				array(
					'cache'   => '',
					'hide'    => 'Changelog',
					'scr_url' => 'https://example.com/reveal/',
					'scr_ext' => 'png',
				),
				'Fixture Plugin'
			);
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	$output = $captured['result'];

	$starts = array_values(
		array_filter(
			WpState::$contentRevealCalls,
			static fn ( $call ) => 'acr_start' === $call['function']
		)
	);
	$ends   = array_values(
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
	expect( strpos( $output, 'acr-stub-start' ) )->toBeGreaterThan( strpos( $output, '<div class="np-head">' ) );
	expect( $output )->toBe(
		renderWithCompatReadmeParser(
			array(
				'cache'   => '',
				'hide'    => 'Changelog',
				'scr_url' => 'https://example.com/reveal/',
				'scr_ext' => 'png',
			),
			'Fixture Plugin'
		)
	);

	WpState::reset();
	WpState::$activePlugins = array( 'simple-content-reveal/simple-content-reveal.php' );
	Renderer::render(
		array(
			'cache' => '',
			'hide'  => 'Description,Installation',
		),
		'Fixture Plugin'
	);

	$starts = array_values(
		array_filter(
			WpState::$contentRevealCalls,
			static fn ( $call ) => 'acr_start' === $call['function']
		)
	);
	expect( array_column( array_column( $starts, 'args' ), 2 ) )->toBe( array( 'hide', 'hide', 'show', 'show', 'show' ) );
} );

test( 'Renderer leaves headings untouched when Content Reveal is inactive', function () {
	$captured = Diagnostics::capture(
		static function () {
			return Renderer::render( array( 'cache' => '' ), 'Fixture Plugin' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( WpState::$contentRevealCalls )->toBeEmpty();
	expect( $captured['result'] )->toContain( '<h2>Description</h2>' );
	expect( $captured['result'] )->not->toContain( 'acr-stub' );
} );
