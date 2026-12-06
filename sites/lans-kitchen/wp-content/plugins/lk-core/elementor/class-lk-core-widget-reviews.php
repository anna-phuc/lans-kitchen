<?php
/**
 * Widget "Reviews": guest review cards (stars, quote, name, place) in the 3-column grid of Home. Items are a Repeater;
 * quote, name and place are edited on the canvas.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reviews widget.
 */
class LK_Core_Widget_Reviews extends LK_Core_Widget_Base {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'lk-reviews';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Guest reviews', 'lk' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-testimonial';
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => __( 'Guest reviews', 'lk' ) ) );
		$repeater = new \Elementor\Repeater();
		$repeater->add_control(
			'quote',
			array(
				'label'   => __( 'Review', 'lk' ),
				'type'    => \Elementor\Controls_Manager::TEXTAREA,
				'default' => __( 'The broth tastes like it has been cooking since yesterday, and it has.', 'lk' ),
				'rows'    => 4,
			)
		);
		$repeater->add_control(
			'name',
			array(
				'label'   => __( 'Name', 'lk' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => __( 'Maria G.', 'lk' ),
			)
		);
		$repeater->add_control(
			'place',
			array(
				'label'   => __( 'Place (optional)', 'lk' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => __( 'Fullerton', 'lk' ),
			)
		);
		$repeater->add_control(
			'rating',
			array(
				'label'   => __( 'Stars', 'lk' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 5,
				'step'    => 1,
				'default' => 5,
			)
		);
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Reviews', 'lk' ),
				'type'        => \Elementor\Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{ name }}',
				'description' => __( 'Click a review, a name or a place on the page to type directly. Use real reviews only, with the guest’s permission.', 'lk' ),
				'default'     => array(
					array(
						'quote'  => __( 'The broth tastes like it has been cooking since yesterday, and it has. Best bowl of phở in the neighborhood.', 'lk' ),
						'name'   => 'Maria G.',
						'place'  => 'Fullerton',
						'rating' => 5,
					),
					array(
						'quote'  => __( 'We booked the Signature catering for 35 people. Everything arrived hot and the team was easy to work with.', 'lk' ),
						'name'   => 'Priya K.',
						'place'  => 'Irvine',
						'rating' => 5,
					),
					array(
						'quote'  => __( 'Crispy bánh xèo, friendly staff and a table big enough for the whole family. We come every other Sunday.', 'lk' ),
						'name'   => 'Tran H.',
						'place'  => 'Garden Grove',
						'rating' => 5,
					),
				),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Star rating label, e.g. "5 out of 5 stars".
	 *
	 * @return string Format with %d.
	 */
	protected function lk_stars_label() {
		/* translators: %d: number of stars (1 to 5). */
		return __( '%d out of 5 stars', 'lk' );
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
		$star = lk_core_sprite_icon( 'star' );
		$out  = '<div class="grid c3">';
		foreach ( $items as $i => $item ) {
			$rating = max( 1, min( 5, (int) ( $item['rating'] ?? 5 ) ) );
			$quote  = (string) ( $item['quote'] ?? '' );
			$name   = (string) ( $item['name'] ?? '' );
			$place  = (string) ( $item['place'] ?? '' );
			$out   .= '<figure class="review lk-reveal"><div class="stars" role="img" aria-label="' . esc_attr( sprintf( $this->lk_stars_label(), $rating ) ) . '">' . str_repeat( $star, $rating ) . '</div>';
			if ( '' !== $quote ) {
				$out .= '<blockquote' . $this->lk_inline( $this->get_repeater_setting_key( 'quote', 'items', $i ) ) . '>' . esc_html( $quote ) . '</blockquote>';
			}
			if ( '' !== $name || '' !== $place ) {
				$out .= '<figcaption>';
				if ( '' !== $name ) {
					$out .= '<strong' . $this->lk_inline( $this->get_repeater_setting_key( 'name', 'items', $i ) ) . '>' . esc_html( $name ) . '</strong>';
				}
				if ( '' !== $place ) {
					// The <span> is the inline-editing target in the editor only (same markup as content_template());
					// the front keeps the place as plain text after the name.
					$place_html = \Elementor\Plugin::$instance->editor->is_edit_mode()
						? '<span' . $this->lk_inline( $this->get_repeater_setting_key( 'place', 'items', $i ) ) . '>' . esc_html( $place ) . '</span>'
						: esc_html( $place );
					$out       .= ( '' !== $name ? ', ' : '' ) . $place_html;
				}
				$out .= '</figcaption>';
			}
			$out .= '</figure>';
		}
		echo $out . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Texts escaped above, attributes by Elementor, icons are static SVG.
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
		var lkStarsLabel = <?php echo wp_json_encode( $this->lk_stars_label() ); ?>;
		if ( settings.items && settings.items.length ) {
			#><div class="grid c3"><#
			_.each( settings.items, function( item, i ) {
				var rating = Math.max( 1, Math.min( 5, parseInt( item.rating, 10 ) || 5 ) );
				#><figure class="review lk-reveal"><div class="stars" role="img" aria-label="{{ lkStarsLabel.replace( '%d', rating ) }}">{{{ new Array( rating + 1 ).join( lkIcons.star ) }}}</div><#
				if ( item.quote ) {
					#><blockquote{{{ lkInline( view.getRepeaterSettingKey( 'quote', 'items', i ) ) }}}>{{ item.quote }}</blockquote><#
				}
				if ( item.name || item.place ) {
					#><figcaption><#
					if ( item.name ) {
						#><strong{{{ lkInline( view.getRepeaterSettingKey( 'name', 'items', i ) ) }}}>{{ item.name }}</strong><#
					}
					if ( item.place ) {
						#><# if ( item.name ) { #>, <# } #><span{{{ lkInline( view.getRepeaterSettingKey( 'place', 'items', i ) ) }}}>{{ item.place }}</span><#
					}
					#></figcaption><#
				}
				#></figure><#
			} );
			#></div><#
		}
		#>
		<?php
	}
}
