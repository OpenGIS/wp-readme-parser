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
	// Existing smoke and security fixtures.
	'readme-smoke'                    => array(
		'title'   => 'Readme Smoke',
		'content' => '[readme cache=""]Fixture Plugin[/readme]',
	),
	'readme-info'                     => array(
		'title'   => 'Readme Info',
		'content' => '[readme_info name="Fixture Plugin" data="version" cache=""]',
	),
	'readme-banner'                   => array(
		'title'   => 'Readme Banner',
		'content' => '[readme_banner]Fixture Plugin[/readme_banner]',
	),
	'readme-error'                    => array(
		'title'   => 'Readme Error',
		'content' => '[readme include="x" exclude="y"]Fixture Plugin[/readme]',
	),
	'readme-xss'                      => array(
		'title'   => 'Readme XSS',
		'content' => '[readme_info name="<script>alert(1)</script>" data="version" cache=""]',
	),
	'readme-xss-links'                => array(
		'title'   => 'Readme XSS Links',
		'content' => '[readme target=\'x" onmouseover="alert(2)\' cache=""]https://plugins.svn.wordpress.org/fixture-plugin/trunk/readme.txt[/readme]',
	),
	'readme-ssrf'                     => array(
		'title'   => 'Readme SSRF',
		'content' => '[readme cache=""]http://127.0.0.1:11001/wp-json/[/readme]',
	),
	'readme-malicious'                => array(
		'title'   => 'Readme Malicious',
		'content' => '[readme cache=""]https://plugins.svn.wordpress.org/malicious-plugin/trunk/readme.txt[/readme]',
	),

	// Meta, exclude, include, ignore and links handling.
	'readme-meta'                     => array(
		'title'   => 'Readme Meta',
		'content' => '[readme cache=""]Meta Plugin[/readme]',
	),
	'readme-exclude-meta'             => array(
		'title'   => 'Readme Exclude Meta',
		'content' => '[readme exclude="meta" cache=""]Meta Plugin[/readme]',
	),
	'readme-exclude-head'             => array(
		'title'   => 'Readme Exclude Head',
		'content' => '[readme exclude="head" cache=""]Meta Plugin[/readme]',
	),
	'readme-exclude-contributors'     => array(
		'title'   => 'Readme Exclude Contributors',
		'content' => '[readme exclude="contributors" cache=""]Meta Plugin[/readme]',
	),
	'readme-exclude-tags'             => array(
		'title'   => 'Readme Exclude Tags',
		'content' => '[readme exclude="tags" cache=""]Meta Plugin[/readme]',
	),
	'readme-exclude-donate'           => array(
		'title'   => 'Readme Exclude Donate',
		'content' => '[readme exclude="donate" cache=""]Meta Plugin[/readme]',
	),
	'readme-exclude-requires'         => array(
		'title'   => 'Readme Exclude Requires',
		'content' => '[readme exclude="requires" cache=""]Meta Plugin[/readme]',
	),
	'readme-exclude-tested'           => array(
		'title'   => 'Readme Exclude Tested',
		'content' => '[readme exclude="tested" cache=""]Meta Plugin[/readme]',
	),
	'readme-exclude-license-uri'      => array(
		'title'   => 'Readme Exclude License URI',
		'content' => '[readme exclude="license uri" cache=""]Meta Plugin[/readme]',
	),
	'readme-exclude-stable'           => array(
		'title'   => 'Readme Exclude Stable',
		'content' => '[readme exclude="stable" cache=""]Meta Plugin[/readme]',
	),
	'readme-exclude-sections'         => array(
		'title'   => 'Readme Exclude Sections',
		'content' => '[readme exclude="changelog,installation,links" cache=""]Meta Plugin[/readme]',
	),
	'readme-include-sections'         => array(
		'title'   => 'Readme Include Sections',
		'content' => '[readme include="description,changelog" cache=""]Meta Plugin[/readme]',
	),
	'readme-include-links'            => array(
		'title'   => 'Readme Include Links',
		'content' => '[readme include="description,links" cache=""]Meta Plugin[/readme]',
	),
	'readme-include-meta'             => array(
		'title'   => 'Readme Include Meta',
		'content' => '[readme include="meta" cache=""]Meta Plugin[/readme]',
	),
	'readme-exclude-links'            => array(
		'title'   => 'Readme Exclude Links',
		'content' => '[readme exclude="links" cache=""]Meta Plugin[/readme]',
	),
	'readme-include-links-only'       => array(
		'title'   => 'Readme Include Links Only',
		'content' => '[readme include="links" cache=""]Meta Plugin[/readme]',
	),
	'readme-include-head'             => array(
		'title'   => 'Readme Include Head',
		'content' => '[readme include="head" cache=""]Meta Plugin[/readme]',
	),
	'readme-ignore'                   => array(
		'title'   => 'Readme Ignore',
		'content' => '[readme ignore="Contributors: alice, bob,,Meta fixture body.,,Install the meta plugin." cache=""]Meta Plugin[/readme]',
	),
	'readme-links-description'        => array(
		'title'   => 'Readme Links Description',
		'content' => '[readme links="description" cache=""]Meta Plugin[/readme]',
	),
	'readme-links-mirror'             => array(
		'title'   => 'Readme Links Mirror',
		'content' => '[readme mirror="https://example.com/mirror-one.zip,,https://example.com/mirror-two.zip" cache=""]Fixture Plugin[/readme]',
	),
	'readme-links-attributes'         => array(
		'title'   => 'Readme Links Attributes',
		'content' => '[readme target="_self" nofollow="Yes" mirror="https://example.com/mirror-one.zip,,https://example.com/mirror-two.zip" cache=""]Meta Plugin[/readme]',
	),
	'readme-target-top'               => array(
		'title'   => 'Readme Target Top',
		'content' => '[readme target="_top" nofollow=" yes " cache=""]Fixture Plugin[/readme]',
	),
	'readme-version-tag'              => array(
		'title'   => 'Readme Version Tag',
		'content' => '[readme version="1.0" cache=""]Fixture Plugin[/readme]',
	),
	'readme-version-nonnumeric'       => array(
		'title'   => 'Readme Version Nonnumeric',
		'content' => '[readme version="1.0.0" cache=""]Fixture Plugin[/readme]',
	),
	'readme-version-missing'          => array(
		'title'   => 'Readme Version Missing',
		'content' => '[readme version="2.0" cache=""]Fixture Plugin[/readme]',
	),
	'readme-url-name'                 => array(
		'title'   => 'Readme URL Name',
		'content' => '[readme name="Fixture Plugin" cache=""]https://plugins.svn.wordpress.org/fixture-plugin/trunk/readme.txt[/readme]',
	),
	'readme-url'                      => array(
		'title'   => 'Readme URL',
		'content' => '[readme cache=""]https://plugins.svn.wordpress.org/fixture-plugin/trunk/readme.txt[/readme]',
	),
	'readme-assets'                   => array(
		'title'   => 'Readme Assets',
		'content' => '[readme assets="yes" cache=""]Fixture Plugin[/readme]',
	),
	'readme-nostable'                 => array(
		'title'   => 'Readme No Stable Tag',
		'content' => '[readme cache=""]No Stable Plugin[/readme]',
	),

	// Screenshots and trunk handling.
	'readme-screenshots'              => array(
		'title'   => 'Readme Screenshots',
		'content' => '[readme cache=""]Screens Plugin[/readme]',
	),
	'readme-trunk'                    => array(
		'title'   => 'Readme Trunk',
		'content' => '[readme cache=""]Trunk Plugin[/readme]',
	),

	// Banner fallback order and error handling.
	'banner-png-large'                => array(
		'title'   => 'Banner PNG Large',
		'content' => '[readme_banner]Banner Png Large[/readme_banner]',
	),
	'banner-jpg-large'                => array(
		'title'   => 'Banner JPG Large',
		'content' => '[readme_banner]Banner Jpg Large[/readme_banner]',
	),
	'banner-png-small'                => array(
		'title'   => 'Banner PNG Small',
		'content' => '[readme_banner]Banner Png Small[/readme_banner]',
	),
	'banner-jpg-small'                => array(
		'title'   => 'Banner JPG Small',
		'content' => '[readme_banner]Banner Jpg Small[/readme_banner]',
	),
	'banner-both-large'               => array(
		'title'   => 'Banner Both Large',
		'content' => '[readme_banner]Banner Both Large[/readme_banner]',
	),
	'banner-both-small'               => array(
		'title'   => 'Banner Both Small',
		'content' => '[readme_banner]Banner Both Small[/readme_banner]',
	),
	'banner-jpg-over-small'           => array(
		'title'   => 'Banner JPG Over Small',
		'content' => '[readme_banner]Banner Jpg Over Small[/readme_banner]',
	),
	'banner-none'                     => array(
		'title'   => 'Banner None',
		'content' => 'Before [readme_banner]Banner None[/readme_banner] After',
	),
	'banner-empty'                    => array(
		'title'   => 'Banner Empty',
		'content' => 'Before [readme_banner][/readme_banner] After',
	),

	// readme_info data modes and error handling.
	'readme-info-download'            => array(
		'title'   => 'Readme Info Download',
		'content' => '[readme_info name="Fixture Plugin" data="download" cache=""]Download Fixture Plugin[/readme_info]',
	),
	'readme-info-forum'               => array(
		'title'   => 'Readme Info Forum',
		'content' => '[readme_info name="Fixture Plugin" data="forum" cache=""]Fixture Forum[/readme_info]',
	),
	'readme-info-wordpress'           => array(
		'title'   => 'Readme Info WordPress',
		'content' => '[readme_info name="Fixture Plugin" data="wordpress" cache=""]Fixture on WordPress[/readme_info]',
	),
	'readme-info-attributes'          => array(
		'title'   => 'Readme Info Attributes',
		'content' => '[readme_info name="Fixture Plugin" data="download" target="_self" nofollow="Yes" cache=""]Download Self[/readme_info]' . "\n"
			. '[readme_info name="Fixture Plugin" data="forum" target="bogus" cache=""]Forum Bogus[/readme_info]' . "\n"
			. '[readme_info name="Fixture Plugin" data="wordpress" target="_top" nofollow=" yes " cache=""]WordPress Trim[/readme_info]' . "\n"
			. '[readme_info name="Fixture Plugin" data="download" cache=""]Download Default[/readme_info]',
	),
	'readme-info-invalid-data'        => array(
		'title'   => 'Readme Info Invalid Data',
		'content' => '[readme_info name="Fixture Plugin" data="bogus" cache=""]',
	),
	'readme-info-missing-data'        => array(
		'title'   => 'Readme Info Missing Data',
		'content' => '[readme_info name="Fixture Plugin" cache=""]',
	),
	'readme-info-missing-version'     => array(
		'title'   => 'Readme Info Missing Version',
		'content' => '[readme_info name="No Stable Plugin" data="version" cache=""]',
	),
	'readme-info-missing-download'    => array(
		'title'   => 'Readme Info Missing Download',
		'content' => '[readme_info name="No Stable Plugin" data="download" cache=""]Download[/readme_info]',
	),
	'readme-info-missing-file'        => array(
		'title'   => 'Readme Info Missing File',
		'content' => '[readme_info name="Missing Plugin" data="version" cache=""]',
	),
	'readme-info-nameless-forum'      => array(
		'title'   => 'Readme Info Nameless Forum',
		'content' => '[readme_info name="https://plugins.svn.wordpress.org/nameless-plugin/trunk/readme.txt" data="forum" cache=""]Nameless Forum[/readme_info]',
	),
	'readme-info-nameless-download'   => array(
		'title'   => 'Readme Info Nameless Download',
		'content' => '[readme_info name="https://plugins.svn.wordpress.org/nameless-plugin/trunk/readme.txt" data="download" cache=""]Nameless Download[/readme_info]',
	),

	// Malformed and unfetchable READMEs.
	'readme-error-doctype'            => array(
		'title'   => 'Readme Error Doctype',
		'content' => '[readme cache=""]Doctype Plugin[/readme]',
	),
	'readme-error-nonewline'          => array(
		'title'   => 'Readme Error No Newline',
		'content' => '[readme cache=""]No Newline Plugin[/readme]',
	),
	'readme-error-empty'              => array(
		'title'   => 'Readme Error Empty',
		'content' => '[readme cache=""]Empty Plugin[/readme]',
	),
	'readme-error-http500'            => array(
		'title'   => 'Readme Error HTTP 500',
		'content' => '[readme cache=""]Http500 Plugin[/readme]',
	),
	'readme-error-offline'            => array(
		'title'   => 'Readme Error Offline',
		'content' => '[readme cache=""]Offline Plugin[/readme]',
	),
	'readme-error-missing'            => array(
		'title'   => 'Readme Error Missing',
		'content' => '[readme cache=""]Missing Plugin[/readme]',
	),
	'readme-bad-scheme'               => array(
		'title'   => 'Readme Bad Scheme',
		'content' => '[readme cache=""]ftp://example.com/readme.txt[/readme]',
	),

	// Golden-output parity pages.
	'golden-rich'                     => array(
		'title'   => 'Golden Rich',
		'content' => '[readme cache=""]Rich Plugin[/readme]',
	),
	'golden-links-description'        => array(
		'title'   => 'Golden Links Description',
		'content' => '[readme links="description" cache=""]Rich Plugin[/readme]',
	),
	'golden-exclude'                  => array(
		'title'   => 'Golden Exclude',
		'content' => '[readme exclude="meta,changelog" cache=""]Rich Plugin[/readme]',
	),
	'golden-include'                  => array(
		'title'   => 'Golden Include',
		'content' => '[readme include="description,screenshots,links" cache=""]Rich Plugin[/readme]',
	),
	'golden-attributes'               => array(
		'title'   => 'Golden Attributes',
		'content' => '[readme target="_self" nofollow="Yes" mirror="https://example.com/mirror.zip" cache=""]Rich Plugin[/readme]',
	),

	// Cache key coverage: each shortcode differs by one attribute.
	'readme-cache-keys'               => array(
		'title'   => 'Readme Cache Keys',
		'content' => implode(
			"\n",
			array(
				'[readme cache="60"]Fixture Plugin[/readme]',
				'[readme cache="60" exclude="changelog"]Fixture Plugin[/readme]',
				'[readme cache="60" include="description"]Fixture Plugin[/readme]',
				'[readme cache="60" ignore="First feature"]Fixture Plugin[/readme]',
				'[readme cache="60" links="description"]Fixture Plugin[/readme]',
				'[readme cache="60" target="_self"]Fixture Plugin[/readme]',
				'[readme cache="60" nofollow="Yes"]Fixture Plugin[/readme]',
				'[readme cache="60" mirror="https://example.com/cache-mirror.zip"]Fixture Plugin[/readme]',
				'[readme cache="60" assets="yes"]Fixture Plugin[/readme]',
				'[readme cache="60" version="1.0"]Fixture Plugin[/readme]',
				'[readme cache="60" name="Cached Name"]https://plugins.svn.wordpress.org/fixture-plugin/trunk/readme.txt[/readme]',
				'[readme cache="60"]Meta Plugin[/readme]',
			)
		),
	),

	// Content Reveal integration (stub is only active on this page).
	'readme-content-reveal'           => array(
		'title'   => 'Readme Content Reveal',
		'content' => '[readme cache="60" hide="Changelog" scr_url="https://example.com/reveal-a/" scr_ext="png"]Fixture Plugin[/readme]' . "\n"
			. '[readme cache="60" hide="Description" scr_url="https://example.com/reveal-b/" scr_ext="gif"]Fixture Plugin[/readme]',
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
