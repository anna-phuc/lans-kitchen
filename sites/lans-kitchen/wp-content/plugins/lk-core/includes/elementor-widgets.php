<?php
/**
 * Own Elementor widgets, category "Lan's Kitchen" (QC-BACKEND BE-LK-05, minor-fix brief A4).
 *
 * Every block of a page that used to be an Elementor HTML widget is now a widget with real controls, so the owner never
 * edits HTML code. render() prints exactly the markup the HTML widgets printed (same classes), so lk-child's CSS and
 * the front-end look do not change.
 *
 * Two kinds of widgets:
 * - typed text (eyebrow, plain heading, feature list, reviews, steps, story text, note box): content_template() builds
 *   the same markup in the editor, the texts are edited directly on the canvas (inline editing) and lists are Repeater
 *   controls (add, remove, duplicate, drag);
 * - data from Settings → Lan's Kitchen or from the page itself (business detail, breadcrumb, Find us, Good to know list,
 *   dietary legend): NO content_template(), Elementor renders the preview with PHP, so the editor shows the real phone
 *   number, address, hours and limits, never a raw shortcode.
 *
 * Widget classes live in lk-core/elementor/ and are loaded only when Elementor registers widgets.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'elementor/elements/categories_registered', 'lk_core_elementor_category' );
add_action( 'elementor/widgets/register', 'lk_core_elementor_register_widgets' );

/**
 * Widget category "Lan's Kitchen" (first in the panel).
 *
 * @param \Elementor\Elements_Manager $elements_manager Elements manager.
 * @return void
 */
function lk_core_elementor_category( $elements_manager ) {
	if ( ! is_object( $elements_manager ) || ! method_exists( $elements_manager, 'add_category' ) ) {
		return;
	}
	$elements_manager->add_category(
		'lans-kitchen',
		array(
			'title' => __( "Lan's Kitchen", 'lk' ),
			'icon'  => 'eicon-site-identity',
		)
	);
}

/**
 * Widget classes (file name => class name).
 *
 * @return array<string,string>
 */
function lk_core_elementor_widget_classes() {
	return array(
		'class-lk-core-widget-eyebrow.php'        => 'LK_Core_Widget_Eyebrow',
		'class-lk-core-widget-title.php'          => 'LK_Core_Widget_Title',
		'class-lk-core-widget-features.php'       => 'LK_Core_Widget_Features',
		'class-lk-core-widget-reviews.php'        => 'LK_Core_Widget_Reviews',
		'class-lk-core-widget-steps.php'          => 'LK_Core_Widget_Steps',
		'class-lk-core-widget-prose.php'          => 'LK_Core_Widget_Prose',
		'class-lk-core-widget-note.php'           => 'LK_Core_Widget_Note',
		'class-lk-core-widget-business-field.php' => 'LK_Core_Widget_Business_Field',
		'class-lk-core-widget-breadcrumb.php'     => 'LK_Core_Widget_Breadcrumb',
		'class-lk-core-widget-find-us.php'        => 'LK_Core_Widget_Find_Us',
		'class-lk-core-widget-info-list.php'      => 'LK_Core_Widget_Info_List',
		'class-lk-core-widget-dietary-legend.php' => 'LK_Core_Widget_Dietary_Legend',
	);
}

/**
 * Names (widgetType) of the own widgets. All are static HTML: lk-core/includes/performance.php keeps them in the list of
 * widgets that do not need Elementor's front-end JavaScript.
 *
 * @return string[]
 */
function lk_core_elementor_widget_names() {
	return array(
		'lk-eyebrow',
		'lk-title',
		'lk-features',
		'lk-reviews',
		'lk-steps',
		'lk-prose',
		'lk-note',
		'lk-business-field',
		'lk-breadcrumb',
		'lk-find-us',
		'lk-info-list',
		'lk-dietary-legend',
	);
}

/**
 * Register the widgets.
 *
 * @param \Elementor\Widgets_Manager $widgets_manager Widgets manager.
 * @return void
 */
function lk_core_elementor_register_widgets( $widgets_manager ) {
	if ( ! is_object( $widgets_manager ) || ! method_exists( $widgets_manager, 'register' ) || ! class_exists( '\Elementor\Widget_Base' ) ) {
		return;
	}
	require_once LK_CORE_DIR . 'elementor/class-lk-core-widget-base.php';
	foreach ( lk_core_elementor_widget_classes() as $file => $class ) {
		require_once LK_CORE_DIR . 'elementor/' . $file;
		$widgets_manager->register( new $class() );
	}
}

