<?php
/**
 * Remote README and image fetchers.
 *
 * @package wp-readme-parser
 */

namespace WpReadmeParser\Readme;

defined( 'ABSPATH' ) || exit;

/**
 * Fetches README files and checks remote image availability.
 */
class Fetcher {

	/**
	 * Fetch a README file by plugin name or URL.
	 *
	 * @param string $pluginUrl README name or URL.
	 * @param string $version   Optional version tag.
	 * @return array|bool Array containing the README and plugin name, or false.
	 */
	public static function getReadme( $pluginUrl, $version = '' ) {

		// Work out filename and fetch the contents.
		if ( false === strpos( $pluginUrl, '://' ) ) {
			$array['name'] = str_replace( ' ', '-', strtolower( $pluginUrl ) );
			$pluginUrl     = 'http://plugins.svn.wordpress.org/' . $array['name'] . '/';
			if ( is_numeric( $version ) ) {
				$pluginUrl .= 'tags/' . $version;
			} else {
				$pluginUrl .= 'trunk';
			}
			$pluginUrl .= '/readme.txt';
		}

		$scheme = strtolower( (string) wp_parse_url( $pluginUrl, PHP_URL_SCHEME ) );
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return false;
		}

		$fileData = self::getFile( $pluginUrl );

		// Ensure the file is valid.
		if (
			is_array( $fileData ) &&
			isset( $fileData['rc'], $fileData['file'] ) &&
			0 == $fileData['rc'] &&
			'' != $fileData['file'] &&
			'<!DOCTYPE' != substr( $fileData['file'], 0, 9 ) &&
			0 != substr_count( $fileData['file'], "\n" )
		) {

			// Return values.
			$array['file'] = $fileData['file'];

			return $array;
		}

		// If not valid, return false.
		return false;
	}

	/**
	 * Fetch a remote file and its response details.
	 *
	 * @param string $filein File URL to fetch.
	 * @param bool   $header Whether to request headers only.
	 * @return array|bool Response data array, or false for an invalid URL scheme.
	 */
	public static function getFile( $filein, $header = false ) {

		$scheme = strtolower( (string) wp_parse_url( $filein, PHP_URL_SCHEME ) );
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return false;
		}

		$rc         = 0;
		$error      = '';
		$fileout    = null;
		$fileReturn = array();
		if ( $header ) {
			$fileout = wp_safe_remote_head(
				$filein,
				array(
					'timeout'     => 10,
					'redirection' => 3,
				)
			);
			if ( is_wp_error( $fileout ) ) {
				$error = 'Header: ' . $fileout->get_error_message();
				$rc    = -1;
			}
		} else {
			$fileout = wp_safe_remote_get(
				$filein,
				array(
					'timeout'     => 10,
					'redirection' => 3,
				)
			);
			if ( is_wp_error( $fileout ) ) {
				$error = 'Body: ' . $fileout->get_error_message();
				$rc    = -1;
			} elseif ( 200 !== (int) wp_remote_retrieve_response_code( $fileout ) ) {
				$error = 'Body: HTTP ' . (int) wp_remote_retrieve_response_code( $fileout );
				$rc    = -1;
			} elseif ( is_array( $fileout ) && isset( $fileout['body'] ) ) {
				$fileReturn['file'] = $fileout['body'];
			}
		}

		$fileReturn['error'] = $error;
		$fileReturn['rc']    = $rc;
		if ( ! is_wp_error( $fileout ) && is_array( $fileout ) ) {
			if ( isset( $fileout['response']['code'] ) ) {
				$fileReturn['response'] = $fileout['response']['code'];
			}
		}

		return $fileReturn;
	}

	/**
	 * Check whether a remote image exists with a specific extension.
	 *
	 * @param string $filename Base image URL without extension.
	 * @param string $ext      File extension to check.
	 * @return string Valid extension or an empty string.
	 */
	public static function checkImgExists( $filename, $ext ) {

		// Check if file exists (via HTTP).
		$url = $filename . $ext;

		$scheme = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return '';
		}

		$file = wp_safe_remote_head(
			$url,
			array(
				'timeout'     => 10,
				'redirection' => 3,
			)
		);

		// Check for 200 HTTP status code.
		if ( is_wp_error( $file ) || ! is_array( $file ) || ! isset( $file['response']['code'] ) || 200 != $file['response']['code'] ) {
			$ext = '';
		}

		return $ext;
	}
}
