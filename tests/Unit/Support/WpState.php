<?php
/**
 * In-memory WordPress state used by the unit test stubs.
 *
 * @package Artiss-README-Parser
 */

namespace WpReadmeParser\Tests\Support;

/**
 * Holds hook, shortcode, transient, HTTP, and plugin state for unit tests.
 *
 * The plugin bootstrap schedules its hooks on plugins_loaded; the test
 * bootstrap fires that action in admin mode and captures the resulting
 * shortcodes and filters as a baseline so each test can reset mutable state
 * without losing the plugin's own registrations.
 */
class WpState {

	/**
	 * Registered filters and actions, keyed by hook then priority.
	 *
	 * @var array<string, array<int, array<int, array{callback: callable, accepted_args: int}>>>
	 */
	public static array $hooks = array();

	/**
	 * Registered shortcode callbacks.
	 *
	 * @var array<string, callable>
	 */
	public static array $shortcodes = array();

	/**
	 * In-memory transients.
	 *
	 * @var array<string, array{value: mixed, ttl: int, expires_at: int|null}>
	 */
	public static array $transients = array();

	/**
	 * Explicit HTTP routes keyed by "METHOD URL" or "* URL".
	 *
	 * @var array<string, array|\WP_Error|callable>
	 */
	public static array $httpRoutes = array();

	/**
	 * Log of accepted outgoing HTTP requests.
	 *
	 * @var array<int, array{method: string, url: string, args: array, safe: bool}>
	 */
	public static array $httpRequests = array();

	/**
	 * Default HTTP handler for requests without an explicit route.
	 *
	 * @var callable|null
	 */
	public static $httpHandler = null;

	/**
	 * Active plugin basenames.
	 *
	 * @var array<int, string>
	 */
	public static array $activePlugins = array();

	/**
	 * Whether is_admin() should return true.
	 */
	public static bool $isAdmin = false;

	/**
	 * Calls captured by the Content Reveal test doubles.
	 *
	 * @var array<int, array{function: string, args: array}>
	 */
	public static array $contentRevealCalls = array();

	/**
	 * Hook baseline captured after the plugin has loaded.
	 *
	 * @var array<string, array<int, array<int, array{callback: callable, accepted_args: int}>>>
	 */
	private static array $baseHooks = array();

	/**
	 * Shortcode baseline captured after the plugin has loaded.
	 *
	 * @var array<string, callable>
	 */
	private static array $baseShortcodes = array();

	/**
	 * Restore mutable state between tests.
	 */
	public static function reset(): void {
		self::$hooks               = self::$baseHooks;
		self::$shortcodes          = self::$baseShortcodes;
		self::$transients          = array();
		self::$httpRoutes          = array();
		self::$httpRequests        = array();
		self::$httpHandler         = array( FixtureHttpRouter::class, 'handle' );
		self::$activePlugins       = array();
		self::$isAdmin             = false;
		self::$contentRevealCalls  = array();
	}

	/**
	 * Save the plugin's registered hooks and shortcodes as the reset baseline.
	 */
	public static function captureBaseline(): void {
		self::$baseHooks      = self::$hooks;
		self::$baseShortcodes = self::$shortcodes;
	}

	/**
	 * Register a hook callback.
	 *
	 * @param string   $hook          Hook name.
	 * @param callable $callback      Callback.
	 * @param int      $priority      Priority.
	 * @param int      $accepted_args Accepted argument count.
	 */
	public static function addHook( string $hook, callable $callback, int $priority = 10, int $accepted_args = 1 ): void {
		if ( ! isset( self::$hooks[ $hook ] ) ) {
			self::$hooks[ $hook ] = array();
		}

		if ( ! isset( self::$hooks[ $hook ][ $priority ] ) ) {
			self::$hooks[ $hook ][ $priority ] = array();
		}

		self::$hooks[ $hook ][ $priority ][] = array(
			'callback'      => $callback,
			'accepted_args' => $accepted_args,
		);
	}

