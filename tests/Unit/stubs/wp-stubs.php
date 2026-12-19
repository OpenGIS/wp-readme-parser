<?php
/**
 * Lightweight WordPress function and class stubs for unit tests.
 *
 * These stubs model the WordPress APIs used by the plugin classes. They live
 * only in the unit test bootstrap and are never loaded by the shipped plugin.
 *
 * @package Artiss-README-Parser
 */

use WpReadmeParser\Tests\Support\WpState;

if ( ! class_exists( 'WP_Error' ) ) {
	/**
	 * Minimal WordPress error object.
	 */
	class WP_Error {

		/**
		 * Error codes mapped to messages.
		 *
		 * @var array<string, array<int, string>>
		 */
		public $errors = array();

		/**
		 * Error data keyed by code.
		 *
		 * @var array<string, mixed>
		 */
		public $error_data = array();

		/**
		 * Constructor.
		 *
		 * @param string $code    Error code.
		 * @param string $message Error message.
		 * @param mixed  $data    Optional error data.
		 */
		public function __construct( $code = '', $message = '', $data = '' ) {
			if ( '' !== $code ) {
				$this->errors[ $code ][] = $message;
			}

			if ( '' !== $data ) {
				$this->error_data[ $code ] = $data;
			}
		}

		/**
		 * Get all error codes.
		 *
		 * @return array<int, string>
		 */
		public function get_error_codes() {
			return array_keys( $this->errors );
		}

		/**
		 * Get the first error code.
		 *
		 * @return string
		 */
		public function get_error_code() {
			$codes = $this->get_error_codes();
			return empty( $codes ) ? '' : $codes[0];
		}

		/**
		 * Get error messages for a code or all codes.
		 *
		 * @param string $code Optional error code.
		 * @return array<int, string>
		 */
		public function get_error_messages( $code = '' ) {
			if ( '' === $code ) {
				$all = array();
				foreach ( $this->errors as $messages ) {
					$all = array_merge( $all, $messages );
				}
				return $all;
			}

			return isset( $this->errors[ $code ] ) ? $this->errors[ $code ] : array();
		}

		/**
		 * Get the first error message.
		 *
		 * @param string $code Optional error code.
		 * @return string
		 */
		public function get_error_message( $code = '' ) {
			$code = '' === $code ? $this->get_error_code() : $code;
			$messages = $this->get_error_messages( $code );
			return isset( $messages[0] ) ? $messages[0] : '';
		}

		/**
		 * Get error data.
		 *
		 * @param string $code Optional error code.
		 * @return mixed
		 */
		public function get_error_data( $code = '' ) {
			$code = '' === $code ? $this->get_error_code() : $code;
			return isset( $this->error_data[ $code ] ) ? $this->error_data[ $code ] : null;
		}

		/**
		 * Whether any errors exist.
		 *
		 * @return bool
		 */
		public function has_errors() {
			return ! empty( $this->errors );
		}
	}
}

if ( ! function_exists( 'is_wp_error' ) ) {
	/**
	 * Check whether a value is a WP_Error.
	 *
	 * @param mixed $thing Value to check.
	 * @return bool
	 */
	function is_wp_error( $thing ) {
		return $thing instanceof WP_Error;
	}
}

if ( ! function_exists( '__' ) ) {
	/**
	 * Translate a string (identity by default in unit tests).
	 *
	 * @param string $text   Text to translate.
	 * @param string $domain Text domain.
	 * @return string
	 */
	function __( $text, $domain = 'default' ) {
		return apply_filters( 'gettext', $text, $text, $domain );
	}
}

if ( ! function_exists( 'add_action' ) ) {
	/**
	 * Register an action callback.
	 *
	 * @param string   $hook          Hook name.
	 * @param callable $callback      Callback.
	 * @param int      $priority      Priority.
	 * @param int      $accepted_args Accepted argument count.
	 * @return bool
	 */
	function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
		WpState::addHook( (string) $hook, $callback, (int) $priority, (int) $accepted_args );
		return true;
	}
}

if ( ! function_exists( 'add_filter' ) ) {
	/**
	 * Register a filter callback.
	 *
	 * @param string   $hook          Hook name.
	 * @param callable $callback      Callback.
	 * @param int      $priority      Priority.
	 * @param int      $accepted_args Accepted argument count.
	 * @return bool
	 */
	function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
		WpState::addHook( (string) $hook, $callback, (int) $priority, (int) $accepted_args );
		return true;
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	/**
	 * Filter a value through registered callbacks.
	 *
	 * @param string $hook  Hook name.
	 * @param mixed  $value Value to filter.
	 * @param mixed  ...$args Extra arguments.
	 * @return mixed
	 */
	function apply_filters( $hook, $value, ...$args ) {
		return WpState::applyFilters( (string) $hook, $value, ...$args );
	}
}

