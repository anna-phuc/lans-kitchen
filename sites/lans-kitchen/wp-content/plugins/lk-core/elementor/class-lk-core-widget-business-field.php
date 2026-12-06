<?php
/**
 * Widget "Business detail": one fact from Settings → Lan's Kitchen (phone, email, address, opening hours, last seating,
 * party and guest limits, lowest catering price) with optional text before/after, icon and link.
 *
 * Data widget: no content_template(), Elementor renders the editor preview with PHP, so the editor shows the real
 * value (never a raw shortcode). The value itself is changed in Settings → Lan's Kitchen, never typed into the page.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Business detail widget.
 */
class LK_Core_Widget_Business_Field extends LK_Core_Widget_Base {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'lk-business-field';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Business detail', 'lk' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-site-identity';
	}

	/**
	 * Allowed tags.
	 *
	 * @return array<string,string>
	 */
	public static function lk_tags() {
		return array(
			'p'    => 'p',
			'span' => 'span',
			'div'  => 'div',
			'h1'   => 'H1',
			'h2'   => 'H2',
			'h3'   => 'H3',
			'h4'   => 'H4',
			'h5'   => 'H5',
			'h6'   => 'H6',
		);
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => __( 'Business detail', 'lk' ) ) );
		$this->add_control(
			'field',
			array(
				'label'       => __( 'Show', 'lk' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'default'     => 'phone',
				'options'     => lk_core_business_field_options(),
				'description' => sprintf(
					/* translators: %s: link to Settings → Lan's Kitchen. */
					__( 'The value comes from %s: change it there once and every page follows.', 'lk' ),
					'<a href="' . esc_url( admin_url( 'options-general.php?page=lk-settings' ) ) . '" target="_blank">' . esc_html__( 'Settings › Lan’s Kitchen', 'lk' ) . '</a>'
				),
			)
		);
		$this->add_control(
			'prefix',
			array(
				'label'       => __( 'Text before', 'lk' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
			)
		);
		$this->add_control(
			'suffix',
			array(
				'label'       => __( 'Text after', 'lk' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
			)
		);
		$this->add_control(
			'link',
			array(
				'label'        => __( 'Link', 'lk' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'description'  => __( 'Phone → call, email → new message, name or address → directions (new tab).', 'lk' ),
			)
		);
		$this->add_control(
			'icon',
			array(
				'label'   => __( 'Icon', 'lk' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '',
				'options' => array_merge( array( '' => __( 'No icon', 'lk' ) ), lk_core_elementor_icon_options() ),
			)
		);
		$this->add_control(
			'tag',
			array(
				'label'   => __( 'HTML tag', 'lk' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'p',
				'options' => self::lk_tags(),
			)
		);
		$this->add_control(
			'element_class',
			array(
				'label'   => __( 'Style', 'lk' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					''          => __( 'Normal text', 'lk' ),
					'muted'     => __( 'Muted (brown-grey) text', 'lk' ),
					'hero-note' => __( 'Hero note (icon + small text)', 'lk' ),
					'lead'      => __( 'Lead (larger text)', 'lk' ),
					'eyebrow'   => __( 'Eyebrow label', 'lk' ),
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
		$s     = $this->get_settings_for_display();
		$value = lk_core_business_field_html( (string) ( $s['field'] ?? '' ), 'yes' === ( $s['link'] ?? '' ) );
		if ( '' === $value ) {
			return;
		}
		$tag     = isset( self::lk_tags()[ $s['tag'] ?? '' ] ) ? $s['tag'] : 'p';
		$class   = sanitize_html_class( (string) ( $s['element_class'] ?? '' ) );
		$content = esc_html( (string) ( $s['prefix'] ?? '' ) ) . $value . esc_html( (string) ( $s['suffix'] ?? '' ) );
		$icon    = lk_core_sprite_icon( (string) ( $s['icon'] ?? '' ) );
		if ( '' !== $icon ) {
			$content = $icon . '<span>' . $content . '</span>';
		}
		echo '<' . tag_escape( $tag ) . ( '' !== $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '>' . $content . '</' . tag_escape( $tag ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Value escaped in lk_core_business_field_html(), texts above.
	}
}
