<?php
/**
 * Widget "Plain heading": a heading without Elementor's heading styles (panel titles such as "Find us",
 * "Opening hours", "Good to know"). Text edited on the canvas.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plain heading widget.
 */
class LK_Core_Widget_Title extends LK_Core_Widget_Base {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'lk-title';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Plain heading', 'lk' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-heading';
	}

	/**
	 * Allowed tags.
	 *
	 * @return array<string,string>
	 */
	public static function lk_tags() {
		return array(
			'h2' => 'H2',
			'h3' => 'H3',
			'h4' => 'H4',
			'p'  => 'p',
		);
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => __( 'Plain heading', 'lk' ) ) );
		$this->add_control(
			'text',
			array(
				'label'       => __( 'Text', 'lk' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => __( 'Good to know', 'lk' ),
				'label_block' => true,
				'description' => __( 'Click the text on the page to type directly. The look comes from the box around it (for example a sand-coloured panel).', 'lk' ),
			)
		);
		$this->add_control(
			'tag',
			array(
				'label'   => __( 'HTML tag', 'lk' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'h2',
				'options' => self::lk_tags(),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Front-end markup.
	 *
	 * @return void
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$text = (string) ( $s['text'] ?? '' );
		if ( '' === $text ) {
			return;
		}
		$tag = isset( self::lk_tags()[ $s['tag'] ?? '' ] ) ? $s['tag'] : 'h2';
		echo '<' . tag_escape( $tag ) . $this->lk_inline( 'text' ) . '>' . esc_html( $text ) . '</' . tag_escape( $tag ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributes escaped by Elementor.
	}

	/**
	 * Editor template (same markup as render()).
	 *
	 * @return void
	 */
	protected function content_template() {
		$this->lk_template_helpers();
		?>
		<#
		var lkTag = <?php echo wp_json_encode( array_keys( self::lk_tags() ) ); ?>.indexOf( settings.tag ) > -1 ? settings.tag : 'h2';
		if ( settings.text ) {
			#><{{ lkTag }}{{{ lkInline( 'text' ) }}}>{{ settings.text }}</{{ lkTag }}><#
		}
		#>
		<?php
	}
}