if ( ! function_exists( 'do_action' ) ) {
	/**
	 * Fire an action hook.
	 *
	 * @param string $hook Hook name.
	 * @param mixed  ...$args Hook arguments.
	 */
	function do_action( $hook, ...$args ) {
		WpState::doAction( (string) $hook, ...$args );
	}
}

if ( ! function_exists( 'add_shortcode' ) ) {
	/**
	 * Register a shortcode.
	 *
	 * @param string   $tag      Shortcode tag.
	 * @param callable $callback Callback.
	 */
	function add_shortcode( $tag, $callback ) {
		WpState::registerShortcode( (string) $tag, $callback );
	}
}

if ( ! function_exists( 'shortcode_parse_atts' ) ) {
	/**
	 * Parse shortcode attributes using WordPress's attribute regex.
	 *
	 * @param string $text Attribute string.
	 * @return array
	 */
	function shortcode_parse_atts( $text ) {
		$atts    = array();
		$pattern = '/([\w-]+)\s*=\s*"([^"]*)"(?:\s|$)|([\w-]+)\s*=\s*\'([^\']*)\'(?:\s|$)|([\w-]+)\s*=\s*([^\s\'"]+)(?:\s|$)|"([^"]*)"(?:\s|$)|\'([^\']*)\'(?:\s|$)|(\S+)(?:\s|$)/';
		$text    = preg_replace( "/[\x{00a0}\x{200b}]+/u", ' ', (string) $text );

		if ( preg_match_all( $pattern, $text, $match, PREG_SET_ORDER ) ) {
			foreach ( $match as $m ) {
				if ( ! empty( $m[1] ) ) {
					$atts[ strtolower( $m[1] ) ] = $m[2];
				} elseif ( ! empty( $m[3] ) ) {
					$atts[ strtolower( $m[3] ) ] = $m[4];
				} elseif ( ! empty( $m[5] ) ) {
					$atts[ strtolower( $m[5] ) ] = $m[6];
				} elseif ( isset( $m[7] ) && strlen( $m[7] ) ) {
					$atts[] = $m[7];
				} elseif ( isset( $m[8] ) && strlen( $m[8] ) ) {
					$atts[] = $m[8];
				} elseif ( isset( $m[9] ) ) {
					$atts[] = $m[9];
				}
			}
		}

		return $atts;
	}
}

if ( ! function_exists( 'shortcode_atts' ) ) {
	/**
	 * Combine supplied shortcode attributes with defaults.
	 *
	 * @param array  $pairs     Supported attributes and defaults.
	 * @param array  $atts      Supplied attributes.
	 * @param string $shortcode Optional shortcode name.
	 * @return array
	 */
	function shortcode_atts( $pairs, $atts, $shortcode = '' ) {
		$atts = (array) $atts;
		$out  = array();

		foreach ( $pairs as $name => $default ) {
			if ( array_key_exists( $name, $atts ) ) {
				$out[ $name ] = $atts[ $name ];
			} else {
				$out[ $name ] = $default;
			}
		}

		if ( $shortcode ) {
			$out = apply_filters( "shortcode_atts_{$shortcode}", $out, $pairs, $atts, $shortcode );
		}

		return $out;
	}
}

if ( ! function_exists( 'do_shortcode' ) ) {
	/**
	 * Expand registered shortcodes in content.
	 *
	 * @param string $content       Content.
	 * @param bool   $ignore_html   Whether to ignore HTML tags.
	 * @return string
	 */
	function do_shortcode( $content, $ignore_html = false ) {
		return WpState::doShortcode( (string) $content );
	}
}

if ( ! function_exists( 'get_transient' ) ) {
	/**
	 * Fetch a transient.
	 *
	 * @param string $transient Transient name.
	 * @return mixed
	 */
	function get_transient( $transient ) {
		return WpState::getTransient( (string) $transient );
	}
}

if ( ! function_exists( 'set_transient' ) ) {
	/**
	 * Store a transient.
	 *
	 * @param string $transient  Transient name.
	 * @param mixed  $value      Value.
	 * @param int    $expiration Expiration in seconds.
	 * @return bool
	 */
	function set_transient( $transient, $value, $expiration = 0 ) {
		WpState::setTransient( (string) $transient, $value, (int) $expiration );
		return true;
	}
}

if ( ! function_exists( 'delete_transient' ) ) {
	/**
	 * Delete a transient.
	 *
	 * @param string $transient Transient name.
	 * @return bool
	 */
	function delete_transient( $transient ) {
		WpState::deleteTransient( (string) $transient );
		return true;
	}
}

if ( ! function_exists( 'is_admin' ) ) {
	/**
	 * Whether the current request is an admin request.
	 *
	 * @return bool
	 */
	function is_admin() {
		return WpState::$isAdmin;
	}
}

