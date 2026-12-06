<?php
/**
 * AFTER state, Elementor part (PLAN T12, T14, T16):
 *  1. Kit globals: 5 Global Colors, Global Fonts with the 2 families of design.md (Lora, Nunito Sans), theme style
 *     fonts, 1200 px container, no default Elementor colours/fonts, Google Fonts off (fonts are self-hosted by lk-child);
 *  2. meta descriptions of the pages (seed/data/pages.json → post meta lk_meta_description, read by lk-core SEO);
 *  3. new layouts for Home (balanced hero, highlights, 6 dishes, reviews, visit, catering, newsletter band), Menu
 *     (header band, sticky course chips, Lan's picks, [lk_menu], allergy note, CTA band) and, from T18/T21, Catering
 *     (packages, steps, [lk_catering_form] #quote), Reservations ([lk_reservation_form] #reserve + hours/policy),
 *     About (story, 3 values, CTA) and Contact ([lk_contact_form], Find us, hours, map). One H1 per page. No widget sets
 *     a font family, size or colour: layout and look come from CSS classes of lk-child (design/wireframes) and the Kit.
 *     No HTML widget is used (QC-BACKEND BE-LK-05): eyebrows, breadcrumbs, feature lists, reviews, steps, story text,
 *     notes, "Find us", "Good to know" and the business details are the own widgets of lk-core (category
 *     "Lan's Kitchen", lk-core/elementor/), with the same markup as before;
 *  4. three Saved Templates built with those widgets (BE-LK-09): CTA "Reserve a table", Guest reviews, Inner page hero.
 *
 * Admin edits are never overwritten: a layout (or template) is only re-saved while its _elementor_data still has the md5
 * the seed stored (lk_seed_data_md5); meta descriptions only while empty or still the seed's text (lk_seed_meta_desc).
 *
 * The BEFORE content of each page is copied once to post meta lk_before_content / lk_before_elementor /
 * lk_before_page_settings before the first overwrite (Elementor keeps a revision as well). A layout is saved only when
 * its hash differs from the stored lk_seed_hash ("after-<md5>"), so a second run changes nothing. Nothing is deleted.
 *
 * Run (seed/seed-after.sh does this; the admin account is only the acting user for Elementor's capability checks):
 *   bash scripts/wp.sh lans-kitchen eval-file sites/lans-kitchen/seed/lib/elementor-after.php --user=<admin>
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// T24: switching states re-saves layouts; keep every revision (WP_POST_REVISIONS = 5 would make core delete older ones).
add_filter( 'wp_revisions_to_keep', static fn() => -1, 99 );

if ( ! class_exists( '\Elementor\Plugin' ) || ! function_exists( 'lk_core_business' ) || ! post_type_exists( 'lk_dish' ) ) {
	WP_CLI::error( 'Elementor and lk-core must be active.' );
}
$lk_author = get_user_by( 'login', 'lan.nguyen' );
if ( ! $lk_author ) {
	WP_CLI::error( 'User lan.nguyen is missing, run seed/setup.sh first.' );
}
$lk_seed_dir = dirname( __DIR__ );
$lk_pages    = json_decode( (string) file_get_contents( $lk_seed_dir . '/data/pages.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
if ( ! is_array( $lk_pages ) || empty( $lk_pages['pages'] ) ) {
	WP_CLI::error( 'Cannot read seed/data/pages.json' );
}

/**
 * Attachment by seed key (T15 import).
 *
 * @param string $name Image base name.
 * @return array{id:int,url:string,medium:string}
 */
function lk_after_image( $name ) {
	$ids = get_posts(
		array(
			'post_type'        => 'attachment',
			'post_status'      => 'inherit',
			'meta_key'         => 'lk_seed_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'       => 'after-img-' . $name, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'numberposts'      => 1,
			'fields'           => 'ids',
			'suppress_filters' => true,
		)
	);
	if ( ! $ids ) {
		WP_CLI::error( "Image $name is not in the Media Library: run seed/import-optimized.sh first." );
	}
	$id     = (int) $ids[0];
	$medium = wp_get_attachment_image_src( $id, 'medium_large' );
	return array(
		'id'     => $id,
		'url'    => (string) wp_get_attachment_url( $id ),
		'medium' => $medium ? (string) $medium[0] : (string) wp_get_attachment_url( $id ),
	);
}

