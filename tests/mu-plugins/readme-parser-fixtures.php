<?php
/**
 * Plugin Name: README Parser Test Fixtures
 * Description: Serves deterministic WordPress.org responses for end-to-end tests.
 * Version: 1.0.0
 * License: GPL-2.0-or-later
 *
 * @package Artiss-README-Parser
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Build a WordPress HTTP response array.
 *
 * @param int    $code Response status code.
 * @param string $body Response body.
 * @return array
 */
function arp_test_fixtures_response( $code, $body = '' ) {
	$messages = array(
		200 => 'OK',
		404 => 'Not Found',
		500 => 'Internal Server Error',
	);

	return array(
		'headers'  => array(),
		'body'     => $body,
		'response' => array(
			'code'    => $code,
			'message' => isset( $messages[ $code ] ) ? $messages[ $code ] : '',
		),
		'cookies'  => array(),
		'filename' => null,
	);
}

/**
 * Build a deliberately malicious README.
 *
 * The body contains raw script markup and the header contains a
 * `javascript:` donate link, so the tests can prove the plugin strips both.
 *
 * @return string
 */
function arp_test_fixtures_malicious_readme() {
	return "=== Malicious Plugin ===\n"
		. "Contributors: malicious\n"
		. "Donate link: javascript:alert(4)\n"
		. "Stable tag: 1.0.0\n"
		. "License: GPLv2 or later\n"
		. "\n"
		. "A readme that tries to inject markup and script.\n"
		. "\n"
		. "== Description ==\n"
		. "\n"
		. "This is the malicious fixture description.\n"
		. "\n"
		. "<script>alert(3)</script>\n"
		. "\n"
		. "== Changelog ==\n"
		. "\n"
		. "= 1.0.0 =\n"
		. "* Initial release.\n";
}

/**
 * Intercept WordPress.org plugin SVN requests.
 *
 * Requests for the fictional fixture and malicious plugins are served
 * deterministically. Any other plugin is reported as missing, so the tests
 * never depend on the live WordPress.org service.
 *
 * @param false|array $preempt     Short-circuit value.
 * @param array       $parsed_args Request arguments.
 * @param string      $url         Request URL.
 * @return false|array
 */
function arp_test_fixtures_pre_http_request( $preempt, $parsed_args, $url ) {
	if ( false === strpos( $url, 'plugins.svn.wordpress.org/' ) ) {
		return $preempt;
	}

	if (
		false !== strpos( $url, 'plugins.svn.wordpress.org/malicious-plugin/' )
		&& preg_match( '#/trunk/readme\.txt$#', $url )
	) {
		return arp_test_fixtures_response( 200, arp_test_fixtures_malicious_readme() );
	}

	if ( false === strpos( $url, 'plugins.svn.wordpress.org/fixture-plugin/' ) ) {
		return arp_test_fixtures_response( 404 );
	}

	if ( preg_match( '#/trunk/readme\.txt$#', $url ) ) {
		$readme = WP_PLUGIN_DIR . '/wp-readme-parser/tests/fixtures/fixture-readme.txt';
		$body   = @file_get_contents( $readme );

		if ( false === $body ) {
			return arp_test_fixtures_response( 500 );
		}

		return arp_test_fixtures_response( 200, $body );
	}

	if ( preg_match( '#/assets/(screenshot-\d+|banner-1544x500|banner-772x250)\.(png|gif|jpg|jpeg)$#i', $url ) ) {
		return arp_test_fixtures_response( 200, '' );
	}

	return arp_test_fixtures_response( 404 );
}
add_filter( 'pre_http_request', 'arp_test_fixtures_pre_http_request', 10, 3 );