if ( ! function_exists( 'plugin_dir_path' ) ) {
	/**
	 * Get the directory path of a plugin file with a trailing slash.
	 *
	 * @param string $file Plugin file path.
	 * @return string
	 */
	function plugin_dir_path( $file ) {
		return rtrim( dirname( (string) $file ), '/\\' ) . '/';
	}
}

if ( ! function_exists( 'wp_parse_url' ) ) {
	/**
	 * Parse a URL using WordPress's relative URL handling.
	 *
	 * @param string $url       URL to parse.
	 * @param int    $component PHP_URL_* component constant.
	 * @return mixed
	 */
	function wp_parse_url( $url, $component = -1 ) {
		$to_unset = array();
		$url      = (string) $url;

		if ( str_starts_with( $url, '//' ) ) {
			$to_unset[] = 'scheme';
			$url        = 'placeholder:' . $url;
		} elseif ( str_starts_with( $url, '/' ) ) {
			$to_unset[] = 'scheme';
			$to_unset[] = 'host';
			$url        = 'placeholder://placeholder' . $url;
		}

		$parts = parse_url( $url );
		if ( false === $parts ) {
			return $parts;
		}

		foreach ( $to_unset as $key ) {
			unset( $parts[ $key ] );
		}

		if ( -1 === $component ) {
			return $parts;
		}

		$map = array(
			PHP_URL_SCHEME   => 'scheme',
			PHP_URL_HOST     => 'host',
			PHP_URL_PORT     => 'port',
			PHP_URL_USER     => 'user',
			PHP_URL_PASS     => 'pass',
			PHP_URL_PATH     => 'path',
			PHP_URL_QUERY    => 'query',
			PHP_URL_FRAGMENT => 'fragment',
		);

		$key = isset( $map[ $component ] ) ? $map[ $component ] : false;
		return ( false !== $key && isset( $parts[ $key ] ) ) ? $parts[ $key ] : null;
	}
}

