<?php
/**
 * BEFORE state content of Lan's Kitchen (PLAN T05): heavy media, two sliders, six messy Elementor pages,
 * old menus and the static front page.
 *
 * Run inside WordPress (from the project root):
 *   bash scripts/wp.sh lans-kitchen eval-file sites/lans-kitchen/seed/lib/elementor-before.php --user=lk-owner
 * (seed/seed-before.sh does this). The admin account is only the acting user for Elementor's capability
 * checks; every page is authored by the fictional editor lan.nguyen.
 *
 * Idempotent: every item carries the post meta lk_seed_key and is looked up before it is created; pages are
 * only re-saved when their layout hash (lk_seed_hash) changes. Nothing is deleted.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// T24: switching states re-saves layouts; keep every revision (WP_POST_REVISIONS = 5 would make core delete older ones).
add_filter( 'wp_revisions_to_keep', static fn() => -1, 99 );

$lk_seed_dir = dirname( __DIR__ );

/**
 * Print a progress line.
 *
 * @param string $msg Message.
 */
function lk_before_log( $msg ) {
	WP_CLI::log( $msg );
}

/**
 * Read a JSON data file.
 *
 * @param string $path File path.
 * @return array
 */
function lk_before_json( $path ) {
	$data = json_decode( (string) file_get_contents( $path ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( ! is_array( $data ) ) {
		WP_CLI::error( 'Cannot read ' . basename( $path ) );
	}
	return $data;
}

/**
 * Find a post by its seed key.
 *
 * @param string $post_type Post type.
 * @param string $key       Seed key.
 * @return int Post ID or 0.
 */
function lk_before_find( $post_type, $key ) {
	$ids = get_posts(
		array(
			'post_type'        => $post_type,
			'post_status'      => 'any',
			'meta_key'         => 'lk_seed_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'       => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'numberposts'      => 1,
			'fields'           => 'ids',
			'suppress_filters' => true,
		)
	);
	return $ids ? (int) $ids[0] : 0;
}

// ---------------------------------------------------------------------------------------------------------
// 0) Preconditions.
// ---------------------------------------------------------------------------------------------------------
if ( 'before' !== get_option( 'lk_seed_state' ) || ! function_exists( 'lk_legacy_no_image_sizes' ) ) {
	WP_CLI::error( 'Run seed/install-before.sh first (lk_seed_state must be "before" and lk-legacy active).' );
}
foreach ( array( 'Elementor\Plugin', 'MetaSlider_Slideshows', 'MetaImageSlide' ) as $lk_class ) {
	if ( ! class_exists( $lk_class ) ) {
		WP_CLI::error( "Missing class $lk_class (is the plugin active?)" );
	}
}
$lk_author = get_user_by( 'login', 'lan.nguyen' );
if ( ! $lk_author ) {
	WP_CLI::error( 'User lan.nguyen is missing, run seed/setup.sh first.' );
}
$lk_author_id = (int) $lk_author->ID;

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

// The old site used only system fonts (Impact, Trebuchet MS, Courier New, Georgia, Brush Script MT).
// Elementor's default Kit would add Roboto from fonts.googleapis.com; keep the page free of network fonts.
if ( '0' !== get_option( 'elementor_google_font' ) ) {
	update_option( 'elementor_google_font', '0' );
}

$lk_pages_cfg = lk_before_json( $lk_seed_dir . '/data/pages.json' );
$lk_menu_cfg  = lk_before_json( $lk_seed_dir . '/data/menu.json' );

// ---------------------------------------------------------------------------------------------------------
// 1) Heavy originals -> Media Library (no sub-sizes, no WebP, empty alt: DEFECT-1 via lk-legacy).
// ---------------------------------------------------------------------------------------------------------
$lk_images = array();
$lk_tsv    = file( $lk_seed_dir . '/data/originals.tsv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES );
foreach ( $lk_tsv as $lk_line ) {
	if ( '#' === $lk_line[0] ) {
		continue;
	}
	$lk_file = explode( "\t", $lk_line )[0];
	$lk_key  = 'before-img-' . $lk_file;
	$lk_id   = lk_before_find( 'attachment', $lk_key );
	if ( ! $lk_id ) {
		$lk_src = $lk_seed_dir . '/originals/' . $lk_file;
		if ( ! is_readable( $lk_src ) ) {
			WP_CLI::error( "Missing $lk_file in seed/originals, run seed/fetch-originals.sh first." );
		}
		$lk_tmp = wp_tempnam( $lk_file );
		copy( $lk_src, $lk_tmp );
		$lk_title = strtoupper( 'IMG_' . str_replace( '-', '_', pathinfo( $lk_file, PATHINFO_FILENAME ) ) );
		$lk_id    = media_handle_sideload(
			array(
				'name'     => 'lk-before-' . $lk_file,
				'tmp_name' => $lk_tmp,
			),
			0,
			$lk_title,
			array( 'post_author' => $lk_author_id )
		);
		if ( is_wp_error( $lk_id ) ) {
			WP_CLI::error( $lk_file . ': ' . $lk_id->get_error_message() );
		}
		update_post_meta( $lk_id, 'lk_seed_key', $lk_key );
		update_post_meta( $lk_id, '_wp_attachment_image_alt', '' );
		lk_before_log( "• media $lk_file imported (#$lk_id)" );
	}
	$lk_images[ $lk_file ] = array(
		'id'  => (int) $lk_id,
		'url' => wp_get_attachment_url( $lk_id ),
	);
}

// ---------------------------------------------------------------------------------------------------------
// 2) Slider 1: MetaSlider (fixed 460 px, cropping disabled, so the 3–5 MB originals are served as they are).
// ---------------------------------------------------------------------------------------------------------
$lk_ms_id = lk_before_find( 'ml-slider', 'before-metaslider' );
if ( ! $lk_ms_id ) {
	$lk_ms_id = MetaSlider_Slideshows::create();
	if ( is_wp_error( $lk_ms_id ) ) {
		WP_CLI::error( 'MetaSlider: ' . $lk_ms_id->get_error_message() );
	}
	wp_update_post(
		array(
			'ID'         => $lk_ms_id,
			'post_title' => 'Home slider',
		)
	);
	update_post_meta( $lk_ms_id, 'lk_seed_key', 'before-metaslider' );
	$lk_slide_api = new MetaImageSlide();
	$lk_result    = $lk_slide_api->create_slides(
		$lk_ms_id,
		array(
			array(
				'id'   => $lk_images['catering-flash-before.jpg']['id'],
				'type' => 'image',
			),
			array(
				'id'   => $lk_images['dining-room.jpg']['id'],
				'type' => 'image',
			),
		)
	);
	if ( is_wp_error( $lk_result ) ) {
		WP_CLI::error( 'MetaSlider slides: ' . $lk_result->get_error_message() );
	}
	lk_before_log( "• MetaSlider #$lk_ms_id created" );
}
$lk_ms_settings = get_post_meta( $lk_ms_id, 'ml-slider_settings', true );
$lk_ms_settings = is_array( $lk_ms_settings ) ? $lk_ms_settings : array();
$lk_ms_wanted   = array(
	'width'     => 1200,
	'height'    => 460,
	'smartCrop' => 'disabled',
	'lazyLoad'  => 'false',
	'links'     => 'true',
	'navigation' => 'true',
);
if ( array_intersect_assoc( $lk_ms_wanted, $lk_ms_settings ) !== $lk_ms_wanted ) {
	update_post_meta( $lk_ms_id, 'ml-slider_settings', array_merge( $lk_ms_settings, $lk_ms_wanted ) );
}
// Old captions typed straight onto the photos.
$lk_ms_captions = array(
	'catering-flash-before.jpg' => 'Welcome!',
	'dining-room.jpg'           => 'Come eat with us',
);
$lk_ms_slides   = get_posts(
	array(
		'post_type'   => 'ml-slide',
		'post_status' => 'any',
		'numberposts' => 10,
		'tax_query'   => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			array(
				'taxonomy' => 'ml-slider',
				'field'    => 'slug',
				'terms'    => (string) $lk_ms_id,
			),
		),
	)
);
foreach ( $lk_ms_slides as $lk_slide ) {
	$lk_att  = (int) get_post_thumbnail_id( $lk_slide->ID );
	$lk_file = array_search( $lk_att, wp_list_pluck( $lk_images, 'id' ), true );
	if ( $lk_file && isset( $lk_ms_captions[ $lk_file ] ) && $lk_slide->post_excerpt !== $lk_ms_captions[ $lk_file ] ) {
		wp_update_post(
			array(
				'ID'           => $lk_slide->ID,
				'post_excerpt' => $lk_ms_captions[ $lk_file ],
			)
		);
	}
}

// ---------------------------------------------------------------------------------------------------------
// 3) Slider 2: Smart Slider 3 (same job as slider 1, also 460 px high).
// ---------------------------------------------------------------------------------------------------------
global $wpdb;
$lk_ss_title = 'Home slider 2';
$lk_ss_table = $wpdb->prefix . 'nextend2_smartslider3_sliders';
$lk_ss_id    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$lk_ss_table} WHERE title = %s ORDER BY id LIMIT 1", $lk_ss_title ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
if ( ! $lk_ss_id ) {
	$lk_app    = \Nextend\SmartSlider3\Application\ApplicationSmartSlider3::getInstance()->getApplicationTypeAdmin();
	$lk_models = new \Nextend\SmartSlider3\Application\Model\ModelSliders( $lk_app );
	$lk_ss_id  = (int) $lk_models->create(
		array(
			'title'  => $lk_ss_title,
			'type'   => 'simple',
			'width'  => 1200,
			'height' => 460,
		)
	);
	$lk_slides = new \Nextend\SmartSlider3\Application\Model\ModelSlides( $lk_app );
	foreach ( array( 'hero-family-table.jpg' => 'Catering!!', 'kitchen-seasoning.jpg' => 'Fresh every day' ) as $lk_file => $lk_cap ) {
		$lk_slides->createQuickImage(
			array(
				'media'       => $lk_images[ $lk_file ]['url'],
				'title'       => $lk_cap,
				'description' => '',
				'alt'         => '',
			),
			$lk_ss_id
		);
	}
	lk_before_log( "• Smart Slider #$lk_ss_id created" );
}

// ---------------------------------------------------------------------------------------------------------
// 4) Elementor layouts. DEFECT-7: every widget hard-codes its own font family, size and hex colour
//    (Impact, Trebuchet MS, Courier New, Georgia, Brush Script MT); no Global Colors/Fonts are used.
// ---------------------------------------------------------------------------------------------------------

/**
 * Stable 7-character Elementor element ID.
 *
 * @param string $seed Seed text.
 * @return string
 */
function lk_before_eid( $seed ) {
	return substr( md5( 'lk-before-' . $seed ), 0, 7 );
}

/**
 * Hard-coded typography settings for one widget.
 *
 * @param string $family Font family.
 * @param int    $size   Font size in px.
 * @param string $weight Font weight.
 * @return array
 */
function lk_before_type( $family, $size, $weight = '400' ) {
	return array(
		'typography_typography'  => 'custom',
		'typography_font_family' => $family,
		'typography_font_size'   => array(
			'unit'  => 'px',
			'size'  => $size,
			'sizes' => array(),
		),
		'typography_font_weight' => $weight,
	);
}

/**
 * Build one Elementor widget.
 *
 * @param string $id       Element ID.
 * @param string $type     Widget type.
 * @param array  $settings Settings.
 * @return array
 */
function lk_before_widget( $id, $type, $settings ) {
	return array(
		'id'         => $id,
		'elType'     => 'widget',
		'widgetType' => $type,
		'settings'   => $settings,
		'elements'   => array(),
	);
}

/**
 * Static menu text as the old site typed it (no data, prices typed by hand).
 *
 * @param array $menu Menu data.
 * @return string
 */
function lk_before_menu_html( $menu ) {
	$html = '';
	foreach ( $menu['courses'] as $course ) {
		$html .= '<p><strong><u>' . esc_html( strtoupper( $course['name'] ) ) . '</u></strong></p>';
		foreach ( $menu['dishes'] as $dish ) {
			if ( $dish['course'] !== $course['slug'] ) {
				continue;
			}
			$price = '$' . rtrim( rtrim( number_format( (float) $dish['price'], 2, '.', '' ), '0' ), '.' );
			$html .= '<p>' . esc_html( remove_accents( $dish['name_vi'] ) . ' (' . $dish['name_en'] . ') ........ ' . $price )
				. '<br>' . esc_html( $dish['description'] ) . '</p>';
		}
	}
	return $html;
}

/**
 * Convert the page blocks of pages.json into Elementor data.
 *
 * @param string $slug   Page slug.
 * @param array  $blocks Blocks.
 * @param array  $ctx    Images, slider IDs, menu data.
 * @return array
 */
function lk_before_layout( $slug, $blocks, $ctx ) {
	$widgets = array();
	foreach ( $blocks as $i => $b ) {
		$id = lk_before_eid( $slug . '-' . $i );
		switch ( $b['type'] ) {
			case 'banner':
				$widgets[] = lk_before_widget(
					$id,
					'heading',
					array_merge(
						array(
							'title'                  => $b['text'],
							'header_size'            => 'div',
							'align'                  => 'center',
							'title_color'            => '#FFD200',
							'_background_background' => 'classic',
							'_background_color'      => '#C00000',
						),
						lk_before_type( 'Impact', 26 )
					)
				);
				break;
			case 'title':
				$widgets[] = lk_before_widget(
					$id,
					'heading',
					array_merge(
						array(
							'title'       => $b['text'],
							'header_size' => 'h1',
							'align'       => 'center',
							'title_color' => '#CC0000',
						),
						lk_before_type( 'Brush Script MT', 44 )
					)
				);
				break;
			case 'h2':
				$widgets[] = lk_before_widget(
					$id,
					'heading',
					array_merge(
						array(
							'title'                  => $b['text'],
							'header_size'            => 'h2',
							'title_color'            => '#008000',
							'_background_background' => 'classic',
							'_background_color'      => '#FFFF99',
						),
						lk_before_type( 'Georgia', 20, 'bold' )
					)
				);
				break;
			case 'text':
				$widgets[] = lk_before_widget(
					$id,
					'text-editor',
					array_merge(
						array(
							'editor'     => '<p>' . esc_html( $b['text'] ) . '</p>',
							'text_color' => '#999999',
						),
						lk_before_type( 'Trebuchet MS', 13 )
					)
				);
				break;
			case 'small':
				$widgets[] = lk_before_widget(
					$id,
					'text-editor',
					array_merge(
						array(
							'editor'     => '<p>' . esc_html( $b['text'] ) . '</p>',
							'text_color' => '#CC0000',
							'align'      => 'center',
						),
						lk_before_type( 'Courier New', 10 )
					)
				);
				break;
			case 'menu_text':
				$widgets[] = lk_before_widget(
					$id,
					'text-editor',
					array_merge(
						array(
							'editor'     => lk_before_menu_html( $ctx['menu'] ),
							'text_color' => '#333333',
						),
						lk_before_type( 'Courier New', 12 )
					)
				);
				break;
			case 'button':
				$widgets[] = lk_before_widget(
					$id,
					'button',
					array_merge(
						array(
							'text'              => $b['text'],
							'link'              => array(
								'url'         => home_url( $b['url'] ),
								'is_external' => '',
								'nofollow'    => '',
							),
							'align'             => 'center',
							'background_color'  => '#FF9900',
							'button_text_color' => '#FFFFFF',
							'border_radius'     => array(
								'unit'     => 'px',
								'top'      => '0',
								'right'    => '0',
								'bottom'   => '0',
								'left'     => '0',
								'isLinked' => true,
							),
						),
						lk_before_type( 'Impact', 18 )
					)
				);
				break;
			case 'links':
				$links = array();
				foreach ( $b['items'] as $link ) {
					// DEFECT-6: links to pages that were removed years ago (404).
					$links[] = '<a href="' . esc_url( home_url( $link['url'] ) ) . '" style="color:#0000EE">' . esc_html( $link['text'] ) . '</a>';
				}
				$widgets[] = lk_before_widget(
					$id,
					'text-editor',
					array_merge(
						array(
							'editor'     => '<p>' . implode( ' &nbsp; ', $links ) . '</p>',
							'text_color' => '#0000EE',
							'align'      => 'center',
						),
						lk_before_type( 'Trebuchet MS', 12 )
					)
				);
				break;
			case 'image':
				$img       = $ctx['images'][ $b['image'] ];
				$widgets[] = lk_before_widget(
					$id,
					'image',
					array(
						'image'      => array(
							'id'     => $img['id'],
							'url'    => $img['url'],
							'alt'    => '',
							'source' => 'library',
						),
						'image_size' => 'full',
						'align'      => 'center',
					)
				);
				break;
			case 'images':
				$cols = array();
				foreach ( $b['items'] as $j => $item ) {
					$img    = $ctx['images'][ $item['image'] ];
					$cols[] = array(
						'id'       => lk_before_eid( $slug . '-' . $i . '-col-' . $j ),
						'elType'   => 'column',
						'settings' => array( '_column_size' => 25 ),
						'elements' => array(
							lk_before_widget(
								lk_before_eid( $slug . '-' . $i . '-img-' . $j ),
								'image',
								array_merge(
									array(
										'image'          => array(
											'id'     => $img['id'],
											'url'    => $img['url'],
											'alt'    => '',
											'source' => 'library',
										),
										'image_size'     => 'full',
										'width'          => array(
											'unit'  => 'px',
											'size'  => 300,
											'sizes' => array(),
										),
										'caption_source' => 'custom',
										'caption'        => $item['caption'],
										'caption_color'  => '#8B4513',
									),
									array(
										'caption_typography_typography'  => 'custom',
										'caption_typography_font_family' => 'Brush Script MT',
										'caption_typography_font_size'   => array(
											'unit'  => 'px',
											'size'  => 22,
											'sizes' => array(),
										),
									)
								)
							),
						),
					);
				}
				$widgets[] = array(
					'id'       => $id,
					'elType'   => 'section',
					'isInner'  => true,
					'settings' => array(),
					'elements' => $cols,
				);
				break;
			case 'carousel':
				// Third "slider" (Elementor's own Image Carousel) added in T06 calibration: full-size 5000 px
				// originals, autoplay; before the carousel script starts, the slides render stacked, so
				// the page jumps (layout shift) and the carousel script adds main-thread work.
				$slides = array();
				foreach ( $b['items'] as $file ) {
					$img      = $ctx['images'][ $file ];
					$slides[] = array(
						'id'  => $img['id'],
						'url' => $img['url'],
					);
				}
				$widgets[] = lk_before_widget(
					$id,
					'image-carousel',
					array(
						'carousel'              => $slides,
						'thumbnail_size'        => 'full',
						'slides_to_show'        => '3',
						'slides_to_show_mobile' => '1',
						'navigation'            => 'both',
						'autoplay'              => 'yes',
						'autoplay_speed'        => 2500,
						'infinite'              => 'yes',
						'image_stretch'         => 'yes',
					)
				);
				break;
			case 'shortcode':
				if ( isset( $b['slider'] ) && 'metaslider' === $b['slider'] ) {
					$code = '[metaslider id="' . $ctx['metaslider'] . '"]';
				} elseif ( isset( $b['slider'] ) && 'smartslider3' === $b['slider'] ) {
					$code = '[smartslider3 slider="' . $ctx['smartslider'] . '"]';
				} else {
					$code = $b['code'];
				}
				$widgets[] = lk_before_widget( $id, 'shortcode', array( 'shortcode' => $code ) );
				break;
		}
	}

	return array(
		array(
			'id'       => lk_before_eid( $slug . '-section' ),
			'elType'   => 'section',
			'settings' => array(
				'layout'        => 'boxed',
				'content_width' => array(
					'unit'  => 'px',
					'size'  => 960,
					'sizes' => array(),
				),
				'border_border' => 'ridge',
				'border_width'  => array(
					'unit'     => 'px',
					'top'      => '6',
					'right'    => '6',
					'bottom'   => '6',
					'left'     => '6',
					'isLinked' => true,
				),
				'border_color'  => '#FF9900',
			),
			'elements' => array(
				array(
					'id'       => lk_before_eid( $slug . '-column' ),
					'elType'   => 'column',
					'settings' => array( '_column_size' => 100 ),
					'elements' => $widgets,
				),
			),
		),
	);
}

$lk_ctx = array(
	'images'      => $lk_images,
	'metaslider'  => $lk_ms_id,
	'smartslider' => $lk_ss_id,
	'menu'        => $lk_menu_cfg,
);

$lk_page_ids = array();
foreach ( $lk_pages_cfg['pages'] as $lk_page ) {
	$lk_slug = $lk_page['slug'];
	$lk_key  = 'page-' . $lk_slug;
	$lk_id   = lk_before_find( 'page', $lk_key );
	if ( ! $lk_id ) {
		$lk_existing = get_page_by_path( $lk_slug, OBJECT, 'page' );
		$lk_id       = $lk_existing ? (int) $lk_existing->ID : 0;
	}
	$lk_data = lk_before_layout( $lk_slug, $lk_page['before'], $lk_ctx );
	$lk_hash = md5( wp_json_encode( $lk_data ) );

	$lk_post = array(
		'post_type'      => 'page',
		'post_status'    => 'publish',
		'post_title'     => $lk_page['title'],
		'post_name'      => $lk_slug,
		'post_author'    => $lk_author_id,
		'comment_status' => 'closed',
		'ping_status'    => 'closed',
	);
	if ( ! $lk_id ) {
		$lk_post['post_content'] = '';
		$lk_id                   = wp_insert_post( $lk_post, true );
		if ( is_wp_error( $lk_id ) ) {
			WP_CLI::error( $lk_slug . ': ' . $lk_id->get_error_message() );
		}
		update_post_meta( $lk_id, 'lk_seed_key', $lk_key );
		lk_before_log( "• page /$lk_slug/ created (#$lk_id)" );
	} else {
		$lk_cur = get_post( $lk_id );
		if ( 'publish' !== $lk_cur->post_status || (int) $lk_cur->post_author !== $lk_author_id || $lk_cur->post_name !== $lk_slug || 'closed' !== $lk_cur->comment_status ) {
			wp_update_post( array_merge( $lk_post, array( 'ID' => $lk_id ) ) );
		}
		if ( ! get_post_meta( $lk_id, 'lk_seed_key', true ) ) {
			update_post_meta( $lk_id, 'lk_seed_key', $lk_key );
		}
	}

	if ( get_post_meta( $lk_id, 'lk_seed_hash', true ) !== $lk_hash || 'builder' !== get_post_meta( $lk_id, '_elementor_edit_mode', true ) ) {
		$lk_doc = \Elementor\Plugin::$instance->documents->get( $lk_id, false );
		if ( ! $lk_doc ) {
			WP_CLI::error( "Elementor cannot open page #$lk_id" );
		}
		$lk_doc->set_is_built_with_elementor( true );
		$lk_saved = $lk_doc->save(
			array(
				'elements' => $lk_data,
				'settings' => array( 'post_status' => 'publish' ),
			)
		);
		if ( ! $lk_saved ) {
			WP_CLI::error( "Elementor could not save page #$lk_id" );
		}
		update_post_meta( $lk_id, 'lk_seed_hash', $lk_hash );
		lk_before_log( "• page /$lk_slug/ Elementor layout saved" );
	}
	$lk_page_ids[ $lk_slug ] = (int) $lk_id;
}

// ---------------------------------------------------------------------------------------------------------
// 5) Static front page.
// ---------------------------------------------------------------------------------------------------------
if ( 'page' !== get_option( 'show_on_front' ) ) {
	update_option( 'show_on_front', 'page' );
}
if ( (int) get_option( 'page_on_front' ) !== $lk_page_ids['home'] ) {
	update_option( 'page_on_front', $lk_page_ids['home'] );
	lk_before_log( '• front page = /home/ (#' . $lk_page_ids['home'] . ')' );
}

// ---------------------------------------------------------------------------------------------------------
// 6) Old menus. DEFECT-6: "Upcoming events" and "Catering menu (PDF)" point to removed pages.
// ---------------------------------------------------------------------------------------------------------
$lk_menus = array(
	'menu-1' => array(
		'name'  => 'Main menu (old site)',
		'items' => array(
			array( 'HOME', 'page', 'home' ),
			array( 'Our Menu', 'page', 'menu' ),
			array( 'Catering Services', 'page', 'catering' ),
			array( 'Reservations', 'page', 'reservations' ),
			array( 'About Us', 'page', 'about' ),
			array( 'Contact', 'page', 'contact' ),
			array( 'Upcoming events', 'custom', '/events/' ),
		),
	),
	'menu-2' => array(
		'name'  => 'Footer menu (old site)',
		'items' => array(
			array( 'About Us', 'page', 'about' ),
			array( 'Contact', 'page', 'contact' ),
			array( 'Catering menu (PDF)', 'custom', '/catering-menu-2022/' ),
		),
	),
);
$lk_locations = get_theme_mod( 'nav_menu_locations', array() );
$lk_locations = is_array( $lk_locations ) ? $lk_locations : array();
foreach ( $lk_menus as $lk_location => $lk_menu ) {
	$lk_obj  = wp_get_nav_menu_object( $lk_menu['name'] );
	$lk_mid  = $lk_obj ? (int) $lk_obj->term_id : (int) wp_create_nav_menu( $lk_menu['name'] );
	$lk_have = wp_get_nav_menu_items( $lk_mid );
	if ( empty( $lk_have ) ) {
		foreach ( $lk_menu['items'] as $lk_pos => $lk_item ) {
			$lk_args = array(
				'menu-item-title'    => $lk_item[0],
				'menu-item-status'   => 'publish',
				'menu-item-position' => $lk_pos + 1,
			);
			if ( 'page' === $lk_item[1] ) {
				$lk_args['menu-item-type']      = 'post_type';
				$lk_args['menu-item-object']    = 'page';
				$lk_args['menu-item-object-id'] = $lk_page_ids[ $lk_item[2] ];
			} else {
				$lk_args['menu-item-type'] = 'custom';
				$lk_args['menu-item-url']  = home_url( $lk_item[2] );
			}
			wp_update_nav_menu_item( $lk_mid, 0, $lk_args );
		}
		lk_before_log( "• menu '{$lk_menu['name']}' created" );
	}
	$lk_locations[ $lk_location ] = $lk_mid;
}
if ( get_theme_mod( 'nav_menu_locations' ) !== $lk_locations ) {
	set_theme_mod( 'nav_menu_locations', $lk_locations );
}

// ---------------------------------------------------------------------------------------------------------
// 7) Summary.
// ---------------------------------------------------------------------------------------------------------
$lk_bytes = 0;
foreach ( $lk_images as $lk_img ) {
	$lk_bytes += (int) filesize( get_attached_file( $lk_img['id'] ) );
}
WP_CLI::success(
	sprintf(
		'BEFORE content ready: %d pages, %d images (%.1f MB), MetaSlider #%d, Smart Slider #%d',
		count( $lk_page_ids ),
		count( $lk_images ),
		$lk_bytes / 1048576,
		$lk_ms_id,
		$lk_ss_id
	)
);
