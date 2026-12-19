<?php
/**
 * Tests for the namespaced README info renderer.
 *
 * @package Artiss-README-Parser
 */

use WpReadmeParser\Readme\Info;
use WpReadmeParser\Tests\Support\Diagnostics;
use WpReadmeParser\Tests\Support\ExpectedKeys;
use WpReadmeParser\Tests\Support\WpState;

/**
 * Render with the readme_info() compatibility wrapper.
 *
 * @param array  $paras   Shortcode attributes.
 * @param string $content Shortcode content.
 * @return string Wrapper output.
 */
function renderWithCompatReadmeInfo( $paras, $content = '' ) {
	return readme_info( $paras, $content );
}

test( 'Info::render renders version, download, forum, and wordpress output modes', function () {
	$version = Diagnostics::capture(
		static function () {
			return Info::render(
				array(
					'name'  => 'Fixture Plugin',
					'data'  => 'version',
					'cache' => '',
				),
				'Ignored label'
			);
		}
	);

	expect( $version['diagnostics'] )->toBeEmpty();
	expect( $version['result'] )->toBe( '1.0.0' );

	$download = Info::render(
		array(
			'name'  => 'Fixture Plugin',
			'data'  => 'download',
			'cache' => '',
		),
		'Download Fixture Plugin'
	);
	expect( $download )->toBe( '<a href="http://downloads.wordpress.org/plugin/fixture-plugin.1.0.0.zip" target="_blank">Download Fixture Plugin</a>' );

	$forum = Info::render(
		array(
			'name'  => 'Fixture Plugin',
			'data'  => 'forum',
			'cache' => '',
		),
		'Fixture Forum'
	);
	expect( $forum )->toBe( '<a href="http://wordpress.org/tags/fixture-plugin" target="_blank">Fixture Forum</a>' );

	$wordpress = Info::render(
		array(
			'name'  => 'Fixture Plugin',
			'data'  => 'wordpress',
			'cache' => '',
		),
		'Fixture on WordPress'
	);
	expect( $wordpress )->toBe( '<a href="http://wordpress.org/extend/plugins/fixture-plugin/" target="_blank">Fixture on WordPress</a>' );

	expect( $download )->toBe( renderWithCompatReadmeInfo( array( 'name' => 'Fixture Plugin', 'data' => 'download', 'cache' => '' ), 'Download Fixture Plugin' ) );
	expect( $forum )->toBe( renderWithCompatReadmeInfo( array( 'name' => 'Fixture Plugin', 'data' => 'forum', 'cache' => '' ), 'Fixture Forum' ) );
	expect( $wordpress )->toBe( renderWithCompatReadmeInfo( array( 'name' => 'Fixture Plugin', 'data' => 'wordpress', 'cache' => '' ), 'Fixture on WordPress' ) );
} );

test( 'Info::render lowercases the data mode and handles target and nofollow attributes', function () {
	expect( Info::render( array( 'name' => 'Fixture Plugin', 'data' => 'VERSION', 'cache' => '' ), '' ) )->toBe( '1.0.0' );

	expect(
		Info::render(
			array(
				'name'     => 'Fixture Plugin',
				'data'     => 'DOWNLOAD',
				'target'   => '_self',
				'nofollow' => ' Yes ',
				'cache'    => '',
			),
			'Download Self'
		)
	)->toBe( '<a href="http://downloads.wordpress.org/plugin/fixture-plugin.1.0.0.zip" target="_self" rel="nofollow">Download Self</a>' );

	expect(
		Info::render(
			array(
				'name'     => 'Fixture Plugin',
				'data'     => 'forum',
				'target'   => 'bogus',
				'nofollow' => 'no',
				'cache'    => '',
			),
			'Forum Bogus'
		)
	)->toBe( '<a href="http://wordpress.org/tags/fixture-plugin" target="_blank">Forum Bogus</a>' );

	expect(
		Info::render(
			array(
				'name'     => 'Fixture Plugin',
				'data'     => 'wordpress',
				'target'   => '_top',
				'nofollow' => 'yes please',
				'cache'    => '',
			),
			'WordPress Trim'
		)
	)->toBe( '<a href="http://wordpress.org/extend/plugins/fixture-plugin/" target="_top">WordPress Trim</a>' );
} );

