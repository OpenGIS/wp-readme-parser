<?php
/**
 * Capture PHP diagnostics raised while running a callback.
 *
 * @package Artiss-README-Parser
 */

namespace WpReadmeParser\Tests\Support;

/**
 * Collects PHP warnings, notices, and deprecations for unit assertions.
 */
class Diagnostics {

	/**
	 * Run a callback and collect PHP diagnostics raised during it.
	 *
	 * @param callable $callback Callback to run.
	 * @return array{result: mixed, diagnostics: array<int, string>} Result and captured messages.
	 */
	public static function capture( callable $callback ): array {
		$diagnostics = array();
		set_error_handler(
			static function ( int $severity, string $message ) use ( &$diagnostics ) {
				$diagnostics[] = $severity . ': ' . $message;
				return true;
			}
		);

		try {
			$result = $callback();
		} finally {
			restore_error_handler();
		}

		return array(
			'result'      => $result,
			'diagnostics' => $diagnostics,
		);
	}
}
