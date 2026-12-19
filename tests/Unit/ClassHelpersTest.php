<?php
/**
 * Tests for the namespaced helper classes in src/.
 *
 * @package Artiss-README-Parser
 */

use WpReadmeParser\Admin\PluginRowMeta;
use WpReadmeParser\Readme\CacheKey;
use WpReadmeParser\Readme\ErrorReporter;
use WpReadmeParser\Readme\Links;
use WpReadmeParser\Readme\Markdown;
use WpReadmeParser\Readme\Sections;
use WpReadmeParser\Tests\Support\Diagnostics;
use WpReadmeParser\Tests\Support\ExpectedKeys;
use WpReadmeParser\Tests\Support\WpState;

test( 'Sections::isExcluded matches legacy section membership semantics', function () {
	$cases = array(
		array( 'meta', 'meta', true ),
		array( 'description', 'description,changelog', true ),
		array( 'changelog', 'description,changelog,links', true ),
		array( 'links', 'description,changelog,links', true ),
		array( 'META', 'meta,links', true ),
		array( 'meta', 'links', false ),
		array( 'meta', '', false ),
		array( 'install', 'installation', false ),
		array( 'tag', 'tags', false ),
		array( 'link', 'links', false ),
		array( 'meta', 'metadata', false ),
		array( 'changelog', 'meta, changelog', false ),
	);

	foreach ( $cases as $case ) {
		expect( Sections::isExcluded( $case[0], $case[1] ) )->toBe( $case[2] );
		expect( Sections::isExcluded( $case[0], $case[1] ) )->toBe( readme_parser_is_it_excluded( $case[0], $case[1] ) );
	}
} );

test( 'Sections::getSectionName extracts heading text with and without closing hashes', function () {
	expect( Sections::getSectionName( '# Description #', 1 ) )->toBe( 'Description' );
	expect( Sections::getSectionName( '## Installation ##', 2 ) )->toBe( 'Installation' );
	expect( Sections::getSectionName( '# Description', 1 ) )->toBe( 'Description' );
	expect( Sections::getSectionName( '## Installation', 2 ) )->toBe( 'Installation' );
	expect( Sections::getSectionName( '## Frequently Asked Questions ##', 2 ) )->toBe( 'Frequently Asked Questions' );
	expect( Sections::getSectionName( '# A #', 1 ) )->toBe( 'A' );
	expect( Sections::getSectionName( '# Foo # Bar', 1 ) )->toBe( 'Foo' );
} );

test( 'Sections::getList preserves count-at-zero ordering, custom separators, and edge cases', function () {
	expect( Sections::getList( '' ) )->toBe( array( 0 => 0 ) );
	expect( Sections::getList( 'one' ) )->toBe(
		array(
			1 => 'one',
			0 => 1,
		)
	);
	expect( Sections::getList( 'one,two,three' ) )->toBe(
		array(
			1 => 'one',
			2 => 'two',
			3 => 'three',
			0 => 3,
		)
	);
	expect( Sections::getList( 'one,two,' ) )->toBe(
		array(
			1 => 'one',
			2 => 'two',
			0 => 2,
		)
	);
	expect( Sections::getList( ',one' ) )->toBe(
		array(
			1 => '',
			2 => 'one',
			0 => 2,
		)
	);
	expect( Sections::getList( 'one,,two' ) )->toBe(
		array(
			1 => 'one',
			2 => '',
			3 => 'two',
			0 => 3,
		)
	);
	expect( Sections::getList( 'one, ' ) )->toBe(
		array(
			1 => 'one',
			2 => ' ',
			0 => 2,
		)
	);
	expect( Sections::getList( 'one,,two,three,,four', ',,' ) )->toBe(
		array(
			1 => 'one',
			2 => 'two,three',
			3 => 'four',
			0 => 3,
		)
	);
	expect( Sections::getList( 'a|b|c', '|' ) )->toBe(
		array(
			1 => 'a',
			2 => 'b',
			3 => 'c',
			0 => 3,
		)
	);
	expect( Sections::getList( '|a', '|' ) )->toBe(
		array(
			1 => '',
			2 => 'a',
			0 => 2,
		)
	);
	expect( Sections::getList( 'a|', '|' ) )->toBe(
		array(
			1 => 'a',
			0 => 1,
		)
	);
} );