// ---------------------------------------------------------------------------------------------------------------
// 1) Kit globals.
// ---------------------------------------------------------------------------------------------------------------
$lk_kit = \Elementor\Plugin::$instance->kits_manager->get_active_kit();
if ( ! $lk_kit || ! $lk_kit->get_id() ) {
	WP_CLI::error( 'No active Elementor Kit.' );
}
$lk_px      = static function ( $size ) {
	return array(
		'unit'  => 'px',
		'size'  => $size,
		'sizes' => array(),
	);
};
$lk_typo    = static function ( $id, $title, $family, $weight, $size, $size_t, $size_m, $line ) use ( $lk_px ) {
	return array(
		'_id'                           => $id,
		'title'                         => $title,
		'typography_typography'         => 'custom',
		'typography_font_family'        => $family,
		'typography_font_weight'        => $weight,
		'typography_font_size'          => $lk_px( $size ),
		'typography_font_size_tablet'   => $lk_px( $size_t ),
		'typography_font_size_mobile'   => $lk_px( $size_m ),
		'typography_line_height'        => array(
			'unit'  => 'em',
			'size'  => $line,
			'sizes' => array(),
		),
	);
};
$lk_kit_set = array(
	'system_colors'               => array(
		array(
			'_id'   => 'primary',
			'title' => 'Chili red',
			'color' => '#B22D1B',
		),
		array(
			'_id'   => 'secondary',
			'title' => 'Herb green',
			'color' => '#2F5D3A',
		),
		array(
			'_id'   => 'text',
			'title' => 'Coffee brown',
			'color' => '#2B1D16',
		),
		array(
			'_id'   => 'accent',
			'title' => 'Turmeric gold',
			'color' => '#F2B33D',
		),
	),
	'custom_colors'               => array(
		array(
			'_id'   => 'lk_bg',
			'title' => 'Cream',
			'color' => '#FBF5EA',
		),
	),
	'system_typography'           => array(
		$lk_typo( 'primary', 'Heading 1 / Display (Lora 700)', 'Lora', '700', 58, 50, 40, 1.08 ),
		$lk_typo( 'secondary', 'Heading 2 (Lora 600)', 'Lora', '600', 36, 34, 28, 1.18 ),
		$lk_typo( 'text', 'Body (Nunito Sans 400)', 'Nunito Sans', '400', 17, 17, 17, 1.65 ),
		$lk_typo( 'accent', 'Button / label (Nunito Sans 700)', 'Nunito Sans', '700', 16, 16, 16, 1.3 ),
	),
	'custom_typography'           => array(
		$lk_typo( 'lk_h3', 'Heading 3 (Lora 600)', 'Lora', '600', 24, 24, 22, 1.18 ),
		$lk_typo( 'lk_lead', 'Lead (Nunito Sans 400)', 'Nunito Sans', '400', 20, 20, 19, 1.6 ),
	),
	// Theme style: families only (sizes come from the CSS tokens so there is one source per breakpoint).
	'body_typography_typography'  => 'custom',
	'body_typography_font_family' => 'Nunito Sans',
	'body_typography_font_weight' => '400',
	'h1_typography_typography'    => 'custom',
	'h1_typography_font_family'   => 'Lora',
	'h1_typography_font_weight'   => '700',
	'h2_typography_typography'    => 'custom',
	'h2_typography_font_family'   => 'Lora',
	'h2_typography_font_weight'   => '600',
	'h3_typography_typography'    => 'custom',
	'h3_typography_font_family'   => 'Lora',
	'h3_typography_font_weight'   => '600',
	'default_generic_fonts'       => 'Georgia, serif',
	'container_width'             => $lk_px( 1200 ),
	'container_padding'           => array(
		'unit'     => 'px',
		'top'      => '0',
		'right'    => '0',
		'bottom'   => '0',
		'left'     => '0',
		'isLinked' => true,
	),
	'space_between_widgets'       => array(
		'unit'   => 'px',
		'column' => '0',
		'row'    => '0',
		'isLinked' => true,
		'size'   => 0,
	),
	'page_title_selector'         => 'h1.entry-title',
);
$lk_kit_old = (array) $lk_kit->get_settings();
$lk_kit_new = array_merge( $lk_kit_old, $lk_kit_set );
$lk_kit_cmp = static function ( $settings ) use ( $lk_kit_set ) {
	return md5( wp_json_encode( array_intersect_key( $settings, $lk_kit_set ) ) );
};
if ( $lk_kit_cmp( $lk_kit_old ) !== $lk_kit_cmp( $lk_kit_new ) ) {
	$lk_kit->save( array( 'settings' => $lk_kit_new ) );
	WP_CLI::log( '• Elementor Kit #' . $lk_kit->get_id() . ': 5 Global Colors, Global Fonts Lora + Nunito Sans' );
}
foreach (
	array(
		'elementor_disable_color_schemes'      => 'yes',
		'elementor_disable_typography_schemes' => 'yes',
		'elementor_google_font'                => '0',
		'elementor_font_display'               => 'swap',
		// Element caching would serve stale shortcode output (dish data, form nonces from T17); off.
		'elementor_element_cache_ttl'          => 'disable',
		// Elementor's output-buffer image pass repeats loading="lazy" on images that already have it; lk-child and
		// lk-core set loading / fetchpriority on every image themselves (hero eager + high, the rest lazy).
		'elementor_optimized_image_loading'    => '0',
	) as $lk_opt => $lk_val
) {
	// Changing the cache TTL makes Elementor delete its generated CSS files; not needed here (nothing is deleted).
	remove_all_actions( 'update_option_' . $lk_opt );
	remove_all_actions( 'add_option_' . $lk_opt );
	if ( get_option( $lk_opt ) !== $lk_val ) {
		update_option( $lk_opt, $lk_val );
		WP_CLI::log( "• option $lk_opt = $lk_val" );
	}
}

// ---------------------------------------------------------------------------------------------------------------
// 2) Meta descriptions (T12).
// ---------------------------------------------------------------------------------------------------------------
$lk_page_ids = array();
$lk_saved_ids = array();
foreach ( $lk_pages['pages'] as $lk_page ) {
	$lk_post = get_page_by_path( $lk_page['slug'], OBJECT, 'page' );
	if ( ! $lk_post ) {
		continue;
	}
	$lk_page_ids[ $lk_page['slug'] ] = (int) $lk_post->ID;
	$lk_desc                         = (string) $lk_page['meta_description'];
	$lk_len                          = mb_strlen( wp_strip_all_tags( do_shortcode( $lk_desc ) ) ); // [lk_*] shortcodes expanded.
	if ( $lk_len < 70 || $lk_len > 160 ) {
		WP_CLI::warning( "Meta description of /{$lk_page['slug']}/ is $lk_len characters (70–160 expected)." );
	}
	// The "SEO" box of the page (lk-core, QC-BACKEND BE-LK-07) edits the same meta: the seed writes it only while it is
	// empty or still holds the text the seed wrote last time (lk_seed_meta_desc); an edited description is kept.
	$lk_cur  = (string) get_post_meta( $lk_post->ID, 'lk_meta_description', true );
	$lk_prev = (string) get_post_meta( $lk_post->ID, 'lk_seed_meta_desc', true );
	if ( $lk_cur !== $lk_desc && ( '' === $lk_cur || $lk_cur === $lk_prev ) ) {
		update_post_meta( $lk_post->ID, 'lk_meta_description', wp_slash( $lk_desc ) );
		WP_CLI::log( "• meta description /{$lk_page['slug']}/ ($lk_len characters)" );
		$lk_cur = $lk_desc;
	} elseif ( $lk_cur !== $lk_desc ) {
		WP_CLI::log( "• meta description /{$lk_page['slug']}/ was edited in wp-admin: kept" );
	}
	if ( $lk_cur === $lk_desc && $lk_prev !== $lk_desc ) {
		update_post_meta( $lk_post->ID, 'lk_seed_meta_desc', wp_slash( $lk_desc ) );
	}
}

// ---------------------------------------------------------------------------------------------------------------
// 3) Layout builders. Element IDs are stable (md5 of a key), so the same input gives the same data.
// ---------------------------------------------------------------------------------------------------------------

/**
 * Stable element ID.
 *
 * @param string $key Key.
 * @return string
 */
function lk_after_eid( $key ) {
	return substr( md5( 'lk-after-' . $key ), 0, 7 );
}

/**
 * Container (full width; the lk-child classes set width, padding and grid).
 *
 * @param string $key      Key.
 * @param string $classes  CSS classes.
 * @param array  $elements Children.
 * @param array  $extra    Extra settings.
 * @return array
 */
function lk_after_con( $key, $classes, $elements, $extra = array() ) {
	return array(
		'id'       => lk_after_eid( $key ),
		'elType'   => 'container',
		'isInner'  => false,
		'settings' => array_merge(
			array(
				'content_width' => 'full',
				'css_classes'   => $classes,
			),
			$extra
		),
		'elements' => $elements,
	);
}

