<?php
/**
 * Widget "Eyebrow": the small red label above a heading (<p class="eyebrow">). Text edited on the canvas; optional
 * shorter text for phones and the city from Settings → Lan's Kitchen after the text.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Eyebrow widget.
 */
class LK_Core_Widget_Eyebrow extends LK_Core_Widget_Base {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'lk-eyebrow';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Eyebrow label', 'lk' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-t-letter';
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => __( 'Eyebrow label', 'lk' ) ) );
		$this->add_control(
			'text',
			array(
				'label'       => __( 'Text', 'lk' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => __( 'Our story', 'lk' ),
				'label_block' => true,
				'description' => __( 'Click the text on the page to type directly.', 'lk' ),
			)
		);
		$this->add_control(
			'short_text',
			array(
				'label'       => __( 'Shorter text on phones (optional)', 'lk' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
			)
		);
		$this->add_control(
			'suffix',
			array(
				'label'       => __( 'Add after the text', 'lk' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'default'     => '',
				'options'     => array(
					''     => __( 'Nothing', 'lk' ),
					'city' => __( 'City and state (Settings › Lan’s Kitchen)', 'lk' ),
				),
				'description' => __( 'Shown on larger screens only when a shorter phone text is set.', 'lk' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * City text for the suffix.
	 *
	 * @return string Escaped.
	 */
	protected function lk_city() {
		return lk_core_sc_address( array( 'format' => 'city' ) );
	}

	/**
	 * Front-end and PHP preview markup.
	 *
	 * @return void
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$text  = (string) ( $s['text'] ?? '' );
		$short = (string) ( $s['short_text'] ?? '' );
		if ( '' === $text && '' === $short ) {
			return;
		}
		if ( '' === $short ) {
			echo '<p' . $this->lk_inline( 'text', 'eyebrow' ) . '>' . esc_html( $text ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributes escaped by Elementor.
			return;
		}
		$suffix = 'city' === ( $s['suffix'] ?? '' ) ? ' &middot; ' . $this->lk_city() : '';
		echo '<p class="eyebrow"><span class="d-long">';
		// The inner <span> is the inline-editing target in the editor only; on the front the text and the city stay one
		// text run (a span boundary changes the letter spacing of the label by a sub-pixel).
		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			echo '<span' . $this->lk_inline( 'text' ) . '>' . esc_html( $text ) . '</span>' . $suffix; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributes escaped by Elementor; suffix escaped above.
		} else {
			echo esc_html( $text ) . $suffix; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Suffix escaped above.
		}
		echo '</span><span' . $this->lk_inline( 'short_text', 'd-short' ) . '>' . esc_html( $short ) . '</span></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributes escaped by Elementor.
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
		var lkCity = <?php echo wp_json_encode( ' &middot; ' . $this->lk_city() ); ?>;
		if ( settings.text || settings.short_text ) {
			if ( ! settings.short_text ) {
				#><p{{{ lkInline( 'text', 'eyebrow' ) }}}>{{ settings.text }}</p><#
			} else {
				#><p class="eyebrow"><span class="d-long"><span{{{ lkInline( 'text' ) }}}>{{ settings.text }}</span><# if ( 'city' === settings.suffix ) { #>{{{ lkCity }}}<# } #></span><span{{{ lkInline( 'short_text', 'd-short' ) }}}>{{ settings.short_text }}</span></p><#
			}
		}
		#>
		<?php
	}
}
