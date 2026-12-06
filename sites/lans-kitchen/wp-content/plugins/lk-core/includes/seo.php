<?php
/**
 * Own SEO output (T12; owner decision 2026-12-04: SEO is own code, no SEO plugin in the "after" state).
 *
 * - one meta description per page (post meta lk_meta_description, else excerpt/content, else site default);
 * - Open Graph + Twitter card basics; canonical comes from WordPress core (rel_canonical on singular pages);
 * - noindex for search results and 404;
 * - core sitemap without the users provider (no author URLs, no login names).
 *
 * Steps aside when a dedicated SEO plugin is active (the "before" state runs two of them) so tags never repeat.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'lk_core_seo_register_meta' );
add_action( 'wp', 'lk_core_seo_setup' );
add_filter( 'wp_sitemaps_add_provider', 'lk_core_sitemap_providers', 10, 2 );

/**
 * True when another SEO plugin prints the head tags.
 *
 * @return bool
 */
function lk_core_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' ) || defined( 'RANK_MATH_VERSION' );
}

/**
 * Post types with their own SEO fields: the public, viewable ones (pages and posts; dishes are not viewable on their
 * own, they live on the Menu page). Filter `lk_core_seo_post_types`.
 *
 * @return string[]
 */
function lk_core_seo_post_types() {
	return (array) apply_filters( 'lk_core_seo_post_types', array( 'page', 'post' ) );
}

/**
 * Longest SEO title and description (characters).
 *
 * @return array{title:int,description:int}
 */
function lk_core_seo_limits() {
	return array(
		'title'       => 70,
		'description' => 160,
	);
}

/**
 * Sanitize the SEO title: one line of plain text, at most 70 characters.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function lk_core_sanitize_seo_title( $value ) {
	$value = is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
	return mb_substr( $value, 0, lk_core_seo_limits()['title'] );
}

/**
 * Sanitize the meta description: one line of plain text. [lk_*] shortcodes are allowed (they keep the text in step
 * with Settings → Lan's Kitchen), so the stored text may be longer than the 160 characters shown; a hard cap of
 * 320 characters keeps it sane and the head tag is always shortened to 158 characters (lk_core_seo_trim()).
 *
 * @param mixed $value Raw value.
 * @return string
 */
function lk_core_sanitize_seo_description( $value ) {
	return mb_substr( lk_core_sanitize_text_meta( $value ), 0, 2 * lk_core_seo_limits()['description'] );
}

/**
 * Register the SEO meta (QC-BACKEND BE-LK-07): lk_seo_title and the existing lk_meta_description, for pages and
 * posts, editable in the "SEO" box of the edit screen (includes/seo-meta-box.php), in REST and in Custom Fields.
 */
function lk_core_seo_register_meta() {
	$auth = static function ( $allowed, $meta_key, $post_id ) {
		unset( $allowed, $meta_key );
		return current_user_can( 'edit_post', (int) $post_id );
	};
	foreach ( lk_core_seo_post_types() as $type ) {
		register_post_meta(
			$type,
			'lk_meta_description',
			array(
				'type'              => 'string',
				'description'       => __( 'Meta description (70–160 characters).', 'lk' ),
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => 'lk_core_sanitize_seo_description',
				'auth_callback'     => $auth,
			)
		);
		register_post_meta(
			$type,
			'lk_seo_title',
			array(
				'type'              => 'string',
				'description'       => __( 'SEO title shown in search results and browser tabs (at most 70 characters). Empty = page title + site name.', 'lk' ),
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => 'lk_core_sanitize_seo_title',
				'auth_callback'     => $auth,
			)
		);
	}
}

/**
 * SEO title of the current singular page, when one is set in its "SEO" box (else the core title is used).
 *
 * @param string $title Title from earlier filters ('' = build the default).
 * @return string
 */
function lk_core_seo_document_title( $title ) {
	if ( '' !== $title || is_admin() || lk_core_seo_plugin_active() || ! is_singular( lk_core_seo_post_types() ) ) {
		return $title;
	}
	$custom = trim( (string) get_post_meta( get_queried_object_id(), 'lk_seo_title', true ) );
	// pre_get_document_title skips core's escaping: escape here.
	return '' === $custom ? $title : esc_html( $custom );
}
add_filter( 'pre_get_document_title', 'lk_core_seo_document_title', 20 );

/**
 * Hook the head output on front-end requests.
 */
function lk_core_seo_setup() {
	if ( is_admin() || lk_core_seo_plugin_active() ) {
		return;
	}
	// Hello Elementor prints its own description from the excerpt: one description only.
	add_filter( 'hello_elementor_description_meta_tag', '__return_false' );
	add_action( 'wp_head', 'lk_core_seo_head', 2 );
	add_filter( 'wp_robots', 'lk_core_seo_robots' );
}

/**
 * Default description (site level).
 *
 * @return string
 */
