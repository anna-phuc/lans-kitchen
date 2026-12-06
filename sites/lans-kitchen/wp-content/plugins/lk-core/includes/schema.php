<?php
/**
 * Structured data (T12, S4-AC12): JSON-LD Restaurant on the Home page and Menu > MenuSection > MenuItem on the
 * menu page, built from lk-core data (business facts, opening hours, lk_dish posts). Fictional address and phone.
 * No aggregateRating (the reviews on Home are sample text, design.md).
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_head', 'lk_core_schema_output', 30 );

/**
 * Slug of the page that lists the menu (filterable).
 *
 * @return string
 */
function lk_core_menu_page_slug() {
	return (string) apply_filters( 'lk_core_menu_page_slug', 'menu' );
}

/**
 * URL of a page by slug, or home when the page does not exist.
 *
 * @param string $slug Page slug.
 * @return string
 */
function lk_core_page_url( $slug ) {
	$page = get_page_by_path( $slug, OBJECT, 'page' );
	return $page && 'publish' === $page->post_status ? (string) get_permalink( $page ) : home_url( '/' );
}

/**
 * Restaurant node.
 *
 * @return array
 */
function lk_core_schema_restaurant() {
	$biz   = lk_core_business();
	$hours = lk_core_opening_hours();
	$node  = array(
		'@context'                  => 'https://schema.org',
		'@type'                     => 'Restaurant',
		'@id'                       => home_url( '/#restaurant' ),
		'name'                      => $biz['name'],
		'url'                       => home_url( '/' ),
		'telephone'                 => $biz['phone_e164'],
		'email'                     => $biz['email'],
		'servesCuisine'             => $biz['cuisine'],
		'priceRange'                => $biz['price_range'],
		'currenciesAccepted'        => 'USD',
		'address'                   => array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => $biz['street'],
			'addressLocality' => $biz['city'],
			'addressRegion'   => $biz['region'],
			'postalCode'      => $biz['postal'],
			'addressCountry'  => $biz['country'],
		),
		'openingHoursSpecification' => array(
			array(
				'@type'     => 'OpeningHoursSpecification',
				'dayOfWeek' => array_values( array_map( 'strval', (array) $hours['days'] ) ),
				'opens'     => $hours['opens'],
				'closes'    => $hours['closes'],
			),
		),
		'hasMenu'                   => lk_core_page_url( lk_core_menu_page_slug() ),
		'acceptsReservations'       => lk_core_page_url( 'reservations' ),
	);
	$image = function_exists( 'lk_core_seo_image' ) ? lk_core_seo_image() : null;
	if ( $image ) {
		$node['image'] = $image['url'];
	}

	/**
	 * Filter the Restaurant JSON-LD node.
	 *
	 * @param array $node Node.
	 */
	return (array) apply_filters( 'lk_core_schema_restaurant', $node );
}

/**
 * Menu node with one section per course and one item per dish.
 *
 * @return array|null
 */
function lk_core_schema_menu() {
	$groups = lk_core_menu_groups();
	if ( ! $groups ) {
		return null;
	}
	$diets    = array(
		'vegetarian'  => 'https://schema.org/VegetarianDiet',
		'gluten-free' => 'https://schema.org/GlutenFreeDiet',
	);
	$sections = array();
	foreach ( $groups as $group ) {
		$items = array();
		foreach ( $group['dishes'] as $dish ) {
			$name_vi = (string) get_post_meta( $dish->ID, 'lk_name_vi', true );
			$item    = array(
				'@type'       => 'MenuItem',
				'name'        => '' !== $name_vi ? $name_vi . ' (' . get_the_title( $dish ) . ')' : get_the_title( $dish ),
				'description' => lk_core_dish_text( $dish ),
				'offers'      => array(
					'@type'         => 'Offer',
					'price'         => number_format( (float) get_post_meta( $dish->ID, 'lk_price', true ), 2, '.', '' ),
					'priceCurrency' => 'USD',
				),
			);
			$suits   = array();
			foreach ( lk_core_dish_dietary( $dish->ID ) as $slug ) {
				if ( isset( $diets[ $slug ] ) ) {
					$suits[] = $diets[ $slug ];
				}
			}
			if ( $suits ) {
				$item['suitableForDiet'] = 1 === count( $suits ) ? $suits[0] : $suits;
			}
			$items[] = $item;
		}
		$sections[] = array(
			'@type'       => 'MenuSection',
			'name'        => $group['term']->name,
			'hasMenuItem' => $items,
		);
	}
	$node = array(
		'@context'       => 'https://schema.org',
		'@type'          => 'Menu',
		'@id'            => lk_core_page_url( lk_core_menu_page_slug() ) . '#menu',
		'name'           => sprintf( /* translators: %s: restaurant name. */ __( '%s menu', 'lk' ), lk_core_business()['name'] ),
		'url'            => lk_core_page_url( lk_core_menu_page_slug() ),
		'inLanguage'     => 'en-US',
		'hasMenuSection' => $sections,
	);

	/**
	 * Filter the Menu JSON-LD node.
	 *
	 * @param array $node Node.
	 */
	return (array) apply_filters( 'lk_core_schema_menu', $node );
}

/**
 * Print the JSON-LD for the current page.
 */
function lk_core_schema_output() {
	if ( is_admin() || is_feed() ) {
		return;
	}
	$nodes = array();
	if ( is_front_page() ) {
		$nodes[] = lk_core_schema_restaurant();
	} elseif ( is_page( lk_core_menu_page_slug() ) ) {
		$menu = lk_core_schema_menu();
		if ( $menu ) {
			$nodes[] = $menu;
		}
	}
	foreach ( $nodes as $node ) {
		echo '<script type="application/ld+json">' . wp_json_encode( $node, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>' . "\n";
	}
}
