<?php
/**
 * Widget "Find us": restaurant name and address, phone, email, a Call button and a directions link, all from
 * Settings → Lan's Kitchen (Contact page).
 *
 * Data widget: no content_template(), the editor preview is rendered with PHP (real values).
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Find us widget.
 */
class LK_Core_Widget_Find_Us extends LK_Core_Widget_Base {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'lk-find-us';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Find us (address, phone, email)', 'lk' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-map-pin';
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => __( 'Find us', 'lk' ) ) );
		$this->add_control(
			'notice',
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => sprintf(
					/* translators: %s: link to Settings → Lan's Kitchen. */
					esc_html__( 'Address, phone and email come from %s.', 'lk' ),
					'<a href="' . esc_url( admin_url( 'options-general.php?page=lk-settings' ) ) . '" target="_blank">' . esc_html__( 'Settings › Lan’s Kitchen', 'lk' ) . '</a>'
				),
				'content_classes' => 'elementor-descriptor',
			)
		);
		foreach (
			array(
				'show_address' => __( 'Name and address', 'lk' ),
				'show_phone'   => __( 'Phone', 'lk' ),
				'show_email'   => __( 'Email', 'lk' ),
				'show_buttons' => __( 'Call button and directions link', 'lk' ),
			) as $key => $label
		) {
			$this->add_control(
				$key,
				array(
					'label'        => $label,
					'type'         => \Elementor\Controls_Manager::SWITCHER,
					'default'      => 'yes',
					'return_value' => 'yes',
				)
			);
		}
		$this->add_control(
			'call_label',
			array(
				'label'     => __( 'Call button text (before the number)', 'lk' ),
				'type'      => \Elementor\Controls_Manager::TEXT,
				'default'   => __( 'Call', 'lk' ),
				'condition' => array( 'show_buttons' => 'yes' ),
			)
		);
		$this->add_control(
			'directions_label',
			array(
				'label'     => __( 'Directions link text', 'lk' ),
				'type'      => \Elementor\Controls_Manager::TEXT,
				'default'   => __( 'Get directions', 'lk' ),
				'condition' => array( 'show_buttons' => 'yes' ),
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
		$s     = $this->get_settings_for_display();
		$biz   = lk_core_business();
		$items = '';
		if ( 'yes' === ( $s['show_address'] ?? '' ) ) {
			$items .= '<li>' . lk_core_sprite_icon( 'map-pin' ) . '<span>' . lk_core_sc_address(
				array(
					'format' => 'lines',
					'name'   => 'yes',
				)
			) . '</span></li>';
		}
		if ( 'yes' === ( $s['show_phone'] ?? '' ) ) {
			$items .= '<li>' . lk_core_sprite_icon( 'phone' ) . lk_core_sc_phone( array( 'link' => 'yes' ) ) . '</li>';
		}
		if ( 'yes' === ( $s['show_email'] ?? '' ) && '' !== $biz['email'] ) {
			$items .= '<li>' . lk_core_sprite_icon( 'mail' ) . lk_core_sc_email( array( 'link' => 'yes' ) ) . '</li>';
		}
		$out = '' !== $items ? '<ul class="contact-list">' . $items . '</ul>' : '';
		if ( 'yes' === ( $s['show_buttons'] ?? '' ) ) {
			$call = trim( (string) ( $s['call_label'] ?? '' ) );
			$dir  = (string) ( $s['directions_label'] ?? '' );
			$dir  = '' === trim( $dir ) ? __( 'Get directions', 'lk' ) : $dir;
			$out .= '<div class="btn-stack"><a class="btn secondary" href="' . esc_url( 'tel:' . $biz['phone_e164'] ) . '">' . lk_core_sprite_icon( 'phone' )
				. esc_html( ( '' !== $call ? $call . ' ' : '' ) . $biz['phone'] ) . '</a>'
				. '<a class="link-arrow" href="' . esc_url( $biz['directions'] ) . '" target="_blank" rel="noopener">' . esc_html( $dir ) . ' ' . lk_core_sprite_icon( 'external-link' )
				. '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'lk' ) . '</span></a></div>';
		}
		echo $out; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Every part escaped above; icons are static SVG.
	}
}