test( 'Sections::getList searches the lowercased copy first but slices the original input', function () {
	$captured = Diagnostics::capture(
		static function () {
			return Sections::getList( 'OneXTwo', 'x' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( $captured['result'] )->toBe(
		array(
			1 => 'One',
			2 => 'Two',
			0 => 2,
		)
	);

	expect( Sections::getList( 'aXbxc', 'x' ) )->toBe(
		array(
			1 => 'a',
			2 => 'b',
			3 => 'c',
			0 => 3,
		)
	);
} );

test( 'Links::stripList links contributors and tags with target and nofollow handling', function () {
	expect( Links::stripList( 'alice, bob', 'c', '_blank', '' ) )->toBe(
		'<a href="http://profiles.wordpress.org/users/alice" target="_blank">alice</a>, <a href="http://profiles.wordpress.org/users/bob" target="_blank">bob</a>'
	);

	expect( Links::stripList( ' alpha , beta ', 't', '_self', ' Yes ' ) )->toBe(
		'<a href="http://wordpress.org/extend/plugins/tags/alpha" target="_self" rel="nofollow">alpha</a>, <a href="http://wordpress.org/extend/plugins/tags/beta" target="_self" rel="nofollow">beta</a>'
	);

	expect( Links::stripList( 'gamma', 'x', 'bogus', 'no' ) )->toBe(
		'<a href="http://wordpress.org/extend/plugins/tags/gamma" target="_blank">gamma</a>'
	);

	foreach ( array( '_blank', '_self', '_parent', '_top' ) as $target ) {
		expect( Links::stripList( 'alice', 'c', $target, '' ) )->toContain( 'target="' . $target . '"' );
	}

	expect( Links::stripList( '', 't', '_top', 'yes' ) )->toBe(
		'<a href="http://wordpress.org/extend/plugins/tags/" target="_top" rel="nofollow"></a>'
	);

	// The comma loop appends the final segment even when the list ends in a comma.
	expect( Links::stripList( 'a,b,', 't', '_blank', '' ) )->toBe(
		'<a href="http://wordpress.org/extend/plugins/tags/a" target="_blank">a</a>, <a href="http://wordpress.org/extend/plugins/tags/b" target="_blank">b</a>, <a href="http://wordpress.org/extend/plugins/tags/" target="_blank"></a>'
	);
} );

test( 'Links::display builds the links markdown block with download, mirrors, and site links', function () {
	$expected = '<div markdown="1" class="np-links">' . "\r\n"
		. '## Links ##' . "\r\n" . "\r\n"
		. '<a class="np-download-link" href="https://example.com/download.zip" target="_blank">Download the latest version</a> (1.2.3)<br /><br />' . "\r\n"
		. '<a href="http://wordpress.org/extend/plugins/Fixture%20Plugin/" target="_blank">Visit the official WordPress plugin page</a><br />' . "\r\n"
		. '<a href="http://wordpress.org/tags/Fixture%20Plugin" target="_blank">View for WordPress forum for this plugin</a><br />' . "\r\n"
		. '</div>' . "\r\n";

	expect( Links::display( 'https://example.com/download.zip', '_blank', '', '1.2.3', array( 0 => 0 ), 'Fixture Plugin' ) )
		->toBe( $expected );

	$mirror = array(
		0 => 2,
		1 => 'https://mirror.example/one.zip',
		2 => 'https://mirror.example/two.zip',
	);

	$expected_mirror = '<div markdown="1" class="np-links">' . "\r\n"
		. '## Links ##' . "\r\n" . "\r\n"
		. '<a class="np-download-link" href="https://example.com/download.zip" target="_self" rel="nofollow">Download the latest version</a> (2.0)<br /><br />' . "\r\n"
		. '<a class="np-download-link" href="https://mirror.example/one.zip" target="_self" rel="nofollow">Download from mirror 1</a><br />' . "\r\n"
		. '<a class="np-download-link" href="https://mirror.example/two.zip" target="_self" rel="nofollow">Download from mirror 2</a><br />' . "\r\n"
		. '<br />'
		. '<a href="http://wordpress.org/extend/plugins/my-plugin/" target="_self" rel="nofollow">Visit the official WordPress plugin page</a><br />' . "\r\n"
		. '<a href="http://wordpress.org/tags/my-plugin" target="_self" rel="nofollow">View for WordPress forum for this plugin</a><br />' . "\r\n"
		. '</div>' . "\r\n";

	expect( Links::display( 'https://example.com/download.zip', '_self', ' YES ', '2.0', $mirror, 'my-plugin' ) )
		->toBe( $expected_mirror );
} );

test( 'Links::display reports a missing version and falls back to a blank target', function () {
	$output = Links::display( 'https://example.com/download.zip', 'bogus', 'no', '', array( 0 => 1, 1 => 'https://mirror.example/x.zip' ), 'Fixture Plugin' );

	expect( $output )->toContain( '<span class="np-download-link" style="color: #f00;">No download link is available as the version number could not be found</span><br /><br />' . "\r\n" );
	expect( $output )->not->toContain( 'download.zip' );
	expect( $output )->not->toContain( 'mirror.example' );
	expect( $output )->toContain( 'href="http://wordpress.org/extend/plugins/Fixture%20Plugin/" target="_blank"' );
} );

test( 'Links::display escapes output and drops unsafe download URLs', function () {
	$output = Links::display( 'javascript:alert(1)', 'x" onmouseover="alert(2)', '', '<1.0>', array( 0 => 0 ), 'Plugin & Co' );

	expect( $output )->toContain( '<a class="np-download-link" href="" target="_blank">Download the latest version</a> (&lt;1.0&gt;)' );
	expect( $output )->toContain( 'href="http://wordpress.org/extend/plugins/Plugin%20%26%20Co/" target="_blank"' );
	expect( $output )->not->toContain( 'onmouseover' );
	expect( $output )->not->toContain( 'javascript:' );
} );

test( 'ErrorReporter::report returns escaped markup or echoes kses-filtered markup', function () {
	$error = 'Bad <tag> & \'quote\'';
	$name  = 'Plugin & "Co"';

	$captured = Diagnostics::capture(
		static function () use ( $error, $name ) {
			return ErrorReporter::report( $error, $name, false );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( $captured['result'] )->toBe( '<p style="color: #f00; font-weight: bold;">Plugin &amp; &quot;Co&quot;: Bad &lt;tag&gt; &amp; &#039;quote&#039;</p>' . "\n" );

	$echo_captured = Diagnostics::capture(
		static function () use ( $error, $name ) {
			ob_start();
			$return = ErrorReporter::report( $error, $name );
			$echoed = ob_get_clean();
			return array( $return, $echoed );
		}
	);

	expect( $echo_captured['diagnostics'] )->toBeEmpty();
	expect( $echo_captured['result'] )->toBe(
		array(
			true,
			'<p style="color: #f00;font-weight: bold">Plugin &amp; &quot;Co&quot;: Bad &lt;tag&gt; &amp; &#039;quote&#039;</p>' . "\n",
		)
	);

	ob_start();
	$truthy_return = ErrorReporter::report( 'Plain error', 'Plugin README Parser', 1 );
	$truthy_echoed = ob_get_clean();

	expect( $truthy_return )->toBeTrue();
	expect( $truthy_echoed )->toBe( '<p style="color: #f00;font-weight: bold">Plugin README Parser: Plain error</p>' . "\n" );
} );

test( 'CacheKey builds exact arp_ readme keys from raw sorted attributes and content', function () {
	$defaults = ExpectedKeys::readmeDefaults();

	expect( CacheKey::readme( $defaults, 'Fixture Plugin' ) )
		->toBe( ExpectedKeys::readme( array(), 'Fixture Plugin' ) )
		->toStartWith( 'arp_' );

	$overrides = array(
		'cache'   => '15',
		'exclude' => 'META',
		'name'    => 'Custom Name',
		'target'  => '_self',
	);
	$atts      = array_merge( $defaults, $overrides );

	expect( CacheKey::readme( $atts, 'Fixture Plugin' ) )
		->toBe( ExpectedKeys::readme( $overrides, 'Fixture Plugin' ) );
	expect( $atts )->not->toHaveKey( 'content' );

	$reversed = array_reverse( $atts, true );
	expect( CacheKey::readme( $reversed, 'Fixture Plugin' ) )
		->toBe( CacheKey::readme( $atts, 'Fixture Plugin' ) );

	expect( CacheKey::readme( $atts, 'Fixture Plugin' ) )
		->not->toBe( CacheKey::readme( $atts, 'fixture plugin' ) );
	expect( CacheKey::readme( $atts, 'Fixture Plugin' ) )
		->not->toBe( CacheKey::readme( array_merge( $atts, array( 'exclude' => 'meta' ) ), 'Fixture Plugin' ) );
} );

test( 'CacheKey builds exact arp_info_ keys and ordered info payloads', function () {
	$defaults = ExpectedKeys::infoDefaults();

	expect( CacheKey::info( $defaults ) )
		->toBe( ExpectedKeys::info( array() ) )
		->toStartWith( 'arp_info_' );

	$overrides = array(
		'name'     => 'Meta Plugin',
		'data'     => 'Version',
		'target'   => '_self',
		'nofollow' => 'Yes',
		'cache'    => '30',
	);
	$atts      = array_merge( $defaults, $overrides );

	expect( CacheKey::info( $atts ) )->toBe( ExpectedKeys::info( $overrides ) );
	expect( $atts )->not->toHaveKey( 'content' );
	expect( CacheKey::info( array_reverse( $atts, true ) ) )->toBe( CacheKey::info( $atts ) );
	expect( CacheKey::info( $atts ) )->not->toBe( CacheKey::info( array_merge( $atts, array( 'data' => 'version' ) ) ) );

	$payload = CacheKey::infoPayload( '1.0.0', 'fixture-plugin' );

	expect( array_keys( $payload ) )->toBe( array( 'version', 'name' ) );
	expect( $payload )->toBe(
		array(
			'version' => '1.0.0',
			'name'    => 'fixture-plugin',
		)
	);
} );

test( 'Markdown::transform delegates to MarkdownExtra and matches the committed goldens', function () {
	$root       = dirname( __DIR__, 2 );
	$cases      = require $root . '/tests/Unit/fixtures/markdown/cases.php';
	$golden_dir = $root . '/tests/Unit/fixtures/markdown/golden';

	foreach ( $cases as $name => $markdown ) {
		$expected = file_get_contents( $golden_dir . '/' . $name . '.html' );
		expect( Markdown::transform( $markdown ) )->toBe( $expected );
	}
} );

test( 'PluginRowMeta appends the support link only for matching plugin files and uses the text domain', function () {
	$links = array( '<a href="https://example.com/existing">Existing</a>' );

	expect( PluginRowMeta::setPluginMeta( $links, 'wp-readme-parser/wp-readme-parser.php' ) )->toBe(
		array(
			'<a href="https://example.com/existing">Existing</a>',
			'<a href="https://wordpress.org/support/plugin/wp-readme-parser">Support</a>',
		)
	);
	expect( PluginRowMeta::setPluginMeta( $links, 'other-plugin/other-plugin.php' ) )->toBe( $links );
	expect( PluginRowMeta::setPluginMeta( array(), 'mu-plugins/pre-wp-readme-parser.php.bak' ) )->toBe(
		array( '<a href="https://wordpress.org/support/plugin/wp-readme-parser">Support</a>' )
	);

	$translations = array();
	add_filter(
		'gettext',
		static function ( $translation, $text, $domain ) use ( &$translations ) {
			$translations[] = array( $text, $domain );
			return $translation;
		},
		10,
		3
	);

	PluginRowMeta::setPluginMeta( array(), 'wp-readme-parser/wp-readme-parser.php' );

	expect( $translations )->toContain( array( 'Support', 'wp-readme-parser' ) );
} );