/**
 * Widget.
 *
 * @param string $key      Key.
 * @param string $type     Widget type.
 * @param array  $settings Settings.
 * @return array
 */
function lk_after_w( $key, $type, $settings ) {
	return array(
		'id'         => lk_after_eid( $key ),
		'elType'     => 'widget',
		'widgetType' => $type,
		'settings'   => $settings,
		'elements'   => array(),
	);
}

/**
 * Heading widget (no typography, no colour: CSS and Kit decide).
 *
 * @param string $key   Key.
 * @param string $text  Text.
 * @param string $tag   h1, h2, h3 or p.
 * @param string $class CSS classes.
 * @return array
 */
function lk_after_heading( $key, $text, $tag = 'h2', $class = '' ) {
	return lk_after_w(
		$key,
		'heading',
		array(
			'title'        => $text,
			'header_size'  => $tag,
			'_css_classes' => $class,
		)
	);
}

/**
 * Text editor widget.
 *
 * @param string $key   Key.
 * @param string $html  HTML.
 * @param string $class CSS classes.
 * @return array
 */
function lk_after_text( $key, $html, $class = '' ) {
	return lk_after_w(
		$key,
		'text-editor',
		array(
			'editor'       => $html,
			'_css_classes' => $class,
		)
	);
}

/**
 * Repeater items with stable _id values.
 *
 * @param string $key   Key of the widget.
 * @param array  $items Items (field => value).
 * @return array
 */
function lk_after_items( $key, $items ) {
	$out = array();
	foreach ( array_values( $items ) as $i => $item ) {
		$out[] = array_merge( array( '_id' => lk_after_eid( $key . '-item-' . $i ) ), $item );
	}
	return $out;
}

/**
 * lk-core widget "Eyebrow label" (QC-BACKEND BE-LK-05; the HTML widgets are gone).
 *
 * @param string $key    Key.
 * @param string $text   Text.
 * @param string $short  Shorter text on phones.
 * @param string $suffix '' or 'city' (from Settings → Lan's Kitchen).
 * @return array
 */
function lk_after_eyebrow( $key, $text, $short = '', $suffix = '' ) {
	return lk_after_w(
		$key,
		'lk-eyebrow',
		array(
			'text'       => $text,
			'short_text' => $short,
			'suffix'     => $suffix,
		)
	);
}

/**
 * lk-core widget "Plain heading" (panel titles).
 *
 * @param string $key  Key.
 * @param string $text Text.
 * @param string $tag  Tag.
 * @return array
 */
function lk_after_title( $key, $text, $tag = 'h2' ) {
	return lk_after_w(
		$key,
		'lk-title',
		array(
			'text' => $text,
			'tag'  => $tag,
		)
	);
}

/**
 * lk-core widget "Breadcrumb (automatic)": Home / page title.
 *
 * @param string $key Key.
 * @return array
 */
function lk_after_breadcrumb( $key ) {
	return lk_after_w(
		$key,
		'lk-breadcrumb',
		array(
			'home_label'    => 'Home',
			'current_label' => '',
		)
	);
}

/**
 * lk-core widget "Business detail" (one fact of Settings → Lan's Kitchen).
 *
 * @param string $key   Key.
 * @param string $field Field.
 * @param array  $args  prefix, suffix, link, icon, tag, element_class.
 * @return array
 */
function lk_after_bfield( $key, $field, $args = array() ) {
	return lk_after_w(
		$key,
		'lk-business-field',
		array_merge(
			array(
				'field'         => $field,
				'prefix'        => '',
				'suffix'        => '',
				'link'          => '',
				'icon'          => '',
				'tag'           => 'p',
				'element_class' => '',
			),
			$args
		)
	);
}

/**
 * Shortcode widget.
 *
 * @param string $key  Key.
 * @param string $code Shortcode.
 * @return array
 */
function lk_after_shortcode( $key, $code ) {
	return lk_after_w( $key, 'shortcode', array( 'shortcode' => $code ) );
}

/**
 * Button widget.
 *
 * @param string $key   Key.
 * @param string $text  Label.
 * @param string $url   URL.
 * @param string $class CSS classes (btn-secondary for the outline style, btn-arrow for the arrow-right icon of main CTAs).
 * @param array  $extra Extra settings.
 * @return array
 */
function lk_after_button( $key, $text, $url, $class = '', $extra = array() ) {
	return lk_after_w(
		$key,
		'button',
		array_merge(
			array(
				'text'         => $text,
				'link'         => array(
					'url'         => $url,
					'is_external' => '',
					'nofollow'    => '',
				),
				'_css_classes' => $class,
			),
			$extra
		)
	);
}

/**
 * Image widget.
 *
 * @param string $key   Key.
 * @param array  $img   Image (id, url).
 * @param string $class CSS classes.
 * @return array
 */
function lk_after_image_widget( $key, $img, $class ) {
	return lk_after_w(
		$key,
		'image',
		array(
			'image'        => array(
				'id'     => $img['id'],
				'url'    => $img['url'],
				'source' => 'library',
			),
			'image_size'   => 'full',
			'_css_classes' => $class,
		)
	);
}

/**
 * Empty container used as a background layer (band image; .lk-parallax = moved by lk-child motion.js, T20).
 * The image is the 768 px sub-size (`size` makes Elementor print that file instead of the full 1600 px one, T23).
 * $lazy = false adds Elementor's `e-no-lazyload` class: the Menu head band is the LCP element of that page, so its
 * background must not wait for Elementor's lazy-load observer (T23).
 *
 * @param string $key  Key.
 * @param string $url  Image URL (768 px sub-size).
 * @param int    $id   Attachment ID.
 * @param bool   $lazy Lazy-load the background (below the fold).
 * @return array
 */
function lk_after_bg_layer( $key, $url, $id, $lazy = true ) {
	return lk_after_con(
		$key,
		'bg lk-parallax' . ( $lazy ? '' : ' e-no-lazyload' ),
		array(),
		array(
			'background_background' => 'classic',
			'background_image'      => array(
				'id'     => $id,
				'url'    => $url,
				'size'   => 'medium_large',
				'source' => 'library',
			),
		)
	);
}

$lk_hero     = lk_after_image( 'hero-family-table' );
$lk_catering = lk_after_image( 'catering-spread' );
$lk_kitchen  = lk_after_image( 'kitchen-seasoning' );
$lk_papaya   = lk_after_image( 'goi-du-du-salad' );
$lk_reserve  = home_url( '/reservations/#reserve' );
$lk_menu_url = home_url( '/menu/' );

