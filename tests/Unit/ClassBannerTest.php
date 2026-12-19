<?php
/**
 * Tests for the namespaced README banner renderer.
 *
 * @package Artiss-README-Parser
 */

use WpReadmeParser\Readme\Banner;
use WpReadmeParser\Tests\Support\Diagnostics;
use WpReadmeParser\Tests\Support\WpState;

/**
 * Render with the readme_banner() compatibility wrapper.
 *
 * @param array|string $paras   Shortcode attributes.
 * @param string       $content Shortcode content.
 * @return string Wrapper output.
 */
function renderWithCompatReadmeBanner( $paras, $content ) {
	return readme_banner( $paras, $content );
}

test( 'Banner::render renders the 1544x500 PNG banner with a single HEAD check and no cache entry', function () {
	$captured = Diagnostics::capture(
		static function () {
			return Banner::render( '', 'Banner Png Large' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( $captured['result'] )->toBe(
		'<div style="max-width: 100%;"><img src="http://plugins.svn.wordpress.org/banner-png-large/assets/banner-1544x500.png" alt="Banner Png Large Banner" title="Banner Png Large Banner" /></div>'
	);
	expect( WpState::$httpRequests )->toHaveCount( 1 );
	expect( WpState::$httpRequests[0] )->toBe(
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
	expect( WpState::$transients )->toBeEmpty();
	expect( $captured['result'] )->toBe( renderWithCompatReadmeBanner( '', 'Banner Png Large' ) );
} );

test( 'Banner::render normalises the slug but preserves the supplied name and ignores nofollow', function () {
	$captured = Diagnostics::capture(
		static function () {
			return Banner::render( array( 'nofollow' => 'yes' ), 'BANNER PNG LARGE' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( $captured['result'] )->toBe(
		'<div style="max-width: 100%;"><img src="http://plugins.svn.wordpress.org/banner-png-large/assets/banner-1544x500.png" alt="BANNER PNG LARGE Banner" title="BANNER PNG LARGE Banner" /></div>'
	);
	expect( $captured['result'] )->not->toContain( 'rel="nofollow"' );
	expect( $captured['result'] )->toBe( renderWithCompatReadmeBanner( array( 'nofollow' => 'yes' ), 'BANNER PNG LARGE' ) );
} );

test( 'Banner::render falls back through JPG, 772x250 PNG, and 772x250 JPG banner sizes', function () {
	$jpg_large = Diagnostics::capture(
		static function () {
			return Banner::render( '', 'Banner Jpg Large' );
		}
	);

	expect( $jpg_large['diagnostics'] )->toBeEmpty();
	expect( $jpg_large['result'] )->toContain( 'src="http://plugins.svn.wordpress.org/banner-jpg-large/assets/banner-1544x500.jpg"' );
	expect( array_column( WpState::$httpRequests, 'url' ) )->toBe(
		array(
			'http://plugins.svn.wordpress.org/banner-jpg-large/assets/banner-1544x500.png',
			'http://plugins.svn.wordpress.org/banner-jpg-large/assets/banner-1544x500.jpg',
		)
	);
	expect( $jpg_large['result'] )->toBe( renderWithCompatReadmeBanner( '', 'Banner Jpg Large' ) );

	WpState::reset();
	$png_small = Banner::render( '', 'Banner Png Small' );
	expect( $png_small )->toContain( 'src="http://plugins.svn.wordpress.org/banner-png-small/assets/banner-772x250.png"' );
	expect( array_column( WpState::$httpRequests, 'url' ) )->toBe(
		array(
			'http://plugins.svn.wordpress.org/banner-png-small/assets/banner-1544x500.png',
			'http://plugins.svn.wordpress.org/banner-png-small/assets/banner-1544x500.jpg',
			'http://plugins.svn.wordpress.org/banner-png-small/assets/banner-772x250.png',
		)
	);
	expect( $png_small )->toBe( renderWithCompatReadmeBanner( '', 'Banner Png Small' ) );

	WpState::reset();
	$jpg_small = Banner::render( '', 'Banner Jpg Small' );
	expect( $jpg_small )->toContain( 'src="http://plugins.svn.wordpress.org/banner-jpg-small/assets/banner-772x250.jpg"' );
	expect( array_column( WpState::$httpRequests, 'url' ) )->toBe(
		array(
			'http://plugins.svn.wordpress.org/banner-jpg-small/assets/banner-1544x500.png',
			'http://plugins.svn.wordpress.org/banner-jpg-small/assets/banner-1544x500.jpg',
			'http://plugins.svn.wordpress.org/banner-jpg-small/assets/banner-772x250.png',
			'http://plugins.svn.wordpress.org/banner-jpg-small/assets/banner-772x250.jpg',
		)
	);
	expect( $jpg_small )->toBe( renderWithCompatReadmeBanner( '', 'Banner Jpg Small' ) );
} );

test( 'Banner::render prefers PNG over JPG for the same size and follows the fallback order', function () {
	$both = Diagnostics::capture(
		static function () {
			return Banner::render( '', 'Banner Both Large' );
		}
	);
	expect( $both['diagnostics'] )->toBeEmpty();
	expect( $both['result'] )->toContain( 'src="http://plugins.svn.wordpress.org/banner-both-large/assets/banner-1544x500.png"' );
	expect( WpState::$httpRequests )->toHaveCount( 1 );

	WpState::reset();
	$jpg_over_small = Diagnostics::capture(
		static function () {
			return Banner::render( '', 'Banner Jpg Over Small' );
		}
	);
	expect( $jpg_over_small['diagnostics'] )->toBeEmpty();
	expect( $jpg_over_small['result'] )->toContain( 'src="http://plugins.svn.wordpress.org/banner-jpg-over-small/assets/banner-1544x500.jpg"' );
	expect( array_column( WpState::$httpRequests, 'url' ) )->toBe(
		array(
			'http://plugins.svn.wordpress.org/banner-jpg-over-small/assets/banner-1544x500.png',
			'http://plugins.svn.wordpress.org/banner-jpg-over-small/assets/banner-1544x500.jpg',
		)
	);
	expect( $jpg_over_small['result'] )->toBe( renderWithCompatReadmeBanner( '', 'Banner Jpg Over Small' ) );
} );

test( 'Banner::render returns an empty string when no banner file exists', function () {
	$captured = Diagnostics::capture(
		static function () {
			return Banner::render( '', 'Banner None' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( $captured['result'] )->toBe( '' );
	expect( WpState::$httpRequests )->toHaveCount( 4 );
	expect( array_column( WpState::$httpRequests, 'url' ) )->toBe(
		array(
			'http://plugins.svn.wordpress.org/banner-none/assets/banner-1544x500.png',
			'http://plugins.svn.wordpress.org/banner-none/assets/banner-1544x500.jpg',
			'http://plugins.svn.wordpress.org/banner-none/assets/banner-772x250.png',
			'http://plugins.svn.wordpress.org/banner-none/assets/banner-772x250.jpg',
		)
	);
	expect( $captured['result'] )->toBe( renderWithCompatReadmeBanner( '', 'Banner None' ) );
} );

test( 'Banner::render reports an error when no plugin name is supplied', function () {
	$captured = Diagnostics::capture(
		static function () {
			return Banner::render( '', '' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( $captured['result'] )->toBe( '<p style="color: #f00; font-weight: bold;">Plugin README Parser: No plugin name was supplied for banner</p>' . "\n" );
	expect( WpState::$httpRequests )->toBeEmpty();
	expect( $captured['result'] )->toBe( renderWithCompatReadmeBanner( '', '' ) );
} );

test( 'Banner::render does not pass a shortcode name to shortcode_atts', function () {
	$filter_called = false;

	add_filter(
		'shortcode_atts_readme_banner',
		static function ( $out ) use ( &$filter_called ) {
			$filter_called = true;
			return $out;
		}
	);

	$captured = Diagnostics::capture(
		static function () {
			return Banner::render( '', 'Banner None' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( $filter_called )->toBeFalse();
	expect( $captured['result'] )->toBe( '' );
} );
