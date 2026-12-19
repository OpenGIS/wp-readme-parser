<?php
/**
 * Baseline tests for readme_banner().
 *
 * @package Artiss-README-Parser
 */

use WpReadmeParser\Tests\Support\WpState;

test( 'readme_banner renders the 1544x500 PNG banner with a single HEAD check', function () {
	$output = readme_banner( '', 'Banner Png Large' );

	expect( $output )->toBe(
		'<div style="max-width: 100%;"><img src="http://plugins.svn.wordpress.org/banner-png-large/assets/banner-1544x500.png" alt="Banner Png Large Banner" title="Banner Png Large Banner" /></div>'
	);
	expect( WpState::$httpRequests )->toHaveCount( 1 );
	expect( WpState::$httpRequests[0] )->toMatchArray(
		array(
			'method' => 'HEAD',
			'url'    => 'http://plugins.svn.wordpress.org/banner-png-large/assets/banner-1544x500.png',
			'args'   => array(
				'timeout'     => 10,
				'redirection' => 3,
			),
			'safe'   => true,
		)
	);
} );

test( 'readme_banner normalises the plugin slug but preserves the supplied name in alt and title', function () {
	$output = readme_banner( array( 'nofollow' => 'yes' ), 'BANNER PNG LARGE' );

	expect( $output )->toBe(
		'<div style="max-width: 100%;"><img src="http://plugins.svn.wordpress.org/banner-png-large/assets/banner-1544x500.png" alt="BANNER PNG LARGE Banner" title="BANNER PNG LARGE Banner" /></div>'
	);
	expect( $output )->not->toContain( 'rel="nofollow"' );
} );

test( 'readme_banner falls back through JPG, 772x250 PNG, and 772x250 JPG banner sizes', function () {
	$jpg_large = readme_banner( '', 'Banner Jpg Large' );
	expect( $jpg_large )->toContain( 'src="http://plugins.svn.wordpress.org/banner-jpg-large/assets/banner-1544x500.jpg"' );
	expect( array_column( WpState::$httpRequests, 'url' ) )->toBe(
		array(
			'http://plugins.svn.wordpress.org/banner-jpg-large/assets/banner-1544x500.png',
			'http://plugins.svn.wordpress.org/banner-jpg-large/assets/banner-1544x500.jpg',
		)
	);

	WpState::reset();
	$png_small = readme_banner( '', 'Banner Png Small' );
	expect( $png_small )->toContain( 'src="http://plugins.svn.wordpress.org/banner-png-small/assets/banner-772x250.png"' );
	expect( array_column( WpState::$httpRequests, 'url' ) )->toBe(
		array(
			'http://plugins.svn.wordpress.org/banner-png-small/assets/banner-1544x500.png',
			'http://plugins.svn.wordpress.org/banner-png-small/assets/banner-1544x500.jpg',
			'http://plugins.svn.wordpress.org/banner-png-small/assets/banner-772x250.png',
		)
	);

	WpState::reset();
	$jpg_small = readme_banner( '', 'Banner Jpg Small' );
	expect( $jpg_small )->toContain( 'src="http://plugins.svn.wordpress.org/banner-jpg-small/assets/banner-772x250.jpg"' );
	expect( array_column( WpState::$httpRequests, 'url' ) )->toBe(
		array(
			'http://plugins.svn.wordpress.org/banner-jpg-small/assets/banner-1544x500.png',
			'http://plugins.svn.wordpress.org/banner-jpg-small/assets/banner-1544x500.jpg',
			'http://plugins.svn.wordpress.org/banner-jpg-small/assets/banner-772x250.png',
			'http://plugins.svn.wordpress.org/banner-jpg-small/assets/banner-772x250.jpg',
		)
	);
} );

test( 'readme_banner prefers PNG over JPG for the same size', function () {
	$output = readme_banner( '', 'Banner Both Large' );

	expect( $output )->toContain( 'src="http://plugins.svn.wordpress.org/banner-both-large/assets/banner-1544x500.png"' );
	expect( WpState::$httpRequests )->toHaveCount( 1 );
} );

test( 'readme_banner returns an empty string when no banner file exists', function () {
	$output = readme_banner( '', 'Banner None' );

	expect( $output )->toBe( '' );
	expect( WpState::$httpRequests )->toHaveCount( 4 );
	expect( array_column( WpState::$httpRequests, 'url' ) )->toBe(
		array(
			'http://plugins.svn.wordpress.org/banner-none/assets/banner-1544x500.png',
			'http://plugins.svn.wordpress.org/banner-none/assets/banner-1544x500.jpg',
			'http://plugins.svn.wordpress.org/banner-none/assets/banner-772x250.png',
			'http://plugins.svn.wordpress.org/banner-none/assets/banner-772x250.jpg',
		)
	);
} );

test( 'readme_banner reports an error when no plugin name is supplied', function () {
	$output = readme_banner( '', '' );

	expect( $output )->toBe( '<p style="color: #f00; font-weight: bold;">Plugin README Parser: No plugin name was supplied for banner</p>' . "\n" );
	expect( WpState::$httpRequests )->toBeEmpty();
} );
