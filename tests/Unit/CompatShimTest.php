<?php
/**
 * Tests for the public compatibility wrappers in includes/compat.php.
 *
 * @package Artiss-README-Parser
 */

use WpReadmeParser\Admin\PluginRowMeta;
use WpReadmeParser\Readme\Banner;
use WpReadmeParser\Readme\ErrorReporter;
use WpReadmeParser\Readme\Fetcher;
use WpReadmeParser\Readme\Info;
use WpReadmeParser\Readme\Links;
use WpReadmeParser\Readme\Renderer;
use WpReadmeParser\Readme\Sections;
use WpReadmeParser\Tests\Support\Diagnostics;
use WpReadmeParser\Tests\Support\WpState;

test( 'all compatibility wrappers exist with exact legacy parameter names and defaults', function () {
	$expected = array(
		'readme_parser'                  => array(
			array( 'paras', true, '' ),
			array( 'content', true, '' ),
		),
		'readme_banner'                  => array(
			array( 'paras', true, '' ),
			array( 'content', true, '' ),
		),
		'readme_info'                    => array(
			array( 'paras', true, '' ),
			array( 'content', true, '' ),
		),
		'readme_parser_get_readme'       => array(
			array( 'plugin_url', false, null ),
			array( 'version', true, '' ),
		),
		'readme_parser_is_it_excluded'   => array(
			array( 'tofind', false, null ),
			array( 'exclude', false, null ),
		),
		'readme_parser_get_section_name' => array(
			array( 'readme_line', false, null ),
			array( 'start_pos', false, null ),
		),
		'readme_parser_display_links'    => array(
			array( 'download', false, null ),
			array( 'target', false, null ),
			array( 'nofollow', false, null ),
			array( 'version', false, null ),
			array( 'mirror', false, null ),
			array( 'plugin_name', false, null ),
		),
		'readme_parser_check_img_exists' => array(
			array( 'filename', false, null ),
			array( 'ext', false, null ),
		),
		'readme_parser_strip_list'       => array(
			array( 'list', false, null ),
			array( 'type', false, null ),
			array( 'target', false, null ),
			array( 'nofollow', false, null ),
		),
		'readme_parser_get_file'         => array(
			array( 'filein', false, null ),
			array( 'header', true, false ),
		),
		'readme_parser_get_list'         => array(
			array( 'input', false, null ),
			array( 'seperator', true, '' ),
		),
		'readme_parser_report_error'     => array(
			array( 'error', false, null ),
			array( 'plugin_name', false, null ),
			array( 'echo', true, true ),
		),
		'readme_parser_set_plugin_meta'  => array(
			array( 'links', false, null ),
			array( 'file', false, null ),
		),
	);

	foreach ( $expected as $function => $parameters ) {
		expect( function_exists( $function ) )->toBeTrue();

		$reflection = new ReflectionFunction( $function );
		$actual     = array_map(
			static function ( ReflectionParameter $parameter ) {
				$optional = $parameter->isOptional();

				return array(
					$parameter->getName(),
					$optional,
					$optional ? $parameter->getDefaultValue() : null,
				);
			},
			$reflection->getParameters()
		);

		expect( $actual )->toBe( $parameters );
	}
} );

