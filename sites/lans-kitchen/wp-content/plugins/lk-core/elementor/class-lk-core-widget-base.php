<?php
/**
 * Base class of the Lan's Kitchen Elementor widgets: category, wrapper markup like Elementor's HTML widget, helpers.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared behaviour of the lk-core widgets.
 */
abstract class LK_Core_Widget_Base extends \Elementor\Widget_Base {

	/**
	 * Category "Lan's Kitchen".
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'lans-kitchen' );
	}

	/**
	 * Search keywords in the panel.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'lans', 'kitchen', 'lk', 'restaurant' );
	}

	/**
	 * Same wrapper as Elementor's HTML widget (no inner .elementor-widget-container with the optimized markup), so the
	 * page DOM and lk-child's CSS stay as they were.
	 *
	 * @return bool
	 */
	public function has_widget_inner_wrapper(): bool {
		return ! \Elementor\Plugin::$instance->experiments->is_feature_active( 'e_optimized_markup' );
	}

	/**
	 * Render attributes of a key with a leading space ('' when there are none).
	 *
	 * @param string $key Render attribute key.
	 * @return string Escaped by Elementor (esc_attr on every value).
	 */
	protected function lk_attr( $key ) {
		$attr = $this->get_render_attribute_string( $key );
		return '' === $attr ? '' : ' ' . $attr;
	}

	/**
	 * Add a class and the inline editing attributes (editor only) to a render key.
	 *
	 * @param string $key     Setting key (also the render key).
	 * @param string $classes CSS classes ('' for none).
	 * @param string $toolbar Inline toolbar: none, basic or advanced.
	 * @return string Attribute string with a leading space.
	 */
	protected function lk_inline( $key, $classes = '', $toolbar = 'none' ) {
		if ( '' !== $classes ) {
			$this->add_render_attribute( $key, 'class', $classes );
		}
		$this->add_inline_editing_attributes( $key, $toolbar );
		return $this->lk_attr( $key );
	}

	/**
	 * Icon map for content_template() (same markup as render()).
	 *
	 * @return array<string,string>
	 */
	protected function lk_icon_map() {
		$map = array();
		foreach ( array_keys( lk_core_elementor_icon_options() ) as $name ) {
			$map[ $name ] = lk_core_sprite_icon( $name );
		}
		return $map;
	}

	/**
	 * Start of every content_template(): the icon map and an attribute helper identical to lk_attr().
	 *
	 * @return void
	 */
	protected function lk_template_helpers() {
		?>
		<#
		var lkIcons = <?php echo wp_json_encode( $this->lk_icon_map() ); ?>;
		var lkAttr = function( key ) { var s = view.getRenderAttributeString( key ); return s ? ' ' + s : ''; };
		var lkInline = function( key, classes, toolbar ) {
			if ( classes ) { view.addRenderAttribute( key, 'class', classes ); }
			view.addInlineEditingAttributes( key, toolbar || 'none' );
			return lkAttr( key );
		};
		#>
		<?php
	}
}