if ( ! function_exists( '_wpstub_kses_allowed_post_tags' ) ) {
	/**
	 * Allowed post HTML tags and their tag-specific attributes.
	 *
	 * @return array<string, array<string, bool>>
	 */
	function _wpstub_kses_allowed_post_tags() {
		$tags = array(
			'a'          => array(
				'href'     => true,
				'rel'      => true,
				'rev'      => true,
				'name'     => true,
				'target'   => true,
				'download' => true,
			),
			'abbr'       => array(),
			'acronym'    => array(),
			'address'    => array(),
			'area'       => array(
				'alt'    => true,
				'coords' => true,
				'href'   => true,
				'nohref' => true,
				'shape'  => true,
				'target' => true,
			),
			'article'    => array( 'align' => true ),
			'aside'      => array( 'align' => true ),
			'audio'      => array(
				'autoplay' => true,
				'controls' => true,
				'loop'     => true,
				'muted'    => true,
				'preload'  => true,
				'src'      => true,
			),
			'b'          => array(),
			'bdo'        => array(),
			'big'        => array(),
			'blockquote' => array( 'cite' => true ),
			'br'         => array(),
			'button'     => array(
				'disabled' => true,
				'name'     => true,
				'type'     => true,
				'value'    => true,
			),
			'caption'    => array( 'align' => true ),
			'cite'       => array(),
			'code'       => array(),
			'col'        => array(
				'align'   => true,
				'char'    => true,
				'charoff' => true,
				'span'    => true,
				'valign'  => true,
				'width'   => true,
			),
			'colgroup'   => array(
				'align'   => true,
				'char'    => true,
				'charoff' => true,
				'span'    => true,
				'valign'  => true,
				'width'   => true,
			),
			'dd'         => array(),
			'del'        => array( 'datetime' => true ),
			'details'    => array(
				'align' => true,
				'open'  => true,
			),
			'dfn'        => array(),
			'div'        => array( 'align' => true ),
			'dl'         => array(),
			'dt'         => array(),
			'em'         => array(),
			'fieldset'   => array(),
			'figcaption' => array( 'align' => true ),
			'figure'     => array( 'align' => true ),
			'font'       => array(
				'color' => true,
				'face'  => true,
				'size'  => true,
			),
			'footer'     => array( 'align' => true ),
			'h1'         => array( 'align' => true ),
			'h2'         => array( 'align' => true ),
			'h3'         => array( 'align' => true ),
			'h4'         => array( 'align' => true ),
			'h5'         => array( 'align' => true ),
			'h6'         => array( 'align' => true ),
			'header'     => array( 'align' => true ),
			'hgroup'     => array( 'align' => true ),
			'hr'         => array(
				'align'   => true,
				'noshade' => true,
				'size'    => true,
				'width'   => true,
			),
			'i'          => array(),
			'img'        => array(
				'alt'      => true,
				'align'    => true,
				'border'   => true,
				'decoding' => true,
				'height'   => true,
				'hspace'   => true,
				'loading'  => true,
				'longdesc' => true,
				'sizes'    => true,
				'src'      => true,
				'srcset'   => true,
				'usemap'   => true,
				'vspace'   => true,
				'width'    => true,
			),
			'ins'        => array(
				'datetime' => true,
				'cite'     => true,
			),
			'kbd'        => array(),
			'label'      => array( 'for' => true ),
			'legend'     => array( 'align' => true ),
			'li'         => array(
				'align' => true,
				'value' => true,
			),
			'main'       => array( 'align' => true ),
			'map'        => array( 'name' => true ),
			'mark'       => array(),
			'menu'       => array( 'type' => true ),
			'nav'        => array( 'align' => true ),
			'ol'         => array(
				'start'    => true,
				'type'     => true,
				'reversed' => true,
			),
			'p'          => array( 'align' => true ),
			'pre'        => array( 'width' => true ),
			'q'          => array( 'cite' => true ),
			's'          => array(),
			'samp'       => array(),
			'section'    => array( 'align' => true ),
			'small'      => array(),
			'span'       => array( 'align' => true ),
			'strike'     => array(),
			'strong'     => array(),
			'sub'        => array(),
			'summary'    => array( 'align' => true ),
			'sup'        => array(),
			'table'      => array(
				'align'       => true,
				'bgcolor'     => true,
				'border'      => true,
				'cellpadding' => true,
				'cellspacing' => true,
				'rules'       => true,
				'summary'     => true,
				'width'       => true,
			),
			'tbody'      => array(
				'align'   => true,
				'char'    => true,
				'charoff' => true,
				'valign'  => true,
			),
			'td'         => array(
				'abbr'    => true,
				'align'   => true,
				'axis'    => true,
				'bgcolor' => true,
				'char'    => true,
				'charoff' => true,
				'colspan' => true,
				'headers' => true,
				'height'  => true,
				'nowrap'  => true,
				'rowspan' => true,
				'scope'   => true,
				'valign'  => true,
				'width'   => true,
			),
			'textarea'   => array(
				'cols'     => true,
				'rows'     => true,
				'disabled' => true,
				'name'     => true,
				'readonly' => true,
			),
			'tfoot'      => array(
				'align'   => true,
				'char'    => true,
				'charoff' => true,
				'valign'  => true,
			),
			'th'         => array(
				'abbr'    => true,
				'align'   => true,
				'axis'    => true,
				'bgcolor' => true,
				'char'    => true,
				'charoff' => true,
				'colspan' => true,
				'headers' => true,
				'height'  => true,
				'nowrap'  => true,
				'rowspan' => true,
				'scope'   => true,
				'valign'  => true,
				'width'   => true,
			),
			'thead'      => array(
				'align'   => true,
				'char'    => true,
				'charoff' => true,
				'valign'  => true,
			),
			'title'      => array(),
			'tr'         => array(
				'align'   => true,
				'bgcolor' => true,
				'char'    => true,
				'charoff' => true,
				'valign'  => true,
			),
			'track'      => array(
				'default' => true,
				'kind'    => true,
				'label'   => true,
				'src'     => true,
				'srclang' => true,
			),
			'tt'         => array(),
			'u'          => array(),
			'ul'         => array( 'type' => true ),
			'var'        => array(),
			'video'      => array(
				'autoplay'    => true,
				'controls'    => true,
				'height'      => true,
				'loop'        => true,
				'muted'       => true,
				'playsinline' => true,
				'poster'      => true,
				'preload'     => true,
				'src'         => true,
				'width'       => true,
			),
		);

		$global = array(
			'aria-controls'    => true,
			'aria-current'     => true,
			'aria-describedby' => true,
			'aria-details'     => true,
			'aria-expanded'    => true,
			'aria-hidden'      => true,
			'aria-label'       => true,
			'aria-labelledby'  => true,
			'aria-live'        => true,
			'class'            => true,
			'data-*'           => true,
			'dir'              => true,
			'hidden'           => true,
			'id'               => true,
			'lang'             => true,
			'role'             => true,
			'style'            => true,
			'title'            => true,
			'xml:lang'         => true,
		);

		foreach ( $tags as $tag => $attributes ) {
			$tags[ $tag ] = array_merge( $attributes, $global );
		}

		return $tags;
	}
}