/**
 * Decorative icon markup: the lk-child sprite (<use href="#i-…">) when the theme is active, else the inline SVG of
 * lk-core. Same markup the HTML widgets used.
 *
 * @param string $name Icon name.
 * @return string Safe HTML.
 */
function lk_core_sprite_icon( $name ) {
	$name = sanitize_key( (string) $name );
	if ( '' === $name ) {
		return '';
	}
	if ( function_exists( 'lk_child_icon' ) ) {
		return lk_child_icon( $name );
	}
	return lk_core_icon( $name );
}

/**
 * Icons offered in the widgets (sprite of lk-child, design/icons).
 *
 * @return array<string,string> Name => label.
 */
function lk_core_elementor_icon_options() {
	return array(
		'bowl'          => __( 'Bowl', 'lk' ),
		'leaf'          => __( 'Leaf (herbs)', 'lk' ),
		'heart'         => __( 'Heart', 'lk' ),
		'users'         => __( 'People', 'lk' ),
		'clock'         => __( 'Clock', 'lk' ),
		'star'          => __( 'Star', 'lk' ),
		'check'         => __( 'Check', 'lk' ),
		'phone'         => __( 'Phone', 'lk' ),
		'map-pin'       => __( 'Map pin', 'lk' ),
		'mail'          => __( 'Mail', 'lk' ),
		'alert-circle'  => __( 'Alert', 'lk' ),
		'external-link' => __( 'External link', 'lk' ),
	);
}

/**
 * Business facts a widget can show (Settings → Lan's Kitchen).
 *
 * @return array<string,string> Key => label.
 */
function lk_core_business_field_options() {
	return array(
		'phone'             => __( 'Phone', 'lk' ),
		'email'             => __( 'Email', 'lk' ),
		'name'              => __( 'Restaurant name', 'lk' ),
		'address'           => __( 'Address (one line)', 'lk' ),
		'address_lines'     => __( 'Address (two lines)', 'lk' ),
		'city'              => __( 'City and state', 'lk' ),
		'hours_text'        => __( 'Opening hours sentence', 'lk' ),
		'hours_text_closed' => __( 'Opening hours sentence + closed days', 'lk' ),
		'last_seating'      => __( 'Last table seated at', 'lk' ),
		'party_min'         => __( 'Reservations: smallest party', 'lk' ),
		'party_max'         => __( 'Reservations: largest party', 'lk' ),
		'days_ahead'        => __( 'Reservations: days ahead', 'lk' ),
		'guests_min'        => __( 'Catering: fewest guests', 'lk' ),
		'guests_max'        => __( 'Catering: most guests', 'lk' ),
		'price_from'        => __( 'Catering: lowest price per person', 'lk' ),
	);
}

/**
 * HTML of one business fact (escaped), optionally linked (phone → tel:, email → mailto:, address → directions).
 *
 * @param string $field Field key (lk_core_business_field_options()).
 * @param bool   $link  Link the value.
 * @return string Safe HTML.
 */
function lk_core_business_field_html( $field, $link = false ) {
	$field = is_string( $field ) ? $field : '';
	switch ( $field ) {
		case 'phone':
			return lk_core_sc_phone( array( 'link' => $link ? 'yes' : 'no' ) );
		case 'email':
			return lk_core_sc_email( array( 'link' => $link ? 'yes' : 'no' ) );
		case 'name':
			$html = esc_html( lk_core_business()['name'] );
			break;
		case 'address':
		case 'address_lines':
		case 'city':
			$html = lk_core_sc_address( array( 'format' => 'address' === $field ? 'line' : ( 'city' === $field ? 'city' : 'lines' ) ) );
			break;
		case 'hours_text':
		case 'hours_text_closed':
			return lk_core_sc_hours_text( array( 'closed' => 'hours_text_closed' === $field ? 'yes' : 'no' ) );
		case 'last_seating':
			return lk_core_sc_last_seating();
		case 'party_min':
		case 'party_max':
		case 'days_ahead':
		case 'guests_min':
		case 'guests_max':
			return lk_core_sc_limit( array( 'field' => $field ) );
		case 'price_from':
			return lk_core_sc_price_from();
		default:
			return '';
	}
	// Name and address: link to the directions page (new tab).
	return $link ? lk_core_sc_directions( array(), $html ) : $html;
}