// Guest reviews: lk-core widget "Guest reviews" (Repeater, edited on the canvas).
$lk_reviews = array(
	array(
		'quote'  => 'The broth tastes like it has been cooking since yesterday, and it has. Best bowl of phở in the neighborhood.',
		'name'   => 'Maria G.',
		'place'  => 'Fullerton',
		'rating' => 5,
	),
	array(
		'quote'  => 'We booked the Signature catering for 35 people. Everything arrived hot and the team was easy to work with.',
		'name'   => 'Priya K.',
		'place'  => 'Irvine',
		'rating' => 5,
	),
	array(
		'quote'  => 'Crispy bánh xèo, friendly staff and a table big enough for the whole family. We come every other Sunday.',
		'name'   => 'Tran H.',
		'place'  => 'Garden Grove',
		'rating' => 5,
	),
);

/**
 * lk-core widget "Guest reviews".
 *
 * @param string $key     Key.
 * @param array  $reviews Reviews.
 * @return array
 */
function lk_after_reviews( $key, $reviews ) {
	return lk_after_w( $key, 'lk-reviews', array( 'items' => lk_after_items( $key, $reviews ) ) );
}

/**
 * lk-core widget "Feature list".
 *
 * @param string $key    Key.
 * @param string $layout strip or cards.
 * @param string $tag    Title tag.
 * @param array  $items  [icon, title, text] rows.
 * @return array
 */
function lk_after_features( $key, $layout, $tag, $items ) {
	$rows = array();
	foreach ( $items as $item ) {
		$rows[] = array(
			'icon'  => $item[0],
			'title' => $item[1],
			'text'  => $item[2],
		);
	}
	return lk_after_w(
		$key,
		'lk-features',
		array(
			'layout'    => $layout,
			'title_tag' => $tag,
			'items'     => lk_after_items( $key, $rows ),
		)
	);
}

$lk_highlights = array(
	array( 'bowl', 'Slow broth', 'Our phở broth simmers for 12 hours, never from a powder.' ),
	array( 'leaf', 'Fresh herbs', 'Basil, mint and perilla arrive from local growers every morning.' ),
	array( 'heart', 'Family recipes', 'Dishes handed down from Lan’s mother in Huế, served the way she did.' ),
);

// Home (T14).
$lk_home = array(
	lk_after_con(
		'home-hero',
		'hero',
		array(
			lk_after_con(
				'home-hero-grid',
				'wrap hero-grid',
				array(
					lk_after_image_widget( 'home-hero-img', $lk_hero, 'hero-img' ),
					lk_after_con(
						'home-hero-copy',
						'hero-copy',
						array(
							lk_after_eyebrow( 'home-hero-eyebrow', 'Vietnamese family kitchen', 'Vietnamese family kitchen', 'city' ),
							lk_after_heading( 'home-hero-h1', 'Family recipes from central Vietnam, cooked fresh every day', 'h1' ),
							lk_after_text( 'home-hero-lead', '<p class="lead lead-short">Beef broth simmered overnight, herbs picked that morning, rice paper rolled by hand.</p><p class="lead lead-full">At Lan’s Kitchen we cook the dishes Lan grew up with in Huế: a clear beef broth that simmers overnight, herbs picked that morning and rice paper rolled by hand. Come hungry and share everything.</p>' ),
							lk_after_con(
								'home-hero-btns',
								'btn-row',
								array(
									lk_after_button( 'home-hero-reserve', 'Reserve a table', $lk_reserve, 'btn-arrow' ),
									lk_after_button( 'home-hero-menu', 'View full menu', $lk_menu_url, 'btn-secondary' ),
								)
							),
							lk_after_bfield(
								'home-hero-note',
								'hours_text',
								array(
									'icon'          => 'clock',
									'element_class' => 'hero-note',
								)
							),
						)
					),
				)
			),
		),
		array( 'html_tag' => 'section' )
	),
	lk_after_con(
		'home-strip',
		'strip',
		array( lk_after_con( 'home-strip-wrap', 'wrap', array( lk_after_features( 'home-strip-list', 'strip', 'h2', $lk_highlights ) ) ) ),
		array( 'html_tag' => 'section' )
	),
	lk_after_con(
		'home-featured',
		'section',
		array(
			lk_after_con(
				'home-featured-wrap',
				'wrap',
				array(
					lk_after_con(
						'home-featured-head',
						'section-head lk-reveal',
						array(
							lk_after_eyebrow( 'home-featured-eyebrow', 'Guest favorites' ),
							lk_after_heading( 'home-featured-h2', 'What to order first' ),
							lk_after_text( 'home-featured-intro', '<p class="muted">Six dishes our regulars come back for. Prices in US dollars.</p>' ),
						)
					),
					lk_after_shortcode( 'home-featured-dishes', '[lk_featured_dishes slugs="pho-bo,bun-cha,banh-xeo,bo-luc-lac,cha-gio,ca-phe-sua-da"]' ),
					lk_after_button( 'home-featured-more', 'View full menu', $lk_menu_url, 'btn-secondary btn-arrow center-row', array( 'align' => 'center' ) ),
				)
			),
		),
		array( 'html_tag' => 'section' )
	),
	lk_after_con(
		'home-reviews',
		'section alt',
		array(
			lk_after_con(
				'home-reviews-wrap',
				'wrap',
				array(
					lk_after_con(
						'home-reviews-head',
						'section-head lk-reveal',
						array(
							lk_after_eyebrow( 'home-reviews-eyebrow', 'Kind words' ),
							lk_after_heading( 'home-reviews-h2', 'What guests say' ),
							lk_after_text( 'home-reviews-note', '<p class="muted">Sample reviews written for this demo site.</p>' ),
						)
					),
					lk_after_reviews( 'home-reviews-list', $lk_reviews ),
				)
			),
		),
		array( 'html_tag' => 'section' )
	),
	lk_after_con(
		'home-visit',
		'section',
		array(
			lk_after_con(
				'home-visit-grid',
				'wrap split',
				array(
					lk_after_con(
						'home-visit-text',
						'lk-reveal',
						array(
							lk_after_eyebrow( 'home-visit-eyebrow', 'Visit us' ),
							lk_after_heading( 'home-visit-h2', 'Come hungry, stay a while' ),
							lk_after_text( 'home-visit-intro', '<p>Walk-ins are always welcome. For weekend evenings and groups of six or more, a reservation keeps your table ready.</p>' ),
							lk_after_shortcode( 'home-visit-hours', '[lk_hours]' ),
							lk_after_shortcode( 'home-visit-contact', '[lk_contact_list]' ),
							lk_after_button( 'home-visit-reserve', 'Reserve a table', $lk_reserve, 'btn-arrow' ),
						)
					),
					lk_after_con( 'home-visit-map', 'lk-reveal', array( lk_after_shortcode( 'home-visit-map-sc', '[lk_map]' ) ) ),
				)
			),
		),
		array( 'html_tag' => 'section' )
	),
	lk_after_con(
		'home-catering',
		'section alt',
		array(
			lk_after_con(
				'home-catering-grid',
				'wrap split rev center',
				array(
					lk_after_con(
						'home-catering-text',
						'lk-reveal',
						array(
							lk_after_eyebrow( 'home-catering-eyebrow', 'Catering and events' ),
							lk_after_heading( 'home-catering-h2', 'Bring the family table to your party' ),
							lk_after_text( 'home-catering-lead', '<p class="lead">Office lunches, birthdays and weddings of [lk_limit field="guests_min"] to [lk_limit field="guests_max"] guests. Three packages from [lk_price_from] per person, with a price estimate as you type.</p>' ),
							lk_after_button( 'home-catering-btn', 'Request catering', home_url( '/catering/#quote' ), 'btn-arrow' ),
						)
					),
					lk_after_image_widget( 'home-catering-img', $lk_catering, 'photo lk-reveal' ),
				)
			),
		),
		array( 'html_tag' => 'section' )
	),
	lk_after_con(
		'home-newsletter',
		'band nl-band',
		array(
			lk_after_bg_layer( 'home-newsletter-bg', $lk_kitchen['medium'], $lk_kitchen['id'] ),
			lk_after_con(
				'home-newsletter-grid',
				'wrap nl-grid',
				array(
					lk_after_con(
						'home-newsletter-text',
						'',
						array(
							lk_after_eyebrow( 'home-newsletter-eyebrow', 'Newsletter' ),
							lk_after_heading( 'home-newsletter-h2', 'Hear about specials and events' ),
							lk_after_text( 'home-newsletter-lead', '<p class="lead">One short email a month: seasonal dishes, holiday hours and catering dates.</p>' ),
						)
					),
					lk_after_shortcode( 'home-newsletter-form', '[lk_newsletter_form context="band"]' ),
				)
			),
		),
		array( 'html_tag' => 'section' )
	),
);

