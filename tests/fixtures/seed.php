<?php
/**
 * Seed WordPress content for the end-to-end tests.
 *
 * Intended to be run with `wp eval-file`. The script is idempotent so it can be
 * run repeatedly without creating duplicate pages.
 *
 * @package Artiss-README-Parser
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$arp_test_pages = array(
	'readme-smoke'  => array(
		'title'   => 'Readme Smoke',
		'content' => '[readme cache=""]Fixture Plugin[/readme]',
	),
	'readme-info'   => array(
		'title'   => 'Readme Info',
		'content' => '[readme_info name="Fixture Plugin" data="version" cache=""]',
	),
	'readme-banner' => array(
		'title'   => 'Readme Banner',
		'content' => '[readme_banner]Fixture Plugin[/readme_banner]',
	),
	'readme-error'  => array(
		'title'   => 'Readme Error',
		'content' => '[readme include="x" exclude="y"]Fixture Plugin[/readme]',
	),
	'readme-xss'    => array(
		'title'   => 'Readme XSS',
		'content' => '[readme_info name="<script>alert(1)</script>" data="version" cache=""]',
	),
	'readme-xss-links' => array(
		'title'   => 'Readme XSS Links',
		'content' => '[readme target=\'x" onmouseover="alert(2)\' cache=""]https://plugins.svn.wordpress.org/fixture-plugin/trunk/readme.txt[/readme]',
	),
	'readme-ssrf'   => array(
		'title'   => 'Readme SSRF',
		'content' => '[readme cache=""]http://127.0.0.1:11001/wp-json/[/readme]',
	),
	'readme-malicious' => array(
		'title'   => 'Readme Malicious',
		'content' => '[readme cache=""]https://plugins.svn.wordpress.org/malicious-plugin/trunk/readme.txt[/readme]',
	),
);

foreach ( $arp_test_pages as $slug => $page ) {
	$existing = get_page_by_path( $slug, OBJECT, 'page' );

	$post_data = array(
		'post_title'   => $page['title'],
		'post_name'    => $slug,
		'post_content' => $page['content'],
		'post_status'  => 'publish',
		'post_type'    => 'page',
	);

	if ( $existing ) {
		$post_data['ID'] = $existing->ID;
		wp_update_post( $post_data );
	} else {
		wp_insert_post( $post_data );
	}
}

update_option( 'permalink_structure', '/%postname%/' );
flush_rewrite_rules();

global $wpdb;

if ( isset( $wpdb ) ) {
	$arp_transient_like         = $wpdb->esc_like( '_transient_arp_' ) . '%';
	$arp_transient_timeout_like = $wpdb->esc_like( '_transient_timeout_arp_' ) . '%';

	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$arp_transient_like,
			$arp_transient_timeout_like
		)
	);
}

if ( class_exists( 'WP_CLI' ) ) {
	WP_CLI::success( 'Seeded Plugin README Parser test pages.' );
} else {
	echo "Seeded Plugin README Parser test pages.\n";
}
