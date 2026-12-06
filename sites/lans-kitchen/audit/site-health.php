<?php
/**
 * Core Site Health "direct" tests as JSON (PLAN T07, replaces the Health Check plugin screen).
 * Usage (from the project root):
 *   bash scripts/wp.sh lans-kitchen eval-file sites/lans-kitchen/audit/site-health.php > sites/lans-kitchen/audit/before/site-health.json
 * Read-only: only the direct (local) tests run; async tests that call external services are skipped.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_Site_Health' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-site-health.php';
}
require_once ABSPATH . 'wp-admin/includes/admin.php';

$lk_health = WP_Site_Health::get_instance();
$lk_tests  = WP_Site_Health::get_tests();
$lk_out    = array(
	'state'   => get_option( 'lk_seed_state' ),
	'wp'      => get_bloginfo( 'version' ),
	'php'     => PHP_VERSION,
	'results' => array(),
	'skipped' => array_keys( $lk_tests['async'] ),
);

foreach ( $lk_tests['direct'] as $lk_key => $lk_test ) {
	$lk_result = null;
	if ( is_string( $lk_test['test'] ) ) {
		$lk_method = 'get_test_' . $lk_test['test'];
		if ( method_exists( $lk_health, $lk_method ) && is_callable( array( $lk_health, $lk_method ) ) ) {
			$lk_result = $lk_health->$lk_method();
		}
	} elseif ( is_callable( $lk_test['test'] ) ) {
		$lk_result = call_user_func( $lk_test['test'] );
	}
	if ( ! is_array( $lk_result ) ) {
		continue;
	}
	$lk_out['results'][] = array(
		'test'   => $lk_key,
		'status' => $lk_result['status'] ?? '',
		'label'  => wp_strip_all_tags( $lk_result['label'] ?? '' ),
	);
}

$lk_count = array_count_values( array_column( $lk_out['results'], 'status' ) );

$lk_out['summary'] = array(
	'good'        => $lk_count['good'] ?? 0,
	'recommended' => $lk_count['recommended'] ?? 0,
	'critical'    => $lk_count['critical'] ?? 0,
);

echo wp_json_encode( $lk_out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n";
