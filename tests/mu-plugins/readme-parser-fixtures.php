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
 * Read a fixture file from the plugin test fixtures directory.
 *
 * @param string $filename Fixture file name.
 * @return false|string
 */
function arp_test_fixtures_read_file( $filename ) {
	return @file_get_contents( WP_PLUGIN_DIR . '/wp-readme-parser/tests/fixtures/' . $filename );
}

/**
 * Build a deliberately malicious README.
 *
 * The body contains raw script markup, injected attributes, javascript links
 * and the header contains a `javascript:` donate link, so the tests can prove
 * the plugin strips them all.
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
		. "<a href=\"javascript:alert(5)\">Injected raw link</a>\n"
		. "\n"
		. "[Markdown link](javascript:alert(7))\n"
		. "\n"
		. "<div onclick=\"alert(6)\">Injected attribute</div>\n"
		. "\n"
		. "== Changelog ==\n"
		. "\n"
		. "= 1.0.0 =\n"
		. "* Initial release.\n";
}

/**
 * Return the fixture README mapping for mocked SVN paths.
 *
 * @return array
 */
function arp_test_fixtures_readme_map() {
	return array(
		'/fixture-plugin/trunk/readme.txt'           => 'fixture-readme.txt',
		'/fixture-plugin/tags/1.0/readme.txt'        => 'fixture-readme-1.0.txt',
		'/rich-plugin/trunk/readme.txt'              => 'rich-readme.txt',
		'/meta-plugin/trunk/readme.txt'              => 'meta-readme.txt',
		'/screens-plugin/trunk/readme.txt'           => 'screens-readme.txt',
		'/no-stable-plugin/trunk/readme.txt'         => 'no-stable-readme.txt',
		'/trunk-plugin/trunk/readme.txt'             => 'trunk-readme.txt',
		'/nameless-plugin/trunk/readme.txt'          => 'nameless-readme.txt',
	);
}

/**
 * Return the fixture asset paths that are reported as available.
 *
 * @return array
 */
function arp_test_fixtures_available_assets() {
	return array(
		// Fixture plugin.
		'/fixture-plugin/assets/banner-1544x500.png',
		'/fixture-plugin/assets/screenshot-1.png',
		'/fixture-plugin/tags/1.0.0/assets/screenshot-1.png',
		'/fixture-plugin/tags/1.0/assets/screenshot-1.png',
		// Rich plugin.
		'/rich-plugin/tags/2.4.0/assets/screenshot-1.png',
		'/rich-plugin/tags/2.4.0/assets/screenshot-2.jpg',
		'/rich-plugin/assets/screenshot-1.png',
		'/rich-plugin/assets/screenshot-2.jpg',
		// Meta plugin.
		'/meta-plugin/tags/4.2.0/assets/screenshot-1.png',
		// Screens plugin: deliberately overlapping extensions to check order.
		'/screens-plugin/tags/3.0.0/assets/screenshot-1.png',
		'/screens-plugin/tags/3.0.0/assets/screenshot-1.gif',
		'/screens-plugin/tags/3.0.0/assets/screenshot-1.jpg',
		'/screens-plugin/tags/3.0.0/assets/screenshot-1.jpeg',
		'/screens-plugin/tags/3.0.0/assets/screenshot-2.gif',
		'/screens-plugin/tags/3.0.0/assets/screenshot-2.jpg',
		'/screens-plugin/tags/3.0.0/assets/screenshot-3.jpg',
		'/screens-plugin/tags/3.0.0/assets/screenshot-3.jpeg',
		'/screens-plugin/tags/3.0.0/assets/screenshot-4.jpeg',
		'/screens-plugin/tags/3.0.0/assets/screenshot-6.png',
		// Trunk plugin.
		'/trunk-plugin/trunk/assets/screenshot-1.png',
		// Banner fallback fixtures.
		'/banner-png-large/assets/banner-1544x500.png',
		'/banner-jpg-large/assets/banner-1544x500.jpg',
		'/banner-png-small/assets/banner-772x250.png',
		'/banner-jpg-small/assets/banner-772x250.jpg',
		'/banner-both-large/assets/banner-1544x500.png',
		'/banner-both-large/assets/banner-1544x500.jpg',
		'/banner-both-small/assets/banner-772x250.png',
		'/banner-both-small/assets/banner-772x250.jpg',
		'/banner-jpg-over-small/assets/banner-1544x500.jpg',
		'/banner-jpg-over-small/assets/banner-772x250.png',
	);
}