// Menu (T16).
$lk_allergy = lk_after_w(
	'menu-allergy-note',
	'lk-note',
	array(
		'icon'   => 'alert-circle',
		'anchor' => 'allergies',
		'text'   => '<strong>Allergies and diets.</strong> Many dishes contain peanuts, shellfish, soy or fish sauce. Tell your server about any allergy before you order and we will guide you. Peanuts are used in several starters and sauces. Labels on the menu: Vegetarian, Gluten-free, Spicy and Peanuts.',
	)
);
$lk_menu    = array(
	lk_after_con(
		'menu-head',
		'band menu-head',
		array(
			lk_after_bg_layer( 'menu-head-bg', $lk_papaya['medium'], $lk_papaya['id'], false ),
			lk_after_con(
				'menu-head-wrap',
				'wrap',
				array(
					lk_after_breadcrumb( 'menu-head-crumbs' ),
					lk_after_heading( 'menu-head-h1', 'Our menu', 'h1' ),
					lk_after_text( 'menu-head-lead', '<p class="lead">Sixteen dishes from Lan’s family table. Share a few starters, then order a bowl each.</p>' ),
					lk_after_w(
						'menu-head-legend',
						'lk-dietary-legend',
						array(
							'intro'     => 'Labels:',
							'link_text' => 'Allergy info',
							'link_url'  => '#allergies',
						)
					),
				)
			),
		),
		array( 'html_tag' => 'section' )
	),
	lk_after_con( 'menu-list', 'menu-body', array( lk_after_shortcode( 'menu-list-sc', '[lk_menu picks="pho-bo,bun-cha,bo-luc-lac"]' ) ) ),
	lk_after_con( 'menu-allergy', 'wrap', array( $lk_allergy ) ),
	lk_after_con(
		'menu-cta',
		'cta-band',
		array(
			lk_after_con(
				'menu-cta-wrap',
				'wrap',
				array(
					lk_after_heading( 'menu-cta-h2', 'Ready to eat?' ),
					lk_after_text( 'menu-cta-text', '<p>Book your table for the week, or call us on [lk_phone link="yes"].</p>' ),
					lk_after_button( 'menu-cta-btn', 'Reserve a table', $lk_reserve, 'btn-arrow', array( 'align' => 'center' ) ),
				)
			),
		),
		array( 'html_tag' => 'section' )
	),
);

// Inner pages (T18 form pages, T21 redesign). Same content and URLs as BEFORE, one H1 each.
// Phone, address, email, hours and limits are NOT typed into the layouts: the [lk_*] shortcodes of lk-core read them
// from Settings → Lan's Kitchen when the page is shown (QC-BACKEND BE-LK-01/04).
$lk_dining   = lk_after_image( 'dining-room' );
$lk_cat_url  = home_url( '/catering/#quote' );

/**
 * Plain page head: automatic breadcrumb, eyebrow, H1, lead (also the Saved Template "Inner page hero").
 *
 * @param string $key   Key prefix.
 * @param string $eye   Eyebrow.
 * @param string $h1    H1 text.
 * @param string $lead  Lead (plain text).
 * @return array
 */
function lk_after_plain_head( $key, $eye, $h1, $lead ) {
	return lk_after_con(
		$key,
		'page-head plain',
		array(
			lk_after_con(
				$key . '-wrap',
				'wrap',
				array(
					lk_after_breadcrumb( $key . '-crumbs' ),
					lk_after_eyebrow( $key . '-eyebrow', $eye ),
					lk_after_heading( $key . '-h1', $h1, 'h1' ),
					lk_after_text( $key . '-lead', '<p class="lead">' . esc_html( $lead ) . '</p>' ),
				)
			),
		),
		array( 'html_tag' => 'section' )
	);
}

/**
 * Panel (sand box) with a heading and children.
 *
 * @param string $key      Key.
 * @param string $title    Panel heading (h2, styled small).
 * @param array  $elements Children after the heading.
 * @return array
 */
function lk_after_panel( $key, $title, $elements ) {
	return lk_after_con( $key, 'panel', array_merge( array( lk_after_title( $key . '-h', $title ) ), $elements ) );
}