test( 'Info::render caches an ordered name and version payload under the arp_info_ key with TTL', function () {
	$atts = array(
		'name'  => 'Fixture Plugin',
		'data'  => 'version',
		'cache' => '15',
	);
	$key  = ExpectedKeys::info( $atts );

	$captured = Diagnostics::capture(
		static function () use ( $atts ) {
			return Info::render( $atts, 'Label' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( $captured['result'] )->toBe( '1.0.0' );
	expect( array_keys( WpState::$transients ) )->toBe( array( $key ) );
	expect( $key )->toStartWith( 'arp_info_' );
	expect( array_keys( WpState::$transients[ $key ]['value'] ) )->toBe( array( 'version', 'name' ) );
	expect( WpState::$transients[ $key ]['value'] )->toBe(
		array(
			'version' => '1.0.0',
			'name'    => 'fixture-plugin',
		)
	);
	expect( WpState::$transients[ $key ]['ttl'] )->toBe( 54000 );
	expect( WpState::$httpRequests )->toHaveCount( 1 );
	expect( WpState::$httpRequests[0]['url'] )->toBe( 'http://plugins.svn.wordpress.org/fixture-plugin/trunk/readme.txt' );
} );

test( 'Info::render excludes the content label from the cache key and serves cached data before fetching', function () {
	$atts = array(
		'name'  => 'Fixture Plugin',
		'data'  => 'download',
		'cache' => '60',
	);
	$key  = ExpectedKeys::info( $atts );

	$first = Diagnostics::capture(
		static function () use ( $atts ) {
			return Info::render( $atts, 'Label A' );
		}
	);

	expect( $first['diagnostics'] )->toBeEmpty();
	expect( $first['result'] )->toBe( '<a href="http://downloads.wordpress.org/plugin/fixture-plugin.1.0.0.zip" target="_blank">Label A</a>' );
	expect( array_keys( WpState::$transients ) )->toBe( array( $key ) );

	WpState::$httpRequests = array();
	$second                = Diagnostics::capture(
		static function () use ( $atts ) {
			return Info::render( $atts, 'Label B' );
		}
	);

	expect( $second['diagnostics'] )->toBeEmpty();
	expect( $second['result'] )->toBe( '<a href="http://downloads.wordpress.org/plugin/fixture-plugin.1.0.0.zip" target="_blank">Label B</a>' );
	expect( WpState::$httpRequests )->toBeEmpty();
	expect( array_keys( WpState::$transients ) )->toBe( array( $key ) );
} );

test( 'Info::render returns seeded cached data without contacting the README URL and encodes values', function () {
	$atts = array(
		'name'  => 'Missing Plugin',
		'data'  => 'download',
		'cache' => '60',
	);
	$key  = ExpectedKeys::info( $atts );
	WpState::setTransient(
		$key,
		array(
			'version' => '9.9.9',
			'name'    => 'cached-plugin',
		)
	);

	$captured = Diagnostics::capture(
		static function () use ( $atts ) {
			return Info::render( $atts, 'Cached Label' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( $captured['result'] )->toBe( '<a href="http://downloads.wordpress.org/plugin/cached-plugin.9.9.9.zip" target="_blank">Cached Label</a>' );
	expect( WpState::$httpRequests )->toBeEmpty();

	$encoded_atts = array(
		'name'  => 'Fixture Plugin',
		'data'  => 'download',
		'cache' => '60',
	);
	WpState::reset();
	WpState::setTransient(
		ExpectedKeys::info( $encoded_atts ),
		array(
			'version' => '1.0 beta&x',
			'name'    => 'weird name&co',
		)
	);

	$encoded = Info::render( $encoded_atts, 'Encoded' );
	expect( $encoded )->toContain( 'href="http://downloads.wordpress.org/plugin/weird%20name%26co.1.0%20beta%26x.zip"' );
} );

test( 'Info cache keys include every declared attribute and raw data case before lowercasing', function () {
	$base_atts = array(
		'name'  => 'Fixture Plugin',
		'data'  => 'version',
		'cache' => '30',
	);
	$base_key  = ExpectedKeys::info( $base_atts );

	$variants = array(
		array( 'name' => 'Meta Plugin' ),
		array( 'target' => '_self' ),
		array( 'nofollow' => 'Yes' ),
		array( 'data' => 'download' ),
		array( 'cache' => '45' ),
	);

	foreach ( $variants as $variant ) {
		WpState::reset();

		$atts = array_merge( $base_atts, $variant );

		$captured = Diagnostics::capture(
			static function () use ( $atts ) {
				return Info::render( $atts, 'Label' );
			}
		);

		$key = ExpectedKeys::info( $atts );

		expect( $captured['diagnostics'] )->toBeEmpty();
		expect( $key )->not->toBe( $base_key );
		expect( array_keys( WpState::$transients ) )->toBe( array( $key ) );
		expect( WpState::$transients[ $key ]['ttl'] )->toBe( 3600 * (int) $atts['cache'] );

		if ( isset( $variant['name'] ) ) {
			expect( $captured['result'] )->toBe( '4.2.0' );
			expect( WpState::$transients[ $key ]['value'] )->toBe(
				array(
					'version' => '4.2.0',
					'name'    => 'meta-plugin',
				)
			);
		} elseif ( isset( $variant['data'] ) && 'download' === $variant['data'] ) {
			expect( $captured['result'] )->toBe( '<a href="http://downloads.wordpress.org/plugin/fixture-plugin.1.0.0.zip" target="_blank">Label</a>' );
		} else {
			expect( $captured['result'] )->toBe( '1.0.0' );
		}
	}

	WpState::reset();
	$raw_case_atts = array(
		'name'  => 'Fixture Plugin',
		'data'  => 'Version',
		'cache' => '60',
	);
	$raw_case = Diagnostics::capture(
		static function () use ( $raw_case_atts ) {
			return Info::render( $raw_case_atts, '' );
		}
	);
	$raw_key = ExpectedKeys::info( $raw_case_atts );

	expect( $raw_case['diagnostics'] )->toBeEmpty();
	expect( $raw_case['result'] )->toBe( '1.0.0' );
	expect( $raw_key )->not->toBe( ExpectedKeys::info( array( 'name' => 'Fixture Plugin', 'data' => 'version', 'cache' => '60' ) ) );
	expect( array_keys( WpState::$transients ) )->toBe( array( $raw_key ) );
} );

test( 'Info::render disables caching for an empty or non-numeric cache attribute', function () {
	foreach ( array( '', 'never' ) as $cache_value ) {
		WpState::reset();

		$captured = Diagnostics::capture(
			static function () use ( $cache_value ) {
				return Info::render(
					array(
						'name'  => 'Fixture Plugin',
						'data'  => 'version',
						'cache' => $cache_value,
					),
					''
				);
			}
		);

		expect( $captured['diagnostics'] )->toBeEmpty();
		expect( $captured['result'] )->toBe( '1.0.0' );
		expect( WpState::$transients )->toBeEmpty();
		expect( WpState::$httpRequests )->not->toBeEmpty();
	}
} );

test( 'Info::render reports missing or malformed READMEs without wrapping or caching them', function () {
	$captured = Diagnostics::capture(
		static function () {
			return Info::render(
				array(
					'name'  => 'Missing Plugin',
					'data'  => 'version',
					'cache' => '60',
				),
				''
			);
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( $captured['result'] )->toBe( '<p style="color: #f00; font-weight: bold;">Plugin README Parser: README file could not be found or is malformed - Missing Plugin</p>' . "\n" );
	expect( WpState::$transients )->toBeEmpty();
	expect( WpState::$httpRequests )->toHaveCount( 1 );

	WpState::reset();
	$name   = '<script>alert(1)</script>';
	$output = Info::render(
		array(
			'name'  => $name,
			'data'  => 'version',
			'cache' => '',
		),
		''
	);

	expect( $output )->toContain( '&lt;script&gt;alert(1)&lt;/script&gt;' );
	expect( $output )->not->toContain( '<script' );
	expect( $output )->toStartWith( '<p style="color: #f00; font-weight: bold;">Plugin README Parser: README file could not be found or is malformed - ' );
} );

test( 'Info::render reports invalid data, missing stable tag, and cached name errors', function () {
	foreach ( array( 'bogus', '' ) as $data ) {
		WpState::reset();
		$output = Info::render(
			array(
				'name'  => 'Fixture Plugin',
				'data'  => $data,
				'cache' => '',
			),
			''
		);

		expect( $output )->toBe( '<p style="color: #f00; font-weight: bold;">Plugin README Parser: The data parameter was invalid or missing</p>' . "\n" );
	}

	$url  = 'http://plugins.svn.wordpress.org/no-version-plugin/trunk/readme.txt';
	$body = "=== No Version Plugin ===\nContributors: nobody\nStable tag:\n";
	WpState::reset();
	WpState::route( 'GET', $url, WpState::response( 200, $body ) );

	$version_error = Info::render(
		array(
			'name'  => 'No Version Plugin',
			'data'  => 'version',
			'cache' => '',
		),
		''
	);
	expect( $version_error )->toBe( '<p style="color: #f00; font-weight: bold;">Plugin README Parser: Version number not found in the README</p>' . "\n" );

	$download_error = Info::render(
		array(
			'name'  => 'No Version Plugin',
			'data'  => 'download',
			'cache' => '',
		),
		'Download'
	);
	expect( $download_error )->toBe( '<p style="color: #f00; font-weight: bold;">Plugin README Parser: The name and/or version number could not be found in the README</p>' . "\n" );

	$cases = array(
		array( 'forum', 'Plugin name not supplied' ),
		array( 'wordpress', 'Plugin name not supplied' ),
		array( 'download', 'The name and/or version number could not be found in the README' ),
	);

	foreach ( $cases as $case ) {
		WpState::reset();
		$atts = array(
			'name'  => 'Fixture Plugin',
			'data'  => $case[0],
			'cache' => '60',
		);
		WpState::setTransient(
			ExpectedKeys::info( $atts ),
			array(
				'version' => '1.0.0',
				'name'    => '',
			)
		);

		$captured = Diagnostics::capture(
			static function () use ( $atts ) {
				return Info::render( $atts, 'Label' );
			}
		);

		expect( $captured['diagnostics'] )->toBeEmpty();
		expect( $captured['result'] )->toBe( '<p style="color: #f00; font-weight: bold;">Plugin README Parser: ' . $case[1] . '</p>' . "\n" );
		expect( WpState::$httpRequests )->toBeEmpty();
	}

	$version_atts = array(
		'name'  => 'Fixture Plugin',
		'data'  => 'version',
		'cache' => '60',
	);
	WpState::reset();
	WpState::setTransient(
		ExpectedKeys::info( $version_atts ),
		array(
			'version' => '1.0.0',
			'name'    => '',
		)
	);
	expect( Info::render( $version_atts, '' ) )->toBe( '1.0.0' );
} );

test( 'Info safely caches an empty version payload and handles URL inputs without warnings', function () {
	$atts = array(
		'name'  => 'No Stable Plugin',
		'data'  => 'version',
		'cache' => '60',
	);

	$captured = Diagnostics::capture(
		static function () use ( $atts ) {
			return Info::render( $atts, '' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( $captured['result'] )->toBe( '<p style="color: #f00; font-weight: bold;">Plugin README Parser: Version number not found in the README</p>' . "\n" );
	$key = ExpectedKeys::info( $atts );
	expect( array_keys( WpState::$transients ) )->toBe( array( $key ) );
	expect( WpState::$transients[ $key ]['value'] )->toBe(
		array(
			'version' => '',
			'name'    => 'no-stable-plugin',
		)
	);
	expect( WpState::$transients[ $key ]['ttl'] )->toBe( 216000 );

	$url_atts = array(
		'name'  => 'https://plugins.svn.wordpress.org/nameless-plugin/trunk/readme.txt',
		'data'  => 'version',
		'cache' => '',
	);
	WpState::reset();
	$version = Diagnostics::capture(
		static function () use ( $url_atts ) {
			return Info::render( $url_atts, '' );
		}
	);

	expect( $version['diagnostics'] )->toBeEmpty();
	expect( $version['result'] )->toBe( '1.5.0' );

	$forum_atts = array(
		'name'  => 'https://plugins.svn.wordpress.org/nameless-plugin/trunk/readme.txt',
		'data'  => 'forum',
		'cache' => '',
	);
	$forum      = Diagnostics::capture(
		static function () use ( $forum_atts ) {
			return Info::render( $forum_atts, 'Nameless Forum' );
		}
	);

	expect( $forum['diagnostics'] )->toBeEmpty();
	expect( $forum['result'] )->toBe( '<p style="color: #f00; font-weight: bold;">Plugin README Parser: Plugin name not supplied</p>' . "\n" );

	$download_atts = array(
		'name'  => 'https://plugins.svn.wordpress.org/nameless-plugin/trunk/readme.txt',
		'data'  => 'download',
		'cache' => '',
	);
	$download      = Diagnostics::capture(
		static function () use ( $download_atts ) {
			return Info::render( $download_atts, 'Nameless Download' );
		}
	);

	expect( $download['diagnostics'] )->toBeEmpty();
	expect( $download['result'] )->toBe( '<p style="color: #f00; font-weight: bold;">Plugin README Parser: The name and/or version number could not be found in the README</p>' . "\n" );
} );

test( 'Info derives a plugin name from the first-line heading for URL inputs', function () {
	$url  = 'https://plugins.svn.wordpress.org/url-named/trunk/readme.txt';
	$body = "=== Url Named Plugin ===\nStable tag: 2.1\n";
	WpState::route( 'GET', $url, WpState::response( 200, $body ) );

	$download = Diagnostics::capture(
		static function () use ( $url ) {
			return Info::render(
				array(
					'name'  => $url,
					'data'  => 'download',
					'cache' => '',
				),
				'Download'
			);
		}
	);

	expect( $download['diagnostics'] )->toBeEmpty();
	expect( $download['result'] )->toBe( '<a href="http://downloads.wordpress.org/plugin/url-named-plugin.2.1.zip" target="_blank">Download</a>' );

	$forum = Info::render(
		array(
			'name'  => $url,
			'data'  => 'forum',
			'cache' => '',
		),
		'Forum'
	);
	expect( $forum )->toBe( '<a href="http://wordpress.org/tags/url-named-plugin" target="_blank">Forum</a>' );

	$wordpress = Info::render(
		array(
			'name'  => $url,
			'data'  => 'wordpress',
			'cache' => '',
		),
		'WordPress'
	);
	expect( $wordpress )->toBe( '<a href="http://wordpress.org/extend/plugins/url-named-plugin/" target="_blank">WordPress</a>' );

	$version = Info::render(
		array(
			'name'  => $url,
			'data'  => 'version',
			'cache' => '',
		),
		''
	);
	expect( $version )->toBe( '2.1' );
} );

test( 'Info sanitises the label and passes every result through do_shortcode', function () {
	$sanitised = Info::render(
		array(
			'name'  => 'Fixture Plugin',
			'data'  => 'download',
			'cache' => '',
		),
		'<script>alert(1)</script><strong>Download</strong>'
	);
	expect( $sanitised )->toBe( '<a href="http://downloads.wordpress.org/plugin/fixture-plugin.1.0.0.zip" target="_blank">alert(1)<strong>Download</strong></a>' );

	add_shortcode(
		'info_label',
		static function () {
			return 'EXPANDED';
		}
	);

	$expanded = Diagnostics::capture(
		static function () {
			return Info::render(
				array(
					'name'  => 'Fixture Plugin',
					'data'  => 'forum',
					'cache' => '',
				),
				'[info_label]'
			);
		}
	);

	expect( $expanded['diagnostics'] )->toBeEmpty();
	expect( $expanded['result'] )->toBe( '<a href="http://wordpress.org/tags/fixture-plugin" target="_blank">EXPANDED</a>' );

	$error_expanded = Diagnostics::capture(
		static function () {
			return Info::render(
				array(
					'name'  => '[info_label]',
					'data'  => 'version',
					'cache' => '',
				),
				''
			);
		}
	);

	expect( $error_expanded['diagnostics'] )->toBeEmpty();
	expect( $error_expanded['result'] )->toBe( '<p style="color: #f00; font-weight: bold;">Plugin README Parser: README file could not be found or is malformed - EXPANDED</p>' . "\n" );
} );

test( 'Info does not pass a shortcode name to shortcode_atts', function () {
	$filter_called = false;

	add_filter(
		'shortcode_atts_readme_info',
		static function ( $out ) use ( &$filter_called ) {
			$filter_called = true;
			return $out;
		}
	);

	$captured = Diagnostics::capture(
		static function () {
			return Info::render(
				array(
					'name'  => 'Missing Plugin',
					'data'  => 'version',
					'cache' => '',
				),
				''
			);
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( $filter_called )->toBeFalse();
	expect( $captured['result'] )->toContain( 'README file could not be found or is malformed - Missing Plugin' );
} );
