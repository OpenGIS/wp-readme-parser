<?php
/**
 * Pest configuration for unit tests.
 *
 * @package Artiss-README-Parser
 */

use WpReadmeParser\Tests\Support\WpState;

uses()
	->beforeEach(
		function () {
			WpState::reset();
		}
	)
	->in( __DIR__ );