/**
 * Intercept WordPress.org plugin SVN requests.
 *
 * Requests for the fictional fixture plugins are served deterministically.
 * Any other plugin is reported as missing, so the tests never depend on the
 * live WordPress.org service.
 *
 * @param false|array $preempt     Short-circuit value.
 * @param array       $parsed_args Request arguments.
 * @param string      $url         Request URL.
 * @return false|array|WP_Error
 */
function arp_test_fixtures_pre_http_request( $preempt, $parsed_args, $url ) {
	if ( false === strpos( $url, 'plugins.svn.wordpress.org/' ) ) {
		return $preempt;
	}

	$path = wp_parse_url( $url, PHP_URL_PATH );

	if ( ! is_string( $path ) || '' === $path ) {
		return arp_test_fixtures_response( 404 );
	}

	$path = rawurldecode( $path );

	if ( '/offline-plugin/trunk/readme.txt' === $path ) {
		return new WP_Error( 'http_request_failed', 'Mocked offline failure.' );
	}

	if ( '/malicious-plugin/trunk/readme.txt' === $path ) {
		return arp_test_fixtures_response( 200, arp_test_fixtures_malicious_readme() );
	}

	if ( '/doctype-plugin/trunk/readme.txt' === $path ) {
		return arp_test_fixtures_response( 200, "<!DOCTYPE html>\n<html><body>Not a readme.</body></html>\n" );
	}

	if ( '/no-newline-plugin/trunk/readme.txt' === $path ) {
		return arp_test_fixtures_response( 200, '=== No Newline Plugin ===' );
	}

	if ( '/empty-plugin/trunk/readme.txt' === $path ) {
		return arp_test_fixtures_response( 200, '' );
	}

	if ( '/http500-plugin/trunk/readme.txt' === $path ) {
		return arp_test_fixtures_response( 500 );
	}

	$readme_map = arp_test_fixtures_readme_map();

	if ( isset( $readme_map[ $path ] ) ) {
		$body = arp_test_fixtures_read_file( $readme_map[ $path ] );

		if ( false === $body ) {
			return arp_test_fixtures_response( 500 );
		}

		return arp_test_fixtures_response( 200, $body );
	}

	if ( in_array( $path, arp_test_fixtures_available_assets(), true ) ) {
		return arp_test_fixtures_response( 200, '' );
	}

	return arp_test_fixtures_response( 404 );
}
add_filter( 'pre_http_request', 'arp_test_fixtures_pre_http_request', 10, 3 );

/**
 * Check whether the current request is for the Content Reveal fixture page.
 *
 * @return bool
 */
function arp_test_fixtures_is_content_reveal_request() {
	if ( is_admin() ) {
		return false;
	}

	$path = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';

	return '/readme-content-reveal' === untrailingslashit( (string) $path );
}

/**
 * Pretend the Content Reveal plugin is active on the dedicated fixture page.
 *
 * Every other request sees the normal active plugin list, so the stub cannot
 * leak into other pages or tests.
 *
 * @param array|string $plugins Active plugins option value.
 * @return array|string
 */
function arp_test_fixtures_maybe_activate_content_reveal( $plugins ) {
	if ( ! arp_test_fixtures_is_content_reveal_request() ) {
		return $plugins;
	}

	if ( ! is_array( $plugins ) ) {
		$plugins = array();
	}

	$plugin = 'simple-content-reveal/simple-content-reveal.php';

	if ( ! in_array( $plugin, $plugins, true ) ) {
		$plugins[] = $plugin;
	}

	return $plugins;
}
add_filter( 'option_active_plugins', 'arp_test_fixtures_maybe_activate_content_reveal' );

if ( ! function_exists( 'acr_start' ) ) {
	/**
	 * Test-only Content Reveal stub capturing the arguments passed by the plugin.
	 *
	 * @param string $heading Content Reveal heading markup.
	 * @param string $title   Section title.
	 * @param string $state   Initial state, "hide" or "show".
	 * @param string $scr_url Screenshot assets URL.
	 * @param string $scr_ext Screenshot extension.
	 * @return string
	 */
	function acr_start( $heading = '', $title = '', $state = '', $scr_url = '', $scr_ext = '' ) {
		return '<div class="acr-stub-start" data-heading="' . esc_attr( $heading ) . '" data-title="' . esc_attr( $title ) . '" data-state="' . esc_attr( $state ) . '" data-scr-url="' . esc_attr( $scr_url ) . '" data-scr-ext="' . esc_attr( $scr_ext ) . '"></div>';
	}
}

if ( ! function_exists( 'acr_end' ) ) {
	/**
	 * Test-only Content Reveal stub marking the end of a revealable section.
	 *
	 * @return string
	 */
	function acr_end() {
		return '<div class="acr-stub-end"></div>';
	}
}
