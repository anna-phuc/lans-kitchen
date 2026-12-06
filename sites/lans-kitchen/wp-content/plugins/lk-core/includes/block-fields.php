<?php
/**
 * Block editor: inline "Restaurant detail" format (QC-BACKEND BE-LK-08, minor-fix brief A5).
 *
 * Plain pages (Privacy Policy, About this project) are block markup. Inside any paragraph, heading or list item the
 * toolbar button "Insert restaurant detail" (store icon) inserts the phone, email, address, opening hours… of
 * Settings → Lan's Kitchen as an inline token: <span class="lk-field" data-lk-field="phone" data-lk-link="no">value</span>.
 * The editor shows the value (never a raw shortcode); on the front the token is replaced by the CURRENT value on every
 * page view, so changing the phone number in Settings updates every page at once.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'render_block', 'lk_core_render_block_fields', 10, 2 );
add_action( 'enqueue_block_editor_assets', 'lk_core_block_fields_editor_assets' );

/**
 * Replace the inline tokens by the current values.
 *
 * @param string $content Block HTML.
 * @param array  $block   Block.
 * @return string
 */
function lk_core_render_block_fields( $content, $block ) {
	unset( $block );
	if ( ! is_string( $content ) || ! str_contains( $content, 'lk-field' ) ) {
		return $content;
	}
	return (string) preg_replace_callback(
		'#<span\b([^>]*\bclass="lk-field"[^>]*)>.*?</span>#s',
		static function ( $m ) {
			$field = preg_match( '/\bdata-lk-field="([a-z_]+)"/', $m[1], $f ) ? $f[1] : '';
			$link  = (bool) preg_match( '/\bdata-lk-link="yes"/', $m[1] );
			$html  = lk_core_business_field_html( $field, $link );
			return '' === $html ? $m[0] : $html;
		},
		$content
	);
}

/**
 * Editor script of the inline format, with the current values for the editor.
 *
 * @return void
 */
function lk_core_block_fields_editor_assets() {
	$fields = array();
	foreach ( lk_core_business_field_options() as $key => $label ) {
		$fields[] = array(
			'key'   => $key,
			'label' => $label,
			'text'  => html_entity_decode( wp_strip_all_tags( str_replace( '<br>', ', ', lk_core_business_field_html( $key, false ) ) ), ENT_QUOTES, 'UTF-8' ),
			'link'  => in_array( $key, array( 'phone', 'email', 'address' ), true ),
		);
	}
	wp_enqueue_script(
		'lk-core-block-fields',
		LK_CORE_URL . 'assets/block-fields.js',
		array( 'wp-rich-text', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
		LK_CORE_VERSION . '.' . (string) filemtime( LK_CORE_DIR . 'assets/block-fields.js' ),
		true
	);
	wp_add_inline_script( 'lk-core-block-fields', 'window.lkBusinessFields = ' . wp_json_encode( $fields ) . ';', 'before' );
	wp_set_script_translations( 'lk-core-block-fields', 'lk', LK_CORE_DIR . 'languages' );
}
