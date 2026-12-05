<?php
/**
 * Standalone regression checks for the shortcode link target attribute.
 *
 * Run with: php tests/test-target-escaping.php
 *
 * The plugin normally runs inside WordPress. These small stubs let the link
 * builders execute without loading WordPress or making network requests.
 */

error_reporting(E_ALL);

function esc_attr($text) {
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function __($text, $domain = null) {
    return $text;
}

function add_shortcode($tag, $callback) {
}

function shortcode_atts($defaults, $attributes) {
    return array_merge($defaults, $attributes);
}

function get_transient($key) {
    return isset($GLOBALS['arp_test_transients'][$key])
        ? $GLOBALS['arp_test_transients'][$key]
        : false;
}

function do_shortcode($content) {
    return $content;
}

require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/generate-output.php';

$payload = '" onmouseover="alert(1)" data-x="';
$escaped = esc_attr($payload);

$cache_key = 'arp_info_' . md5('sample' . '60');
$GLOBALS['arp_test_transients'][$cache_key] = [
    'version' => '1.2.3',
    'name' => 'sample',
];

$outputs = [
    [
        'html' => arp_display_links('https://example.invalid/readme.zip', $payload, '', '1.2.3', [1, 'https://example.invalid/mirror'], 'sample'),
        'expected_targets' => 4,
        'context' => 'download and plugin links',
    ],
    [
        'html' => arp_strip_list('alice,bob', 'c', $payload, ''),
        'expected_targets' => 2,
        'context' => 'contributor links',
    ],
    [
        'html' => readme_info([
            'name' => 'sample',
            'data' => 'download',
            'cache' => '60',
            'target' => $payload,
        ], 'Download'),
        'expected_targets' => 1,
        'context' => 'readme_info download link',
    ],
];

$failures = 0;
foreach ($outputs as $output) {
    $html = $output['html'];
    $raw_target = 'target="' . $payload . '"';
    $safe_target = 'target="' . $escaped . '"';
    $safe_count = substr_count($html, $safe_target);

    if (strpos($html, $raw_target) !== false) {
        fwrite(STDERR, "FAIL: unescaped target in {$output['context']}\n");
        $failures++;
    }

    if ($safe_count !== $output['expected_targets']) {
        fwrite(STDERR, "FAIL: expected {$output['expected_targets']} escaped targets in {$output['context']}, found {$safe_count}\n");
        $failures++;
    }
}

if ($failures > 0) {
    exit(1);
}

echo "PASS: all 7 link targets are escaped across display_links, strip_list, and readme_info.\n";
