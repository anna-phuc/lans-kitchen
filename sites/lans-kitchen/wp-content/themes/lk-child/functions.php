<?php
/**
 * Lan's Kitchen child theme (Hello Elementor): header, footer, design tokens and front-end assets of the "after"
 * state (PLAN T13). Data, shortcodes and SEO live in the lk-core plugin; this theme only presents them.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LK_CHILD_VERSION', '0.3.0' );

require_once get_stylesheet_directory() . '/inc/icons.php';

/**
 * Theme setup: translations, footer menu location (Hello Elementor already registers menu-1 = header).
 */
function lk_child_setup() {
	load_child_theme_textdomain( 'lk', get_stylesheet_directory() . '/languages' );
	// Appearance → Customize → Site Identity → Logo (QC-BACKEND BE-LK-06). Without a logo the header and footer keep
	// the drawn bowl mark + the Site Title (Settings → General).
	add_theme_support(
		'custom-logo',
		array(
			'width'                => 240,
			'height'               => 80,
			'flex-width'           => true,
			'flex-height'          => true,
			'header-text'          => array(),
			'unlink-homepage-logo' => false,
		)
	);
	register_nav_menus(
		array(
			'footer' => __( 'Footer (Lan\'s Kitchen)', 'lk' ),
		)
	);
	// Block editor looks like the front (fonts, colours, .prose column) for the plain pages (brief A5, BE-LK-08).
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/editor.css' );
	// Hello Elementor's "Footer" location (menu-2) is never printed by this theme (footer.php uses "footer"): hide it
	// from Appearance → Menus so nobody edits a menu that does not show (QC-BACKEND BE-LK-10). The old menu stays saved.
	unregister_nav_menu( 'menu-2' );
}
add_action( 'after_setup_theme', 'lk_child_setup', 20 );

/**
 * Version string of a theme asset (file time, so a changed file is never served stale).
 *
 * @param string $rel Path relative to the theme folder.
 * @return string
 */
function lk_child_asset_version( $rel ) {
	$file = get_stylesheet_directory() . '/' . $rel;
	return is_readable( $file ) ? LK_CHILD_VERSION . '.' . filemtime( $file ) : LK_CHILD_VERSION;
}

/**
 * Styles and scripts. Hello Elementor's own header/footer and theme CSS are replaced by main.css.
 *
 * Runs at priority 30, after Elementor enqueues frontend.min.css, the widget CSS and the page CSS (priority 20,
 * Elementor\Frontend::ENQUEUED_STYLES_PRIORITY): the child stylesheet must come last in the cascade, otherwise
 * Elementor's `.e-con` rules (padding, margin, gap, border-radius, overflow, position) win over the layout classes of
 * main.css at equal specificity and every section loses its spacing (QC r1 BUG-001…004).
 */
