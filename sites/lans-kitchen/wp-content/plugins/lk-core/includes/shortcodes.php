<?php
/**
 * Front-end shortcodes (T11, T14, T16): [lk_menu], [lk_featured_dishes], [lk_hours], [lk_contact_list], [lk_map].
 *
 * Markup follows design/wireframes (classes .course, .dish, .card, .hours …); the styles live in lk-child.
 * Data comes from the lk_dish post type in one query per shortcode (meta and term caches primed).
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'lk_core_register_shortcodes' );

/**
 * Register the shortcodes.
 */
function lk_core_register_shortcodes() {
	add_shortcode( 'lk_menu', 'lk_core_menu_shortcode' );
	add_shortcode( 'lk_featured_dishes', 'lk_core_featured_dishes_shortcode' );
	add_shortcode( 'lk_hours', 'lk_core_hours_shortcode' );
	add_shortcode( 'lk_contact_list', 'lk_core_contact_list_shortcode' );
	add_shortcode( 'lk_map', 'lk_core_map_shortcode' );
}

/**
 * Inline SVG icon (24 x 24, stroke = currentColor, decorative). Self-contained so the plugin works with any theme.
 *
 * @param string $name      Icon name.
 * @param string $css_class Extra class.
 * @return string
 */
function lk_core_icon( $name, $css_class = '' ) {
	$paths = array(
		'alert-circle'  => '<circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/>',
		'arrow-right'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'check'         => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
		'chevron-down'  => '<path d="m6 9 6 6 6-6"/>',
		'clock'         => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'external-link' => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
		'flame'         => '<path d="M12 3c1 3.5 5 5.5 5 10a5 5 0 0 1-10 0c0-2 1-3 2-4 .3 1.2 1 2 2 2-.5-3 .3-5.5 1-8z"/>',
		'leaf'          => '<path d="M5 19C5 10 10 5 20 4c0 10-4 15-13 15z"/><path d="M5 19c2-5 5-8 9-10"/>',
		'map-pin'       => '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
		'phone'         => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
		'star'          => '<path d="M12 3l2.6 5.6 6.1.7-4.5 4.1 1.3 6.1L12 16.4 6.5 19.5l1.3-6.1-4.5-4.1 6.1-.7z"/>',
		'wheat-off'     => '<path d="M12 21V9M12 9c-2.5 0-4-1.5-4-4 2.5 0 4 1.5 4 4zM12 9c2.5 0 4-1.5 4-4-2.5 0-4 1.5-4 4zM12 14c-2.5 0-4-1.5-4-4M12 14c2.5 0 4-1.5 4-4"/><path d="M4 4l16 16"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="' . esc_attr( trim( 'icon ' . $css_class ) ) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/**
 * Dietary tags of a dish as a list.
 *
 * @param int $post_id Dish ID.
 * @return string
 */
function lk_core_dietary_tags( $post_id ) {
	$labels = lk_core_dietary_labels();
	$map    = array(
		'vegetarian'  => array( 'veg', 'leaf' ),
		'gluten-free' => array( 'gf', 'wheat-off' ),
		'spicy'       => array( 'spicy', 'flame' ),
		'peanuts'     => array( 'nuts', 'alert-circle' ),
	);
	$items  = '';
	foreach ( lk_core_dish_dietary( $post_id ) as $slug ) {
		if ( ! isset( $labels[ $slug ], $map[ $slug ] ) ) {
			continue;
		}
		$items .= '<li class="tag ' . esc_attr( $map[ $slug ][0] ) . '">' . lk_core_icon( $map[ $slug ][1] ) . esc_html( $labels[ $slug ] ) . '</li>';
	}
	return '' === $items ? '' : '<ul class="tags">' . $items . '</ul>';
}

/**
 * Plain-text description of a dish.
 *
 * @param WP_Post $dish  Dish.
 * @param bool    $short Use the excerpt (short card text) when there is one.
 * @return string
 */
function lk_core_dish_text( $dish, $short = false ) {
	$text = $short && '' !== trim( $dish->post_excerpt ) ? $dish->post_excerpt : $dish->post_content;
	return trim( wp_strip_all_tags( $text ) );
}

/**
 * One dish card (Home grid and "Lan's picks").
 *
 * @param WP_Post $dish    Dish.
 * @param string  $classes Card classes.
 * @return string
 */
function lk_core_dish_card( $dish, $classes ) {
	$name_vi = (string) get_post_meta( $dish->ID, 'lk_name_vi', true );
	$thumb   = (int) get_post_thumbnail_id( $dish );
	$html    = '<li class="' . esc_attr( $classes ) . '">';
	if ( $thumb ) {
		$html .= '<div class="zoom">' . wp_get_attachment_image(
			$thumb,
			'medium_large',
			false,
			array(
				'loading'  => 'lazy',
				'decoding' => 'async',
				'sizes'    => '(min-width: 1024px) 380px, (min-width: 768px) 46vw, 112px',
			)
		) . '</div>';
	}
	$html .= '<div class="card-body"><h3>';
	$html .= '' !== $name_vi ? '<span class="vi" lang="vi">' . esc_html( $name_vi ) . '</span><span class="en">' . esc_html( get_the_title( $dish ) ) . '</span>' : esc_html( get_the_title( $dish ) );
	$html .= '</h3><p>' . esc_html( lk_core_dish_text( $dish, true ) ) . '</p>';
	$html .= '<div class="card-foot"><span class="price">' . esc_html( lk_core_format_price( get_post_meta( $dish->ID, 'lk_price', true ) ) ) . '</span></div>';
	$html .= '</div></li>';
	return $html;
}

/**
 * Dishes selected by slug (keeps the given order) or the featured ones.
 *
 * @param string[] $slugs Dish slugs; empty = featured dishes.
 * @param int      $limit Max dishes.
 * @return WP_Post[]
 */
function lk_core_pick_dishes( $slugs, $limit ) {
	$args = array(
		'post_type'      => 'lk_dish',
		'post_status'    => 'publish',
		'posts_per_page' => $limit,
		'no_found_rows'  => true,
	);
	if ( $slugs ) {
		$args['post_name__in'] = $slugs;
		$args['orderby']       = 'post_name__in';
	} else {
		$args['meta_key']   = 'lk_featured'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		$args['meta_value'] = '1'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		$args['orderby']    = array(
			'menu_order' => 'ASC',
			'title'      => 'ASC',
		);
	}
	return get_posts( $args );
}

/**
 * Parse a comma-separated slug list from a shortcode attribute.
 *
 * @param mixed $value Attribute value.
 * @return string[]
 */
function lk_core_slug_list( $value ) {
	if ( ! is_string( $value ) || '' === trim( $value ) ) {
		return array();
	}
	return array_values( array_filter( array_map( 'sanitize_title', explode( ',', $value ) ) ) );
}

/**
 * [lk_featured_dishes limit="6" slugs="" layout="grid|picks"]
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function lk_core_featured_dishes_shortcode( $atts ) {
	$atts   = shortcode_atts(
		array(
			'limit'  => 6,
			'slugs'  => '',
			'layout' => 'grid',
		),
		is_array( $atts ) ? $atts : array(),
		'lk_featured_dishes'
	);
	$limit  = max( 1, min( 24, absint( $atts['limit'] ) ) );
	$dishes = lk_core_pick_dishes( lk_core_slug_list( $atts['slugs'] ), $limit );
	if ( ! $dishes ) {
		return '';
	}
	$picks = 'picks' === $atts['layout'];
	// The picks row scrolls sideways below 1024 px: keyboard users need a focus stop and a name (axe scrollable-region-focusable).
	$html = $picks
		? '<ul class="picks" tabindex="0" aria-label="' . esc_attr__( "Lan's picks, scroll sideways for more dishes", 'lk' ) . '">'
		: '<ul class="grid c3 lk-cards">';
	foreach ( $dishes as $dish ) {
		$html .= lk_core_dish_card( $dish, $picks ? 'card lk-reveal lk-lift' : 'card dish-card lk-reveal lk-lift' );
	}
	return $html . '</ul>';
}

/**
 * [lk_menu nav="yes" picks="pho-bo,bun-cha,bo-luc-lac" picks_title="Not sure what to order?"]
 *
 * Course chips (sticky), optional "Lan's picks" cards, then every course with anchors #starters, #mains …
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function lk_core_menu_shortcode( $atts ) {
	$atts   = shortcode_atts(
		array(
			'nav'         => 'yes',
			'picks'       => '',
			'picks_title' => __( 'Not sure what to order?', 'lk' ),
		),
		is_array( $atts ) ? $atts : array(),
		'lk_menu'
	);
	$groups = lk_core_menu_groups();
	if ( ! $groups ) {
		return '<p>' . esc_html__( 'The menu is being updated. Please call us for today\'s dishes.', 'lk' ) . '</p>';
	}

	$html = '<div class="lk-menu">';

	if ( 'no' !== $atts['nav'] ) {
		$html .= '<nav class="course-nav" aria-label="' . esc_attr__( 'Menu sections', 'lk' ) . '"><ul>';
		foreach ( $groups as $group ) {
			$html .= '<li><a class="chip" href="#' . esc_attr( $group['term']->slug ) . '">' . esc_html( $group['term']->name ) . '</a></li>';
		}
		$html .= '</ul></nav>';
	}

	$pick_slugs = lk_core_slug_list( $atts['picks'] );
	if ( $pick_slugs ) {
		$picks = lk_core_featured_dishes_shortcode(
			array(
				'slugs'  => implode( ',', $pick_slugs ),
				'limit'  => count( $pick_slugs ),
				'layout' => 'picks',
			)
		);
		if ( '' !== $picks ) {
			$html .= '<section class="section menu-picks" aria-labelledby="picks-h"><div class="wrap"><div class="section-head">'
				. '<span class="eyebrow">' . esc_html__( "Lan's picks", 'lk' ) . '</span>'
				. '<h2 id="picks-h">' . esc_html( $atts['picks_title'] ) . '</h2></div>' . $picks . '</div></section>';
		}
	}

	foreach ( $groups as $group ) {
		$term  = $group['term'];
		$id    = sanitize_html_class( $term->slug );
		$html .= '<section class="course" id="' . esc_attr( $id ) . '" aria-labelledby="' . esc_attr( $id ) . '-h"><div class="wrap">';
		$html .= '<div class="course-head"><h2 id="' . esc_attr( $id ) . '-h">' . esc_html( $term->name ) . '</h2></div>';
		if ( '' !== trim( $term->description ) ) {
			$html .= '<p class="course-note">' . esc_html( $term->description ) . '</p>';
		}
		$html .= '<ul class="dishes">';
		foreach ( $group['dishes'] as $dish ) {
			$name_vi = (string) get_post_meta( $dish->ID, 'lk_name_vi', true );
			$title   = '' !== $name_vi ? $name_vi : get_the_title( $dish );
			$fav     = get_post_meta( $dish->ID, 'lk_featured', true ) ? '<span class="fav">' . lk_core_icon( 'star' ) . esc_html__( 'House favorite', 'lk' ) . '</span>' : '';
			$html   .= '<li class="dish lk-reveal" data-dish="' . esc_attr( $dish->post_name ) . '">';
			// The pill follows the price in the source; CSS puts it after the name on wide screens and on its own line
			// below 480 px, so a long name never wraps around it (QC r1 BUG-014).
			$html .= '<div class="dish-head"><h3 class="vi"' . ( '' !== $name_vi ? ' lang="vi"' : '' ) . '>' . esc_html( $title ) . '</h3>';
			$html .= '<span class="leader" aria-hidden="true"></span><span class="price">' . esc_html( lk_core_format_price( get_post_meta( $dish->ID, 'lk_price', true ) ) ) . '</span>' . $fav . '</div>';
			if ( '' !== $name_vi ) {
				$html .= '<span class="en">' . esc_html( get_the_title( $dish ) ) . '</span>';
			}
			$html .= '<p>' . esc_html( lk_core_dish_text( $dish ) ) . '</p>' . lk_core_dietary_tags( $dish->ID ) . '</li>';
		}
		$html .= '</ul></div></section>';
	}

	return $html . '</div>';
}

/**
 * [lk_hours] Opening hours table (Home, Reservations, Contact).
 *
 * @return string
 */
function lk_core_hours_shortcode() {
	$hours = lk_core_opening_hours();
	$days  = $hours['days'];
	$first = (string) reset( $days );
	$last  = (string) end( $days );
	$range = lk_core_format_time( $hours['opens'] ) . ' – ' . lk_core_format_time( $hours['closes'] );

	$html  = '<table class="hours"><caption class="screen-reader-text">' . esc_html__( 'Opening hours', 'lk' ) . '</caption>';
	$html .= '<tr><th scope="row"><span class="d-long">' . esc_html( $first . ' – ' . $last ) . '</span>'
		. '<abbr class="d-short" title="' . esc_attr( $first . ' to ' . $last ) . '">' . esc_html( substr( $first, 0, 3 ) . ' – ' . substr( $last, 0, 3 ) ) . '</abbr></th>'
		. '<td>' . esc_html( $range ) . '</td></tr>';
	foreach ( (array) $hours['closed_days'] as $day ) {
		$html .= '<tr class="closed"><th scope="row">' . esc_html( (string) $day ) . '</th><td>' . esc_html__( 'Closed', 'lk' ) . '</td></tr>';
	}
	return $html . '</table>';
}

/**
 * [lk_contact_list] Address with directions link, phone and last seating.
 *
 * @return string
 */
function lk_core_contact_list_shortcode() {
	$biz   = lk_core_business();
	$hours = lk_core_opening_hours();
	$html  = '<ul class="contact-list">';
	$html .= '<li>' . lk_core_icon( 'map-pin' ) . '<span>' . esc_html( lk_core_address_line( $biz ) ) . ' &middot; '
		. '<a class="link-arrow" href="' . esc_url( $biz['directions'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Get directions', 'lk' ) . lk_core_icon( 'external-link' )
		. '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'lk' ) . '</span></a></span></li>';
	$html .= '<li>' . lk_core_icon( 'phone' ) . '<a href="' . esc_url( 'tel:' . $biz['phone_e164'] ) . '">' . esc_html( $biz['phone'] ) . '</a></li>';
	/* translators: %s: time of the last seating, e.g. 8:30 PM. */
	$html .= '<li>' . lk_core_icon( 'clock' ) . '<span>' . esc_html( sprintf( __( 'Last table is seated at %s.', 'lk' ), lk_core_format_time( $hours['last_seating'] ) ) ) . '</span></li>';
	return $html . '</ul>';
}

/**
 * [lk_map] Static SVG map (no request to a map provider) with a directions link (design.md, Bản đồ).
 *
 * @return string
 */
function lk_core_map_shortcode() {
	$biz   = lk_core_business();
	$alt   = sprintf( /* translators: 1: restaurant name, 2: street, 3: city, 4: state. */ __( 'Simple map: %1$s at %2$s, %3$s, %4$s', 'lk' ), $biz['name'], $biz['street'], $biz['city'], $biz['region'] );
	$html  = '<div class="map"><img src="' . esc_url( LK_CORE_URL . 'assets/img/map-static.svg' ) . '" alt="' . esc_attr( $alt ) . '" width="640" height="400" loading="lazy" decoding="async">';
	$html .= '<div class="map-live" id="map-live" hidden></div>';
	$html .= '<div class="map-bar"><p>' . esc_html__( 'Static map. Nothing from a map provider loads until you ask for it.', 'lk' ) . '</p>';
	// "Load interactive map" (design.md, Bản đồ): hidden without JavaScript; assets/front.js shows it and inserts the
	// OpenStreetMap iframe only after the click (no cookie, no request to a map provider before that).
	$html .= sprintf(
		'<button class="btn secondary map-load" type="button" data-map-load aria-controls="map-live" aria-expanded="false" data-src="%1$s" data-title="%2$s" hidden>%3$s%4$s</button>',
		esc_url( lk_core_map_embed_url() ),
		/* translators: %s: restaurant name. */
		esc_attr( sprintf( __( 'Interactive map: %s (OpenStreetMap)', 'lk' ), $biz['name'] ) ),
		lk_core_icon( 'map-pin' ),
		esc_html__( 'Load interactive map', 'lk' )
	);
	$html .= '<a class="link-arrow" href="' . esc_url( $biz['directions'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Get directions', 'lk' ) . lk_core_icon( 'external-link' )
		. '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'lk' ) . '</span></a></div></div>';
	if ( function_exists( 'lk_core_front_script' ) ) {
		lk_core_front_script();
	}
	return $html;
}

/**
 * OpenStreetMap embed URL around the map point of Settings → Lan's Kitchen. Filter `lk_core_map_embed_url`.
 *
 * @return string
 */
function lk_core_map_embed_url() {
	$biz = lk_core_business();
	$lat = (float) $biz['map_lat'];
	$lon = (float) $biz['map_lon'];
	$url = add_query_arg(
		array(
			'bbox'   => rawurlencode( sprintf( '%.4f,%.4f,%.4f,%.4f', $lon - 0.008, $lat - 0.005, $lon + 0.008, $lat + 0.005 ) ),
			'layer'  => 'mapnik',
			'marker' => rawurlencode( sprintf( '%.4f,%.4f', $lat, $lon ) ),
		),
		'https://www.openstreetmap.org/export/embed.html'
	);
	return (string) apply_filters( 'lk_core_map_embed_url', $url );
}
