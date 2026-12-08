<?php
/**
 * Generate output
 *
 * Functions to generate requires output
 *
 * @package	Artiss-README-Parser
 * @since	1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Output the README
 *
 * Function to output the results of the README
 *
 * @uses     readme_parser_display_links       Show the links section
 * @uses		readme_parser_get_file            Fetch file
 * @uses     readme_parser_get_readme          Fetch the README
 * @uses     readme_parser_get_section_name    Get the name of the current section
 * @uses     readme_parser_get_list            Extract a list
 * @uses     readme_parser_is_it_excluded      Check if the current section is excluded
 * @uses     readme_parser_report_error        Output a formatted error
 * @uses     readme_parser_strip_list          Strip a user or tag list and add links
 *
 * @param    string      $content    README filename
 * @param	string	    $paras		Parameters
 * @return   string                  Output
 */

function readme_parser($paras = '', $content = '') {

	// Extract parameters

	// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- 'exclude' is a shortcode attribute, not a WP_Query argument.
	$atts = shortcode_atts(['assets' => '', 'exclude' => '', 'ext' => '', 'hide' => '', 'include' => '', 'scr_url' => '', 'scr_ext' => '', 'target' => '_blank', 'nofollow' => '', 'ignore' => '', 'cache' => '60', 'version' => '', 'mirror' => '', 'links' => 'bottom', 'name' => ''], $paras);

	$assets = $atts['assets'];
	$exclude = $atts['exclude'];
	$ext = $atts['ext'];
	$hide = $atts['hide'];
	$include = $atts['include'];
	$scr_url = $atts['scr_url'];
	$scr_ext = $atts['scr_ext'];
	$target = $atts['target'];
	$nofollow = $atts['nofollow'];
	$ignore = $atts['ignore'];
	$cache = $atts['cache'];
	$version = $atts['version'];
	$mirror = $atts['mirror'];
	$links = $atts['links'];
	$name = $atts['name'];

	// Get cached output

	$result = false;
	if (is_numeric($cache)) {
		$cache_atts = $atts;
		$cache_atts['content'] = $content;
		ksort( $cache_atts );
		$cache_key = 'arp_' . md5( serialize( $cache_atts ) );
		$result = get_transient($cache_key);
	}

	if (! $result) {

		// Set parameter values

		$plugin_url = $content;

		$exclude = strtolower($exclude);
		$include = strtolower($include);
		$hide = strtolower($hide);
		$links = strtolower($links);

		$ignore = readme_parser_get_list($ignore, ',,');
		$mirror = readme_parser_get_list($mirror, ',,');

		if ('yes' == strtolower($assets)) {$assets = true;} else { $assets = false;}
		if ('' == $ext) {$ext = 'png';} else { $ext = strtolower($ext);}

		// Work out in advance whether links should be shown

		$show_links = false;
		if ('' != $include) {
			if (readme_parser_is_it_excluded('links', $include)) {$show_links = true;}
		} else {
			if (! readme_parser_is_it_excluded('links', $exclude)) {$show_links = true;}
		}

		// Ensure EXCLUDE and INCLUDE parameters aren't both included

		if (('' != $exclude) && ('' != $include)) {
			return readme_parser_report_error(__('INCLUDE and EXCLUDE parameters cannot both be specified', 'wp-readme-parser'), 'Plugin README Parser', false);
		}

		// Work out filename and fetch the contents

		$file_data = readme_parser_get_readme($plugin_url, $version);

		// Ensure the file is valid

		if (false !== $file_data) {

			if (isset($file_data['name'])) {$plugin_name = $file_data['name'];} else { $plugin_name = '';}

			// Split file into array based on CRLF

			$file_array = preg_split("/((\r(?!\n))|((?<!\r)\n)|(\r\n))/", $file_data['file']);

			// Set initial variables

			$section = '';
			$prev_section = '';
			$last_line_blank = true;
			$div_written = false;
			$screenshot = 1;
			$code = false;
			$crlf = "\r\n";
			$file_combined = '';

			// Count the number of lines and read through the array

			$count = count($file_array);
			for ($i = 0; $i < $count; $i++) {
				$add_to_output = true;

				// Remove non-visible character from input - various characters can sneak into
				// text files and this can affect output

				$file_array[$i] = rtrim(ltrim(ltrim($file_array[$i], "\x80..\xFF"), "\x00..\x1F"));

				// If the line begins with equal signs, replaced with the standard hash equivalent

				if ('=== ' == substr($file_array[$i], 0, 4)) {
					$file_array[$i] = str_replace('===', '#', $file_array[$i]);
					$section = readme_parser_get_section_name($file_array[$i], 1);
				} else {
					if ('== ' == substr($file_array[$i], 0, 3)) {
						$file_array[$i] = str_replace('==', '##', $file_array[$i]);
						$section = readme_parser_get_section_name($file_array[$i], 2);
					} else {
						if ('= ' == substr($file_array[$i], 0, 2)) {
							$file_array[$i] = str_replace('=', '###', $file_array[$i]);
						}
					}
				}

				// If an asterisk is used for a list, but it doesn't have a space after it, add one!
				// This only works if no other asterisks appear in the line

				if (('*' == substr($file_array[$i], 0, 1)) && (' ' != substr($file_array[$i], 0, 2)) && (false === strpos($file_array[$i], '*', 1))) {
					$file_array[$i] = '* ' . substr($file_array[$i], 1);
				}

				// Track current section. If very top, make it "head" and save as plugin name

				if (($section != $prev_section) && ('' == $prev_section)) {

					// If a plugin name was not specified attempt to use the name parameter. If that's not set, assume
					// it's the one in the README header

					if ('' == $plugin_name) {
						if ('' == $name) {
							$plugin_name = str_replace(' ', '-', strtolower($section));
						} else {
							$plugin_name = $name;
						}
					}

					$plugin_title = $section;
					$add_to_output = false;
					$section = 'head';
				}

				if ('' != $include) {

					// Is this an included section?

					if (readme_parser_is_it_excluded($section, $include)) {
						if ($section != $prev_section) {
							if ($div_written) {$file_combined .= '</div>' . $crlf;}
							$file_combined .= $crlf . '<div markdown="1" class="np-' . htmlspecialchars(str_replace(' ', '-', strtolower($section))) . '">' . $crlf;
							$div_written = true;
						}
					} else {
						$add_to_output = false;
					}

				} else {

					// Is this an excluded section?

					if (readme_parser_is_it_excluded($section, $exclude)) {
						$add_to_output = false;
					} else {
						if ($section != $prev_section) {
							if ($div_written) {$file_combined .= '</div>' . $crlf;}
							$file_combined .= $crlf . '<div markdown="1" class="np-' . htmlspecialchars(str_replace(' ', '-', strtolower($section))) . '">' . $crlf;
							$div_written = true;
						}
					}
				}

				// Is it an excluded line?

				if ($add_to_output) {
					$exclude_loop = 1;
					while ($exclude_loop <= $ignore[0]) {
						if (false !== strpos($file_array[$i], $ignore[$exclude_loop], 0)) {$add_to_output = false;}
						$exclude_loop++;
					}
				}

				if (($links == strtolower($section)) && ($section != $prev_section)) {

					if ($show_links) {$file_array[$i] = readme_parser_display_links($download, $target, $nofollow, $version, $mirror, $plugin_name) . $file_array[$i];}
				}

				$prev_section = $section;

				// Get version, download and screenshot details

				if ('Stable tag:' == substr($file_array[$i], 0, 11)) {

					$version = substr($file_array[$i], 12);
					$download = 'http://downloads.wordpress.org/plugin/' . $plugin_name . '.' . $version . '.zip';

					if ($assets) {
						$screenshot_url = 'http://plugins.svn.wordpress.org/' . $plugin_name . '/assets/';
					} else {
						if ('trunk' == strtolower($version)) {
							$screenshot_url = 'http://plugins.svn.wordpress.org/' . $plugin_name . '/trunk/assets/';
						} else {
							$screenshot_url = 'http://plugins.svn.wordpress.org/' . $plugin_name . '/tags/' . $version . '/assets/';
						}
					}
				}

				if ($add_to_output) {

					// Process meta data from top

					if (
						('Contributors:' == substr($file_array[$i], 0, 13)) ||
						('Donate link:' == substr($file_array[$i], 0, 12)) ||
						('Tags:' == substr($file_array[$i], 0, 5)) ||
						('Requires at least:' == substr($file_array[$i], 0, 18)) ||
						('Tested up to:' == substr($file_array[$i], 0, 13)) ||
						('Stable tag:' == substr($file_array[$i], 0, 11)) ||
						('License URI:' == substr($file_array[$i], 0, 12)) ||
						('License:' == substr($file_array[$i], 0, 8)) ||
						('Requires PHP:' == substr($file_array[$i], 0, 13))
					) {

						// If we are excluding the meta section, don't add it to the output
						if (readme_parser_is_it_excluded('meta', $exclude)) {
							$add_to_output = false;
						}

						if (('Requires at least:' == substr($file_array[$i], 0, 18)) && (readme_parser_is_it_excluded('requires', $exclude))) {$add_to_output = false;}

						if (('Tested up to:' == substr($file_array[$i], 0, 13)) && (readme_parser_is_it_excluded('tested', $exclude))) {$add_to_output = false;}

						// Show contributors and tags using links to WordPress pages

						if ('Contributors:' == substr($file_array[$i], 0, 13)) {
							if (readme_parser_is_it_excluded('contributors', $exclude)) {
								$add_to_output = false;
							} else {
								$file_array[$i] = substr($file_array[$i], 0, 14) . readme_parser_strip_list(substr($file_array[$i], 14), 'c', $target, $nofollow);
							}
						}
						if ('Tags:' == substr($file_array[$i], 0, 5)) {
							if (readme_parser_is_it_excluded('tags', $exclude)) {
								$add_to_output = false;
							} else {
								$file_array[$i] = substr($file_array[$i], 0, 6) . readme_parser_strip_list(substr($file_array[$i], 6), 't', $target, $nofollow);
							}
						}

						// If displaying the donation link, convert it to a hyperlink

						if ('Donate link:' == substr($file_array[$i], 0, 12)) {
							if (readme_parser_is_it_excluded('donate', $exclude)) {
								$add_to_output = false;
							} else {
								$text = substr($file_array[$i], 13);
								$file_array[$i] = substr($file_array[$i], 0, 13) . '<a href="' . esc_url( $text ) . '">' . esc_html( $text ) . '</a>';
							}
						}

						// If displaying the licence URL, convert it to a hyperlink

						if ('License URI:' == substr($file_array[$i], 0, 12)) {
							if (readme_parser_is_it_excluded('license uri', $exclude)) {
								$add_to_output = false;
							} else {
								$text = substr($file_array[$i], 13);
								$file_array[$i] = substr($file_array[$i], 0, 13) . '<a href="' . esc_url( $text ) . '">' . esc_html( $text ) . '</a>';
							}
						}

						// If displaying the latest version, link to download

						if ('Stable tag:' == substr($file_array[$i], 0, 11)) {
							if (readme_parser_is_it_excluded('stable', $exclude)) {
								$add_to_output = false;
							} else {
								$file_array[$i] = substr($file_array[$i], 0, 12) . '<a href="' . esc_url( $download ) . '" style="max-width: 100%;">' . esc_html( $version ) . '</a>';
							}
						}

						// If one of the header tags, add a BR tag to the end of the line

						$file_array[$i] .= '<br />';
					}
				}

				// Display screenshots

				if (('Screenshots' == $section) && ($add_to_output) && ('' != $screenshot_url)) {
					if (substr($file_array[$i], 0, strlen($screenshot) + 2) == $screenshot . '. ') {
						$this_screenshot = $screenshot_url . 'screenshot-' . $screenshot . '.';

						// Depending on file existence, set the appropriate file extension

						$ext = readme_parser_check_img_exists($this_screenshot, 'png');
						if (! $ext) {$ext = readme_parser_check_img_exists($this_screenshot, 'gif');}
						if (! $ext) {$ext = readme_parser_check_img_exists($this_screenshot, 'jpg');}
						if (! $ext) {$ext = readme_parser_check_img_exists($this_screenshot, 'jpeg');}
						$this_screenshot .= $ext;

						// Now put together the image URL

						if (! $ext) {

							// translators: %s: screenshot file name
							$file_array[$i] = readme_parser_report_error(sprintf(__('Could not find %s image file', 'wp-readme-parser'), 'screenshot-' . $screenshot), 'Plugin README Parser', false);

						} else {

							$file_array[$i] = '<img src="' . $this_screenshot . '" alt="' . $plugin_title . ' Screenshot ' . $screenshot . '" title="' . $plugin_title . ' Screenshot ' . $screenshot . '" class="np-screenshot' . $screenshot . '" /><br />' . $crlf . '*' . substr($file_array[$i], strlen($screenshot) + 2) . '*';
							if (1 != $screenshot) {$file_array[$i] = '<br /><br />' . $file_array[$i];}
						}
						$screenshot++;
					}
				}

				// Add current line to output, assuming not compressed and not a second blank line

				if ((('' != $file_array[$i]) OR (! $last_line_blank)) && ($add_to_output)) {
					$file_combined .= $file_array[$i] . $crlf;
					if ('' == $file_array[$i]) {$last_line_blank = true;} else { $last_line_blank = false;}
				}
			}

			$file_combined .= '</div>' . $crlf;

			// Display links section

			if (($show_links) && ('bottom' == $links)) {$file_combined .= readme_parser_display_links($download, $target, $nofollow, $version, $mirror, $plugin_name);}

			// Call Markdown code to convert

			$my_html = \Michelf\MarkdownExtra::defaultTransform($file_combined);

			// Split HTML again

			$file_array = preg_split("/((\r(?!\n))|((?<!\r)\n)|(\r\n))/", $my_html);
			$my_html = '';

			// Count lines of code and process one-at-a-time

			$titles_found = 0;
			$count = count($file_array);

			for ($i = 0; $i < $count; $i++) {

				// If Content Reveal plugin is active

				include_once ABSPATH . 'wp-admin/includes/plugin.php';
				if (is_plugin_active('simple-content-reveal/simple-content-reveal.php')) {

					// If line is a sub-heading add the first part of the code

					if ('<h2>' == substr($file_array[$i], 0, 4)) {

						// Extract title and check if it should be hidden or shown by default

						$title = substr($file_array[$i], 4, strpos($file_array[$i], '</h2>') - 4);
						if (readme_parser_is_it_excluded(strtolower($title), $hide)) {$state = 'hide';} else { $state = 'show';}

						// Call Content Reveal with heading details and replace current line

						$file_array[$i] = acr_start('<h2>%image% ' . $title . '</h2>', $title, $state, $scr_url, $scr_ext);
						$titles_found++;
					}

					// If a DIV is found and previous section is not hidden add the end part of code

					if (('</div>' == $file_array[$i]) && (0 < $titles_found)) {
						$file_array[$i] = acr_end() . $crlf . $file_array[$i];
					}
				}

				// If first line of code multi-line, replace CODE with PRE tag

				if ((strpos($file_array[$i], '<code>', 0)) && (! strpos($file_array[$i], '</code>', 0))) {
					$file_array[$i] = str_replace('<code>', '<pre>', $file_array[$i]);
				}

				// If final line to code multi-line, replace /CODE with /PRE tag

				if ((strpos($file_array[$i], '</code>', 0)) && (! strpos($file_array[$i], '<code>', 0))) {
					$file_array[$i] = str_replace('</code>', '</pre>', $file_array[$i]);
				}

				// If all code is one line, replace CODE with PRE tags

				if ((strpos($file_array[$i], '<code>', 0)) && (strpos($file_array[$i], '</code>', 0))) {
					if ('' == ltrim(wp_strip_all_tags(substr($file_array[$i], 0, strpos($file_array[$i], '<code>', 0))))) {$file_array[$i] = str_replace('code>', 'pre>', $file_array[$i]);}
				}

				if ('' != $file_array[$i]) {$my_html .= $file_array[$i] . $crlf;}
			}

			// Modify <CODE> and <PRE> with class to suppress translation

			$my_html = str_replace('<code>', '<code class="notranslate">', str_replace('<pre>', '<pre class="notranslate">', $my_html));

		} else {

			$my_html = readme_parser_report_error( __( 'README file could not be found or is malformed', 'wp-readme-parser' ) . ' - ' . $plugin_url, 'Plugin README Parser', false );
		}

		$my_html = wp_kses_post( $my_html );

		// Send the resultant code back, plus encapsulating DIV and version comments

		$content = '<!-- Plugin README Parser v' . artiss_readme_parser_version . " -->\n<div class=\"np-notepad\">" . $my_html . "</div>\n<!-- End of Plugin README Parser code -->\n";

		// Cache the results

		if (is_numeric($cache)) {set_transient($cache_key, $content, 3600 * $cache);}

	} else {

		$content = $result;
	}

	return $content;
}