if ( ! function_exists( '_wpstub_kses_bad_protocol' ) ) {
	/**
	 * Remove a disallowed URL protocol at the start of a string.
	 *
	 * @param string     $content           Content to check.
	 * @param array|null $allowed_protocols Allowed protocols.
	 * @return string
	 */
	function _wpstub_kses_bad_protocol( $content, $allowed_protocols = null ) {
		if ( ! is_array( $allowed_protocols ) ) {
			$allowed_protocols = wp_allowed_protocols();
		}

		$content = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $content );

		if (
			( str_starts_with( $content, 'https://' ) && in_array( 'https', $allowed_protocols, true ) ) ||
			( str_starts_with( $content, 'http://' ) && in_array( 'http', $allowed_protocols, true ) )
		) {
			return $content;
		}

		$iterations = 0;
		do {
			$original = $content;
			$content  = _wpstub_kses_bad_protocol_once( $content, $allowed_protocols );
		} while ( $original !== $content && ++$iterations < 6 );

		if ( $original !== $content ) {
			return '';
		}

		return $content;
	}
}

if ( ! function_exists( '_wpstub_kses_bad_protocol_once' ) ) {
	/**
	 * Single pass of bad-protocol stripping.
	 *
	 * @param string $content           Content to check.
	 * @param array  $allowed_protocols Allowed protocols.
	 * @return string
	 */
	function _wpstub_kses_bad_protocol_once( $content, $allowed_protocols ) {
		$normalised = preg_replace( '/(&#0*58(?![;0-9])|&#x0*3a(?![;a-z0-9]))/i', '$1;', (string) $content );
		$parts      = preg_split( '/:|&#0*58;|&#x0*3a;|&colon;/i', $normalised, 2 );

		if ( ! isset( $parts[1] ) || preg_match( '%/\?%', $parts[0] ) ) {
			return $content;
		}

		$rest   = trim( $parts[1] );
		$scheme = html_entity_decode( $parts[0], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$scheme = preg_replace( '/\s/', '', $scheme );
		$scheme = strtolower( (string) $scheme );

		foreach ( $allowed_protocols as $allowed ) {
			if ( strtolower( (string) $allowed ) === $scheme ) {
				return $scheme . ':' . $rest;
			}
		}

		return $rest;
	}
}

if ( ! function_exists( '_wpstub_kses_sanitise_style' ) ) {
	/**
	 * Sanitize a simple inline style declaration.
	 *
	 * @param string $css Style attribute value.
	 * @return string
	 */
	function _wpstub_kses_sanitise_style( $css ) {
		$allowed_properties = array(
			'background',
			'background-color',
			'border',
			'border-bottom',
			'border-color',
			'border-left',
			'border-radius',
			'border-right',
			'border-style',
			'border-top',
			'border-width',
			'clear',
			'color',
			'cursor',
			'display',
			'float',
			'font',
			'font-family',
			'font-size',
			'font-style',
			'font-weight',
			'height',
			'line-height',
			'list-style-type',
			'margin',
			'margin-bottom',
			'margin-left',
			'margin-right',
			'margin-top',
			'max-height',
			'max-width',
			'min-height',
			'min-width',
			'opacity',
			'overflow',
			'padding',
			'padding-bottom',
			'padding-left',
			'padding-right',
			'padding-top',
			'position',
			'text-align',
			'text-decoration',
			'text-indent',
			'text-transform',
			'vertical-align',
			'white-space',
			'width',
			'z-index',
		);

		$clean = array();
		foreach ( explode( ';', (string) $css ) as $item ) {
			$item = trim( str_replace( array( "\r", "\n", "\t" ), '', $item ) );
			if ( '' === $item || false === strpos( $item, ':' ) ) {
				continue;
			}

			if ( preg_match( '/[\\\\&{}=]|\\/\\*|expression|javascript:/i', $item ) ) {
				continue;
			}

			$property = strtolower( trim( substr( $item, 0, strpos( $item, ':' ) ) ) );
			if ( ! in_array( $property, $allowed_properties, true ) ) {
				continue;
			}

			$clean[] = $item;
		}

		return implode( ';', $clean );
	}
}

if ( ! function_exists( '_wpstub_kses_sanitise_tag' ) ) {
	/**
	 * Sanitize one HTML tag token.
	 *
	 * @param string $token          Tag token.
	 * @param array  $allowed_tags   Allowed tags and attributes.
	 * @return string
	 */
	function _wpstub_kses_sanitise_tag( $token, $allowed_tags ) {
		if ( str_starts_with( $token, '</' ) ) {
			if ( ! preg_match( '/^<\s*\/\s*([a-zA-Z][a-zA-Z0-9-]*)\s*>$/', $token, $match ) ) {
				return '';
			}
			return isset( $allowed_tags[ strtolower( $match[1] ) ] ) ? '</' . $match[1] . '>' : '';
		}

		$inner = ltrim( substr( $token, 1, -1 ) );
		if ( ! preg_match( '/^([a-zA-Z][a-zA-Z0-9-]*)(.*)$/s', $inner, $match ) ) {
			return '';
		}

		$name = $match[1];
		$rest = $match[2];
		$key  = strtolower( $name );
		if ( ! isset( $allowed_tags[ $key ] ) ) {
			return '';
		}

		$xhtml_slash = '';
		if ( preg_match( '%\s*/\s*$%', $rest, $slash_match ) ) {
			$xhtml_slash = ' /';
			$rest        = substr( $rest, 0, -strlen( $slash_match[0] ) );
		}

		$uris = array(
			'action',
			'background',
			'cite',
			'classid',
			'codebase',
			'data',
			'formaction',
			'href',
			'icon',
			'longdesc',
			'manifest',
			'poster',
			'profile',
			'src',
			'usemap',
		);

		$attributes = '';
		$seen       = array();
		$matched    = preg_match_all(
			'/\s+([a-zA-Z_:][a-zA-Z0-9_:.-]*)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+)))?/s',
			$rest,
			$attribute_matches,
			PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL
		);

		if ( $matched ) {
			foreach ( $attribute_matches as $attr ) {
				$attr_name  = (string) $attr[1];
				$attr_lower = strtolower( $attr_name );

				if ( isset( $seen[ $attr_lower ] ) ) {
					continue;
				}

				$allowed_attr = isset( $allowed_tags[ $key ][ $attr_lower ] );
				if ( ! $allowed_attr && str_starts_with( $attr_lower, 'data-' ) && preg_match( '/^data-[a-z0-9_-]+$/', $attr_lower ) ) {
					$allowed_attr = true;
				}

				if ( ! $allowed_attr ) {
					continue;
				}

				$has_value = false;
				$value     = '';
				$quote     = '"';
				if ( null !== $attr[2] ) {
					$has_value = true;
					$value     = (string) $attr[2];
					$quote     = '"';
				} elseif ( null !== $attr[3] ) {
					$has_value = true;
					$value     = (string) $attr[3];
					$quote     = "'";
				} elseif ( null !== $attr[4] ) {
					$has_value = true;
					$value     = (string) $attr[4];
					$quote     = '"';
				}

				if ( 'style' === $attr_lower ) {
					if ( ! $has_value ) {
						continue;
					}
					$value = _wpstub_kses_sanitise_style( $value );
					if ( '' === $value ) {
						continue;
					}
				}

				if ( $has_value && in_array( $attr_lower, $uris, true ) ) {
					$value = _wpstub_kses_bad_protocol( $value );
				}

				$value = str_replace( array( '<', '>' ), '', $value );
				$seen[ $attr_lower ] = true;

				$attributes .= ' ' . $attr_name;
				if ( $has_value ) {
					$attributes .= '=' . $quote . $value . $quote;
				}
			}
		}

		return '<' . $name . $attributes . $xhtml_slash . '>';
	}
}

if ( ! function_exists( '_wpstub_kses' ) ) {
	/**
	 * Filter HTML using the allowed post tag set.
	 *
	 * @param string $content Content to filter.
	 * @return string
	 */
	function _wpstub_kses( $content ) {
		if ( ! is_scalar( $content ) ) {
			return '';
		}

		$content      = (string) $content;
		$allowed_tags = _wpstub_kses_allowed_post_tags();
		$tokens       = preg_split( '/(<!--.*?-->|<\/?[a-zA-Z][^>]*>)/s', $content, -1, PREG_SPLIT_DELIM_CAPTURE );
		if ( false === $tokens ) {
			return $content;
		}

		$output = '';
		foreach ( $tokens as $token ) {
			if ( '' === $token ) {
				continue;
			}

			if ( str_starts_with( $token, '<!--' ) ) {
				$output .= $token;
			} elseif ( '<' === $token[0] && preg_match( '/^<\/?[a-zA-Z]/', $token ) ) {
				$output .= _wpstub_kses_sanitise_tag( $token, $allowed_tags );
			} else {
				$output .= $token;
			}
		}

		return $output;
	}
}

if ( ! function_exists( 'wp_kses_post' ) ) {
	/**
	 * Sanitize content for allowed post HTML.
	 *
	 * @param string $data Content to sanitise.
	 * @return string
	 */
	function wp_kses_post( $data ) {
		return _wpstub_kses( $data );
	}
}

if ( ! function_exists( 'esc_html' ) ) {
	/**
	 * Escape text for HTML output.
	 *
	 * @param string $text Text to escape.
	 * @return string
	 */
	function esc_html( $text ) {
		$safe_text = htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8', false );
		return apply_filters( 'esc_html', $safe_text, $text );
	}
}

if ( ! function_exists( 'esc_attr' ) ) {
	/**
	 * Escape text for an HTML attribute.
	 *
	 * @param string $text Text to escape.
	 * @return string
	 */
	function esc_attr( $text ) {
		$safe_text = htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8', false );
		return apply_filters( 'attribute_escape', $safe_text, $text );
	}
}

if ( ! function_exists( 'esc_url' ) ) {
	/**
	 * Sanitize and escape a URL for display.
	 *
	 * @param string     $url       URL.
	 * @param array|null $protocols Allowed protocols.
	 * @param string     $context   Display context.
	 * @return string
	 */
	function esc_url( $url, $protocols = null, $context = 'display' ) {
		$original_url = $url;

		if ( '' === $url || null === $url ) {
			return '';
		}

		$url = str_replace( ' ', '%20', ltrim( (string) $url ) );
		$url = preg_replace( '|[^a-z0-9-~+_.?#=!&;,/:%@$\|*\'()\[\]\\x80-\\xff]|i', '', $url );
		if ( '' === $url ) {
			return $url;
		}

		if ( 0 !== stripos( $url, 'mailto:' ) ) {
			$url = str_replace( array( '%0d', '%0a', '%0D', '%0A' ), '', $url );
		}

		$url = str_replace( ';//', '://', $url );
		if (
			! str_contains( $url, ':' ) &&
			! in_array( $url[0], array( '/', '#', '?' ), true ) &&
			! preg_match( '/^[a-z0-9-]+?\.php/i', $url )
		) {
			$url = 'http://' . $url;
		}

		if ( 'display' === $context ) {
			$url = preg_replace( '/&(?!#?[a-z0-9]+;)/i', '&amp;', $url );
			$url = str_replace( '&amp;', '&#038;', $url );
			$url = str_replace( "'", '&#039;', $url );
		}

		if ( str_contains( $url, '[' ) || str_contains( $url, ']' ) ) {
			$parsed = wp_parse_url( $url );
			$front  = '';
			if ( isset( $parsed['scheme'] ) ) {
				$front .= $parsed['scheme'] . '://';
			} elseif ( '/' === $url[0] ) {
				$front .= '//';
			}
			if ( isset( $parsed['user'] ) ) {
				$front .= $parsed['user'];
			}
			if ( isset( $parsed['pass'] ) ) {
				$front .= ':' . $parsed['pass'];
			}
			if ( isset( $parsed['user'] ) || isset( $parsed['pass'] ) ) {
				$front .= '@';
			}
			if ( isset( $parsed['host'] ) ) {
				$front .= $parsed['host'];
			}
			if ( isset( $parsed['port'] ) ) {
				$front .= ':' . $parsed['port'];
			}
			$end_dirty = str_replace( $front, '', $url );
			$end_clean = str_replace( array( '[', ']' ), array( '%5B', '%5D' ), $end_dirty );
			$url       = str_replace( $end_dirty, $end_clean, $url );
		}

		if ( '/' === $url[0] ) {
			$good_protocol_url = $url;
		} else {
			if ( ! is_array( $protocols ) ) {
				$protocols = wp_allowed_protocols();
			}
			$good_protocol_url = _wpstub_kses_bad_protocol( $url, $protocols );
			if ( strtolower( $good_protocol_url ) !== strtolower( $url ) ) {
				return '';
			}
		}

		return apply_filters( 'clean_url', $good_protocol_url, $original_url, $context );
	}
}

if ( ! function_exists( 'wp_allowed_protocols' ) ) {
	/**
	 * Return the default allowed URL protocols.
	 *
	 * @return array<int, string>
	 */
	function wp_allowed_protocols() {
		$protocols = array( 'http', 'https', 'ftp', 'ftps', 'mailto', 'news', 'irc', 'irc6', 'ircs', 'gopher', 'nntp', 'feed', 'telnet', 'mms', 'rtsp', 'sms', 'svn', 'tel', 'fax', 'xmpp', 'webcal', 'urn' );
		return array_unique( (array) apply_filters( 'kses_allowed_protocols', $protocols ) );
	}
}

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	/**
	 * Remove HTML tags and script/style contents.
	 *
	 * @param mixed $text          Text to strip.
	 * @param bool  $remove_breaks Whether to collapse whitespace.
	 * @return string
	 */
	function wp_strip_all_tags( $text, $remove_breaks = false ) {
		if ( null === $text ) {
			return '';
		}
		if ( ! is_scalar( $text ) ) {
			return '';
		}

		$text = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $text );
		$text = strip_tags( (string) $text );

		if ( $remove_breaks ) {
			$text = preg_replace( '/[\r\n\t ]+/', ' ', $text );
		}

		return trim( (string) $text );
	}
}

