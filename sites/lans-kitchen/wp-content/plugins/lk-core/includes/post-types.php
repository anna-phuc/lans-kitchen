<?php
/**
 * Dish data (PLAN section 3, T11): post type lk_dish, taxonomy lk_course and dish meta.
 *
 * Registered in the plugin, not in the theme, so the menu survives a theme switch. Dishes have no single page
 * (publicly_queryable = false); they are shown by the [lk_menu] and [lk_featured_dishes] shortcodes.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'lk_core_register_dish_types' );

/**
 * Allowed dietary labels (DR-07 added "peanuts").
 *
 * @return array<string,string> Slug => label.
 */
function lk_core_dietary_labels() {
	return array(
		'vegetarian'  => __( 'Vegetarian', 'lk' ),
		'gluten-free' => __( 'Gluten-free', 'lk' ),
		'spicy'       => __( 'Spicy', 'lk' ),
		'peanuts'     => __( 'Peanuts', 'lk' ),
	);
}

/**
 * Register the post type, the taxonomy and the meta fields.
 */
function lk_core_register_dish_types() {
	register_post_type(
		'lk_dish',
		array(
			'labels'              => array(
				'name'               => __( 'Dishes', 'lk' ),
				'singular_name'      => __( 'Dish', 'lk' ),
				'add_new_item'       => __( 'Add new dish', 'lk' ),
				'edit_item'          => __( 'Edit dish', 'lk' ),
				'new_item'           => __( 'New dish', 'lk' ),
				'view_item'          => __( 'View dish', 'lk' ),
				'search_items'       => __( 'Search dishes', 'lk' ),
				'not_found'          => __( 'No dishes found.', 'lk' ),
				'not_found_in_trash' => __( 'No dishes found in Trash.', 'lk' ),
				'all_items'          => __( 'All dishes', 'lk' ),
				'menu_name'          => __( 'Menu dishes', 'lk' ),
			),
			'public'              => true,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'has_archive'         => false,
			'rewrite'             => false,
			'query_var'           => false,
			'show_in_rest'        => true,
			'show_in_nav_menus'   => false,
			'menu_icon'           => 'dashicons-food',
			'menu_position'       => 21,
			'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'custom-fields' ),
		)
	);

	register_taxonomy(
		'lk_course',
		array( 'lk_dish' ),
		array(
			'labels'             => array(
				'name'          => __( 'Courses', 'lk' ),
				'singular_name' => __( 'Course', 'lk' ),
				'all_items'     => __( 'All courses', 'lk' ),
				'edit_item'     => __( 'Edit course', 'lk' ),
				'add_new_item'  => __( 'Add new course', 'lk' ),
				'menu_name'     => __( 'Courses', 'lk' ),
			),
			'hierarchical'       => true,
			'public'             => true,
			'publicly_queryable' => false,
			'rewrite'            => false,
			'query_var'          => false,
			'show_in_rest'       => true,
			'show_admin_column'  => true,
			'show_in_nav_menus'  => false,
		)
	);

	$auth = 'lk_core_dish_meta_auth';

	register_post_meta(
		'lk_dish',
		'lk_price',
		array(
			'type'              => 'number',
			'description'       => __( 'Price in US dollars.', 'lk' ),
			'single'            => true,
			'default'           => 0,
			'show_in_rest'      => true,
			'sanitize_callback' => 'lk_core_sanitize_price',
			'auth_callback'     => $auth,
		)
	);
	register_post_meta(
		'lk_dish',
		'lk_name_vi',
		array(
			'type'              => 'string',
			'description'       => __( 'Vietnamese name of the dish.', 'lk' ),
			'single'            => true,
			'default'           => '',
			'show_in_rest'      => true,
			'sanitize_callback' => 'lk_core_sanitize_text_meta',
			'auth_callback'     => $auth,
		)
	);
	register_post_meta(
		'lk_dish',
		'lk_dietary',
		array(
			'type'              => 'string',
			'description'       => __( 'Dietary labels, comma separated (vegetarian, gluten-free, spicy, peanuts).', 'lk' ),
			'single'            => true,
			'default'           => '',
			'show_in_rest'      => true,
			'sanitize_callback' => 'lk_core_sanitize_dietary',
			'auth_callback'     => $auth,
		)
	);
	register_post_meta(
		'lk_dish',
		'lk_featured',
		array(
			'type'              => 'boolean',
			'description'       => __( 'Show the dish on the Home page.', 'lk' ),
			'single'            => true,
			'default'           => false,
			'show_in_rest'      => true,
			'sanitize_callback' => 'lk_core_sanitize_bool',
			'auth_callback'     => $auth,
		)
	);
}