	/**
	 * Apply filters to a value.
	 *
	 * @param string $hook  Hook name.
	 * @param mixed  $value First argument.
	 * @param mixed  ...$args Remaining arguments.
	 * @return mixed
	 */
	public static function applyFilters( string $hook, $value, ...$args ) {
		if ( empty( self::$hooks[ $hook ] ) ) {
			return $value;
		}

		$all_args = array_merge( array( $value ), $args );
		$callbacks = self::$hooks[ $hook ];
		ksort( $callbacks, SORT_NUMERIC );

		foreach ( $callbacks as $entries ) {
			foreach ( $entries as $entry ) {
				$accepted = max( 1, (int) $entry['accepted_args'] );
				$slice    = array_slice( $all_args, 0, $accepted );
				$all_args[0] = call_user_func_array( $entry['callback'], $slice );
			}
		}

		return $all_args[0];
	}

	/**
	 * Fire an action hook.
	 *
	 * @param string $hook Hook name.
	 * @param mixed  ...$args Hook arguments.
	 */
	public static function doAction( string $hook, ...$args ): void {
		if ( empty( self::$hooks[ $hook ] ) ) {
			return;
		}

		$callbacks = self::$hooks[ $hook ];
		ksort( $callbacks, SORT_NUMERIC );

		foreach ( $callbacks as $entries ) {
			foreach ( $entries as $entry ) {
				$accepted = max( 1, (int) $entry['accepted_args'] );
				call_user_func_array( $entry['callback'], array_slice( $args, 0, $accepted ) );
			}
		}
	}

	/**
	 * Register a shortcode.
	 *
	 * @param string   $tag      Shortcode tag.
	 * @param callable $callback Callback.
	 */
	public static function registerShortcode( string $tag, callable $callback ): void {
		self::$shortcodes[ $tag ] = $callback;
	}

	/**
	 * Expand registered shortcodes in content.
	 *
	 * The regular expression and attribute parsing mirror WordPress closely
	 * enough for the plugin's shortcode forms and nested test cases.
	 *
	 * @param string $content Content to process.
	 * @return string
	 */
	public static function doShortcode( string $content ): string {
		if ( empty( self::$shortcodes ) || false === strpos( $content, '[' ) ) {
			return $content;
		}

		$tagnames = array_keys( self::$shortcodes );
		$tagregexp = implode( '|', array_map( static fn ( $tag ) => preg_quote( (string) $tag, '/' ), $tagnames ) );

		$pattern = '\['
			. '(\[?)'
			. "($tagregexp)"
			. '(?![\w-])'
			. '([^\]\/]*(?:\/(?!\])[^\]\/]*)*?)'
			. '(?:'
			. '(\/)'
			. '\]'
			. '|'
			. '\]'
			. '(?:'
			. '((?:[^\[]*+(?:\[(?!\/\2\])[^\[]*+)*+))'
			. '\[\/\2\]'
			. ')?'
			. ')'
			. '(\]?)';

		$result = preg_replace_callback(
			"/$pattern/s",
			static function ( array $matches ) {
				if ( '[' === $matches[1] && ']' === $matches[6] ) {
					return substr( $matches[0], 1, -1 );
				}

				$tag = $matches[2];
				if ( ! isset( self::$shortcodes[ $tag ] ) ) {
					return $matches[0];
				}

				$atts    = shortcode_parse_atts( $matches[3] );
				$content = isset( $matches[5] ) ? $matches[5] : null;
				$output  = call_user_func( self::$shortcodes[ $tag ], $atts, $content, $tag );

				return $matches[1] . $output . $matches[6];
			},
			$content
		);

		return null === $result ? $content : $result;
	}

	/**
	 * Store a transient.
	 *
	 * @param string $key   Transient key.
	 * @param mixed  $value Stored value.
	 * @param int    $ttl   Expiry in seconds; zero means no expiry.
	 */
	public static function setTransient( string $key, $value, int $ttl = 0 ): void {
		self::$transients[ $key ] = array(
			'value'      => $value,
			'ttl'        => $ttl,
			'expires_at' => $ttl > 0 ? time() + $ttl : null,
		);
	}