if ( ! function_exists( 'wp_safe_remote_get' ) ) {
	/**
	 * Perform a safe GET request through the stub router.
	 *
	 * @param string $url  URL.
	 * @param array  $args Request arguments.
	 * @return array|WP_Error
	 */
	function wp_safe_remote_get( $url, $args = array() ) {
		return WpState::requestHttp( 'GET', (string) $url, (array) $args, true );
	}
}

if ( ! function_exists( 'wp_safe_remote_head' ) ) {
	/**
	 * Perform a safe HEAD request through the stub router.
	 *
	 * @param string $url  URL.
	 * @param array  $args Request arguments.
	 * @return array|WP_Error
	 */
	function wp_safe_remote_head( $url, $args = array() ) {
		return WpState::requestHttp( 'HEAD', (string) $url, (array) $args, true );
	}
}

if ( ! function_exists( 'wp_remote_get' ) ) {
	/**
	 * Perform a GET request through the stub router.
	 *
	 * @param string $url  URL.
	 * @param array  $args Request arguments.
	 * @return array|WP_Error
	 */
	function wp_remote_get( $url, $args = array() ) {
		return WpState::requestHttp( 'GET', (string) $url, (array) $args, false );
	}
}

if ( ! function_exists( 'wp_remote_head' ) ) {
	/**
	 * Perform a HEAD request through the stub router.
	 *
	 * @param string $url  URL.
	 * @param array  $args Request arguments.
	 * @return array|WP_Error
	 */
	function wp_remote_head( $url, $args = array() ) {
		return WpState::requestHttp( 'HEAD', (string) $url, (array) $args, false );
	}
}

