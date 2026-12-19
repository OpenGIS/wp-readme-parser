<?php
/**
 * README shortcode output renderer.
 *
 * @package wp-readme-parser
 */

namespace WpReadmeParser\Readme;

defined( 'ABSPATH' ) || exit;

/**
 * Renders README content into the notepad wrapper.
 */
class Renderer {

	/**
	 * Render the readme shortcode output.
	 *
	 * @param array|string $paras   Shortcode attributes.
	 * @param string       $content README name or URL.
	 * @return string Rendered output or error markup.
	 */
	public static function render( $paras = '', $content = '' ) {

		// Extract parameters.
		$atts = shortcode_atts(
			array(
				'assets'   => '',
				// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- Shortcode attribute, not a query argument.
				'exclude'  => '',
				'ext'      => '',
				'hide'     => '',
				'include'  => '',
				'scr_url'  => '',
				'scr_ext'  => '',
				'target'   => '_blank',
				'nofollow' => '',
				'ignore'   => '',
				'cache'    => '60',
				'version'  => '',
				'mirror'   => '',
				'links'    => 'bottom',
				'name'     => '',
			),
			$paras
		);

		$assets   = $atts['assets'];
		$exclude  = $atts['exclude'];
		$ext      = $atts['ext'];
		$hide     = $atts['hide'];
		$include  = $atts['include'];
		$scrURL   = $atts['scr_url'];
		$scrExt   = $atts['scr_ext'];
		$target   = $atts['target'];
		$nofollow = $atts['nofollow'];
		$ignore   = $atts['ignore'];
		$cache    = $atts['cache'];
		$version  = $atts['version'];
		$mirror   = $atts['mirror'];
		$links    = $atts['links'];
		$name     = $atts['name'];

		// Get cached output.
		$result   = false;
		$cacheKey = '';
		if ( is_numeric( $cache ) ) {
			$cacheKey = CacheKey::readme( $atts, $content );
			$result   = get_transient( $cacheKey );
		}

		if ( ! $result ) {

			// Set parameter values.
			$pluginURL = $content;

			$exclude = strtolower( $exclude );
			$include = strtolower( $include );
			$hide    = strtolower( $hide );
			$links   = strtolower( $links );

			$ignore = Sections::getList( $ignore, ',,' );
			$mirror = Sections::getList( $mirror, ',,' );

			if ( 'yes' == strtolower( $assets ) ) {
				$assets = true;
			} else {
				$assets = false;
			}
			if ( '' == $ext ) {
				$ext = 'png';
			} else {
				$ext = strtolower( $ext );
			}

			// Work out in advance whether links should be shown.
			$showLinks = false;
			if ( '' != $include ) {
				if ( Sections::isExcluded( 'links', $include ) ) {
					$showLinks = true;
				}
			} elseif ( ! Sections::isExcluded( 'links', $exclude ) ) {
				$showLinks = true;
			}

			// Ensure EXCLUDE and INCLUDE parameters are not both included.
			if ( ( '' != $exclude ) && ( '' != $include ) ) {
				return ErrorReporter::report( __( 'INCLUDE and EXCLUDE parameters cannot both be specified', 'wp-readme-parser' ), 'Plugin README Parser', false );
			}

			// Work out filename and fetch the contents.
			$fileData = Fetcher::getReadme( $pluginURL, $version );

			// Ensure the file is valid.
			if ( false !== $fileData ) {

				if ( isset( $fileData['name'] ) ) {
					$pluginName = $fileData['name'];
				} else {
					$pluginName = '';
				}

				// Split file into array based on CRLF.
				$fileArray = preg_split( "/((\r(?!\n))|((?<!\r)\n)|(\r\n))/", $fileData['file'] );

				// Set initial variables.
				$section       = '';
				$prevSection   = '';
				$lastLineBlank = true;
				$divWritten    = false;
				$screenshot    = 1;
				$code          = false;
				$crlf          = "\r\n";
				$fileCombined  = '';
				$download      = '';
				$pluginTitle   = '';
				$screenshotURL = '';

				// Count the number of lines and read through the array.
				$count = count( $fileArray );
				for ( $i = 0; $i < $count; $i++ ) {
					$addToOutput = true;

					// Remove non-visible character from input - various characters can sneak into
					// text files and this can affect output.
					$fileArray[ $i ] = rtrim( ltrim( ltrim( $fileArray[ $i ], "\x80..\xFF" ), "\x00..\x1F" ) );

					// If the line begins with equal signs, replace with the standard hash equivalent.
					if ( '=== ' == substr( $fileArray[ $i ], 0, 4 ) ) {
						$fileArray[ $i ] = str_replace( '===', '#', $fileArray[ $i ] );
						$section         = Sections::getSectionName( $fileArray[ $i ], 1 );
					} elseif ( '== ' == substr( $fileArray[ $i ], 0, 3 ) ) {
						$fileArray[ $i ] = str_replace( '==', '##', $fileArray[ $i ] );
						$section         = Sections::getSectionName( $fileArray[ $i ], 2 );
					} elseif ( '= ' == substr( $fileArray[ $i ], 0, 2 ) ) {
						$fileArray[ $i ] = str_replace( '=', '###', $fileArray[ $i ] );
					}

					// If an asterisk is used for a list, but it doesn't have a space after it, add one!
					// This only works if no other asterisks appear in the line.
					if ( ( '*' == substr( $fileArray[ $i ], 0, 1 ) ) && ( ' ' != substr( $fileArray[ $i ], 0, 2 ) ) && ( false === strpos( $fileArray[ $i ], '*', 1 ) ) ) {
						$fileArray[ $i ] = '* ' . substr( $fileArray[ $i ], 1 );
					}

					// Track current section. If very top, make it "head" and save as plugin name.
					if ( ( $section != $prevSection ) && ( '' == $prevSection ) ) {

						// If a plugin name was not specified attempt to use the name parameter. If that's not set, assume
						// it's the one in the README header.
						if ( '' == $pluginName ) {
							if ( '' == $name ) {
								$pluginName = str_replace( ' ', '-', strtolower( $section ) );
							} else {
								$pluginName = $name;
							}
						}

						$pluginTitle = $section;
						$addToOutput = false;
						$section     = 'head';
					}

					if ( '' != $include ) {

						// Is this an included section?
						if ( Sections::isExcluded( $section, $include ) ) {
							if ( $section != $prevSection ) {
								if ( $divWritten ) {
									$fileCombined .= '</div>' . $crlf;
								}
								$fileCombined .= $crlf . '<div markdown="1" class="np-' . htmlspecialchars( str_replace( ' ', '-', strtolower( $section ) ) ) . '">' . $crlf;
								$divWritten    = true;
							}
						} else {
							$addToOutput = false;
						}
					} elseif ( Sections::isExcluded( $section, $exclude ) ) {

						// Is this an excluded section?
						$addToOutput = false;
					} elseif ( $section != $prevSection ) {
						if ( $divWritten ) {
							$fileCombined .= '</div>' . $crlf;
						}
						$fileCombined .= $crlf . '<div markdown="1" class="np-' . htmlspecialchars( str_replace( ' ', '-', strtolower( $section ) ) ) . '">' . $crlf;
						$divWritten    = true;
					}

					// Is it an excluded line?
					if ( $addToOutput ) {
						$excludeLoop = 1;
						while ( $excludeLoop <= $ignore[0] ) {
							if ( false !== strpos( $fileArray[ $i ], $ignore[ $excludeLoop ], 0 ) ) {
								$addToOutput = false;
							}
							++$excludeLoop;
						}
					}

					if ( ( strtolower( $section ) == $links ) && ( $section != $prevSection ) ) {
						if ( $showLinks ) {
							$fileArray[ $i ] = Links::display( $download, $target, $nofollow, $version, $mirror, $pluginName ) . $fileArray[ $i ];
						}
					}

					$prevSection = $section;

					// Get version, download and screenshot details.
					if ( 'Stable tag:' == substr( $fileArray[ $i ], 0, 11 ) ) {
						$version = substr( $fileArray[ $i ], 12 );

						$download = 'http://downloads.wordpress.org/plugin/' . $pluginName . '.' . $version . '.zip';

						if ( $assets ) {
							$screenshotURL = 'http://plugins.svn.wordpress.org/' . $pluginName . '/assets/';
						} elseif ( 'trunk' == strtolower( $version ) ) {
							$screenshotURL = 'http://plugins.svn.wordpress.org/' . $pluginName . '/trunk/assets/';
						} else {
							$screenshotURL = 'http://plugins.svn.wordpress.org/' . $pluginName . '/tags/' . $version . '/assets/';
						}
					}

					if ( $addToOutput ) {

						// Process meta data from top.
						if (
							( 'Contributors:' == substr( $fileArray[ $i ], 0, 13 ) ) ||
							( 'Donate link:' == substr( $fileArray[ $i ], 0, 12 ) ) ||
							( 'Tags:' == substr( $fileArray[ $i ], 0, 5 ) ) ||
							( 'Requires at least:' == substr( $fileArray[ $i ], 0, 18 ) ) ||
							( 'Tested up to:' == substr( $fileArray[ $i ], 0, 13 ) ) ||
							( 'Stable tag:' == substr( $fileArray[ $i ], 0, 11 ) ) ||
							( 'License URI:' == substr( $fileArray[ $i ], 0, 12 ) ) ||
							( 'License:' == substr( $fileArray[ $i ], 0, 8 ) ) ||
							( 'Requires PHP:' == substr( $fileArray[ $i ], 0, 13 ) )
						) {

							// If we are excluding the meta section, don't add it to the output.
							if ( Sections::isExcluded( 'meta', $exclude ) ) {
								$addToOutput = false;
							}

							if ( ( 'Requires at least:' == substr( $fileArray[ $i ], 0, 18 ) ) && ( Sections::isExcluded( 'requires', $exclude ) ) ) {
								$addToOutput = false;
							}

							if ( ( 'Tested up to:' == substr( $fileArray[ $i ], 0, 13 ) ) && ( Sections::isExcluded( 'tested', $exclude ) ) ) {
								$addToOutput = false;
							}

							// Show contributors and tags using links to WordPress pages.
							if ( 'Contributors:' == substr( $fileArray[ $i ], 0, 13 ) ) {
								if ( Sections::isExcluded( 'contributors', $exclude ) ) {
									$addToOutput = false;
								} else {
									$fileArray[ $i ] = substr( $fileArray[ $i ], 0, 14 ) . Links::stripList( substr( $fileArray[ $i ], 14 ), 'c', $target, $nofollow );
								}
							}
							if ( 'Tags:' == substr( $fileArray[ $i ], 0, 5 ) ) {
								if ( Sections::isExcluded( 'tags', $exclude ) ) {
									$addToOutput = false;
								} else {
									$fileArray[ $i ] = substr( $fileArray[ $i ], 0, 6 ) . Links::stripList( substr( $fileArray[ $i ], 6 ), 't', $target, $nofollow );
								}
							}

							// If displaying the donation link, convert it to a hyperlink.
							if ( 'Donate link:' == substr( $fileArray[ $i ], 0, 12 ) ) {
								if ( Sections::isExcluded( 'donate', $exclude ) ) {
									$addToOutput = false;
								} else {
									$text            = substr( $fileArray[ $i ], 13 );
									$fileArray[ $i ] = substr( $fileArray[ $i ], 0, 13 ) . '<a href="' . esc_url( $text ) . '">' . esc_html( $text ) . '</a>';
								}
							}

							// If displaying the licence URL, convert it to a hyperlink.
							if ( 'License URI:' == substr( $fileArray[ $i ], 0, 12 ) ) {
								if ( Sections::isExcluded( 'license uri', $exclude ) ) {
									$addToOutput = false;
								} else {
									$text            = substr( $fileArray[ $i ], 13 );
									$fileArray[ $i ] = substr( $fileArray[ $i ], 0, 13 ) . '<a href="' . esc_url( $text ) . '">' . esc_html( $text ) . '</a>';
								}
							}

							// If displaying the latest version, link to download.
							if ( 'Stable tag:' == substr( $fileArray[ $i ], 0, 11 ) ) {
								if ( Sections::isExcluded( 'stable', $exclude ) ) {
									$addToOutput = false;
								} else {
									$fileArray[ $i ] = substr( $fileArray[ $i ], 0, 12 ) . '<a href="' . esc_url( $download ) . '" style="max-width: 100%;">' . esc_html( $version ) . '</a>';
								}
							}

							// If one of the header tags, add a BR tag to the end of the line.
							$fileArray[ $i ] .= '<br />';
						}
					}

					// Display screenshots.
					if ( ( 'Screenshots' == $section ) && ( $addToOutput ) && ( '' != $screenshotURL ) ) {
						if ( substr( $fileArray[ $i ], 0, strlen( $screenshot ) + 2 ) == $screenshot . '. ' ) {
							$thisScreenshot = $screenshotURL . 'screenshot-' . $screenshot . '.';

							// Depending on file existence, set the appropriate file extension.
							$ext = Fetcher::checkImgExists( $thisScreenshot, 'png' );
							if ( ! $ext ) {
								$ext = Fetcher::checkImgExists( $thisScreenshot, 'gif' );
							}
							if ( ! $ext ) {
								$ext = Fetcher::checkImgExists( $thisScreenshot, 'jpg' );
							}
							if ( ! $ext ) {
								$ext = Fetcher::checkImgExists( $thisScreenshot, 'jpeg' );
							}
							$thisScreenshot .= $ext;

							// Now put together the image URL.
							if ( ! $ext ) {

								// phpcs:ignore Squiz.Commenting.InlineComment.InvalidEndChar -- Legacy translator comment preserved verbatim.
								// translators: %s: screenshot file name
								$fileArray[ $i ] = ErrorReporter::report( sprintf( __( 'Could not find %s image file', 'wp-readme-parser' ), 'screenshot-' . $screenshot ), 'Plugin README Parser', false );
							} else {
								$fileArray[ $i ] = '<img src="' . $thisScreenshot . '" alt="' . $pluginTitle . ' Screenshot ' . $screenshot . '" title="' . $pluginTitle . ' Screenshot ' . $screenshot . '" class="np-screenshot' . $screenshot . '" /><br />' . $crlf . '*' . substr( $fileArray[ $i ], strlen( $screenshot ) + 2 ) . '*';
								if ( 1 != $screenshot ) {
									$fileArray[ $i ] = '<br /><br />' . $fileArray[ $i ];
								}
							}
							++$screenshot;
						}
					}

					// Add current line to output, assuming not compressed and not a second blank line.
					if ( ( ( '' != $fileArray[ $i ] ) || ( ! $lastLineBlank ) ) && ( $addToOutput ) ) {
						$fileCombined .= $fileArray[ $i ] . $crlf;
						if ( '' == $fileArray[ $i ] ) {
							$lastLineBlank = true;
						} else {
							$lastLineBlank = false;
						}
					}
				}

				$fileCombined .= '</div>' . $crlf;

				// Display links section.
				if ( ( $showLinks ) && ( 'bottom' == $links ) ) {
					$fileCombined .= Links::display( $download, $target, $nofollow, $version, $mirror, $pluginName );
				}

				// Call Markdown code to convert.
				$myHTML = Markdown::transform( $fileCombined );

				// Split HTML again.
				$fileArray = preg_split( "/((\r(?!\n))|((?<!\r)\n)|(\r\n))/", $myHTML );
				$myHTML    = '';

				// Count lines of code and process one-at-a-time.
				$titlesFound = 0;
				$count       = count( $fileArray );

				for ( $i = 0; $i < $count; $i++ ) {

					// If Content Reveal plugin is active.
					if ( self::isContentRevealActive() ) {

						// If line is a sub-heading add the first part of the code.
						if ( '<h2>' == substr( $fileArray[ $i ], 0, 4 ) ) {

							// Extract title and check if it should be hidden or shown by default.
							$title = substr( $fileArray[ $i ], 4, strpos( $fileArray[ $i ], '</h2>' ) - 4 );
							if ( Sections::isExcluded( strtolower( $title ), $hide ) ) {
								$state = 'hide';
							} else {
								$state = 'show';
							}

							// Call Content Reveal with heading details and replace current line.
							$fileArray[ $i ] = acr_start( '<h2>%image% ' . $title . '</h2>', $title, $state, $scrURL, $scrExt );
							++$titlesFound;
						}

						// If a DIV is found and previous section is not hidden add the end part of code.
						if ( ( '</div>' == $fileArray[ $i ] ) && ( 0 < $titlesFound ) ) {
							$fileArray[ $i ] = acr_end() . $crlf . $fileArray[ $i ];
						}
					}

					// If first line of code multi-line, replace CODE with PRE tag.
					if ( ( strpos( $fileArray[ $i ], '<code>', 0 ) ) && ( ! strpos( $fileArray[ $i ], '</code>', 0 ) ) ) {
						$fileArray[ $i ] = str_replace( '<code>', '<pre>', $fileArray[ $i ] );
					}

					// If final line to code multi-line, replace /CODE with /PRE tag.
					if ( ( strpos( $fileArray[ $i ], '</code>', 0 ) ) && ( ! strpos( $fileArray[ $i ], '<code>', 0 ) ) ) {
						$fileArray[ $i ] = str_replace( '</code>', '</pre>', $fileArray[ $i ] );
					}

					// If all code is one line, replace CODE with PRE tags.
					if ( ( strpos( $fileArray[ $i ], '<code>', 0 ) ) && ( strpos( $fileArray[ $i ], '</code>', 0 ) ) ) {
						if ( '' == ltrim( wp_strip_all_tags( substr( $fileArray[ $i ], 0, strpos( $fileArray[ $i ], '<code>', 0 ) ) ) ) ) {
							$fileArray[ $i ] = str_replace( 'code>', 'pre>', $fileArray[ $i ] );
						}
					}

					if ( '' != $fileArray[ $i ] ) {
						$myHTML .= $fileArray[ $i ] . $crlf;
					}
				}

				// Modify <CODE> and <PRE> with class to suppress translation.
				$myHTML = str_replace( '<code>', '<code class="notranslate">', str_replace( '<pre>', '<pre class="notranslate">', $myHTML ) );

			} else {

				$myHTML = ErrorReporter::report( __( 'README file could not be found or is malformed', 'wp-readme-parser' ) . ' - ' . $pluginURL, 'Plugin README Parser', false );
			}

			$myHTML = wp_kses_post( $myHTML );

			// Send the resultant code back, plus encapsulating DIV and version comments.
			$content = '<!-- Plugin README Parser v' . \artiss_readme_parser_version . " -->\n<div class=\"np-notepad\">" . $myHTML . "</div>\n<!-- End of Plugin README Parser code -->\n";

			// Cache the results.
			if ( is_numeric( $cache ) ) {
				set_transient( $cacheKey, $content, 3600 * $cache );
			}
		} else {

			$content = $result;
		}

		return $content;
	}

	/**
	 * Check whether the Content Reveal plugin is active.
	 *
	 * @return bool True when Content Reveal is active.
	 */
	private static function isContentRevealActive() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			include_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		return is_plugin_active( 'simple-content-reveal/simple-content-reveal.php' );
	}
}