add_shortcode('readme', 'readme_parser');

/**
 * Display a README banner
 *
 * Function to output a banner associated with a README
 *
 * @uses     readme_parser_check_img_exists    Check if an image exists
 * @uses		readme_parser_report_error        Return a formatted error message
 *
 * @param    string      $para       Parameters
 * @param	string	    $content    Plugin name or URL
 * @param    string                  Output
 */

function readme_banner($paras = '', $content = '') {

	$atts = shortcode_atts(['nofollow' => ''], $paras);

	$nofollow = $atts['nofollow'];

	$output = '';

	// Validate the plugin name

	if ('' == $content) {

		// Report error if no name found

		return readme_parser_report_error(__('No plugin name was supplied for banner', 'wp-readme-parser'), 'Plugin README Parser', false);

	} else {

		$file_found = true;

		$name = str_replace(' ', '-', strtolower($content));

		// Build the 1544 banner URL

		$url = 'http://plugins.svn.wordpress.org/' . $name . '/assets/banner-1544x500.';
		$ext = 'png';

		// Check if the PNG banner exists

		$img_check = readme_parser_check_img_exists($url, $ext);

		// Check if the JPG banner exists

		if (! $img_check) {

			$ext = 'jpg';
			$img_check = readme_parser_check_img_exists($url, $ext);

			if (! $img_check) {

				// Build the banner 772 URL

				$url = 'http://plugins.svn.wordpress.org/' . $name . '/assets/banner-772x250.';
				$ext = 'png';

				// Check if the PNG banner exists

				$img_check = readme_parser_check_img_exists($url, $ext);

				// Check if the JPG banner exists

				if (! $img_check) {

					$ext = 'jpg';
					$img_check = readme_parser_check_img_exists($url, $ext);

					if (! $img_check) {$file_found = false;}

				}
			}
		}

		// If the file was found now return the correct image HTML

		if ($file_found) {

			$output = '<div style="max-width: 100%;"><img src="' . $url . $ext . '" alt="' . esc_attr( $content . ' Banner' ) . '" title="' . esc_attr( $content . ' Banner' ) . '" /></div>';
		}
	}

	return $output;
}