if ( ! function_exists( 'wp_remote_retrieve_response_code' ) ) {
	/**
	 * Retrieve the HTTP response code.
	 *
	 * @param array|WP_Error $response Response.
	 * @return string|int
	 */
	function wp_remote_retrieve_response_code( $response ) {
		if ( is_wp_error( $response ) || ! isset( $response['response'] ) || ! is_array( $response['response'] ) ) {
			return '';
		}

		return isset( $response['response']['code'] ) ? $response['response']['code'] : '';
	}
}

if ( ! function_exists( 'wp_remote_retrieve_response_message' ) ) {
	/**
	 * Retrieve the HTTP response message.
	 *
	 * @param array|WP_Error $response Response.
	 * @return string
	 */
	function wp_remote_retrieve_response_message( $response ) {
		if ( is_wp_error( $response ) || ! isset( $response['response'] ) || ! is_array( $response['response'] ) ) {
			return '';
		}

		return isset( $response['response']['message'] ) ? $response['response']['message'] : '';
	}
}

if ( ! function_exists( 'wp_remote_retrieve_body' ) ) {
	/**
	 * Retrieve the HTTP response body.
	 *
	 * @param array|WP_Error $response Response.
	 * @return string
	 */
	function wp_remote_retrieve_body( $response ) {
		if ( is_wp_error( $response ) || ! isset( $response['body'] ) ) {
			return '';
		}

		return $response['body'];
	}
}

