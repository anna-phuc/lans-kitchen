<?php
/**
 * Widget "Steps": numbered steps ("How it works" on Catering). The numbers are drawn by CSS; items are a Repeater and
 * the titles and texts are edited on the canvas.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Steps widget.
 */
class LK_Core_Widget_Steps extends LK_Core_Widget_Base {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'lk-steps';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Numbered steps', 'lk' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-number-field';
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => __( 'Numbered steps', 'lk' ) ) );
		$repeater = new \Elementor\Repeater();
		$repeater->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'lk' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => __( 'Send your request', 'lk' ),
				'label_block' => true,
			)
		);
		$repeater->add_control(
			'text',
			array(
				'label'   => __( 'Text', 'lk' ),
				'type'    => \Elementor\Controls_Manager::TEXTAREA,
				'default' => __( 'Share the date, guest count and package below.', 'lk' ),
				'rows'    => 3,
			)
		);
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Steps', 'lk' ),
				'type'        => \Elementor\Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{ title }}',
				'description' => __( 'Click a title or a text on the page to type directly. Drag the items to change the order; the numbers follow.', 'lk' ),
				'default'     => array(
					array(
						'title' => __( 'Send your request', 'lk' ),
						'text'  => __( 'Share the date, guest count and package below. Please give us at least one week of notice.', 'lk' ),
					),
					array(
						'title' => __( 'Receive a quote', 'lk' ),
						'text'  => __( 'We reply within one business day with a confirmed price.', 'lk' ),
					),
					array(
						'title' => __( 'Confirm your menu', 'lk' ),
						'text'  => __( 'We fine-tune dishes, dietary needs and delivery time with you.', 'lk' ),
					),
				),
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
		$s     = $this->get_settings_for_display();
		$items = isset( $s['items'] ) && is_array( $s['items'] ) ? $s['items'] : array();
		if ( ! $items ) {
			return;
		}
		$out = '<ol class="steps">';
		foreach ( $items as $i => $item ) {
			$title = (string) ( $item['title'] ?? '' );
			$text  = (string) ( $item['text'] ?? '' );
			$out  .= '<li class="lk-reveal"><div>';
			if ( '' !== $title ) {
				$out .= '<h3' . $this->lk_inline( $this->get_repeater_setting_key( 'title', 'items', $i ) ) . '>' . esc_html( $title ) . '</h3>';
			}
			if ( '' !== $text ) {
				$out .= '<p' . $this->lk_inline( $this->get_repeater_setting_key( 'text', 'items', $i ) ) . '>' . esc_html( $text ) . '</p>';
			}
			$out .= '</div></li>';
		}
		echo $out . '</ol>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Texts escaped above, attributes by Elementor.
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
		if ( settings.items && settings.items.length ) {
			#><ol class="steps"><#
			_.each( settings.items, function( item, i ) {
				#><li class="lk-reveal"><div><#
				if ( item.title ) {
					#><h3{{{ lkInline( view.getRepeaterSettingKey( 'title', 'items', i ) ) }}}>{{ item.title }}</h3><#
				}
				if ( item.text ) {
					#><p{{{ lkInline( view.getRepeaterSettingKey( 'text', 'items', i ) ) }}}>{{ item.text }}</p><#
				}
				#></div></li><#
			} );
			#></ol><#
		}
		#>
		<?php
	}
}
