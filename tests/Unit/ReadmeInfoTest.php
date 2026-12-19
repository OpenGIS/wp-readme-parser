<?php
/**
 * Baseline tests for readme_info().
 *
 * @package Artiss-README-Parser
 */

use WpReadmeParser\Tests\Support\ExpectedKeys;
use WpReadmeParser\Tests\Support\WpState;

test( 'readme_info renders version, download, forum, and wordpress output modes', function () {
	expect( readme_info( array( 'name' => 'Fixture Plugin', 'data' => 'version', 'cache' => '' ), 'Ignored label' ) )->toBe( '1.0.0' );

	expect( readme_info( array( 'name' => 'Fixture Plugin', 'data' => 'download', 'cache' => '' ), 'Download Fixture Plugin' ) )
		->toBe( '<a href="http://downloads.wordpress.org/plugin/fixture-plugin.1.0.0.zip" target="_blank">Download Fixture Plugin</a>' );

	expect( readme_info( array( 'name' => 'Fixture Plugin', 'data' => 'forum', 'cache' => '' ), 'Fixture Forum' ) )
		->toBe( '<a href="http://wordpress.org/tags/fixture-plugin" target="_blank">Fixture Forum</a>' );

	expect( readme_info( array( 'name' => 'Fixture Plugin', 'data' => 'wordpress', 'cache' => '' ), 'Fixture on WordPress' ) )
		->toBe( '<a href="http://wordpress.org/extend/plugins/fixture-plugin/" target="_blank">Fixture on WordPress</a>' );
} );

test( 'readme_info lowercases the data mode and applies target and nofollow attributes', function () {
	expect( readme_info( array( 'name' => 'Fixture Plugin', 'data' => 'VERSION', 'cache' => '' ), '' ) )->toBe( '1.0.0' );

	expect( readme_info(
		array(
			'name'     => 'Fixture Plugin',
			'data'     => 'DOWNLOAD',
			'target'   => '_self',
			'nofollow' => ' Yes ',
			'cache'    => '',
		),
		'Download Self'
	) )->toBe( '<a href="http://downloads.wordpress.org/plugin/fixture-plugin.1.0.0.zip" target="_self" rel="nofollow">Download Self</a>' );

	expect( readme_info(
		array(
			'name'     => 'Fixture Plugin',
			'data'     => 'forum',
			'target'   => 'bogus',
			'nofollow' => 'no',
			'cache'    => '',
		),
		'Forum Bogus'
	) )->toBe( '<a href="http://wordpress.org/tags/fixture-plugin" target="_blank">Forum Bogus</a>' );

	expect( readme_info(
		array(
			'name'     => 'Fixture Plugin',
			'data'     => 'wordpress',
			'target'   => '_top',
			'nofollow' => 'yes please',
			'cache'    => '',
		),
		'WordPress Trim'
	) )->toBe( '<a href="http://wordpress.org/extend/plugins/fixture-plugin/" target="_top">WordPress Trim</a>' );
} );