if ( ! function_exists( 'wp_remote_retrieve_headers' ) ) {
	/**
	 * Retrieve the HTTP response headers.
	 *
	 * @param array|WP_Error $response Response.
	 * @return array
	 */
	function wp_remote_retrieve_headers( $response ) {
		if ( is_wp_error( $response ) || ! isset( $response['headers'] ) ) {
			return array();
		}

		return $response['headers'];
	}
}

if ( ! function_exists( 'wp_http_validate_url' ) ) {
	/**
	 * Validate a URL for safe HTTP requests.
	 *
	 * @param string $url URL to validate.
	 * @return string|false
	 */
	function wp_http_validate_url( $url ) {
		return WpState::validateUrl( $url ) ? $url : false;
	}
}

if ( ! function_exists( 'acr_start' ) ) {
	/**
	 * Test double for the Content Reveal start function.
	 *
	 * @param string $heading Heading markup.
	 * @param string $title   Section title.
	 * @param string $state   Initial state.
	 * @param string $scr_url Screenshot URL.
	 * @param string $scr_ext Screenshot extension.
	 * @return string
	 */
	function acr_start( $heading = '', $title = '', $state = '', $scr_url = '', $scr_ext = '' ) {
		WpState::$contentRevealCalls[] = array(
			'function' => 'acr_start',
			'args'     => array( $heading, $title, $state, $scr_url, $scr_ext ),
		);

		return '<div class="acr-stub-start" data-heading="' . esc_attr( $heading ) . '" data-title="' . esc_attr( $title ) . '" data-state="' . esc_attr( $state ) . '" data-scr-url="' . esc_attr( $scr_url ) . '" data-scr-ext="' . esc_attr( $scr_ext ) . '"></div>';
	}
}

if ( ! function_exists( 'acr_end' ) ) {
	/**
	 * Test double for the Content Reveal end function.
	 *
	 * @return string
	 */
	function acr_end() {
		WpState::$contentRevealCalls[] = array(
			'function' => 'acr_end',
			'args'     => array(),
		);

		return '<div class="acr-stub-end"></div>';
	}
}