	/**
	 * Fetch a transient.
	 *
	 * @param string $key Transient key.
	 * @return mixed
	 */
	public static function getTransient( string $key ) {
		if ( ! isset( self::$transients[ $key ] ) ) {
			return false;
		}

		$entry = self::$transients[ $key ];
		if ( null !== $entry['expires_at'] && time() > $entry['expires_at'] ) {
			unset( self::$transients[ $key ] );
			return false;
		}

		return $entry['value'];
	}

	/**
	 * Delete a transient.
	 *
	 * @param string $key Transient key.
	 */
	public static function deleteTransient( string $key ): void {
		unset( self::$transients[ $key ] );
	}

	/**
	 * Build a WordPress-style HTTP response array.
	 *
	 * @param int    $code    HTTP status code.
	 * @param string $body    Response body.
	 * @param array  $headers Response headers.
	 * @return array
	 */
	public static function response( int $code, string $body = '', array $headers = array() ): array {
		$messages = array(
			200 => 'OK',
			301 => 'Moved Permanently',
			302 => 'Found',
			303 => 'See Other',
			307 => 'Temporary Redirect',
			308 => 'Permanent Redirect',
			404 => 'Not Found',
			500 => 'Internal Server Error',
		);

		return array(
			'headers'  => $headers,
			'body'     => $body,
			'response' => array(
				'code'    => $code,
				'message' => $messages[ $code ] ?? '',
			),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	/**
	 * Register an explicit HTTP route.
	 *
	 * @param string                              $method   HTTP method or "*" for any method.
	 * @param string                              $url      Exact request URL.
	 * @param array|\WP_Error|callable            $response Response, error, or callback.
	 */
	public static function route( string $method, string $url, $response ): void {
		self::$httpRoutes[ strtoupper( $method ) . ' ' . $url ] = $response;
	}

	/**
	 * Perform a stub HTTP request with optional redirect following.
	 *
	 * @param string $method HTTP method.
	 * @param string $url    Request URL.
	 * @param array  $args   Request arguments.
	 * @param bool   $safe   Whether to validate URLs as safe remote requests do.
	 * @return array|\WP_Error
	 */
	public static function requestHttp( string $method, string $url, array $args = array(), bool $safe = false ) {
		$method = strtoupper( $method );
		$max_redirects = isset( $args['redirection'] ) ? (int) $args['redirection'] : 5;
		$redirects = 0;
		$current_url = $url;
		$response = null;

		for ( ;; ) {
			if ( $safe && false === self::validateUrl( $current_url ) ) {
				return new \WP_Error( 'http_request_failed', 'A valid URL was not provided.' );
			}

			self::$httpRequests[] = array(
				'method' => $method,
				'url'    => $current_url,
				'args'   => $args,
				'safe'   => $safe,
			);

			$response = self::resolveHttpResponse( $method, $current_url, $args );

			if ( $response instanceof \WP_Error || ! is_array( $response ) ) {
				return $response instanceof \WP_Error ? $response : self::response( 404 );
			}

			$code     = isset( $response['response']['code'] ) ? (int) $response['response']['code'] : 0;
			$location = self::responseHeader( $response, 'location' );
			$is_redirect = in_array( $code, array( 301, 302, 303, 307, 308 ), true ) ||
				( $code >= 300 && $code < 400 && '' !== $location );

			if ( ! $is_redirect || '' === $location ) {
				return $response;
			}

			if ( $redirects >= $max_redirects ) {
				return new \WP_Error( 'http_request_failed', 'Too many redirects.' );
			}

			$current_url = self::resolveUrl( $current_url, $location );
			++$redirects;

			if ( 303 === $code && 'HEAD' !== $method ) {
				$method = 'GET';
			}
		}
	}

	/**
	 * Resolve a route or default handler response.
	 *
	 * @param string $method HTTP method.
	 * @param string $url    Request URL.
	 * @param array  $args   Request arguments.
	 * @return array|\WP_Error
	 */
	private static function resolveHttpResponse( string $method, string $url, array $args ) {
		$keys = array( $method . ' ' . $url, '* ' . $url );

		foreach ( $keys as $key ) {
			if ( array_key_exists( $key, self::$httpRoutes ) ) {
				$route = self::$httpRoutes[ $key ];
				if ( is_callable( $route ) ) {
					$route = call_user_func( $route, $url, $args, $method );
				}
				return $route;
			}
		}

		if ( is_callable( self::$httpHandler ) ) {
			$handled = call_user_func( self::$httpHandler, $method, $url, $args );
			if ( null !== $handled ) {
				return $handled;
			}
		}

		return self::response( 404 );
	}

	/**
	 * Look up a response header case-insensitively.
	 *
	 * @param array  $response Response array.
	 * @param string $name     Header name.
	 * @return string
	 */
	private static function responseHeader( array $response, string $name ): string {
		if ( empty( $response['headers'] ) || ! is_array( $response['headers'] ) ) {
			return '';
		}

		foreach ( $response['headers'] as $header_name => $value ) {
			if ( strtolower( (string) $header_name ) === strtolower( $name ) ) {
				if ( is_array( $value ) ) {
					return (string) reset( $value );
				}
				return (string) $value;
			}
		}

		return '';
	}

	/**
	 * Resolve a possibly relative redirect Location against a base URL.
	 *
	 * @param string $base     Base URL.
	 * @param string $location Location header value.
	 * @return string
	 */
	private static function resolveUrl( string $base, string $location ): string {
		if ( preg_match( '#^[a-z][a-z0-9+.-]*://#i', $location ) ) {
			return $location;
		}

		$parts = parse_url( $base );
		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return $location;
		}

		$origin = $parts['scheme'] . '://' . $parts['host'];
		if ( ! empty( $parts['port'] ) ) {
			$origin .= ':' . $parts['port'];
		}

		if ( str_starts_with( $location, '//' ) ) {
			return $parts['scheme'] . ':' . $location;
		}

		if ( str_starts_with( $location, '/' ) ) {
			return $origin . $location;
		}

		$path = isset( $parts['path'] ) ? $parts['path'] : '/';
		$dir  = substr( $path, 0, (int) strrpos( $path, '/' ) + 1 );

		return $origin . $dir . $location;
	}

	/**
	 * Validate an HTTP URL using WordPress-compatible safety rules without DNS.
	 *
	 * @param string $url URL to validate.
	 * @return bool
	 */
	public static function validateUrl( $url ): bool {
		if ( ! is_string( $url ) || '' === $url || is_numeric( $url ) ) {
			return false;
		}

		if ( preg_match( '/[\x00-\x1F\x7F]/', $url ) ) {
			return false;
		}

		$parsed = parse_url( $url );
		if ( ! is_array( $parsed ) || empty( $parsed['host'] ) || empty( $parsed['scheme'] ) ) {
			return false;
		}

		$scheme = strtolower( $parsed['scheme'] );
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return false;
		}

		if ( isset( $parsed['user'] ) || isset( $parsed['pass'] ) ) {
			return false;
		}

		$host = $parsed['host'];
		if ( false !== strpbrk( $host, ':#?[]' ) && ! str_starts_with( $host, '[' ) ) {
			return false;
		}

		$host = trim( strtolower( $host ), '.' );

		if ( '' === $host || 'localhost' === $host || str_ends_with( $host, '.localhost' ) || str_ends_with( $host, '.local' ) || str_ends_with( $host, '.internal' ) ) {
			return false;
		}

		$ip = trim( $host, '[]' );
		if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
				return false;
			}
		} elseif ( false === strpos( $host, '.' ) ) {
			return false;
		}

		if ( isset( $parsed['port'] ) ) {
			$port = (int) $parsed['port'];
			$allowed_ports = apply_filters( 'http_allowed_safe_ports', array( 80, 443, 8080 ), $host, $url );
			if ( ! in_array( $port, $allowed_ports, true ) ) {
				return false;
			}
		}

		return true;
	}
}