add_shortcode('readme_banner', 'readme_banner');

/**
 * README information
 *
 * Function to output a piece of requested README information
 *
 * @uses     readme_parser_get_readme          Fetch the README file
 * @uses		readme_parser_report_error        Return a formatted error message
 *
 * @param    string      $para       Parameters
 * @param	string	    $content    Post content
 * @param    string                  Output
 */

function readme_info($paras = '', $content = '') {

	$atts = shortcode_atts(['name' => '', 'target' => '_blank', 'nofollow' => '', 'data' => '', 'cache' => '60'], $paras);

	$name = $atts['name'];
	$target = $atts['target'];
	$nofollow = $atts['nofollow'];
	$data = $atts['data'];
	$cache = $atts['cache'];

	$result = false;
	$output = '';
	$data = strtolower($data);
	$nofollow_attr = ( 'yes' === strtolower( trim( (string) $nofollow ) ) ) ? ' rel="nofollow"' : '';

	if ( ! in_array( $target, array( '_blank', '_self', '_parent', '_top' ), true ) ) {
		$target = '_blank';
	}

	// Get the cache

	if (is_numeric($cache)) {
		$info_cache_atts = $atts;
		ksort( $info_cache_atts );
		$cache_key = 'arp_info_' . md5( serialize( $info_cache_atts ) );
		$result = get_transient($cache_key);
	}

	if (! $result) {

		// Get the file

		$file_data = readme_parser_get_readme($name);

		if (false !== $file_data) {

			$plugin_name = $file_data['name'];

			// Split file into array based on CRLF

			$file_array = preg_split("/((\r(?!\n))|((?<!\r)\n)|(\r\n))/", $file_data['file']);

			// Loop through the array

			$count = count($file_array);
			for ($i = 0; $i < $count; $i++) {

				// Remove non-visible character from input - various characters can sneak into
				// text files and this can affect output

				$file_array[$i] = rtrim(ltrim(ltrim($file_array[$i], "\x80..\xFF"), "\x00..\x1F"));

				// If first record extract plugin name

				if (('' == $plugin_name) && (0 == $i)) {

					$pos = strpos($file_array[0], ' ===');
					if (false !== $pos) {
						$plugin_name = substr($file_array[0], 4, $pos - 4);
						$plugin_name = str_replace(' ', '-', strtolower($plugin_name));
					}
				}

				// Extract version number

				if ('Stable tag:' == substr($file_array[$i], 0, 11)) {$version = substr($file_array[$i], 12);}
			}

			// Save cache

			if (is_numeric($cache)) {
				$result['version'] = $version;
				$result['name'] = $plugin_name;
				set_transient($cache_key, $result, 3600 * $cache);
			}

		} else {

			$output = readme_parser_report_error(__('README file could not be found or is malformed', 'wp-readme-parser') . ' - ' . $name, 'Plugin README Parser', false);
		}
	} else {

		// Cache retrieved, so get information from resulting array

		$version = $result['version'];
		$plugin_name = $result['name'];

	}

	if ($output == '') {

		// If download link requested build the URL

		if ('download' == $data) {
			if (('' != $plugin_name) && ('' != $version)) {
				$output = '<a href="' . esc_url( 'http://downloads.wordpress.org/plugin/' . rawurlencode( $plugin_name ) . '.' . rawurlencode( $version ) . '.zip' ) . '" target="' . esc_attr( $target ) . '"' . $nofollow_attr . '>' . wp_kses_post( $content ) . '</a>';
			} else {
				$output = readme_parser_report_error(__('The name and/or version number could not be found in the README', 'wp-readme-parser'), 'Plugin README Parser', false);
			}
		}

		// If version number requested return it

		if ('version' == $data) {
			if ('' != $version) {
				$output = esc_html( $version );
			} else {
				$output = readme_parser_report_error(__('Version number not found in the README', 'wp-readme-parser'), 'Plugin README Parser', false);
			}
		}

		// If forum link requested build the URL

		if ('forum' == $data) {
			if ('' != $plugin_name) {
				$output = '<a href="' . esc_url( 'http://wordpress.org/tags/' . rawurlencode( $plugin_name ) ) . '" target="' . esc_attr( $target ) . '"' . $nofollow_attr . '>' . wp_kses_post( $content ) . '</a>';
			} else {
				$output = readme_parser_report_error(__('Plugin name not supplied', 'wp-readme-parser'), 'Plugin README Parser', false);
			}
		}

		// If WordPress link requested build the URL

		if ('wordpress' == $data) {
			if ('' != $plugin_name) {
				$output = '<a href="' . esc_url( 'http://wordpress.org/extend/plugins/' . rawurlencode( $plugin_name ) . '/' ) . '" target="' . esc_attr( $target ) . '"' . $nofollow_attr . '>' . wp_kses_post( $content ) . '</a>';
			} else {
				$output = readme_parser_report_error(__('Plugin name not supplied', 'wp-readme-parser'), 'Plugin README Parser', false);
			}
		}

		// Report an error if the data parameter was invalid or missing

		if ('' == $output) {$output = readme_parser_report_error(__('The data parameter was invalid or missing', 'wp-readme-parser'), 'Plugin README Parser', false);}

	}

	return do_shortcode($output);

}

add_shortcode('readme_info', 'readme_info');
?>