function lk_child_enqueue_assets() {
	foreach ( array( 'hello-elementor', 'hello-elementor-theme-style', 'hello-elementor-header-footer' ) as $handle ) {
		wp_dequeue_style( $handle );
	}
	// Hello's menu script is replaced by assets/js/nav.js.
	wp_dequeue_script( 'hello-theme-frontend' );
	$dir = get_stylesheet_directory_uri();
	wp_enqueue_style( 'lk-child', $dir . '/assets/css/main.css', array(), lk_child_asset_version( 'assets/css/main.css' ) );
	if ( lk_child_is_menu_page() ) {
		wp_enqueue_style( 'lk-child-menu', $dir . '/assets/css/menu.css', array( 'lk-child' ), lk_child_asset_version( 'assets/css/menu.css' ) );
	}
	// Motion (T20): hover, reveal, back to top, parallax; all off with prefers-reduced-motion.
	wp_enqueue_style( 'lk-child-motion', $dir . '/assets/css/motion.css', array( 'lk-child' ), lk_child_asset_version( 'assets/css/motion.css' ) );
	wp_enqueue_script(
		'lk-child-motion',
		$dir . '/assets/js/motion.js',
		array(),
		lk_child_asset_version( 'assets/js/motion.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_enqueue_script(
		'lk-child-nav',
		$dir . '/assets/js/nav.js',
		array(),
		lk_child_asset_version( 'assets/js/nav.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'lk_child_enqueue_assets', 30 );

/**
 * Block styles are not used (pages are Elementor layouts and theme templates).
 */
function lk_child_dequeue_unused() {
	foreach ( array( 'wp-block-library', 'wp-block-library-theme', 'classic-theme-styles', 'global-styles' ) as $handle ) {
		wp_dequeue_style( $handle );
	}
}
add_action( 'wp_enqueue_scripts', 'lk_child_dequeue_unused', 100 );

/**
 * True on the Menu page (loads menu.css there only).
 *
 * @return bool
 */
function lk_child_is_menu_page() {
	$slug = function_exists( 'lk_core_menu_page_slug' ) ? lk_core_menu_page_slug() : 'menu';
	return is_page( $slug );
}

/**
 * Remove head output that the site does not use (emoji script, RSD, WLW, generator, shortlink, oEmbed discovery).
 */
function lk_child_clean_head() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
	add_filter( 'emoji_svg_url', '__return_false' );
}
add_action( 'init', 'lk_child_clean_head' );

/**
 * Preload the two Latin font files (design.md) and add the SVG favicon when no Site Icon is set.
 */
function lk_child_head_links() {
	lk_child_preload_hero();
	lk_child_preload_head_background();
	$fonts = get_stylesheet_directory_uri() . '/assets/fonts/';
	foreach ( array( 'lora-var-latin.woff2', 'nunito-sans-var-latin.woff2' ) as $font ) {
		echo '<link rel="preload" href="' . esc_url( $fonts . $font ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	}
	if ( ! has_site_icon() ) {
		echo '<link rel="icon" href="' . esc_url( get_stylesheet_directory_uri() . '/assets/img/favicon.svg' ) . '" type="image/svg+xml">' . "\n";
	}
}
add_action( 'wp_head', 'lk_child_head_links', 1 );

/**
 * ID of the Home hero image (attachment meta lk_lcp = 1, set by seed/lib/import-webp.php), 0 when missing.
 *
 * @return int
 */
function lk_child_hero_attachment_id() {
	static $id = null;
	if ( null === $id ) {
		$ids = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_key'       => 'lk_lcp', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One indexed lookup per page view.
				'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Same.
			)
		);
		$id  = $ids ? (int) $ids[0] : 0;
	}
	return $id;
}

/**
 * Phone crop of the Home hero (3:2 sub-sizes made by seed/lib/hero-mobile.php): srcset string, '' when missing.
 *
 * @param int $id Attachment ID.
 * @return string
 */
function lk_child_hero_phone_srcset( $id ) {
	$parts = array();
	foreach ( array( 'lk-hero-3x2', 'lk-hero-3x2-sm' ) as $size ) {
		$img = image_get_intermediate_size( $id, $size );
		if ( $img && ! empty( $img['url'] ) && ! empty( $img['width'] ) ) {
			$parts[] = esc_url( $img['url'] ) . ' ' . (int) $img['width'] . 'w';
		}
	}
	return implode( ', ', $parts );
}

/**
 * Media query of the phone hero (the hero is 3:2 below 768 px, see main.css).
 *
 * @return string
 */
function lk_child_hero_phone_media() {
	return '(max-width: 767px)';
}

/**
 * Preload the Home hero image (LCP) before any stylesheet (PLAN T23), so the browser requests it while the head
 * is still being read instead of after layout. One link per layout (phone crop / tablet and desktop), each with the
 * same srcset/sizes as the <picture> source or <img>, so the file is fetched once.
 */
function lk_child_preload_hero() {
	if ( ! is_front_page() ) {
		return;
	}
	$id = lk_child_hero_attachment_id();
	if ( ! $id ) {
		return;
	}
	$src    = wp_get_attachment_image_url( $id, 'full' );
	$srcset = wp_get_attachment_image_srcset( $id, 'full' );
	$phone  = lk_child_hero_phone_srcset( $id );
	if ( ! $src ) {
		return;
	}
	if ( '' !== $phone ) {
		printf(
			'<link rel="preload" as="image" media="%1$s" imagesrcset="%2$s" imagesizes="%3$s" fetchpriority="high">' . "\n",
			esc_attr( lk_child_hero_phone_media() ),
			esc_attr( $phone ),
			esc_attr( lk_child_hero_phone_sizes() )
		);
	}
	printf(
		'<link rel="preload" as="image" href="%1$s"%2$s%3$s imagesizes="%4$s" fetchpriority="high">' . "\n",
		esc_url( $src ),
		'' !== $phone ? ' media="(min-width: 768px)"' : '',
		$srcset ? ' imagesrcset="' . esc_attr( $srcset ) . '"' : '',
		esc_attr( lk_child_hero_sizes() )
	);
}

/**
 * Preload the background of a page-head band that must not lazy-load (Elementor container with the class
 * e-no-lazyload, e.g. the Menu header, its LCP element). Elementor prints that background in the page CSS, so the
 * browser would only find it after every stylesheet has loaded (QC r1 BUG-007).
 */
function lk_child_preload_head_background() {
	if ( ! is_singular() || is_front_page() ) {
		return;
	}
	$raw = get_post_meta( (int) get_queried_object_id(), '_elementor_data', true );
	if ( ! is_string( $raw ) || false === strpos( $raw, 'e-no-lazyload' ) ) {
		return;
	}
	$url = lk_child_find_eager_background( json_decode( $raw, true ) );
	if ( '' !== $url ) {
		printf( '<link rel="preload" as="image" href="%s" fetchpriority="high">' . "\n", esc_url( $url ) );
	}
}

/**
 * URL of the first background image of a container with the class e-no-lazyload ('' when none).
 *
 * @param mixed $elements Elementor element tree.
 * @return string
 */
function lk_child_find_eager_background( $elements ) {
	if ( ! is_array( $elements ) ) {
		return '';
	}
	foreach ( $elements as $element ) {
		if ( ! is_array( $element ) ) {
			continue;
		}
		$settings = isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : array();
		$classes  = isset( $settings['css_classes'] ) ? (string) $settings['css_classes'] : '';
		if ( false !== strpos( ' ' . $classes . ' ', ' e-no-lazyload ' ) && ! empty( $settings['background_image']['url'] ) ) {
			return (string) $settings['background_image']['url'];
		}
		$found = lk_child_find_eager_background( isset( $element['elements'] ) ? $element['elements'] : array() );
		if ( '' !== $found ) {
			return $found;
		}
	}
	return '';
}

/**
 * The sizes attribute of the phone hero (full width inside 20 px margins).
 *
 * @return string
 */
function lk_child_hero_phone_sizes() {
	return 'calc(100vw - 40px)';
}

/**
 * The sizes attribute of the Home hero (2-column hero from 1024 px, full width inside 20 px margins below).
 *
 * @return string
 */
function lk_child_hero_sizes() {
	return '(min-width: 1280px) 620px, (min-width: 1024px) 52vw, calc(100vw - 40px)';
}

/**
 * The sizes attribute of the photos in the split layouts (.split: 2 columns of ~528 px from 1024 px, full width below).
 *
 * @return string
 */
function lk_child_photo_sizes() {
	return '(min-width: 1280px) 528px, (min-width: 1024px) 44vw, calc(100vw - 40px)';
}

/**
 * The Home hero image (attachment meta lk_lcp = 1, set by seed/lib/import-webp.php) is the LCP element:
 * no lazy-load, fetchpriority="high", sizes that match the 2-column hero. Every other attachment image is lazy.
 *
 * @param array        $attr       Image attributes.
 * @param WP_Post|null $attachment Attachment.
 * @return array
 */
function lk_child_lcp_image_attributes( $attr, $attachment ) {
	if ( ! $attachment instanceof WP_Post ) {
		return $attr;
	}
	if ( '1' !== get_post_meta( $attachment->ID, 'lk_lcp', true ) ) {
		// Every other image is below the fold on this site: lazy, never high priority.
		if ( empty( $attr['loading'] ) ) {
			$attr['loading'] = 'lazy';
		}
		if ( isset( $attr['fetchpriority'] ) && 'high' === $attr['fetchpriority'] ) {
			unset( $attr['fetchpriority'] );
		}
		return $attr;
	}
	unset( $attr['loading'] );
	$attr['fetchpriority'] = 'high';
	$attr['decoding']      = 'async';
	$attr['sizes']         = lk_child_hero_sizes();
	return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'lk_child_lcp_image_attributes', 20, 2 );

/**
 * Page-head photos of the inner pages (Elementor image widget with the CSS class "lk-lcp": Catering, About) are the
 * LCP element there: no lazy-load, fetchpriority="high". lk_child_lcp_image_attributes() makes every other image lazy.
 *
 * @param string                 $content Widget HTML.
 * @param \Elementor\Widget_Base $widget  Widget.
 * @return string
 */
function lk_child_page_lcp_image( $content, $widget ) {
	if ( ! is_object( $widget ) || ! method_exists( $widget, 'get_name' ) || 'image' !== $widget->get_name() ) {
		return $content;
	}
	$content = lk_child_hero_picture( (string) $content );
	$classes = (string) $widget->get_settings( '_css_classes' );
	if ( false !== strpos( ' ' . $classes . ' ', ' photo ' ) ) {
		// Half-width photos of the split layouts: real display width instead of WordPress' "100vw, 1600px", so the
		// browser picks the 768/1024 px file, not the 1536 px one (QC r1 BUG-007/008).
		$content = (string) preg_replace( '/\ssizes="[^"]*"/', ' sizes="' . esc_attr( lk_child_photo_sizes() ) . '"', $content, 1 );
	}
	if ( false === strpos( ' ' . $classes . ' ', ' lk-lcp ' ) ) {
		return $content;
	}
	$content = str_replace( ' loading="lazy"', '', $content );
	$content = str_replace( 'sizes="auto, ', 'sizes="', $content );
	if ( false === strpos( $content, 'fetchpriority=' ) ) {
		$content = preg_replace( '/<img /', '<img fetchpriority="high" ', $content, 1 );
	}
	return $content;
}
add_filter( 'elementor/widget/render_content', 'lk_child_page_lcp_image', 10, 2 );

/**
 * Home hero on phones (PLAN T23): wrap the hero <img> in <picture> with a 3:2 phone crop (52 KB instead of the
 * 4:5 file of 87 KB). Tablets and desktops keep the <img> and its srcset. No change when the crops are missing.
 *
 * @param string $content Image widget HTML.
 * @return string
 */
function lk_child_hero_picture( $content ) {
	$id = lk_child_hero_attachment_id();
	if ( ! $id || false === strpos( $content, 'wp-image-' . $id . '"' ) || false !== strpos( $content, '<picture' ) ) {
		return $content;
	}
	$phone = lk_child_hero_phone_srcset( $id );
	if ( '' === $phone ) {
		return $content;
	}
	$source = sprintf(
		'<source media="%1$s" type="image/webp" srcset="%2$s" sizes="%3$s" width="720" height="480">',
		esc_attr( lk_child_hero_phone_media() ),
		esc_attr( $phone ),
		esc_attr( lk_child_hero_phone_sizes() )
	);
	return (string) preg_replace( '/(<img\s[^>]*wp-image-' . $id . '"[^>]*>)/', '<picture class="lk-picture">' . $source . '$1</picture>', $content, 1 );
}

/**
 * Navigation items of a menu location, with a fallback list of pages for the header.
 *
 * @param string $location Menu location.
 * @return array<int,array{url:string,title:string,current:bool}>
 */
function lk_child_nav_items( $location ) {
	$current_id  = (int) get_queried_object_id();
	$current_url = trailingslashit( home_url( add_query_arg( array() ) ) );
	$items       = array();
	$locations   = get_nav_menu_locations();
	$menu_items  = ! empty( $locations[ $location ] ) ? wp_get_nav_menu_items( $locations[ $location ] ) : false;

	if ( $menu_items ) {
		foreach ( $menu_items as $item ) {
			if ( (int) $item->menu_item_parent ) {
				continue;
			}
			$is_current = ( 'post_type' === $item->type && (int) $item->object_id === $current_id && is_singular() )
				|| ( is_front_page() && trailingslashit( (string) $item->url ) === trailingslashit( home_url( '/' ) ) )
				|| ( 'custom' === $item->type && trailingslashit( (string) $item->url ) === $current_url );
			$items[]    = array(
				'url'     => (string) $item->url,
				'title'   => (string) $item->title,
				'current' => $is_current,
			);
		}
		return $items;
	}

	if ( 'menu-1' !== $location ) {
		return $items;
	}
	$fallback = array(
		'home'         => __( 'Home', 'lk' ),
		'menu'         => __( 'Menu', 'lk' ),
		'catering'     => __( 'Catering', 'lk' ),
		'reservations' => __( 'Reservations', 'lk' ),
		'about'        => __( 'About', 'lk' ),
		'contact'      => __( 'Contact', 'lk' ),
	);
	foreach ( $fallback as $slug => $title ) {
		$page = 'home' === $slug ? null : get_page_by_path( $slug );
		if ( 'home' !== $slug && ! $page ) {
			continue;
		}
		$items[] = array(
			'url'     => $page ? (string) get_permalink( $page ) : home_url( '/' ),
			'title'   => $title,
			'current' => $page ? ( is_page( $page->ID ) && ! is_front_page() ) : is_front_page(),
		);
	}
	return $items;
}

/**
 * Print a list of nav links.
 *
 * @param string $location Menu location.
 */
function lk_child_nav_list( $location ) {
	echo '<ul>';
	foreach ( lk_child_nav_items( $location ) as $item ) {
		printf(
			'<li><a href="%1$s"%2$s>%3$s</a></li>',
			esc_url( $item['url'] ),
			$item['current'] ? ' aria-current="page"' : '',
			esc_html( $item['title'] )
		);
	}
	echo '</ul>';
}

/**
 * Business facts for the templates (from lk-core when active).
 *
 * @return array
 */
function lk_child_business() {
	if ( function_exists( 'lk_core_business' ) ) {
		return lk_core_business();
	}
	return array(
		'name'       => "Lan's Kitchen",
		'street'     => '123 Demo Street',
		'city'       => 'Westminster',
		'region'     => 'CA',
		'postal'     => '92683',
		'phone'      => '(714) 555-0142',
		'phone_e164' => '+17145550142',
		'directions' => 'https://www.openstreetmap.org/search?query=123%20Demo%20Street%2C%20Westminster%2C%20CA%2092683',
	);
}

/**
 * Footer texts and opening-hours lines from Settings → Lan's Kitchen (lk-core); built-in defaults without lk-core.
 *
 * @return array{about:string,hours:string,closed:string,newsletter_title:string,newsletter_text:string,copyright:string}
 */
function lk_child_footer_texts() {
	if ( function_exists( 'lk_core_footer_texts' ) && function_exists( 'lk_core_hours_summary' ) ) {
		$hours = lk_core_hours_summary();
		return array_merge(
			lk_core_footer_texts(),
			array(
				'hours'  => $hours['open'],
				'closed' => $hours['closed'],
			)
		);
	}
	return array(
		'about'            => __( 'Family recipes from central Vietnam, cooked fresh every day.', 'lk' ),
		'hours'            => __( 'Tue–Sun 11 AM–9 PM', 'lk' ),
		'closed'           => __( 'Closed Monday', 'lk' ),
		'newsletter_title' => __( 'Newsletter', 'lk' ),
		'newsletter_text'  => __( 'Seasonal specials and event dates, once a month.', 'lk' ),
		/* translators: %s: current year. */
		'copyright'        => sprintf( __( "© %s Lan's Kitchen. Prices in US dollars.", 'lk' ), wp_date( 'Y' ) ),
	);
}

/**
 * Site Title as brand text: the last word in <em> (red in the header, gold in the footer), e.g. "Lan's <em>Kitchen</em>".
 *
 * @return string Escaped HTML.
 */
function lk_child_brand_name_html() {
	$name = trim( wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ) );
	$pos  = strrpos( $name, ' ' );
	if ( false === $pos ) {
		return esc_html( $name );
	}
	return esc_html( substr( $name, 0, $pos ) ) . ' <em>' . esc_html( substr( $name, $pos + 1 ) ) . '</em>';
}

/**
 * Brand of the header or the footer: the Custom Logo (Appearance → Customize → Site Identity) when one is set, else
 * the drawn bowl mark + the Site Title (BE-LK-06). The logo keeps WordPress' home link and alt text (Site Title when
 * the image has no alt); it is never lazy in the header.
 *
 * @param string $context header or footer.
 * @return void
 */
function lk_child_print_brand( $context = 'header' ) {
	$footer = 'footer' === $context;
	if ( has_custom_logo() ) {
		$filter = static function ( $attr ) use ( $footer ) {
			$attr['loading'] = $footer ? 'lazy' : 'eager';
			if ( '' === trim( (string) ( $attr['alt'] ?? '' ) ) ) {
				$attr['alt'] = wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
			}
			return $attr;
		};
		add_filter( 'get_custom_logo_image_attributes', $filter );
		echo '<div class="brand brand-logo">' . get_custom_logo() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core markup (escaped by get_custom_logo()).
		remove_filter( 'get_custom_logo_image_attributes', $filter );
		return;
	}
	$label = $footer ? '' : ' aria-label="' . esc_attr(
		sprintf(
			/* translators: %s: site title. */
			__( '%s, home', 'lk' ),
			wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES )
		)
	) . '"';
	echo '<a class="brand" href="' . esc_url( home_url( '/' ) ) . '"' . $label . '>' . "\n\t\t\t" . lk_child_brand_mark( $footer ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Label escaped above, static SVG.
		. "\n\t\t\t" . '<span>' . lk_child_brand_name_html() . '</span>' . "\n\t\t" . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lk_child_brand_name_html().
}

/**
 * URL of the reservation form.
 *
 * @return string
 */
function lk_child_reserve_url() {
	$page = get_page_by_path( 'reservations' );
	return ( $page ? get_permalink( $page ) : home_url( '/reservations/' ) ) . '#reserve';
}
