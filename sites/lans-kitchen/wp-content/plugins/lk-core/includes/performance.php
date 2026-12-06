<?php
/**
 * Front-end performance of the "after" state (PLAN T23, spec phase C step 4). Third-party code is never edited:
 * only the WordPress script API, Elementor options (seed/perf.sh) and WP Super Cache settings are used.
 *
 * - jQuery is moved from <head> to the footer on public pages (it was the largest render-blocking file:
 *   87 KB + jquery-migrate 14 KB). Every script that needs it (Elementor's frontend) is already printed in the
 *   footer, after it. jquery-migrate is not loaded on public pages (no code on the site uses removed jQuery APIs;
 *   filter `lk_core_keep_jquery_migrate` brings it back).
 * - Elementor's front-end JavaScript (frontend.js + modules + webpack runtime + jQuery UI core + jQuery, about
 *   250 KB, plus lazy chunks) is not printed on a page whose Elementor layout uses only static widgets (containers,
 *   heading, text, image, button, HTML, shortcode, spacer, divider) and no entrance animation, motion effect, video or
 *   slideshow background. Those widgets are plain HTML + CSS; the script only adds behaviour none of them use here.
 *   Elementor's own inline background lazy-load script is independent and stays. Filters:
 *   `lk_core_elementor_static_widgets` (allow-list), `lk_core_trim_elementor_js` (false = always keep the script).
 * - On the same static pages, four small render-blocking Elementor stylesheets are not printed (QC r1 BUG-007, LCP):
 *   widget-image (text-align / inline-block img, overridden by lk-child), widget-heading (size presets, not used),
 *   base-desktop / base-mobile (styles of Elementor's atomic "e-*" widgets, not used by these layouts). Each one cost a
 *   round trip before the first paint on the local server. Filter `lk_core_trim_elementor_css` (false = keep them).
 * - Nothing changes in wp-admin, the Elementor editor/preview or the Customizer.
 * - WP Super Cache: the cache is never used for the local static export (`X-Static-Export: 1`, see
 *   includes/wpsc-static-export.php) and new inquiries do not clear it (includes/inquiry.php).
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', 'lk_core_scripts_to_footer', 1000 );
add_action( 'wp_print_footer_scripts', 'lk_core_trim_elementor_frontend_js', 1 );
add_action( 'wp_print_styles', 'lk_core_trim_elementor_css', 1 );
add_action( 'wp_footer', 'lk_core_trim_elementor_css', 1 );

/**
 * True on a normal public page view (not admin, editor preview, Customizer, REST, AJAX or feed).
 *
 * @return bool
 */
function lk_core_is_public_view() {
	if ( is_admin() || is_customize_preview() || wp_doing_ajax() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return false;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check of Elementor's preview flag.
	if ( isset( $_GET['elementor-preview'] ) ) {
		return false;
	}
	if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->preview ) && \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
		return false;
	}
	return true;
}

/**
 * Move jQuery to the footer and drop jquery-migrate on public pages.
 */
function lk_core_scripts_to_footer() {
	if ( ! lk_core_is_public_view() ) {
		return;
	}
	$scripts = wp_scripts();
	if ( ! apply_filters( 'lk_core_keep_jquery_migrate', false ) && isset( $scripts->registered['jquery'] ) ) {
		$scripts->registered['jquery']->deps = array_values( array_diff( (array) $scripts->registered['jquery']->deps, array( 'jquery-migrate' ) ) );
	}
	foreach ( array( 'jquery', 'jquery-core', 'jquery-migrate' ) as $handle ) {
		if ( isset( $scripts->registered[ $handle ] ) ) {
			$scripts->add_data( $handle, 'group', 1 );
		}
	}
}

/**
 * True when an Elementor element tree only uses static widgets and no setting that needs Elementor's front-end JS.
 *
 * @param array $elements Elementor elements (decoded _elementor_data).
 * @return bool
 */