// Catering.
$lk_steps = array(
	array(
		'title' => 'Send your request',
		'text'  => 'Share the date, guest count and package below. Please give us at least one week of notice.',
	),
	array(
		'title' => 'Receive a quote',
		'text'  => 'We reply within one business day with a confirmed price.',
	),
	array(
		'title' => 'Confirm your menu',
		'text'  => 'We fine-tune dishes, dietary needs and delivery time with you.',
	),
);

$lk_catering_page = array(
	lk_after_con(
		'cat-head',
		'page-head',
		array(
			lk_after_con(
				'cat-head-grid',
				'wrap split',
				array(
					lk_after_con(
						'cat-head-copy',
						'',
						array(
							lk_after_breadcrumb( 'cat-head-crumbs' ),
							lk_after_eyebrow( 'cat-head-eyebrow', 'Catering and events' ),
							lk_after_heading( 'cat-head-h1', 'Family-style catering for your next gathering', 'h1' ),
							lk_after_text( 'cat-head-lead', '<p class="lead">Birthdays, office lunches, family reunions and weddings for [lk_limit field="guests_min"] to [lk_limit field="guests_max"] guests: we bring the food of central Vietnam to your table. Pick a package, tell us the date and get an estimate right away.</p>' ),
							lk_after_con(
								'cat-head-btns',
								'btn-row',
								array(
									lk_after_button( 'cat-head-quote', 'Request a quote', '#quote', 'btn-arrow' ),
									lk_after_button( 'cat-head-menu', 'See the menu', $lk_menu_url, 'btn-secondary' ),
								)
							),
						)
					),
					lk_after_image_widget( 'cat-head-img', $lk_catering, 'photo lk-lcp' ),
				)
			),
		),
		array( 'html_tag' => 'section' )
	),
	lk_after_con(
		'cat-packages',
		'section alt',
		array(
			lk_after_con(
				'cat-packages-wrap',
				'wrap',
				array(
					lk_after_con(
						'cat-packages-head',
						'section-head',
						array(
							lk_after_heading( 'cat-packages-h2', 'Three packages, priced per person' ),
							lk_after_text( 'cat-packages-note', '<p class="muted">Minimum [lk_limit field="guests_min"] guests. Prices in US dollars before tax and delivery. Questions? Call us at [lk_phone link="yes"].</p>' ),
						)
					),
					lk_after_shortcode( 'cat-packages-sc', '[lk_catering_packages]' ),
				)
			),
		),
		array( 'html_tag' => 'section' )
	),
	lk_after_con(
		'cat-steps',
		'section',
		array(
			lk_after_con(
				'cat-steps-wrap',
				'wrap',
				array(
					lk_after_con( 'cat-steps-head', 'section-head', array( lk_after_heading( 'cat-steps-h2', 'How it works' ) ) ),
					lk_after_w( 'cat-steps-list', 'lk-steps', array( 'items' => lk_after_items( 'cat-steps-list', $lk_steps ) ) ),
				)
			),
		),
		array( 'html_tag' => 'section' )
	),
	lk_after_con(
		'cat-quote',
		'section alt',
		array( lk_after_con( 'cat-quote-wrap', 'wrap', array( lk_after_shortcode( 'cat-quote-sc', '[lk_catering_form]' ) ) ) ),
		array( 'html_tag' => 'section' )
	),
);

// Reservations.
// "Good to know": lk-core widget "Good to know list"; limits and phone come from Settings → Lan's Kitchen.
$lk_good_to_know = lk_after_w(
	'res-know-list',
	'lk-info-list',
	array(
		'items' => lk_after_items(
			'res-know-list',
			array(
				array( 'text' => 'Tables are held for 15 minutes past your reservation time.' ),
				array( 'text' => 'Parties of [lk_limit field="party_min"] to [lk_limit field="party_max"] can book online. Larger groups: <a href="' . esc_url( $lk_cat_url ) . '">request catering</a>.' ),
				array( 'text' => 'We confirm every booking by phone or email. To change a booking, call [lk_phone link="yes"] with your reference.' ),
			)
		),
	)
);
$lk_res_page     = array(
	lk_after_plain_head( 'res-head', 'Reservations', 'Reserve a table', 'Tell us when you would like to come. We will hold your table for 15 minutes past your reservation time.' ),
	lk_after_con(
		'res-body',
		'section tight',
		array(
			lk_after_con(
				'res-grid',
				'wrap split',
				array(
					lk_after_shortcode( 'res-form', '[lk_reservation_form]' ),
					lk_after_con(
						'res-side',
						'side',
						array(
							lk_after_image_widget( 'res-photo', $lk_dining, 'photo lk-reveal' ),
							lk_after_panel(
								'res-hours',
								'Opening hours',
								array(
									lk_after_shortcode( 'res-hours-sc', '[lk_hours]' ),
									lk_after_bfield(
										'res-hours-note',
										'last_seating',
										array(
											'prefix'        => 'Last table is seated at ',
											'suffix'        => '.',
											'element_class' => 'muted',
										)
									),
								)
							),
							lk_after_panel( 'res-know', 'Good to know', array( $lk_good_to_know ) ),
						),
						array( 'html_tag' => 'aside' )
					),
				)
			),
		),
		array( 'html_tag' => 'section' )
	),
);

// About.
$lk_story = '<p>Lan Nguyen grew up in Huế, the old imperial city of central Vietnam. She was nine when her mother put a ladle in her hand next to a small charcoal stove. The first lesson was patience: broth is never rushed, and herbs are tasted before they are chosen.</p>'
	. '<p>Her mother cooked bún bò, bánh xèo and a phở broth that simmered all night. Years later, in Southern California, Lan kept cooking the same way for friends and neighbors. Those dinners grew into a few tables, and in 2012 Lan and her family opened Lan’s Kitchen in Westminster, California, with the recipes unchanged.</p>'
	. '<h2>What we cook, and how</h2>'
	. '<p>Our kitchen starts before sunrise. Bones go into the pot for the phở, herbs from local growers are washed and sorted, and rice paper is rolled to order. We cook with ordinary ingredients and give them the time they need.</p>'
	. '<p>We are a family place, so you may meet three generations on a busy Sunday. We cook for every table like we cook for our own family. Bring yours, and we will find a table big enough. Thank you for eating with us!</p>';
