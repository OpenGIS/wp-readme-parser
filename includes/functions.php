<?php
/**
 * Functions
 *
 * Functions called by main output generator
 *
 * @package	Artiss-README-Parser
 * @since	1.2
 */

defined( 'ABSPATH' ) || exit;

/**
 * Get the README file
 *
 * Function to work out the filename of the README and get it
 *
 * @since	1.2
 *
 * @param	$plugin_url 	string	README name or URL
 * @return       			string	False or array containing README and plugin name
 */

function readme_parser_get_readme($plugin_url, $version = '') {

	// Work out filename and fetch the contents

	if (strpos($plugin_url, '://') === false) {
		$array['name'] = str_replace(' ', '-', strtolower($plugin_url));
		$plugin_url = 'http://plugins.svn.wordpress.org/' . $array['name'] . '/';
		if (is_numeric($version)) {
			$plugin_url .= 'tags/' . $version;
		} else {
			$plugin_url .= 'trunk';
		}
		$plugin_url .= '/readme.txt';
	}

	$scheme = strtolower( (string) wp_parse_url( $plugin_url, PHP_URL_SCHEME ) );
	if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
		return false;
	}

	$file_data = readme_parser_get_file($plugin_url);

	// Ensure the file is valid

	if (($file_data['rc'] == 0) && ($file_data['file'] != '') && (substr($file_data['file'], 0, 9) != '<!DOCTYPE') && (substr_count($file_data['file'], "\n") != 0)) {

		// Return values

		$array['file'] = $file_data['file'];

		return $array;

	} else {

		// If not valid, return false

		return false;
	}
}

/**
 * Is It Excluded?
 *
 * Function to check if the current section is excluded or not
 *
 * @since	1.0
 *
 * @param	$tofind			string	Section name
 * @param	$exclude    	string	List of excluded sections
 * @return       			string	True or false, depending on whether the section was valid
 */

function readme_parser_is_it_excluded($tofind, $exclude) {

	$tofind = strtolower($tofind);
	$return = true;

	if ($tofind != $exclude) {

		// Search in the middle

		$pos = strpos($exclude, ',' . $tofind . ',');
		if ($pos === false) {

			// Search on the left

			$pos = strpos(substr($exclude, 0, strlen($tofind) + 1), $tofind . ',');
			if ($pos === false) {

				// Search on the right

				$pos = strpos(substr($exclude, (strlen($tofind) + 1) * -1, strlen($tofind) + 1), ',' . $tofind);
				if ($pos === false) {$return = false;}
			}
		}
	}
	return $return;
}

/**
 * Get Section Name
 *
 * Function to get name of README section
 *
 * @since	1.0
 *
 * @param	$readme_line	string	Line from README
 * @param	$start_pos    	string	Position of line to look from
 * @return       			string	Section name
 */

function readme_parser_get_section_name($readme_line, $start_pos) {

	$hash_pos = strpos($readme_line, '#', $start_pos + 1);

	if ($hash_pos) {
		$section = substr($readme_line, $start_pos + 1, $hash_pos - $start_pos - 2);
	} else {
		$section = substr($readme_line, $start_pos + 1);
	}

	return $section;
}

/**
 * Display links section
 *
 * Return the section that displays download links and links to assorted WordPress sections
 *
 * @since	1.2
 *
 * @param	$download	    string	Download link
 * @param	$target	        string	Link target
 * @param	$nofollow	    string	Link nofollow
 * @param	$version	    string	Version number
 * @param	$mirror	        string	Array of mirrors
 * @param	$plugin_name	string	Plugin name
 * @return       			string	Output
 */

function readme_parser_display_links($download, $target, $nofollow, $version, $mirror, $plugin_name) {

	$crlf = "\r\n";

	if ( ! in_array( $target, array( '_blank', '_self', '_parent', '_top' ), true ) ) {
		$target = '_blank';
	}

	$nofollow_attr = ( 'yes' === strtolower( trim( (string) $nofollow ) ) ) ? ' rel="nofollow"' : '';

	$output = '<div markdown="1" class="np-links">' . $crlf . '## Links ##' . $crlf . $crlf;

	if ($version != '') {
		$output .= '<a class="np-download-link" href="' . esc_url( $download ) . '" target="' . esc_attr( $target ) . '"' . $nofollow_attr . '>Download the latest version</a> (' . esc_html( $version ) . ')<br /><br />' . $crlf;

		// If mirrors exist, add them to the output

		if ($mirror[0] > 0) {
			for ($m = 1; $m <= $mirror[0]; $m++) {
				$output .= '<a class="np-download-link" href="' . esc_url( $mirror[$m] ) . '" target="' . esc_attr( $target ) . '"' . $nofollow_attr . '>Download from mirror ' . $m . '</a><br />' . $crlf;
			}
			$output .= '<br />';
		}

	} else {

		$output .= '<span class="np-download-link" style="color: #f00;">No download link is available as the version number could not be found</span><br /><br />' . $crlf;
	}

	$output .= '<a href="' . esc_url( 'http://wordpress.org/extend/plugins/' . rawurlencode( $plugin_name ) . '/' ) . '" target="' . esc_attr( $target ) . '"' . $nofollow_attr . '>Visit the official WordPress plugin page</a><br />' . $crlf;
	$output .= '<a href="' . esc_url( 'http://wordpress.org/tags/' . rawurlencode( $plugin_name ) ) . '" target="' . esc_attr( $target ) . '"' . $nofollow_attr . '>View for WordPress forum for this plugin</a><br />' . $crlf . '</div>' . $crlf;

	return $output;
}