function lk_core_elementor_is_static( $elements ) {
	$allowed = (array) apply_filters(
		'lk_core_elementor_static_widgets',
		array_merge(
			array( 'heading', 'text-editor', 'image', 'button', 'html', 'shortcode', 'spacer', 'divider' ),
			// Own widgets of lk-core (includes/elementor-widgets.php): plain HTML, no Elementor front-end JS needed.
			function_exists( 'lk_core_elementor_widget_names' ) ? lk_core_elementor_widget_names() : array()
		)
	);
	foreach ( $elements as $element ) {
		if ( ! is_array( $element ) ) {
			return false;
		}
		$type = isset( $element['elType'] ) ? (string) $element['elType'] : '';
		if ( 'widget' === $type ) {
			if ( ! in_array( isset( $element['widgetType'] ) ? (string) $element['widgetType'] : '', $allowed, true ) ) {
				return false;
			}
		} elseif ( ! in_array( $type, array( 'container', 'section', 'column' ), true ) ) {
			return false;
		}
		$settings = isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : array();
		foreach ( $settings as $key => $value ) {
			$key = (string) $key;
			if ( '' === $value || null === $value || array() === $value ) {
				continue;
			}
			// Entrance animations, motion/scroll effects, sticky, video or slideshow backgrounds, lightbox, drop cap.
			if ( preg_match( '/(^|_)(animation|motion_fx|sticky|background_video|background_slideshow|lightbox|drop_cap)/', $key ) ) {
				return false;
			}
			if ( preg_match( '/background_background$/', $key ) && ! in_array( $value, array( 'classic', 'gradient' ), true ) ) {
				return false;
			}
		}
		if ( ! empty( $element['elements'] ) && ( ! is_array( $element['elements'] ) || ! lk_core_elementor_is_static( $element['elements'] ) ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Do not print Elementor's front-end JavaScript on public pages built only from static widgets (see file header).
 * Runs right before the footer scripts are printed, after Elementor has enqueued them.
 */
function lk_core_trim_elementor_frontend_js() {
	if ( ! lk_core_is_public_view() || ! is_singular() || ! apply_filters( 'lk_core_trim_elementor_js', true ) ) {
		return;
	}
	if ( ! wp_script_is( 'elementor-frontend', 'enqueued' ) || wp_script_is( 'elementor-frontend', 'done' ) ) {
		return;
	}
	$raw = get_post_meta( (int) get_queried_object_id(), '_elementor_data', true );
	if ( ! is_string( $raw ) || '' === $raw ) {
		return;
	}
	$data = json_decode( $raw, true );
	if ( ! is_array( $data ) || ! $data || ! lk_core_elementor_is_static( $data ) ) {
		return;
	}
	foreach ( array( 'elementor-frontend', 'elementor-frontend-modules', 'elementor-webpack-runtime' ) as $handle ) {
		wp_dequeue_script( $handle );
	}
}

/**
 * Whether the current singular page is an Elementor layout made only of static widgets (see the file header).
 *
 * @return bool
 */
function lk_core_is_static_elementor_page() {
	if ( ! lk_core_is_public_view() || ! is_singular() ) {
		return false;
	}
	$raw = get_post_meta( (int) get_queried_object_id(), '_elementor_data', true );
	if ( ! is_string( $raw ) || '' === $raw ) {
		return false;
	}
	$data = json_decode( $raw, true );
	return is_array( $data ) && $data && lk_core_elementor_is_static( $data );
}

/**
 * Do not print Elementor's widget-image, widget-heading, base-desktop and base-mobile stylesheets on static
 * Elementor pages (see the file header). Runs before the head styles and again before the footer, because Elementor
 * enqueues widget styles while the page is rendered (they would be printed as late styles in the footer).
 */
function lk_core_trim_elementor_css() {
	if ( ! apply_filters( 'lk_core_trim_elementor_css', true ) || ! lk_core_is_static_elementor_page() ) {
		return;
	}
	foreach ( array( 'widget-image', 'widget-heading', 'base-desktop', 'base-mobile' ) as $handle ) {
		wp_dequeue_style( $handle );
	}
}
