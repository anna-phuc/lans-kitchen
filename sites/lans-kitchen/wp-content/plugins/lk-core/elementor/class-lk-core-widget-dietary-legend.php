<?php
/**
 * Widget "Dietary labels legend": the line "Labels: Vegetarian · Gluten-free · Spicy · Peanuts  Allergy info" in the
 * Menu page head. The labels are the same list as the dish labels (Dishes → Dish details), so they cannot drift apart.
 *
 * Data widget: no content_template(), the editor preview is rendered with PHP.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Dietary legend widget.
 */
class LK_Core_Widget_Dietary_Legend extends LK_Core_Widget_Base {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'lk-dietary-legend';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Dietary labels legend', 'lk' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-tags';
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => __( 'Dietary labels legend', 'lk' ) ) );
		$this->add_control(
			'intro',
			array(
				'label'       => __( 'Text before the labels', 'lk' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => __( 'Labels:', 'lk' ),
				'description' => __( 'The labels themselves are the dish labels of Dishes → Dish details.', 'lk' ),
			)
		);
		$this->add_control(
			'link_text',
			array(
				'label'   => __( 'Link text', 'lk' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => __( 'Allergy info', 'lk' ),
			)
		);
		$this->add_control(
			'link_url',
			array(
				'label'       => __( 'Link target', 'lk' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => '#allergies',
				'description' => __( 'For example #allergies (the anchor of the note box).', 'lk' ),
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
		$s      = $this->get_settings_for_display();
		$labels = array_values( lk_core_dietary_labels() );
		if ( ! $labels ) {
			return;
		}
		$intro = trim( (string) ( $s['intro'] ?? '' ) );
		$out   = '<p class="legend">';
		foreach ( $labels as $i => $label ) {
			if ( 0 === $i ) {
				$out .= '<span>' . ( '' !== $intro ? '<strong>' . esc_html( $intro ) . '</strong> ' : '' ) . esc_html( $label ) . '</span>';
			} else {
				$out .= '<span>&middot; ' . esc_html( $label ) . '</span>';
			}
		}
		$text = trim( (string) ( $s['link_text'] ?? '' ) );
		$url  = trim( (string) ( $s['link_url'] ?? '' ) );
		if ( '' !== $text && '' !== $url ) {
			$href = str_starts_with( $url, '#' ) ? '#' . sanitize_html_class( substr( $url, 1 ) ) : esc_url( $url );
			$out .= '<a href="' . esc_attr( $href ) . '">' . esc_html( $text ) . '</a>';
		}
		echo $out . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Every part escaped above.
	}
}
