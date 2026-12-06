<?php
/**
 * Widget "Breadcrumb": "Home / <parent pages> / <this page>" built automatically from the page and its parents, so a
 * renamed or moved page never shows an outdated trail.
 *
 * Data widget: no content_template(), the editor preview is rendered with PHP (real page titles).
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Breadcrumb widget.
 */
class LK_Core_Widget_Breadcrumb extends LK_Core_Widget_Base {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'lk-breadcrumb';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Breadcrumb (automatic)', 'lk' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-navigation-horizontal';
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => __( 'Breadcrumb (automatic)', 'lk' ) ) );
		$this->add_control(
			'home_label',
			array(
				'label'       => __( 'First link', 'lk' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => __( 'Home', 'lk' ),
				'description' => __( 'The rest of the trail is built from the page title and its parent pages.', 'lk' ),
			)
		);
		$this->add_control(
			'current_label',
			array(
				'label'       => __( 'Name of this page (optional)', 'lk' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => '',
				'description' => __( 'Leave empty to use the page title.', 'lk' ),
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
		$s       = $this->get_settings_for_display();
		$post_id = (int) get_the_ID();
		if ( ! $post_id ) {
			$post_id = (int) get_queried_object_id();
		}
		$home  = (string) ( $s['home_label'] ?? '' );
		$home  = '' === $home ? __( 'Home', 'lk' ) : $home;
		$label = (string) ( $s['current_label'] ?? '' );
		if ( '' === $label && $post_id ) {
			$label = wp_strip_all_tags( get_the_title( $post_id ) );
		}
		$out = '<p class="crumbs"><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( $home ) . '</a> / ';
		if ( $post_id ) {
			foreach ( array_reverse( get_post_ancestors( $post_id ) ) as $parent ) {
				$out .= '<a href="' . esc_url( get_permalink( $parent ) ) . '">' . esc_html( wp_strip_all_tags( get_the_title( $parent ) ) ) . '</a> / ';
			}
		}
		echo $out . esc_html( $label ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Every part escaped above.
	}
}
