<?php
/**
 * Tests for the namespaced plugin bootstrap hooks.
 *
 * @package Artiss-README-Parser
 */

use WpReadmeParser\Admin\PluginRowMeta;
use WpReadmeParser\Plugin;
use WpReadmeParser\Readme\Banner;
use WpReadmeParser\Readme\Info;
use WpReadmeParser\Readme\Renderer;
use WpReadmeParser\Tests\Support\Diagnostics;
use WpReadmeParser\Tests\Support\WpState;

test( 'Plugin::boot schedules shortcode registration on plugins_loaded priority 10', function () {
	WpState::reset();
	WpState::$hooks      = array();
	WpState::$shortcodes = array();

	$captured = Diagnostics::capture(
		static function () {
			$plugin = new Plugin();
			$plugin->boot();

			$before = array(
				'shortcodes' => WpState::$shortcodes,
				'row_meta'   => isset( WpState::$hooks['plugin_row_meta'] ),
			);

			do_action( 'plugins_loaded' );

			return array(
				'before' => $before,
				'after'  => array(
					'shortcodes' => WpState::$shortcodes,
					'row_meta'   => isset( WpState::$hooks['plugin_row_meta'] ),
				),
			);
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( $captured['result']['before']['shortcodes'] )->toBeEmpty();
	expect( $captured['result']['before']['row_meta'] )->toBeFalse();
	expect( $captured['result']['after']['shortcodes'] )->toBe(
		array(
			'readme'        => 'readme_parser',
			'readme_banner' => 'readme_banner',
			'readme_info'   => 'readme_info',
		)
	);
	expect( $captured['result']['after']['row_meta'] )->toBeFalse();

	expect( WpState::$hooks['plugins_loaded'][10] )->toHaveCount( 1 );
	expect( WpState::$hooks['plugins_loaded'][10][0]['accepted_args'] )->toBe( 1 );
	expect( WpState::$hooks['plugins_loaded'][10][0]['callback'] )->toBeCallable();
} );

test( 'Plugin::boot registers the admin plugin_row_meta filter only in admin requests', function () {
	WpState::reset();
	WpState::$hooks      = array();
	WpState::$shortcodes = array();
	WpState::$isAdmin    = true;

	$captured = Diagnostics::capture(
		static function () {
			$plugin = new Plugin();
			$plugin->boot();

			$before = isset( WpState::$hooks['plugin_row_meta'] );

			do_action( 'plugins_loaded' );

			return array(
				'before' => $before,
				'after'  => isset( WpState::$hooks['plugin_row_meta'] ),
			);
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( $captured['result']['before'] )->toBeFalse();
	expect( $captured['result']['after'] )->toBeTrue();
	expect( WpState::$shortcodes )->toBe(
		array(
			'readme'        => 'readme_parser',
			'readme_banner' => 'readme_banner',
			'readme_info'   => 'readme_info',
		)
	);
	expect( isset( WpState::$hooks['plugin_row_meta'][10] ) )->toBeTrue();

	$matching = array_values(
		array_filter(
			WpState::$hooks['plugin_row_meta'][10],
			static fn ( $entry ) => 'readme_parser_set_plugin_meta' === $entry['callback']
		)
	);

	expect( $matching )->toHaveCount( 1 );
	expect( $matching[0]['accepted_args'] )->toBe( 2 );
	expect( $matching[0]['callback'] )->toBeCallable();
	expect( apply_filters( 'plugin_row_meta', array(), 'wp-readme-parser/wp-readme-parser.php' ) )->toBe(
		array( '<a href="https://wordpress.org/support/plugin/wp-readme-parser">Support</a>' )
	);
} );

test( 'Plugin::boot evaluates is_admin() when plugins_loaded fires rather than during boot', function () {
	WpState::reset();
	WpState::$hooks      = array();
	WpState::$shortcodes = array();
	WpState::$isAdmin    = false;

	( new Plugin() )->boot();
	WpState::$isAdmin = true;
	do_action( 'plugins_loaded' );

	expect( isset( WpState::$hooks['plugin_row_meta'][10] ) )->toBeTrue();

	WpState::reset();
	WpState::$hooks      = array();
	WpState::$shortcodes = array();
	WpState::$isAdmin    = true;

	( new Plugin() )->boot();
	WpState::$isAdmin = false;
	do_action( 'plugins_loaded' );

	expect( isset( WpState::$hooks['plugin_row_meta'] ) )->toBeFalse();
	expect( WpState::$shortcodes )->toBe(
		array(
			'readme'        => 'readme_parser',
			'readme_banner' => 'readme_banner',
			'readme_info'   => 'readme_info',
		)
	);
} );

test( 'namespaced classes work directly without booting the plugin hooks', function () {
	WpState::reset();
	WpState::$hooks      = array();
	WpState::$shortcodes = array();

	$captured = Diagnostics::capture(
		static function () {
			return array(
				'renderer' => Renderer::render( array( 'cache' => '' ), 'Fixture Plugin' ),
				'banner'   => Banner::render( '', 'Banner Png Large' ),
				'info'     => Info::render(
					array(
						'name'  => 'Fixture Plugin',
						'data'  => 'version',
						'cache' => '',
					),
					''
				),
				'meta'     => PluginRowMeta::setPluginMeta( array(), 'wp-readme-parser/wp-readme-parser.php' ),
			);
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( WpState::$hooks )->toBeEmpty();
	expect( WpState::$shortcodes )->toBeEmpty();
	expect( $captured['result']['renderer'] )->toContain( '<h2>Description</h2>' );
	expect( $captured['result']['renderer'] )->toContain( 'This is the fixture description.' );
	expect( $captured['result']['banner'] )->toContain( 'banner-1544x500.png' );
	expect( $captured['result']['info'] )->toBe( '1.0.0' );
	expect( $captured['result']['meta'] )->toBe(
		array( '<a href="https://wordpress.org/support/plugin/wp-readme-parser">Support</a>' )
	);
} );