$lk_values      = array(
	array( 'leaf', 'Fresh herbs', 'Basil, mint, perilla and cilantro are delivered every morning and served within the day.' ),
	array( 'bowl', 'Slow broth', 'Twelve hours of simmering for phở, and no shortcuts, powders or flavor packets.' ),
	array( 'users', 'Family table', 'Dishes come out to share, and everyone at the table gets a seat and a story.' ),
);
$lk_about_page   = array(
	lk_after_con(
		'about-head',
		'page-head',
		array(
			lk_after_con(
				'about-head-grid',
				'wrap split',
				array(
					lk_after_con(
						'about-head-copy',
						'',
						array(
							lk_after_breadcrumb( 'about-head-crumbs' ),
							lk_after_eyebrow( 'about-head-eyebrow', 'Our story' ),
							lk_after_heading( 'about-head-h1', 'Cooked the way Lan’s mother taught her', 'h1' ),
							lk_after_text( 'about-head-lead', '<p class="lead">A small kitchen in Westminster with one big idea: the table is better when everyone shares.</p>' ),
						)
					),
					lk_after_image_widget( 'about-head-img', $lk_kitchen, 'photo lk-lcp' ),
				)
			),
		),
		array( 'html_tag' => 'section' )
	),
	lk_after_con( 'about-story', 'section tight', array( lk_after_con( 'about-story-wrap', 'wrap', array( lk_after_w( 'about-story-text', 'lk-prose', array( 'content' => $lk_story ) ) ) ) ), array( 'html_tag' => 'section' ) ),
	lk_after_con(
		'about-values',
		'section alt',
		array(
			lk_after_con(
				'about-values-wrap',
				'wrap',
				array(
					lk_after_con( 'about-values-head', 'section-head', array( lk_after_heading( 'about-values-h2', 'Fresh herbs. Slow broth. Family table.' ) ) ),
					lk_after_features( 'about-values-list', 'cards', 'h3', $lk_values ),
				)
			),
		),
		array( 'html_tag' => 'section' )
	),
	lk_after_con(
		'about-cta',
		'cta-band',
		array(
			lk_after_con(
				'about-cta-wrap',
				'wrap',
				array(
					lk_after_heading( 'about-cta-h2', 'Come and eat with us' ),
					lk_after_text( 'about-cta-text', '<p>We would love to set a place for you this week.</p>' ),
					lk_after_button( 'about-cta-btn', 'Reserve a table', $lk_reserve, 'btn-arrow', array( 'align' => 'center' ) ),
				)
			),
		),
		array( 'html_tag' => 'section' )
	),
);

// Contact.
// Every fact comes from Settings → Lan's Kitchen through the lk-core widgets "Find us" and "Business detail"
// (QC-BACKEND BE-LK-01/04/05).
$lk_find_us      = lk_after_w(
	'con-find-list',
	'lk-find-us',
	array(
		'show_address'     => 'yes',
		'show_phone'       => 'yes',
		'show_email'       => 'yes',
		'show_buttons'     => 'yes',
		'call_label'       => 'Call',
		'directions_label' => 'Get directions',
	)
);
$lk_contact_page = array(
	lk_after_plain_head( 'con-head', 'Contact', 'Say hello', 'Questions about the menu, allergies or a private event? Send us a message and we will reply within one business day.' ),
	lk_after_con(
		'con-body',
		'section tight',
		array(
			lk_after_con(
				'con-grid',
				'wrap split',
				array(
					lk_after_shortcode( 'con-form', '[lk_contact_form]' ),
					lk_after_con(
						'con-side',
						'side order-first-m',
						array(
							lk_after_panel( 'con-find', 'Find us', array( $lk_find_us ) ),
							lk_after_panel(
								'con-hours',
								'Opening hours',
								array(
									lk_after_shortcode( 'con-hours-sc', '[lk_hours]' ),
									lk_after_bfield( 'con-hours-note', 'hours_text_closed', array( 'element_class' => 'muted' ) ),
								)
							),
							lk_after_shortcode( 'con-map', '[lk_map]' ),
						)
					),
				)
			),
		),
		array( 'html_tag' => 'section' )
	),
);

// ---------------------------------------------------------------------------------------------------------------
// 4) Save the layouts (keep the BEFORE content first).
// ---------------------------------------------------------------------------------------------------------------
foreach ( array(
	'home'         => $lk_home,
	'menu'         => $lk_menu,
	'catering'     => $lk_catering_page,
	'reservations' => $lk_res_page,
	'about'        => $lk_about_page,
	'contact'      => $lk_contact_page,
) as $lk_slug => $lk_data ) {
	if ( empty( $lk_page_ids[ $lk_slug ] ) ) {
		WP_CLI::error( "Page /$lk_slug/ is missing (run seed/seed-before.sh once to create the pages)." );
	}
	$lk_id   = $lk_page_ids[ $lk_slug ];
	$lk_hash = 'after-' . md5( wp_json_encode( $lk_data ) );
	$lk_old  = (string) get_post_meta( $lk_id, 'lk_seed_hash', true );
	if ( $lk_old === $lk_hash ) {
		continue;
	}
	// Never overwrite a layout edited in Elementor: lk_seed_data_md5 is the md5 of _elementor_data right after the seed
	// saved it. It only applies while the page holds an AFTER layout of the seed (hash "after-…"); the BEFORE state of
	// seed/state.sh (T24) is seed-owned as well. Pages saved before this check existed have no md5 yet: overwritten once.
	$lk_md5 = (string) get_post_meta( $lk_id, 'lk_seed_data_md5', true );
	if ( str_starts_with( $lk_old, 'after-' ) && '' !== $lk_md5 && md5( (string) get_post_meta( $lk_id, '_elementor_data', true ) ) !== $lk_md5 ) {
		WP_CLI::warning( "/$lk_slug/ was edited in Elementor after the seed: layout kept, seed changes NOT applied." );
		continue;
	}
	if ( '' === (string) get_post_meta( $lk_id, 'lk_before_elementor', true ) ) {
		$lk_before = get_post( $lk_id );
		update_post_meta( $lk_id, 'lk_before_elementor', wp_slash( (string) get_post_meta( $lk_id, '_elementor_data', true ) ) );
		update_post_meta( $lk_id, 'lk_before_content', wp_slash( $lk_before->post_content ) );
		update_post_meta( $lk_id, 'lk_before_page_settings', get_post_meta( $lk_id, '_elementor_page_settings', true ) );
		WP_CLI::log( "• /$lk_slug/: BEFORE content kept in lk_before_*" );
	}
	$lk_doc = \Elementor\Plugin::$instance->documents->get( $lk_id, false );
	if ( ! $lk_doc ) {
		WP_CLI::error( "Elementor cannot open page #$lk_id" );
	}
	$lk_doc->set_is_built_with_elementor( true );
	$lk_saved = $lk_doc->save(
		array(
			'elements' => $lk_data,
			'settings' => array(
				'post_status' => 'publish',
				'hide_title'  => 'yes',
				'template'    => 'default',
			),
		)
	);
	if ( ! $lk_saved ) {
		WP_CLI::error( "Elementor could not save page #$lk_id" );
	}
	$lk_cur = get_post( $lk_id );
	if ( (int) $lk_cur->post_author !== (int) $lk_author->ID ) {
		wp_update_post(
			array(
				'ID'          => $lk_id,
				'post_author' => (int) $lk_author->ID,
			)
		);
	}
	update_post_meta( $lk_id, 'lk_seed_hash', $lk_hash );
	update_post_meta( $lk_id, 'lk_seed_data_md5', md5( (string) get_post_meta( $lk_id, '_elementor_data', true ) ) );
	$lk_saved_ids[] = $lk_id;
	WP_CLI::log( "• /$lk_slug/: AFTER layout saved" );
}

