<?php
/**
 * Widget "Note box": sand box with an icon and one paragraph (the allergy note of the Menu page). The text is edited
 * on the canvas (bold, italic and links allowed); an optional anchor lets other links jump to it (#allergies).
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Note box widget.
 */
class LK_Core_Widget_Note extends LK_Core_Widget_Base {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'lk-note';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Note box', 'lk' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-alert';
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => __( 'Note box', 'lk' ) ) );
		$this->add_control(
			'icon',
			array(
				'label'   => __( 'Icon', 'lk' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'alert-circle',
				'options' => array_merge( array( '' => __( 'No icon', 'lk' ) ), lk_core_elementor_icon_options() ),
			)
		);
		$this->add_control(
			'text',
			array(
				'label'       => __( 'Text', 'lk' ),
				'type'        => \Elementor\Controls_Manager::TEXTAREA,
				'default'     => '<strong>' . __( 'Allergies and diets.', 'lk' ) . '</strong> ' . __( 'Tell your server about any allergy before you order.', 'lk' ),
				'rows'        => 5,
				'description' => __( 'Click the text on the page to type directly; select words to make them bold.', 'lk' ),
			)
		);
		$this->add_control(
			'anchor',
			array(
				'label'       => __( 'Anchor (optional)', 'lk' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => '',
				'description' => __( 'For example “allergies”: a link to #allergies then jumps to this box.', 'lk' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Allowed tags in the note text.
	 *
	 * @return array
	 */
	protected function lk_allowed() {
		return array(
			'strong' => array(),
			'b'      => array(),
			'em'     => array(),
			'i'      => array(),
			'u'      => array(),
			'br'     => array(),
			'a'      => array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
			),
		);
	}

	/**
	 * Front-end markup.
	 *
	 * @return void
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$text = (string) ( $s['text'] ?? '' );
		if ( '' === trim( $text ) ) {
			return;
		}
		$anchor = sanitize_html_class( (string) ( $s['anchor'] ?? '' ) );
		echo '<div class="note"' . ( '' !== $anchor ? ' id="' . esc_attr( $anchor ) . '"' : '' ) . '>' . lk_core_sprite_icon( (string) ( $s['icon'] ?? '' ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG icon, anchor escaped.
			. '<p' . $this->lk_inline( 'text', '', 'basic' ) . '>' . wp_kses( $text, $this->lk_allowed() ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributes escaped by Elementor, text by wp_kses().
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
		if ( settings.text && settings.text.trim() ) {
			var lkAnchor = ( settings.anchor || '' ).replace( /[^A-Za-z0-9_-]/g, '' );
			#><div class="note"<# if ( lkAnchor ) { #> id="{{ lkAnchor }}"<# } #>>{{{ lkIcons[ settings.icon ] || '' }}}<p{{{ lkInline( 'text', '', 'basic' ) }}}>{{{ settings.text }}}</p></div><#
		}
		#>
		<?php
	}
}