test( 'compatibility wrappers delegate to the namespaced classes', function () {
	WpState::reset();
	$wrapper = readme_parser( array( 'cache' => '' ), 'Fixture Plugin' );
	WpState::reset();
	expect( $wrapper )->toBe( Renderer::render( array( 'cache' => '' ), 'Fixture Plugin' ) );

	WpState::reset();
	$wrapper = readme_banner( '', 'Banner Png Large' );
	WpState::reset();
	expect( $wrapper )->toBe( Banner::render( '', 'Banner Png Large' ) );

	WpState::reset();
	$wrapper = readme_info(
		array(
			'name'  => 'Fixture Plugin',
			'data'  => 'version',
			'cache' => '',
		),
		''
	);
	WpState::reset();
	expect( $wrapper )->toBe(
		Info::render(
			array(
				'name'  => 'Fixture Plugin',
				'data'  => 'version',
				'cache' => '',
			),
			''
		)
	);

	WpState::reset();
	$wrapper = readme_parser_get_readme( 'Fixture Plugin' );
	WpState::reset();
	expect( $wrapper )->toBe( Fetcher::getReadme( 'Fixture Plugin' ) );

	expect( readme_parser_is_it_excluded( 'changelog', 'description,changelog,links' ) )
		->toBe( Sections::isExcluded( 'changelog', 'description,changelog,links' ) );

	expect( readme_parser_get_section_name( '## Installation ##', 2 ) )
		->toBe( Sections::getSectionName( '## Installation ##', 2 ) );

	expect( readme_parser_display_links( 'https://example.com/download.zip', '_self', 'yes', '1.2.3', array( 0 => 0 ), 'Fixture Plugin' ) )
		->toBe( Links::display( 'https://example.com/download.zip', '_self', 'yes', '1.2.3', array( 0 => 0 ), 'Fixture Plugin' ) );

	WpState::reset();
	$wrapper = readme_parser_check_img_exists( 'http://plugins.svn.wordpress.org/banner-png-large/assets/banner-1544x500.', 'png' );
	WpState::reset();
	expect( $wrapper )->toBe( Fetcher::checkImgExists( 'http://plugins.svn.wordpress.org/banner-png-large/assets/banner-1544x500.', 'png' ) );

	expect( readme_parser_strip_list( 'alice, bob', 'c', '_blank', 'yes' ) )
		->toBe( Links::stripList( 'alice, bob', 'c', '_blank', 'yes' ) );

	$url = 'https://example.com/readme.txt';
	WpState::reset();
	WpState::route( 'GET', $url, WpState::response( 200, "=== Example ===\n" ) );
	$wrapper = readme_parser_get_file( $url );
	WpState::reset();
	WpState::route( 'GET', $url, WpState::response( 200, "=== Example ===\n" ) );
	expect( $wrapper )->toBe( Fetcher::getFile( $url ) );

	expect( readme_parser_get_list( 'one,,two,three,,four', ',,' ) )
		->toBe( Sections::getList( 'one,,two,three,,four', ',,' ) );

	expect( readme_parser_report_error( 'Bad <tag>', 'Plugin & Co', false ) )
		->toBe( ErrorReporter::report( 'Bad <tag>', 'Plugin & Co', false ) );

	ob_start();
	$wrapper_return = readme_parser_report_error( 'Bad <tag>', 'Plugin & Co' );
	$wrapper_output = ob_get_clean();
	ob_start();
	$class_return = ErrorReporter::report( 'Bad <tag>', 'Plugin & Co' );
	$class_output = ob_get_clean();
	expect( $wrapper_return )->toBe( $class_return );
	expect( $wrapper_output )->toBe( $class_output );

	expect( readme_parser_set_plugin_meta( array(), 'wp-readme-parser/wp-readme-parser.php' ) )
		->toBe( PluginRowMeta::setPluginMeta( array(), 'wp-readme-parser/wp-readme-parser.php' ) );
} );

test( 'compatibility wrappers accept legacy parameter names as named arguments', function () {
	expect( readme_parser_get_list( input: 'a|b', seperator: '|' ) )->toBe(
		array(
			1 => 'a',
			2 => 'b',
			0 => 2,
		)
	);

	expect( readme_parser_report_error( error: 'Bad', plugin_name: 'Plugin', echo: false ) )
		->toBe( ErrorReporter::report( 'Bad', 'Plugin', false ) );
} );

test( 'compatibility wrappers work immediately after plugin load before plugins_loaded fires', function () {
	$root    = dirname( __DIR__, 2 );
	$helper  = __DIR__ . '/Support/compatBeforeHooks.php';
	$command = escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $helper ) . ' ' . escapeshellarg( $root );
	$lines   = array();
	$status  = 0;
	exec( $command . ' 2>&1', $lines, $status );

	expect( $status )->toBe( 0 );
	$data = json_decode( implode( "\n", $lines ), true, 512, JSON_THROW_ON_ERROR );

	expect( $data['hooks'] )->toBe( array( 'plugins_loaded' ) );
	expect( $data['shortcodes'] )->toBe( array() );
	expect( $data['parser'] )->toBeTrue();
	expect( $data['banner'] )->toContain( 'banner-1544x500.png' );
	expect( $data['info'] )->toBe( '1.0.0' );
} );

test( 'compatibility wrappers work directly without plugin hooks being registered', function () {
	WpState::reset();
	WpState::$hooks      = array();
	WpState::$shortcodes = array();

	$captured = Diagnostics::capture(
		static function () {
			return array(
				'parser' => readme_parser( array( 'cache' => '' ), 'Fixture Plugin' ),
				'banner' => readme_banner( '', 'Banner Png Large' ),
				'info'   => readme_info(
					array(
						'name'  => 'Fixture Plugin',
						'data'  => 'version',
						'cache' => '',
					),
					''
				),
				'meta'   => readme_parser_set_plugin_meta( array(), 'wp-readme-parser/wp-readme-parser.php' ),
			);
		}
	);

	expect( $captured['diagnostics'] )->toBeEmpty();
	expect( $captured['result']['parser'] )->toContain( '<h2>Description</h2>' );
	expect( $captured['result']['banner'] )->toContain( 'banner-1544x500.png' );
	expect( $captured['result']['info'] )->toBe( '1.0.0' );
	expect( $captured['result']['meta'] )->toBe(
		array( '<a href="https://wordpress.org/support/plugin/wp-readme-parser">Support</a>' )
	);
	expect( WpState::$hooks )->toBeEmpty();
	expect( WpState::$shortcodes )->toBeEmpty();
} );