/**
 * Only users who can edit the dish may change its meta.
 *
 * @param bool   $allowed  Unused.
 * @param string $meta_key Unused.
 * @param int    $post_id  Post ID.
 * @return bool
 */
function lk_core_dish_meta_auth( $allowed, $meta_key, $post_id ) {
	unset( $allowed, $meta_key );
	return current_user_can( 'edit_post', (int) $post_id );
}

/**
 * Price: non-negative number rounded to cents. Arrays and other non-scalars become 0.
 *
 * @param mixed $value Raw value.
 * @return float
 */
function lk_core_sanitize_price( $value ) {
	if ( ! is_scalar( $value ) ) {
		return 0.0;
	}
	$value = str_replace( array( '$', ',', ' ' ), '', (string) $value );
	if ( ! is_numeric( $value ) ) {
		return 0.0;
	}
	return max( 0.0, round( (float) $value, 2 ) );
}

/**
 * Plain text meta.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function lk_core_sanitize_text_meta( $value ) {
	return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
}

/**
 * Dietary labels: keep known slugs only, in canonical order, comma separated.
 *
 * @param mixed $value Raw value (string "a, b" or array of slugs).
 * @return string
 */
function lk_core_sanitize_dietary( $value ) {
	if ( is_string( $value ) ) {
		$value = explode( ',', $value );
	}
	if ( ! is_array( $value ) ) {
		return '';
	}
	$given = array();
	foreach ( $value as $item ) {
		if ( is_scalar( $item ) ) {
			$given[] = sanitize_key( trim( (string) $item ) );
		}
	}
	$keep = array_values( array_intersect( array_keys( lk_core_dietary_labels() ), $given ) );
	return implode( ', ', $keep );
}

/**
 * Boolean meta.
 *
 * @param mixed $value Raw value.
 * @return bool
 */
function lk_core_sanitize_bool( $value ) {
	return is_scalar( $value ) && (bool) filter_var( $value, FILTER_VALIDATE_BOOLEAN );
}

/**
 * Dietary slugs of a dish.
 *
 * @param int $post_id Dish ID.
 * @return string[]
 */
function lk_core_dish_dietary( $post_id ) {
	$csv = (string) get_post_meta( $post_id, 'lk_dietary', true );
	if ( '' === $csv ) {
		return array();
	}
	return array_values( array_filter( array_map( 'trim', explode( ',', $csv ) ) ) );
}

/**
 * All published dishes in menu order, grouped by course (one query; meta and term caches are primed).
 *
 * @return array<int,array{term:WP_Term,dishes:WP_Post[]}> Course groups in term order.
 */
function lk_core_menu_groups() {
	$terms = get_terms(
		array(
			'taxonomy'   => 'lk_course',
			'hide_empty' => true,
			'meta_key'   => 'lk_order', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'orderby'    => 'meta_value_num',
			'order'      => 'ASC',
		)
	);
	if ( is_wp_error( $terms ) || ! $terms ) {
		return array();
	}

	$dishes = get_posts(
		array(
			'post_type'      => 'lk_dish',
			'post_status'    => 'publish',
			'posts_per_page' => 200, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- One query for the whole menu (16 dishes), bounded.
			'orderby'        => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'no_found_rows'  => true,
		)
	);

	$groups = array();
	foreach ( $terms as $term ) {
		$groups[ $term->term_id ] = array(
			'term'   => $term,
			'dishes' => array(),
		);
	}
	foreach ( $dishes as $dish ) {
		$course = get_the_terms( $dish, 'lk_course' );
		if ( ! $course || is_wp_error( $course ) ) {
			continue;
		}
		$first = reset( $course );
		if ( isset( $groups[ $first->term_id ] ) ) {
			$groups[ $first->term_id ]['dishes'][] = $dish;
		}
	}
	return array_values(
		array_filter(
			$groups,
			static function ( $group ) {
				return ! empty( $group['dishes'] );
			}
		)
	);
}
