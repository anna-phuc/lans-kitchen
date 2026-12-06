<?php
/**
 * Widget "Story text": long text in the 680 px reading column (<div class="prose">), with paragraphs, sub-headings,
 * lists and links. Edited on the canvas with the full text toolbar.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Story text widget.
 */
class LK_Core_Widget_Prose extends LK_Core_Widget_Base {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'lk-prose';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Story text', 'lk' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-text';
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => __( 'Story text', 'lk' ) ) );
		$this->add_control(
			'content',
			array(
				'label'       => __( 'Text', 'lk' ),
				'type'        => \Elementor\Controls_Manager::WYSIWYG,
				'default'     => '<p>' . __( 'Lan Nguyen grew up in Huế, the old imperial city of central Vietnam.', 'lk' ) . '</p>',
				'description' => __( 'Click the text on the page to type directly. Use “Heading 2” for sub-headings.', 'lk' ),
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
		$content = (string) $this->get_settings_for_display( 'content' );
		if ( '' === trim( $content ) ) {
			return;
		}
		echo '<div' . $this->lk_inline( 'content', 'prose', 'advanced' ) . '>' . wp_kses_post( $content ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributes escaped by Elementor, content by wp_kses_post().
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
		if ( settings.content && settings.content.trim() ) {
			#><div{{{ lkInline( 'content', 'prose', 'advanced' ) }}}>{{{ settings.content }}}</div><#
		}
		#>
		<?php
	}
}
