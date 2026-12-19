<?php
/**
 * Tests for the namespaced README fetcher.
 *
 * @package Artiss-README-Parser
 */

use WpReadmeParser\Readme\Fetcher;
use WpReadmeParser\Tests\Support\Diagnostics;
use WpReadmeParser\Tests\Support\WpState;

test( 'Fetcher::getReadme builds the plugin name URL and request arguments', function () {
	$expected_body = file_get_contents( dirname( __DIR__ ) . '/fixtures/fixture-readme.txt' );

	$captured = Diagnostics::capture(
		static function () {
			return Fetcher::getReadme( 'Fixture Plugin' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( $captured['result'] )->toBe(
		array(
			'name' => 'fixture-plugin',
			'file' => $expected_body,
		)
	);
	expect( WpState::$httpRequests )->toHaveCount( 1 );
	expect( WpState::$httpRequests[0] )->toBe(
		array(
			'method' => 'GET',
			'url'    => 'http://plugins.svn.wordpress.org/fixture-plugin/trunk/readme.txt',
			'args'   => array(
				'timeout'     => 10,
				'redirection' => 3,
			),
			'safe'   => true,
		)
	);
} );

test( 'Fetcher::getReadme resolves numeric version tags and treats non-numeric versions as trunk', function () {
	$tagged_body = file_get_contents( dirname( __DIR__ ) . '/fixtures/fixture-readme-1.0.txt' );
	$trunk_body  = file_get_contents( dirname( __DIR__ ) . '/fixtures/fixture-readme.txt' );

	expect( Fetcher::getReadme( 'Fixture Plugin', '1.0' ) )->toBe(
		array(
			'name' => 'fixture-plugin',
			'file' => $tagged_body,
		)
	);
	expect( WpState::$httpRequests[0]['url'] )->toBe( 'http://plugins.svn.wordpress.org/fixture-plugin/tags/1.0/readme.txt' );

	WpState::reset();
	expect( Fetcher::getReadme( 'Fixture Plugin', '1.0.0' ) )->toBe(
		array(
			'name' => 'fixture-plugin',
			'file' => $trunk_body,
		)
	);
	expect( WpState::$httpRequests[0]['url'] )->toBe( 'http://plugins.svn.wordpress.org/fixture-plugin/trunk/readme.txt' );

	WpState::reset();
	expect( Fetcher::getReadme( 'Fixture Plugin', '2.0' ) )->toBeFalse();
	expect( WpState::$httpRequests[0]['url'] )->toBe( 'http://plugins.svn.wordpress.org/fixture-plugin/tags/2.0/readme.txt' );
} );

test( 'Fetcher::getReadme leaves URL inputs unchanged and omits the derived name', function () {
	$url  = 'https://plugins.svn.wordpress.org/fixture-plugin/trunk/readme.txt';
	$body = file_get_contents( dirname( __DIR__ ) . '/fixtures/fixture-readme.txt' );

	$result = Fetcher::getReadme( $url );

	expect( $result )->toBe( array( 'file' => $body ) );
	expect( array_keys( $result ) )->toBe( array( 'file' ) );
	expect( WpState::$httpRequests[0]['url'] )->toBe( $url );
	expect( WpState::$httpRequests[0]['args'] )->toBe(
		array(
			'timeout'     => 10,
			'redirection' => 3,
		)
	);
} );

test( 'Fetcher::getReadme validates schemes before making any request', function () {
	foreach ( array(
		'ftp://example.com/readme.txt',
		'javascript://example.com/readme.txt',
	) as $url ) {
		expect( Fetcher::getReadme( $url ) )->toBeFalse();
	}

	expect( WpState::$httpRequests )->toBeEmpty();
} );

test( 'Fetcher::getReadme accepts and rejects README response shapes with exact checks', function () {
	$lowercase_doctype_url = 'http://plugins.svn.wordpress.org/lower-doctype/trunk/readme.txt';
	$lowercase_body        = "<!doctype html>\n<html>Accepted because the check is case-sensitive.</html>\n";
	WpState::route( 'GET', $lowercase_doctype_url, WpState::response( 200, $lowercase_body ) );

	expect( Fetcher::getReadme( 'Lower Doctype' ) )->toBe(
		array(
			'name' => 'lower-doctype',
			'file' => $lowercase_body,
		)
	);

	$cases = array(
		array( 'Upper Doctype', 'http://plugins.svn.wordpress.org/upper-doctype/trunk/readme.txt', WpState::response( 200, "<!DOCTYPE html>\n<html></html>" ) ),
		array( 'No Newline', 'http://plugins.svn.wordpress.org/no-newline/trunk/readme.txt', WpState::response( 200, '=== No Newline ===' ) ),
		array( 'Empty Readme', 'http://plugins.svn.wordpress.org/empty-readme/trunk/readme.txt', WpState::response( 200, '' ) ),
		array( 'Http Error', 'http://plugins.svn.wordpress.org/http-error/trunk/readme.txt', WpState::response( 500 ) ),
		array( 'Offline Readme', 'http://plugins.svn.wordpress.org/offline-readme/trunk/readme.txt', new WP_Error( 'http_request_failed', 'Mocked offline failure.' ) ),
		array( 'Missing Readme', 'http://plugins.svn.wordpress.org/missing-readme/trunk/readme.txt', WpState::response( 404 ) ),
	);

	foreach ( $cases as $case ) {
		WpState::reset();
		WpState::route( 'GET', $case[1], $case[2] );
		expect( Fetcher::getReadme( $case[0] ) )->toBeFalse();
	}
} );

test( 'Fetcher::getFile returns exact successful GET response keys and values', function () {
	$url  = 'https://example.com/readme.txt';
	$body = "=== Example ===\n";
	WpState::route( 'GET', $url, WpState::response( 200, $body ) );

	$captured = Diagnostics::capture(
		static function () use ( $url ) {
			return Fetcher::getFile( $url );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( array_keys( $captured['result'] ) )->toBe( array( 'file', 'error', 'rc', 'response' ) );
	expect( $captured['result'] )->toBe(
		array(
			'file'     => $body,
			'error'    => '',
			'rc'       => 0,
			'response' => 200,
		)
	);
	expect( WpState::$httpRequests )->toHaveCount( 1 );
	expect( WpState::$httpRequests[0] )->toBe(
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

test( 'Fetcher::getFile handles missing body or response data with guarded array checks', function () {
	$captured = Diagnostics::capture(
		static function () {
			WpState::route( 'GET', 'https://example.com/no-body.txt', array( 'response' => array( 'code' => 200 ) ) );
			return Fetcher::getFile( 'https://example.com/no-body.txt' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( array_keys( $captured['result'] ) )->toBe( array( 'error', 'rc', 'response' ) );
	expect( $captured['result'] )->toBe(
		array(
			'error'    => '',
			'rc'       => 0,
			'response' => 200,
		)
	);

	$captured = Diagnostics::capture(
		static function () {
			WpState::route( 'GET', 'https://example.com/no-response.txt', array( 'body' => 'raw body' ) );
			return Fetcher::getFile( 'https://example.com/no-response.txt' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( array_keys( $captured['result'] ) )->toBe( array( 'error', 'rc' ) );
	expect( $captured['result'] )->toBe(
		array(
			'error' => 'Body: HTTP 0',
			'rc'    => -1,
		)
	);

	$captured = Diagnostics::capture(
		static function () {
			WpState::route( 'GET', 'https://example.com/null-body.txt', array( 'body' => null, 'response' => array( 'code' => 200 ) ) );
			return Fetcher::getFile( 'https://example.com/null-body.txt' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( array_keys( $captured['result'] ) )->toBe( array( 'error', 'rc', 'response' ) );
} );

test( 'Fetcher::getFile reports HTTP status and transport errors with exact strings', function () {
	$not_found_url = 'https://example.com/missing.txt';
	WpState::route( 'GET', $not_found_url, WpState::response( 404 ) );
	expect( Fetcher::getFile( $not_found_url ) )->toBe(
		array(
			'error'    => 'Body: HTTP 404',
			'rc'       => -1,
			'response' => 404,
		)
	);

	$error_url = 'https://example.com/error.txt';
	WpState::route( 'GET', $error_url, WpState::response( 500 ) );
	expect( Fetcher::getFile( $error_url ) )->toBe(
		array(
			'error'    => 'Body: HTTP 500',
			'rc'       => -1,
			'response' => 500,
		)
	);

	$offline_url = 'https://example.com/offline.txt';
	WpState::route( 'GET', $offline_url, new WP_Error( 'http_request_failed', 'Mocked offline failure.' ) );
	expect( Fetcher::getFile( $offline_url ) )->toBe(
		array(
			'error' => 'Body: Mocked offline failure.',
			'rc'    => -1,
		)
	);
} );

test( 'Fetcher::getFile handles HEAD responses, including non-200 codes that are not fatal', function () {
	$url = 'https://example.com/readme.txt';
	WpState::route( 'HEAD', $url, WpState::response( 200, 'ignored body' ) );

	expect( Fetcher::getFile( $url, true ) )->toBe(
		array(
			'error'    => '',
			'rc'       => 0,
			'response' => 200,
		)
	);
	expect( WpState::$httpRequests[0]['method'] )->toBe( 'HEAD' );
	expect( WpState::$httpRequests[0]['args'] )->toBe(
		array(
			'timeout'     => 10,
			'redirection' => 3,
		)
	);
	expect( WpState::$httpRequests[0]['safe'] )->toBeTrue();

	$not_found_url = 'https://example.com/missing.txt';
	WpState::route( 'HEAD', $not_found_url, WpState::response( 404 ) );
	expect( Fetcher::getFile( $not_found_url, true ) )->toBe(
		array(
			'error'    => '',
			'rc'       => 0,
			'response' => 404,
		)
	);

	$offline_url = 'https://example.com/offline.txt';
	WpState::route( 'HEAD', $offline_url, new WP_Error( 'http_request_failed', 'Mocked offline failure.' ) );
	expect( Fetcher::getFile( $offline_url, true ) )->toBe(
		array(
			'error' => 'Header: Mocked offline failure.',
			'rc'    => -1,
		)
	);
} );

test( 'Fetcher::getFile rejects invalid schemes and unsafe private URLs before requesting', function () {
	foreach ( array(
		'ftp://example.com/readme.txt',
		'readme.txt',
		'javascript:alert(1)',
		'',
		'//example.com/readme.txt',
	) as $url ) {
		expect( Fetcher::getFile( $url ) )->toBeFalse();
		expect( Fetcher::getFile( $url, true ) )->toBeFalse();
	}
	expect( WpState::$httpRequests )->toBeEmpty();

	expect( Fetcher::getFile( 'http://127.0.0.1:11001/wp-json/' ) )->toBe(
		array(
			'error' => 'Body: A valid URL was not provided.',
			'rc'    => -1,
		)
	);
	expect( Fetcher::getFile( 'http://127.0.0.1:11001/wp-json/', true ) )->toBe(
		array(
			'error' => 'Header: A valid URL was not provided.',
			'rc'    => -1,
		)
	);
	expect( WpState::$httpRequests )->toBeEmpty();
} );

test( 'Fetcher::getFile follows safe redirects with the standard timeout and redirection limit', function () {
	$old_url = 'https://example.com/old-readme.txt';
	$new_url = 'https://example.com/new-readme.txt';
	WpState::route( 'GET', $old_url, WpState::response( 302, '', array( 'Location' => $new_url ) ) );
	WpState::route( 'GET', $new_url, WpState::response( 200, "Redirected body\n" ) );

	expect( Fetcher::getFile( $old_url ) )->toBe(
		array(
			'file'     => "Redirected body\n",
			'error'    => '',
			'rc'       => 0,
			'response' => 200,
		)
	);
	expect( array_column( WpState::$httpRequests, 'url' ) )->toBe( array( $old_url, $new_url ) );
	expect( WpState::$httpRequests[0]['args'] )->toBe(
		array(
			'timeout'     => 10,
			'redirection' => 3,
		)
	);

	WpState::reset();
	$redirect_url = 'https://example.com/redirect-private.txt';
	WpState::route( 'GET', $redirect_url, WpState::response( 302, '', array( 'Location' => 'http://127.0.0.1/secret' ) ) );

	expect( Fetcher::getFile( $redirect_url ) )->toBe(
		array(
			'error' => 'Body: A valid URL was not provided.',
			'rc'    => -1,
		)
	);
	expect( WpState::$httpRequests )->toHaveCount( 1 );
} );

test( 'Fetcher::checkImgExists returns the extension on 200 and an empty string otherwise', function () {
	$url = 'http://plugins.svn.wordpress.org/banner-png-large/assets/banner-1544x500.';

	$captured = Diagnostics::capture(
		static function () use ( $url ) {
			return Fetcher::checkImgExists( $url, 'png' );
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( $captured['result'] )->toBe( 'png' );
	expect( WpState::$httpRequests )->toHaveCount( 1 );
	expect( WpState::$httpRequests[0] )->toBe(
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

	WpState::route( 'HEAD', 'https://example.com/image.jpg', WpState::response( 200 ) );
	expect( Fetcher::checkImgExists( 'https://example.com/image.', 'jpg' ) )->toBe( 'jpg' );

	WpState::route( 'HEAD', 'https://example.com/not-found.png', WpState::response( 204 ) );
	expect( Fetcher::checkImgExists( 'https://example.com/not-found.', 'png' ) )->toBe( '' );

	WpState::route( 'HEAD', 'https://example.com/error.png', new WP_Error( 'http_request_failed', 'Mocked failure.' ) );
	expect( Fetcher::checkImgExists( 'https://example.com/error.', 'png' ) )->toBe( '' );

	$captured = Diagnostics::capture(
		static function () {
			WpState::route( 'HEAD', 'https://example.com/no-code.png', array( 'headers' => array() ) );
			return Fetcher::checkImgExists( 'https://example.com/no-code.', 'png' );
		}
	);
	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( $captured['result'] )->toBe( '' );
} );

test( 'Fetcher::checkImgExists rejects invalid schemes without making a request', function () {
	foreach ( array( 'ftp://example.com/image.', 'example.com/image.', 'javascript:alert(1)' ) as $base ) {
		expect( Fetcher::checkImgExists( $base, 'png' ) )->toBe( '' );
	}

	expect( WpState::$httpRequests )->toBeEmpty();
} );