test( 'readme_info caches an array of name and version under the arp_info_ key with TTL', function () {
	$atts = array(
		'name'  => 'Fixture Plugin',
		'data'  => 'version',
		'cache' => '15',
	);

	$output = readme_info( $atts, 'Label' );
	$key    = ExpectedKeys::info( $atts );

	expect( $output )->toBe( '1.0.0' );
	expect( array_keys( WpState::$transients ) )->toBe( array( $key ) );
	expect( $key )->toStartWith( 'arp_info_' );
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

test( 'readme_info cache key excludes the content label and serves cached data before fetching', function () {
	$atts = array(
		'name'  => 'Fixture Plugin',
		'data'  => 'download',
		'cache' => '60',
	);

	$first = readme_info( $atts, 'Label A' );
	$key   = ExpectedKeys::info( $atts );

	expect( $first )->toBe( '<a href="http://downloads.wordpress.org/plugin/fixture-plugin.1.0.0.zip" target="_blank">Label A</a>' );
	expect( array_keys( WpState::$transients ) )->toBe( array( $key ) );

	WpState::$httpRequests = array();
	$second = readme_info( $atts, 'Label B' );

	expect( $second )->toBe( '<a href="http://downloads.wordpress.org/plugin/fixture-plugin.1.0.0.zip" target="_blank">Label B</a>' );
	expect( WpState::$httpRequests )->toBeEmpty();
	expect( array_keys( WpState::$transients ) )->toBe( array( $key ) );
} );

test( 'readme_info returns seeded cached data without contacting the README URL', function () {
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

	$output = readme_info( $atts, 'Cached Label' );

	expect( $output )->toBe( '<a href="http://downloads.wordpress.org/plugin/cached-plugin.9.9.9.zip" target="_blank">Cached Label</a>' );
	expect( WpState::$httpRequests )->toBeEmpty();
} );

test( 'readme_info cache key includes every declared attribute with raw pre-normalised values', function () {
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

		$atts   = array_merge( $base_atts, $variant );
		$output = readme_info( $atts, 'Label' );
		$key    = ExpectedKeys::info( $atts );

		expect( $key )->not->toBe( $base_key );
		expect( array_keys( WpState::$transients ) )->toBe( array( $key ) );
		expect( WpState::$transients[ $key ]['ttl'] )->toBe( 3600 * (int) $atts['cache'] );

		if ( isset( $variant['name'] ) ) {
			expect( $output )->toBe( '4.2.0' );
			expect( WpState::$transients[ $key ]['value'] )->toBe(
				array(
					'version' => '4.2.0',
					'name'    => 'meta-plugin',
				)
			);
		} elseif ( isset( $variant['data'] ) && 'download' === $variant['data'] ) {
			expect( $output )->toBe( '<a href="http://downloads.wordpress.org/plugin/fixture-plugin.1.0.0.zip" target="_blank">Label</a>' );
		} else {
			expect( $output )->toBe( '1.0.0' );
		}
	}
} );

test( 'readme_info cache key uses the raw data case before lowercasing', function () {
	$atts = array(
		'name'  => 'Fixture Plugin',
		'data'  => 'Version',
		'cache' => '60',
	);

	$output = readme_info( $atts, '' );
	$key    = ExpectedKeys::info( $atts );

	expect( $output )->toBe( '1.0.0' );
	expect( $key )->not->toBe( ExpectedKeys::info( array( 'name' => 'Fixture Plugin', 'data' => 'version', 'cache' => '60' ) ) );
	expect( array_keys( WpState::$transients ) )->toBe( array( $key ) );
} );

test( 'readme_info disables caching for an empty or non-numeric cache attribute', function () {
	foreach ( array( '', 'never' ) as $cache_value ) {
		WpState::reset();

		$output = readme_info(
			array(
				'name'  => 'Fixture Plugin',
				'data'  => 'version',
				'cache' => $cache_value,
			),
			''
		);

		expect( $output )->toBe( '1.0.0' );
		expect( WpState::$transients )->toBeEmpty();
		expect( WpState::$httpRequests )->not->toBeEmpty();
	}
} );

test( 'readme_info reports a missing or malformed README without wrapping it', function () {
	$output = readme_info(
		array(
			'name'  => 'Missing Plugin',
			'data'  => 'version',
			'cache' => '60',
		),
		''
	);

	expect( $output )->toBe( '<p style="color: #f00; font-weight: bold;">Plugin README Parser: README file could not be found or is malformed - Missing Plugin</p>' . "\n" );
	expect( WpState::$transients )->toBeEmpty();
	expect( WpState::$httpRequests )->toHaveCount( 1 );
} );

test( 'readme_info escapes a malicious plugin name in its malformed README error', function () {
	$name   = '<script>alert(1)</script>';
	$output = readme_info(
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

test( 'readme_info reports invalid or missing data parameters', function () {
	foreach ( array( 'bogus', '' ) as $data ) {
		$output = readme_info(
			array(
				'name'  => 'Fixture Plugin',
				'data'  => $data,
				'cache' => '',
			),
			''
		);

		expect( $output )->toBe( '<p style="color: #f00; font-weight: bold;">Plugin README Parser: The data parameter was invalid or missing</p>' . "\n" );
	}
} );

test( 'readme_info reports a README with an empty stable tag as missing version or download details', function () {
	$url  = 'http://plugins.svn.wordpress.org/no-version-plugin/trunk/readme.txt';
	$body = "=== No Version Plugin ===\nContributors: nobody\nStable tag:\n";
	WpState::route( 'GET', $url, WpState::response( 200, $body ) );

	$version_error = readme_info(
		array(
			'name'  => 'No Version Plugin',
			'data'  => 'version',
			'cache' => '',
		),
		''
	);
	expect( $version_error )->toBe( '<p style="color: #f00; font-weight: bold;">Plugin README Parser: Version number not found in the README</p>' . "\n" );

	$download_error = readme_info(
		array(
			'name'  => 'No Version Plugin',
			'data'  => 'download',
			'cache' => '',
		),
		'Download'
	);
	expect( $download_error )->toBe( '<p style="color: #f00; font-weight: bold;">Plugin README Parser: The name and/or version number could not be found in the README</p>' . "\n" );
} );

test( 'readme_info reports missing plugin name errors from cached data without a name', function () {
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

		$output = readme_info( $atts, 'Label' );

		expect( $output )->toBe( '<p style="color: #f00; font-weight: bold;">Plugin README Parser: ' . $case[1] . '</p>' . "\n" );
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
	expect( readme_info( $version_atts, '' ) )->toBe( '1.0.0' );
} );

test( 'readme_info sanitises link content and passes the final output through do_shortcode', function () {
	$sanitised = readme_info(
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
	$expanded = readme_info(
		array(
			'name'  => 'Fixture Plugin',
			'data'  => 'forum',
			'cache' => '',
		),
		'[info_label]'
	);
	expect( $expanded )->toBe( '<a href="http://wordpress.org/tags/fixture-plugin" target="_blank">EXPANDED</a>' );
} );

test( 'the readme_info shortcode is registered with do_shortcode', function () {
	expect( do_shortcode( '[readme_info name="Fixture Plugin" data="version" cache=""]' ) )->toBe( '1.0.0' );
} );