// ---------------------------------------------------------------------------------------------------------------
// 5) Saved Templates (Elementor → Templates → Saved Templates; QC-BACKEND BE-LK-09): reusable sections built with the
//    lk-core widgets, inserted from the folder icon of the editor. Created once per slug; updated only while nobody has
//    edited them (same md5 rule as the pages). Author: lan.nguyen. Nothing is deleted.
// ---------------------------------------------------------------------------------------------------------------
$lk_templates = array(
	'lk-cta-reserve' => array(
		'title'    => 'Lan’s Kitchen – CTA: Reserve a table',
		'elements' => array(
			lk_after_con(
				'tpl-cta',
				'cta-band',
				array(
					lk_after_con(
						'tpl-cta-wrap',
						'wrap',
						array(
							lk_after_heading( 'tpl-cta-h2', 'Ready to eat?' ),
							lk_after_text( 'tpl-cta-text', '<p>Book your table for the week, or call us on [lk_phone link="yes"].</p>' ),
							lk_after_button( 'tpl-cta-btn', 'Reserve a table', $lk_reserve, 'btn-arrow', array( 'align' => 'center' ) ),
						)
					),
				),
				array( 'html_tag' => 'section' )
			),
		),
	),
	'lk-reviews'     => array(
		'title'    => 'Lan’s Kitchen – Guest reviews',
		'elements' => array(
			lk_after_con(
				'tpl-reviews',
				'section alt',
				array(
					lk_after_con(
						'tpl-reviews-wrap',
						'wrap',
						array(
							lk_after_con(
								'tpl-reviews-head',
								'section-head lk-reveal',
								array(
									lk_after_eyebrow( 'tpl-reviews-eyebrow', 'Kind words' ),
									lk_after_heading( 'tpl-reviews-h2', 'What guests say' ),
									lk_after_text( 'tpl-reviews-note', '<p class="muted">Sample reviews written for this demo site.</p>' ),
								)
							),
							lk_after_reviews( 'tpl-reviews-list', $lk_reviews ),
						)
					),
				),
				array( 'html_tag' => 'section' )
			),
		),
	),
	'lk-page-hero'   => array(
		'title'    => 'Lan’s Kitchen – Inner page hero',
		'elements' => array(
			lk_after_plain_head( 'tpl-hero', 'Eyebrow label', 'Page title', 'One or two sentences that tell the visitor what this page is for.' ),
		),
	),
);
foreach ( $lk_templates as $lk_slug => $lk_tpl ) {
	$lk_hash  = 'after-' . md5( wp_json_encode( $lk_tpl ) );
	$lk_found = get_posts(
		array(
			'post_type'        => 'elementor_library',
			'name'             => $lk_slug,
			'post_status'      => array( 'publish', 'draft', 'private' ),
			'numberposts'      => 1,
			'suppress_filters' => true,
		)
	);
	if ( $lk_found ) {
		$lk_id = (int) $lk_found[0]->ID;
		if ( get_post_meta( $lk_id, 'lk_seed_hash', true ) === $lk_hash ) {
			continue;
		}
		$lk_md5 = (string) get_post_meta( $lk_id, 'lk_seed_data_md5', true );
		if ( '' !== $lk_md5 && md5( (string) get_post_meta( $lk_id, '_elementor_data', true ) ) !== $lk_md5 ) {
			WP_CLI::warning( "Saved Template $lk_slug was edited in Elementor: kept." );
			continue;
		}
		$lk_doc = \Elementor\Plugin::$instance->documents->get( $lk_id, false );
	} else {
		$lk_doc = \Elementor\Plugin::$instance->documents->create(
			'container',
			array(
				'post_title'  => $lk_tpl['title'],
				'post_name'   => $lk_slug,
				'post_status' => 'publish',
				'post_author' => (int) $lk_author->ID,
			)
		);
		if ( is_wp_error( $lk_doc ) ) {
			WP_CLI::error( $lk_doc->get_error_message() );
		}
	}
	if ( ! $lk_doc ) {
		WP_CLI::error( "Elementor cannot open the Saved Template $lk_slug" );
	}
	$lk_id = (int) $lk_doc->get_main_id();
	if ( ! $lk_doc->save( array( 'elements' => $lk_tpl['elements'] ) ) ) {
		WP_CLI::error( "Elementor could not save the Saved Template $lk_slug" );
	}
	$lk_cur = get_post( $lk_id );
	if ( $lk_cur->post_name !== $lk_slug || (int) $lk_cur->post_author !== (int) $lk_author->ID || $lk_cur->post_title !== $lk_tpl['title'] ) {
		wp_update_post(
			array(
				'ID'          => $lk_id,
				'post_name'   => $lk_slug,
				'post_title'  => $lk_tpl['title'],
				'post_author' => (int) $lk_author->ID,
			)
		);
	}
	update_post_meta( $lk_id, 'lk_seed_hash', $lk_hash );
	update_post_meta( $lk_id, 'lk_seed_data_md5', md5( (string) get_post_meta( $lk_id, '_elementor_data', true ) ) );
	WP_CLI::log( "• Saved Template \"{$lk_tpl['title']}\" (#$lk_id) " . ( $lk_found ? 'updated' : 'created' ) );
}

// A layout changed: rebuild its Elementor CSS now and empty the page cache, so no visitor gets a stale copy.
if ( $lk_saved_ids ) {
	foreach ( $lk_saved_ids as $lk_id ) {
		\Elementor\Core\Files\CSS\Post::create( $lk_id )->update();
	}
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}
	WP_CLI::log( '• Elementor CSS rebuilt for ' . count( $lk_saved_ids ) . ' page(s), page cache cleared' );
}

WP_CLI::success( 'Elementor AFTER layouts ready (Kit, Home, Menu, Catering, Reservations, About, Contact, meta descriptions, 3 Saved Templates).' );