function lk_core_seo_default_description() {
	$text = __( "Lan's Kitchen cooks family recipes from central Vietnam in Westminster, California. See the menu, reserve a table or book catering.", 'lk' );

	/**
	 * Filter the site-wide fallback description.
	 *
	 * @param string $text Description.
	 */
	return (string) apply_filters( 'lk_core_seo_default_description', $text );
}

/**
 * Shorten plain text to at most $max characters on a word boundary.
 *
 * @param string $text Text.
 * @param int    $max  Max length.
 * @return string
 */
function lk_core_seo_trim( $text, $max = 158 ) {
	$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( $text ) ) ) );
	if ( mb_strlen( $text ) <= $max ) {
		return $text;
	}
	$cut = mb_substr( $text, 0, $max - 1 );
	$pos = mb_strrpos( $cut, ' ' );
	return rtrim( false === $pos ? $cut : mb_substr( $cut, 0, $pos ), ' ,.;:' ) . '…';
}

/**
 * Description for the current request.
 *
 * @return string
 */
function lk_core_seo_description() {
	$text = '';
	if ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			$text = (string) get_post_meta( $post->ID, 'lk_meta_description', true );
			if ( str_contains( $text, '[lk_' ) ) {
				// Info shortcodes ([lk_phone], [lk_address] …) keep the description in step with Settings → Lan's Kitchen.
				$text = do_shortcode( $text );
			}
			if ( '' === $text && '' !== trim( $post->post_excerpt ) ) {
				$text = $post->post_excerpt;
			}
			if ( '' === $text && 'page' !== $post->post_type ) {
				$text = $post->post_content;
			}
		}
	}
	$text = '' === trim( $text ) ? lk_core_seo_default_description() : $text;
	return lk_core_seo_trim( $text );
}

/**
 * Share image: featured image of the page, else the Home hero (filterable).
 *
 * @return array{url:string,width:int,height:int,alt:string}|null
 */
function lk_core_seo_image() {
	$id = is_singular() ? (int) get_post_thumbnail_id( get_queried_object_id() ) : 0;
	if ( ! $id ) {
		$found = get_posts(
			array(
				'post_type'        => 'attachment',
				'post_status'      => 'inherit',
				'meta_key'         => 'lk_seed_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'       => 'after-img-hero-family-table', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'numberposts'      => 1,
				'fields'           => 'ids',
				'suppress_filters' => true,
			)
		);
		$id    = $found ? (int) $found[0] : 0;
	}

	/**
	 * Filter the attachment ID used for og:image.
	 *
	 * @param int $id Attachment ID (0 = none).
	 */
	$id = (int) apply_filters( 'lk_core_seo_image_id', $id );
	if ( ! $id ) {
		return null;
	}
	$src = wp_get_attachment_image_src( $id, 'large' );
	if ( ! $src ) {
		return null;
	}
	return array(
		'url'    => (string) $src[0],
		'width'  => (int) $src[1],
		'height' => (int) $src[2],
		'alt'    => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
	);
}

/**
 * Print description, Open Graph and Twitter tags.
 */
function lk_core_seo_head() {
	$desc  = lk_core_seo_description();
	$title = wp_get_document_title();
	$url   = is_singular() ? (string) wp_get_canonical_url() : '';
	if ( is_front_page() ) {
		$url = home_url( '/' );
	}
	$image = lk_core_seo_image();

	echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	$og = array(
		'og:locale'      => str_replace( '-', '_', get_bloginfo( 'language' ) ),
		'og:type'        => 'website',
		'og:site_name'   => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		'og:title'       => $title,
		'og:description' => $desc,
		'og:url'         => $url,
	);
	if ( $image ) {
		$og['og:image']        = $image['url'];
		$og['og:image:width']  = (string) $image['width'];
		$og['og:image:height'] = (string) $image['height'];
		$og['og:image:alt']    = $image['alt'];
	}
	foreach ( $og as $property => $content ) {
		if ( '' === $content ) {
			continue;
		}
		$value = 'og:url' === $property || 'og:image' === $property ? esc_url( $content ) : esc_attr( $content );
		echo '<meta property="' . esc_attr( $property ) . '" content="' . $value . '">' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	}
	echo '<meta name="twitter:card" content="' . esc_attr( $image ? 'summary_large_image' : 'summary' ) . '">' . "\n";
}

/**
 * Search results and 404 pages are not indexed.
 *
 * @param array $robots Robots directives.
 * @return array
 */
function lk_core_seo_robots( $robots ) {
	if ( is_search() || is_404() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
		unset( $robots['max-image-preview'] );
	}
	return $robots;
}

/**
 * Core sitemap without the users provider (author URLs would expose login-based slugs).
 *
 * @param WP_Sitemaps_Provider|false $provider Provider.
 * @param string                     $name     Provider name.
 * @return WP_Sitemaps_Provider|false
 */
function lk_core_sitemap_providers( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}