/**
 * Check image exists
 *
 * Function to check if an image files with a specific extension exists
 *
 * @since	1.2
 *
 * @param	$filename   string	Filename
 * @param	$ext    	string	File extension
 * @return       		string	Valid extension or blank
 */

function readme_parser_check_img_exists($filename, $ext) {

	// Check if file exists (via HTTP)
	$url = $filename . $ext;

	$scheme = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );
	if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
		return '';
	}

	$file = wp_safe_remote_head( $url, array( 'timeout' => 10, 'redirection' => 3 ) );

	// Check for 200 HTTP status code
	if (is_wp_error($file) || $file['response']['code'] != 200) {
		$ext = '';
	}

	return $ext;
}

/**
 * Strip List
 *
 * Function to strip user or tag lists and add links
 *
 * @since	1.0
 *
 * @param	$list       string	Provided list
 * @param	$type    	string	Type of list
 * @param    $target     string  Link target
 * @param    $nofollow   string  Link nofollow
 * @return       		string	HTML output
 */

function readme_parser_strip_list($list, $type, $target, $nofollow) {

	if ($type == 'c') {$url = 'http://profiles.wordpress.org/users/';} else { $url = 'http://wordpress.org/extend/plugins/tags/';}

	if ( ! in_array( $target, array( '_blank', '_self', '_parent', '_top' ), true ) ) {
		$target = '_blank';
	}

	$nofollow_attr = ( 'yes' === strtolower( trim( (string) $nofollow ) ) ) ? ' rel="nofollow"' : '';

	$startpos = 0;
	$number = 0;
	$endpos = strpos($list, ',', 0);
	$return = '';

	while ($endpos !== false) {
		$number++;
		$name = trim(substr($list, $startpos, $endpos - $startpos));
		if ($number > 1) {$return .= ', ';}
		$return .= '<a href="' . esc_url( $url . $name ) . '" target="' . esc_attr( $target ) . '"' . $nofollow_attr . '>' . esc_html( $name ) . '</a>';
		$startpos = $endpos + 1;
		$endpos = strpos($list, ',', $startpos);
	}

	$name = trim(substr($list, $startpos));
	if ($number > 0) {$return .= ', ';}
	$return .= '<a href="' . esc_url( $url . $name ) . '" target="' . esc_attr( $target ) . '"' . $nofollow_attr . '>' . esc_html( $name ) . '</a>';

	return $return;
}

/**
 * Fetch a file (1.6)
 *
 * Use WordPress API to fetch a file and check results
 * RC is 0 to indicate success, -1 a failure
 *
 * @since	[version number]
 *
 * @param	string	$filein		File name to fetch
 * @param	string	$header		Only get headers?
 * @return	string				Array containing file contents and response
 */

function readme_parser_get_file($filein, $header = false) {

	$scheme = strtolower( (string) wp_parse_url( $filein, PHP_URL_SCHEME ) );
	if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
		return false;
	}

	$rc = 0;
	$error = '';
	if ($header) {
		$fileout = wp_safe_remote_head( $filein, array( 'timeout' => 10, 'redirection' => 3 ) );
		if (is_wp_error($fileout)) {
			$error = 'Header: ' . $fileout->get_error_message();
			$rc = -1;
		}
	} else {
		$fileout = wp_safe_remote_get( $filein, array( 'timeout' => 10, 'redirection' => 3 ) );
		if (is_wp_error($fileout)) {
			$error = 'Body: ' . $fileout->get_error_message();
			$rc = -1;
		} elseif ( 200 !== (int) wp_remote_retrieve_response_code( $fileout ) ) {
			$error = 'Body: HTTP ' . (int) wp_remote_retrieve_response_code( $fileout );
			$rc = -1;
		} else {
			if (isset($fileout['body'])) {
				$file_return['file'] = $fileout['body'];
			}
		}
	}

	$file_return['error'] = $error;
	$file_return['rc'] = $rc;
	if (!is_wp_error($fileout)) {
		if (isset($fileout['response']['code'])) {
			$file_return['response'] = $fileout['response']['code'];
		}
	}

	return $file_return;
}

/**
 * Extract parameters to an array
 *
 * Function to extract parameters from an input string and
 * add to an array
 *
 * @since	1.0
 *
 * @param	$input	    string	Input string
 * @param	$seperator	string	Seperator
 * @return			    string	Array of parameters
 */

function readme_parser_get_list($input, $seperator = '') {
	// Version 1.2

	if ($seperator == '') {$seperator = ',';}
	$comma = strpos(strtolower($input), $seperator);

	$item = 0;
	while ($comma !== false) {
		$item++;
		$content[$item] = substr($input, 0, $comma);
		$input = substr($input, $comma + strlen($seperator));
		$comma = strpos($input, $seperator);
	}

	if ($input != '') {
		$item++;
		$content[$item] = substr($input, 0);
	}

	$content[0] = $item;
	return $content;
}

/**
 * Report an error (1.4)
 *
 * Function to report an error
 *
 * @since	1.0
 *
 * @param	$error			string	Error message
 * @param	$plugin_name	string	The name of the plugin
 * @param	$echo			string	True or false, depending on whether you wish to return or echo the results
 * @return					string	True
 */

function readme_parser_report_error($error, $plugin_name, $echo = true) {

	$output = sprintf( '<p style="color: #f00; font-weight: bold;">%s: %s</p>' . "\n", esc_html( $plugin_name ), esc_html( $error ) );

	if ( $echo ) {
		echo wp_kses_post( $output );
		return true;
	}

	return $output;

}
?>