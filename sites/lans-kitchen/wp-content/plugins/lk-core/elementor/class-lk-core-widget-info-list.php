<?php
/**
 * Widget "Good to know list": a bullet list of short policy lines (Reservations "Good to know"). Items are a Repeater.
 * A line may contain links and the details of Settings → Lan's Kitchen through the [lk_*] shortcodes (for example
 * [lk_phone link="yes"], [lk_limit field="party_max"]), so numbers are never typed twice.
 *
 * Data widget: no content_template(), Elementor renders the preview with PHP, so the editor shows the real values.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Good to know list widget.
 */
class LK_Core_Widget_Info_List extends LK_Core_Widget_Base {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'lk-info-list';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Good to know list', 'lk' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-editor-list-ul';
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => __( 'Good to know list', 'lk' ) ) );
		$repeater = new \Elementor\Repeater();
		$repeater->add_control(
			'text',
			array(
				'label'       => __( 'Line', 'lk' ),
				'type'        => \Elementor\Controls_Manager::TEXTAREA,
				'default'     => __( 'Tables are held for 15 minutes past your reservation time.', 'lk' ),
				'rows'        => 3,
				'description' => __( 'Links are allowed. Insert restaurant details with [lk_phone link="yes"], [lk_email link="yes"], [lk_hours_text], [lk_last_seating], [lk_limit field="party_max"] …; the page shows the value from Settings › Lan’s Kitchen.', 'lk' ),
			)
		);
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Lines', 'lk' ),
				'type'        => \Elementor\Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{ text.replace( /<[^>]*>/g, "" ).slice( 0, 48 ) }}',
				'default'     => array(
					array( 'text' => __( 'Tables are held for 15 minutes past your reservation time.', 'lk' ) ),
				),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Front-end markup and editor preview.
	 *
	 * @return void
	 */
	protected function render() {
		$items = $this->get_settings_for_display( 'items' );
		$out   = '';
		foreach ( is_array( $items ) ? $items : array() as $item ) {
			$text = trim( (string) ( $item['text'] ?? '' ) );
			if ( '' !== $text ) {
				$out .= '<li>' . do_shortcode( wp_kses_post( $text ) ) . '</li>';
			}
		}
		if ( '' !== $out ) {
			echo '<ul>' . $out . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Lines filtered by wp_kses_post(); shortcode output is escaped by lk-core.
		}
	}
}
