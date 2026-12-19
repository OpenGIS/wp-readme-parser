<?php
/**
 * Deterministic WordPress.org fixture responses for unit tests.
 *
 * @package Artiss-README-Parser
 */

namespace WpReadmeParser\Tests\Support;

/**
 * Serves the same fixture READMEs and asset availability as the e2e suite.
 */
class FixtureHttpRouter {

	/**
	 * Handle a stub HTTP request for the fixture WordPress.org host.
	 *
	 * @param string $method HTTP method.
	 * @param string $url    Request URL.
	 * @param array  $args   Request arguments.
	 * @return array|\WP_Error
	 */
	public static function handle( string $method, string $url, array $args ) {
		$host = strtolower( (string) parse_url( $url, PHP_URL_HOST ) );
		if ( 'plugins.svn.wordpress.org' !== $host ) {
			return WpState::response( 404 );
		}

		$path = parse_url( $url, PHP_URL_PATH );
		if ( ! is_string( $path ) || '' === $path ) {
			return WpState::response( 404 );
		}

		$path = rawurldecode( $path );

		if ( '/offline-plugin/trunk/readme.txt' === $path ) {
			return new \WP_Error( 'http_request_failed', 'Mocked offline failure.' );
		}

		if ( '/malicious-plugin/trunk/readme.txt' === $path ) {
			return WpState::response( 200, self::maliciousReadme() );
		}

		if ( '/doctype-plugin/trunk/readme.txt' === $path ) {
			return WpState::response( 200, "<!DOCTYPE html>\n<html><body>Not a readme.</body></html>\n" );
		}

		if ( '/no-newline-plugin/trunk/readme.txt' === $path ) {
			return WpState::response( 200, '=== No Newline Plugin ===' );
		}

		if ( '/empty-plugin/trunk/readme.txt' === $path ) {
			return WpState::response( 200, '' );
		}

		if ( '/http500-plugin/trunk/readme.txt' === $path ) {
			return WpState::response( 500 );
		}

		$readme_map = array(
			'/fixture-plugin/trunk/readme.txt'    => 'fixture-readme.txt',
			'/fixture-plugin/tags/1.0/readme.txt' => 'fixture-readme-1.0.txt',
			'/rich-plugin/trunk/readme.txt'       => 'rich-readme.txt',
			'/meta-plugin/trunk/readme.txt'       => 'meta-readme.txt',
			'/screens-plugin/trunk/readme.txt'    => 'screens-readme.txt',
			'/no-stable-plugin/trunk/readme.txt'  => 'no-stable-readme.txt',
			'/trunk-plugin/trunk/readme.txt'      => 'trunk-readme.txt',
			'/nameless-plugin/trunk/readme.txt'   => 'nameless-readme.txt',
		);

		if ( isset( $readme_map[ $path ] ) ) {
			$body = @file_get_contents( self::fixturesDir() . '/' . $readme_map[ $path ] );
			if ( false === $body ) {
				return WpState::response( 500 );
			}

			return WpState::response( 200, $body );
		}

		if ( in_array( $path, self::availableAssets(), true ) ) {
			return WpState::response( 200, '' );
		}

		return WpState::response( 404 );
	}

	/**
	 * Path to the shared plugin test fixtures directory.
	 *
	 * @return string
	 */
	public static function fixturesDir(): string {
		return dirname( __DIR__, 2 ) . '/fixtures';
	}

	/**
	 * Fixture asset paths that report as available.
	 *
	 * @return array<int, string>
	 */
	public static function availableAssets(): array {
		return array(
			'/fixture-plugin/assets/banner-1544x500.png',
			'/fixture-plugin/assets/screenshot-1.png',
			'/fixture-plugin/tags/1.0.0/assets/screenshot-1.png',
			'/fixture-plugin/tags/1.0/assets/screenshot-1.png',
			'/rich-plugin/tags/2.4.0/assets/screenshot-1.png',
			'/rich-plugin/tags/2.4.0/assets/screenshot-2.jpg',
			'/rich-plugin/assets/screenshot-1.png',
			'/rich-plugin/assets/screenshot-2.jpg',
			'/meta-plugin/tags/4.2.0/assets/screenshot-1.png',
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
			'/trunk-plugin/trunk/assets/screenshot-1.png',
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
	 * Build the malicious README fixture matching the e2e suite.
	 *
	 * @return string
	 */
	public static function maliciousReadme(): string {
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
}
