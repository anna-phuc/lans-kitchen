<?php
/**
 * Widget "Feature list": icon + title + short text, as the green strip of Home ("Slow broth, Fresh herbs, Family
 * recipes") or as the white cards of About ("Fresh herbs. Slow broth. Family table."). Items are a Repeater; title and
 * text are edited on the canvas.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Feature list widget.
 */
class LK_Core_Widget_Features extends LK_Core_Widget_Base {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'lk-features';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Feature list', 'lk' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-bullet-list';
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => __( 'Feature list', 'lk' ) ) );
		$this->add_control(
			'layout',
			array(
				'label'       => __( 'Style', 'lk' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'default'     => 'strip',
				'options'     => array(
					'strip' => __( 'Strip (place it in a green "strip" section)', 'lk' ),
					'cards' => __( 'White cards', 'lk' ),
				),
				'description' => __( 'Click a title or a text on the page to type directly.', 'lk' ),
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title tag', 'lk' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'h2',
				'options' => array(
					'h2' => 'H2',
					'h3' => 'H3',
					'h4' => 'H4',
				),
			)
		);

		$repeater = new \Elementor\Repeater();
		$repeater->add_control(
			'icon',
			array(
				'label'   => __( 'Icon', 'lk' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'bowl',
				'options' => array_merge( array( '' => __( 'No icon', 'lk' ) ), lk_core_elementor_icon_options() ),
			)
		);
		$repeater->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'lk' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => __( 'Slow broth', 'lk' ),
				'label_block' => true,
			)
		);
		$repeater->add_control(
			'text',
			array(
				'label'   => __( 'Text', 'lk' ),
				'type'    => \Elementor\Controls_Manager::TEXTAREA,
				'default' => __( 'Our phở broth simmers for 12 hours, never from a powder.', 'lk' ),
				'rows'    => 3,
			)
		);
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Items', 'lk' ),
				'type'        => \Elementor\Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{ title }}',
				'default'     => array(
					array(
						'icon'  => 'bowl',
						'title' => __( 'Slow broth', 'lk' ),
						'text'  => __( 'Our phở broth simmers for 12 hours, never from a powder.', 'lk' ),
					),
					array(
						'icon'  => 'leaf',
						'title' => __( 'Fresh herbs', 'lk' ),
						'text'  => __( 'Basil, mint and perilla arrive from local growers every morning.', 'lk' ),
					),
					array(
						'icon'  => 'heart',
						'title' => __( 'Family recipes', 'lk' ),
						'text'  => __( 'Dishes handed down from Lan’s mother in Huế, served the way she did.', 'lk' ),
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
		$cards = 'cards' === ( $s['layout'] ?? '' );
		$tag   = in_array( $s['title_tag'] ?? '', array( 'h2', 'h3', 'h4' ), true ) ? $s['title_tag'] : 'h2';
		$out   = $cards ? '<ul class="values">' : '<ul>';
		foreach ( $items as $i => $item ) {
			$title = (string) ( $item['title'] ?? '' );
			$text  = (string) ( $item['text'] ?? '' );
			$inner = '' !== $title ? '<' . $tag . $this->lk_inline( $this->get_repeater_setting_key( 'title', 'items', $i ) ) . '>' . esc_html( $title ) . '</' . $tag . '>' : '';
			if ( '' !== $text ) {
				$inner .= '<p' . $this->lk_inline( $this->get_repeater_setting_key( 'text', 'items', $i ) ) . '>' . esc_html( $text ) . '</p>';
			}
			$out .= '<li class="lk-reveal">' . lk_core_sprite_icon( (string) ( $item['icon'] ?? '' ) ) . ( $cards ? $inner : '<div>' . $inner . '</div>' ) . '</li>';
		}
		echo $out . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Texts escaped above, attributes by Elementor, icons are static SVG.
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
		var lkCards = 'cards' === settings.layout;
		var lkTag = [ 'h2', 'h3', 'h4' ].indexOf( settings.title_tag ) > -1 ? settings.title_tag : 'h2';
		if ( settings.items && settings.items.length ) {
			#><ul<# if ( lkCards ) { #> class="values"<# } #>><#
			_.each( settings.items, function( item, i ) {
				#><li class="lk-reveal">{{{ lkIcons[ item.icon ] || '' }}}<# if ( ! lkCards ) { #><div><# } #><#
				if ( item.title ) {
					#><{{ lkTag }}{{{ lkInline( view.getRepeaterSettingKey( 'title', 'items', i ) ) }}}>{{ item.title }}</{{ lkTag }}><#
				}
				if ( item.text ) {
					#><p{{{ lkInline( view.getRepeaterSettingKey( 'text', 'items', i ) ) }}}>{{ item.text }}</p><#
				}
				#><# if ( ! lkCards ) { #></div><# } #></li><#
			} );
			#></ul><#
		}
		#>
		<?php
	}
}
