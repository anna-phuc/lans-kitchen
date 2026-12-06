<?php
/**
 * AFTER state menus (PLAN T13, section 2): "Primary" in Hello's header location menu-1 and "Footer" in the child
 * theme's footer location. Run by seed/seed-after.sh:
 *   bash scripts/wp.sh lans-kitchen eval-file sites/lans-kitchen/seed/lib/menus-after.php
 *
 * Items point to pages by slug; a page that does not exist yet (About this project, Privacy Policy: T21) is skipped
 * and added on a later run. Items are only added, never removed. The old menus with the dead links (BEFORE state)
 * stay in the database, unassigned. Idempotent.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lk_menus = array(
	'menu-1' => array(
		'name'  => 'Primary',
		'items' => array(
			array( 'Home', 'home' ),
			array( 'Menu', 'menu' ),
			array( 'Catering', 'catering' ),
			array( 'Reservations', 'reservations' ),
			array( 'About', 'about' ),
			array( 'Contact', 'contact' ),
		),
	),
	'footer' => array(
		'name'  => 'Footer',
		'items' => array(
			array( 'Menu', 'menu' ),
			array( 'Catering', 'catering' ),
			array( 'Reservations', 'reservations' ),
			array( 'About this project', 'about-this-project' ),
			array( 'Privacy Policy', 'privacy-policy' ),
			array( 'Contact', 'contact' ),
		),
	),
);

$lk_locations = get_theme_mod( 'nav_menu_locations', array() );
$lk_locations = is_array( $lk_locations ) ? $lk_locations : array();
$lk_front     = (int) get_option( 'page_on_front' );

foreach ( $lk_menus as $lk_location => $lk_menu ) {
	$lk_obj = wp_get_nav_menu_object( $lk_menu['name'] );
	$lk_mid = $lk_obj ? (int) $lk_obj->term_id : (int) wp_create_nav_menu( $lk_menu['name'] );
	if ( ! $lk_obj ) {
		WP_CLI::log( "• menu '{$lk_menu['name']}' created" );
	}
	$lk_have = array();
	foreach ( (array) wp_get_nav_menu_items( $lk_mid, array( 'post_status' => 'any' ) ) as $lk_item ) {
		$lk_have[] = (int) $lk_item->object_id;
	}
	foreach ( $lk_menu['items'] as $lk_pos => $lk_def ) {
		$lk_page = 'home' === $lk_def[1] && $lk_front ? get_post( $lk_front ) : get_page_by_path( $lk_def[1] );
		if ( ! $lk_page || 'publish' !== $lk_page->post_status ) {
			WP_CLI::log( "  (page /{$lk_def[1]}/ not published yet, skipped)" );
			continue;
		}
		if ( in_array( (int) $lk_page->ID, $lk_have, true ) ) {
			continue;
		}
		wp_update_nav_menu_item(
			$lk_mid,
			0,
			array(
				'menu-item-title'     => $lk_def[0],
				'menu-item-type'      => 'post_type',
				'menu-item-object'    => 'page',
				'menu-item-object-id' => (int) $lk_page->ID,
				'menu-item-status'    => 'publish',
				'menu-item-position'  => $lk_pos + 1,
			)
		);
		WP_CLI::log( "• {$lk_menu['name']}: {$lk_def[0]} added" );
	}
	$lk_locations[ $lk_location ] = $lk_mid;
}
if ( get_theme_mod( 'nav_menu_locations' ) !== $lk_locations ) {
	set_theme_mod( 'nav_menu_locations', $lk_locations );
	WP_CLI::log( '• menu locations set (menu-1 = Primary, footer = Footer)' );
}
WP_CLI::success( 'Menus ready' );
