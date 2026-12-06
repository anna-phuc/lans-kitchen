<?php
/**
 * One source for the business facts of Lan's Kitchen (QC-BACKEND BE-LK-01…03): Settings → "Lan's Kitchen settings".
 *
 * Option `lk_site_settings` (one array) holds the restaurant details, opening hours, reservation limits, catering
 * guest limits and packages, and the footer texts. Defaults are exactly the values that used to be hard-coded, so the
 * front end does not change until somebody edits the page. Everything that shows these facts reads them through
 * lk_core_settings(): business.php (address, phone, hours, JSON-LD), the forms, the footer and the [lk_*] shortcodes
 * used inside the Elementor pages (includes/info-shortcodes.php).
 *
 * Settings API: register_setting() with one sanitize callback that validates each value by type (text, email, URL,
 * time, whole numbers in a range, days, package rows). An invalid value keeps the previous one and shows an error.
 * Only users with manage_options can open or save the page (options.php checks the same capability).
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LK_CORE_SETTINGS = 'lk_site_settings';

add_action( 'init', 'lk_core_register_site_settings' );
add_action( 'admin_menu', 'lk_core_settings_menu' );
add_action( 'admin_init', 'lk_core_settings_fields' );
add_filter( 'plugin_action_links_' . plugin_basename( LK_CORE_FILE ), 'lk_core_settings_action_link' );
add_action( 'update_option_' . LK_CORE_SETTINGS, 'lk_core_settings_flush_page_cache' );

/**
 * Saved settings show on every page (footer, hours …): empty the WP Super Cache page cache right away.
 *
 * @return void
 */
function lk_core_settings_flush_page_cache() {
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}
}

/**
 * Week days in display order (English names are the stored values and the schema.org day names).
 *
 * @return array<string,string> Stored value => label.
 */
function lk_core_week_days() {
	return array(
		'Monday'    => __( 'Monday', 'lk' ),
		'Tuesday'   => __( 'Tuesday', 'lk' ),
		'Wednesday' => __( 'Wednesday', 'lk' ),
		'Thursday'  => __( 'Thursday', 'lk' ),
		'Friday'    => __( 'Friday', 'lk' ),
		'Saturday'  => __( 'Saturday', 'lk' ),
		'Sunday'    => __( 'Sunday', 'lk' ),
	);
}

/**
 * Default settings = the values the site was built with (PLAN section 3 and 7, fictional business).
 *
 * @return array<string,mixed>
 */
function lk_core_settings_defaults() {
	return array(
		// Restaurant.
		'name'             => "Lan's Kitchen",
		'street'           => '123 Demo Street',
		'city'             => 'Westminster',
		'region'           => 'CA',
		'postal'           => '92683',
		'country'          => 'US',
		'phone'            => '(714) 555-0142',
		'email'            => 'hello@example.com',
		'price_range'      => '$$',
		'cuisine'          => 'Vietnamese',
		'directions'       => '',
		'map_lat'          => '33.7513',
		'map_lon'          => '-117.9940',
		// Opening hours.
		'open_days'        => array( 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' ),
		'opens'            => '11:00',
		'closes'           => '21:00',
		'last_seating'     => '20:30',
		// Reservations.
		'party_min'        => 1,
		'party_max'        => 12,
		'party_default'    => 2,
		'days_ahead'       => 90,
		// Catering.
		'guests_min'       => 10,
		'guests_max'       => 300,
		'guests_default'   => 40,
		'packages'         => array(
			array(
				'key'     => 'classic',
				'name'    => __( 'Classic', 'lk' ),
				'price'   => 24,
				'summary' => __( 'Three main dishes, steamed rice and fresh spring rolls.', 'lk' ),
				'items'   => array( __( '3 main dishes', 'lk' ), __( 'Steamed jasmine rice', 'lk' ), __( 'Fresh spring rolls', 'lk' ), __( 'Disposable serving ware', 'lk' ) ),
				'popular' => false,
			),
			array(
				'key'     => 'signature',
				'name'    => __( 'Signature', 'lk' ),
				'price'   => 32,
				'summary' => __( 'Everything in Classic, plus a starter platter and dessert.', 'lk' ),
				'items'   => array( __( 'Everything in Classic', 'lk' ), __( 'Crispy imperial rolls platter', 'lk' ), __( 'Green papaya salad', 'lk' ), __( 'Chè ba màu dessert cups', 'lk' ) ),
				'popular' => true,
			),
			array(
				'key'     => 'banquet',
				'name'    => __( 'Banquet', 'lk' ),
				'price'   => 42,
				'summary' => __( 'Seven courses with our team serving at your venue.', 'lk' ),
				'items'   => array( __( '7-course family-style menu', 'lk' ), __( 'On-site serving team', 'lk' ), __( 'Plates, glassware and linens', 'lk' ), __( 'Tasting for events over 100', 'lk' ) ),
				'popular' => false,
			),
		),
		// Footer.
		'footer_about'     => __( 'Family recipes from central Vietnam, cooked fresh every day.', 'lk' ),
		'newsletter_title' => __( 'Newsletter', 'lk' ),
		'newsletter_text'  => __( 'Seasonal specials and event dates, once a month.', 'lk' ),
		'copyright'        => __( "© {year} Lan's Kitchen. Prices in US dollars.", 'lk' ),
	);
}

/**
 * Current settings (stored values over the defaults).
 *
 * @return array<string,mixed>
 */
function lk_core_settings() {
	$stored = get_option( LK_CORE_SETTINGS, array() );
	return wp_parse_args( is_array( $stored ) ? $stored : array(), lk_core_settings_defaults() );
}

/**
 * One setting.
 *
 * @param string $key Key.
 * @return mixed
 */
function lk_core_setting( $key ) {
	$all = lk_core_settings();
	return $all[ $key ] ?? null;
}

/**
 * Register the option (on init, so WP-CLI and the admin page share the same sanitizing).
 *
 * @return void
 */
function lk_core_register_site_settings() {
	register_setting(
		'lk_core_settings',
		LK_CORE_SETTINGS,
		array(
			'type'              => 'array',
			'description'       => __( "Lan's Kitchen business details, hours, limits, catering packages and footer texts.", 'lk' ),
			'sanitize_callback' => 'lk_core_sanitize_settings',
			'show_in_rest'      => false,
			'default'           => array(),
		)
	);
}

/**
 * Settings → Lan's Kitchen.
 *
 * @return void
 */
function lk_core_settings_menu() {
	add_options_page(
		__( "Lan's Kitchen settings", 'lk' ),
		__( "Lan's Kitchen", 'lk' ),
		'manage_options',
		'lk-settings',
		'lk_core_settings_page'
	);
}

/**
 * "Settings" link on the Plugins screen.
 *
 * @param string[] $links Links.
 * @return string[]
 */
function lk_core_settings_action_link( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=lk-settings' ) ) . '">' . esc_html__( 'Settings', 'lk' ) . '</a>' );
	return $links;
}

/**
 * Field definitions per section: key => [label, type, extra].
 *
 * @return array<string,array{title:string,intro:string,fields:array<string,array>}>
 */
function lk_core_settings_schema() {
	return array(
		'restaurant' => array(
			'title'  => __( 'Restaurant', 'lk' ),
			'intro'  => __( 'Shown in the footer, the mobile action bar, the Contact and Reservations pages, the map and the search engine data (JSON-LD).', 'lk' ),
			'fields' => array(
				'name'        => array( __( 'Restaurant name', 'lk' ), 'text' ),
				'street'      => array( __( 'Street address', 'lk' ), 'text' ),
				'city'        => array( __( 'City', 'lk' ), 'text' ),
				'region'      => array( __( 'State', 'lk' ), 'text', array( 'class' => 'small-text' ) ),
				'postal'      => array( __( 'ZIP code', 'lk' ), 'text', array( 'class' => 'small-text' ) ),
				'country'     => array(
					__( 'Country code', 'lk' ),
					'text',
					array(
						'class' => 'small-text',
						'hint'  => __( 'Two letters, for example US.', 'lk' ),
					),
				),
				'phone'       => array( __( 'Phone', 'lk' ), 'text', array( 'hint' => __( 'As guests should read it, for example (714) 555-0142. Call links are built from the digits.', 'lk' ) ) ),
				'email'       => array( __( 'Email', 'lk' ), 'email' ),
				'directions'  => array( __( 'Directions link', 'lk' ), 'url', array( 'hint' => __( 'Leave empty to link to the address on OpenStreetMap.', 'lk' ) ) ),
				'map_lat'     => array( __( 'Map latitude', 'lk' ), 'text', array( 'class' => 'small-text' ) ),
				'map_lon'     => array(
					__( 'Map longitude', 'lk' ),
					'text',
					array(
						'class' => 'small-text',
						'hint'  => __( 'Centre of the interactive map on the Contact page.', 'lk' ),
					),
				),
				'price_range' => array( __( 'Price range', 'lk' ), 'text', array( 'class' => 'small-text' ) ),
				'cuisine'     => array( __( 'Cuisine', 'lk' ), 'text' ),
			),
		),
		'hours'      => array(
			'title'  => __( 'Opening hours', 'lk' ),
			'intro'  => __( 'Used by the hours table, the footer, the opening-hours sentences in the pages, the reservation time slots and JSON-LD.', 'lk' ),
			'fields' => array(
				'open_days'    => array( __( 'Open on', 'lk' ), 'days' ),
				'opens'        => array( __( 'Opens at', 'lk' ), 'time' ),
				'closes'       => array( __( 'Closes at', 'lk' ), 'time' ),
				'last_seating' => array( __( 'Last table seated at', 'lk' ), 'time', array( 'hint' => __( 'Latest time guests can book online. Between the opening and closing time.', 'lk' ) ) ),
			),
		),
		'booking'    => array(
			'title'  => __( 'Table reservations', 'lk' ),
			'intro'  => '',
			'fields' => array(
				'party_min'     => array(
					__( 'Smallest party', 'lk' ),
					'int',
					array(
						'min' => 1,
						'max' => 50,
					),
				),
				'party_max'     => array(
					__( 'Largest party online', 'lk' ),
					'int',
					array(
						'min'  => 1,
						'max'  => 50,
						'hint' => __( 'Larger groups are sent to the catering form.', 'lk' ),
					),
				),
				'party_default' => array(
					__( 'Preselected party size', 'lk' ),
					'int',
					array(
						'min' => 1,
						'max' => 50,
					),
				),
				'days_ahead'    => array(
					__( 'Book up to (days ahead)', 'lk' ),
					'int',
					array(
						'min' => 1,
						'max' => 365,
					),
				),
			),
		),
		'catering'   => array(
			'title'  => __( 'Catering', 'lk' ),
			'intro'  => __( 'Packages appear on the Catering page ([lk_catering_packages]) and in the quote form, whose estimate is price per person × guests.', 'lk' ),
			'fields' => array(
				'guests_min'     => array(
					__( 'Minimum guests', 'lk' ),
					'int',
					array(
						'min' => 1,
						'max' => 5000,
					),
				),
				'guests_max'     => array(
					__( 'Maximum guests', 'lk' ),
					'int',
					array(
						'min' => 1,
						'max' => 5000,
					),
				),
				'guests_default' => array(
					__( 'Preselected guests', 'lk' ),
					'int',
					array(
						'min' => 1,
						'max' => 5000,
					),
				),
				'packages'       => array( __( 'Packages', 'lk' ), 'packages' ),
			),
		),
		'footer'     => array(
			'title'  => __( 'Footer', 'lk' ),
			'intro'  => __( 'The demo notice under the footer is fixed: it is required on every page of this portfolio site.', 'lk' ),
			'fields' => array(
				'footer_about'     => array( __( 'About text', 'lk' ), 'textarea', array( 'hint' => __( 'Links, bold and italic are allowed.', 'lk' ) ) ),
				'newsletter_title' => array( __( 'Newsletter heading', 'lk' ), 'text' ),
				'newsletter_text'  => array( __( 'Newsletter text', 'lk' ), 'textarea' ),
				'copyright'        => array( __( 'Copyright line', 'lk' ), 'text', array( 'hint' => __( '{year} is replaced with the current year.', 'lk' ) ) ),
			),
		),
	);
}

/**
 * Register sections and fields for the page.
 *
 * @return void
 */
function lk_core_settings_fields() {
	foreach ( lk_core_settings_schema() as $section_id => $section ) {
		add_settings_section(
			'lk-' . $section_id,
			$section['title'],
			static function () use ( $section ) {
				if ( '' !== $section['intro'] ) {
					echo '<p>' . esc_html( $section['intro'] ) . '</p>';
				}
			},
			'lk-settings'
		);
		foreach ( $section['fields'] as $key => $field ) {
			$args = array(
				'key'   => $key,
				'type'  => $field[1],
				'extra' => $field[2] ?? array(),
			);
			if ( ! in_array( $field[1], array( 'days', 'packages' ), true ) ) {
				$args['label_for'] = 'lk-set-' . $key;
			}
			add_settings_field( 'lk-set-' . $key, $field[0], 'lk_core_settings_field', 'lk-settings', 'lk-' . $section_id, $args );
		}
	}
}

/**
 * Render one field.
 *
 * @param array{key:string,type:string,extra:array} $args Field.
 * @return void
 */
function lk_core_settings_field( $args ) {
	$key   = $args['key'];
	$value = lk_core_setting( $key );
	$name  = LK_CORE_SETTINGS . '[' . $key . ']';
	$id    = 'lk-set-' . $key;
	$extra = $args['extra'];
	$class = $extra['class'] ?? 'regular-text';

	switch ( $args['type'] ) {
		case 'textarea':
			printf( '<textarea id="%1$s" name="%2$s" rows="3" class="large-text">%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( (string) $value ) );
			break;
		case 'int':
			printf( '<input type="number" id="%1$s" name="%2$s" value="%3$s" min="%4$d" max="%5$d" step="1" class="small-text">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ), (int) $extra['min'], (int) $extra['max'] );
			break;
		case 'time':
			printf( '<input type="time" id="%1$s" name="%2$s" value="%3$s" step="1800">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ) );
			break;
		case 'email':
			printf( '<input type="email" id="%1$s" name="%2$s" value="%3$s" class="regular-text">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ) );
			break;
		case 'url':
			printf( '<input type="url" id="%1$s" name="%2$s" value="%3$s" class="large-text">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ) );
			break;
		case 'days':
			echo '<fieldset><legend class="screen-reader-text">' . esc_html__( 'Open on', 'lk' ) . '</legend>';
			foreach ( lk_core_week_days() as $day => $label ) {
				printf(
					'<label style="margin-right:1em"><input type="checkbox" name="%1$s[]" value="%2$s"%3$s> %4$s</label>',
					esc_attr( $name ),
					esc_attr( $day ),
					checked( in_array( $day, (array) $value, true ), true, false ),
					esc_html( $label )
				);
			}
			echo '<p class="description">' . esc_html__( 'Days left unticked are shown as closed.', 'lk' ) . '</p></fieldset>';
			break;
		case 'packages':
			lk_core_settings_packages_field( (array) $value );
			break;
		default:
			printf( '<input type="text" id="%1$s" name="%2$s" value="%3$s" class="%4$s">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ), esc_attr( $class ) );
	}
	if ( ! empty( $extra['hint'] ) ) {
		echo '<p class="description">' . esc_html( $extra['hint'] ) . '</p>';
	}
}

/**
 * Package rows: every saved package plus one empty row to add a new one. Save to see another empty row.
 *
 * @param array $packages Saved packages.
 * @return void
 */
function lk_core_settings_packages_field( $packages ) {
	$rows   = array_values( $packages );
	$rows[] = array(
		'key'     => '',
		'name'    => '',
		'price'   => '',
		'summary' => '',
		'items'   => array(),
		'popular' => false,
	);
	$base   = LK_CORE_SETTINGS . '[packages]';
	echo '<p class="description">' . esc_html__( 'Fill in the empty row to add a package (up to 6). Tick "Remove" to take one off. Prices are whole US dollars per person. One package can carry the "Most popular" badge.', 'lk' ) . '</p>';
	echo '<table class="widefat striped" style="max-width:960px"><thead><tr>'
		. '<th scope="col">' . esc_html__( 'Name', 'lk' ) . '</th>'
		. '<th scope="col">' . esc_html__( 'Price per person (USD)', 'lk' ) . '</th>'
		. '<th scope="col">' . esc_html__( 'Summary and included items (one per line)', 'lk' ) . '</th>'
		. '<th scope="col">' . esc_html__( 'Most popular', 'lk' ) . '</th>'
		. '<th scope="col">' . esc_html__( 'Remove', 'lk' ) . '</th>'
		. '</tr></thead><tbody>';
	foreach ( $rows as $i => $pkg ) {
		$pre   = $base . '[' . $i . ']';
		$new   = '' === (string) $pkg['key'];
		$label = $new ? __( 'New package', 'lk' ) : (string) $pkg['name'];
		echo '<tr>';
		printf(
			'<td><input type="hidden" name="%1$s[key]" value="%2$s"><label class="screen-reader-text" for="lk-pkg-%3$d-name">%4$s</label><input type="text" id="lk-pkg-%3$d-name" name="%1$s[name]" value="%5$s" class="regular-text"%6$s></td>',
			esc_attr( $pre ),
			esc_attr( (string) $pkg['key'] ),
			(int) $i,
			/* translators: %s: package name. */
			esc_html( sprintf( __( 'Name of %s', 'lk' ), $label ) ),
			esc_attr( (string) $pkg['name'] ),
			$new ? ' placeholder="' . esc_attr__( 'New package', 'lk' ) . '"' : ''
		);
		printf(
			'<td><label class="screen-reader-text" for="lk-pkg-%1$d-price">%2$s</label><input type="number" id="lk-pkg-%1$d-price" name="%3$s[price]" value="%4$s" min="1" max="10000" step="1" class="small-text"></td>',
			(int) $i,
			/* translators: %s: package name. */
			esc_html( sprintf( __( 'Price per person of %s', 'lk' ), $label ) ),
			esc_attr( $pre ),
			esc_attr( (string) $pkg['price'] )
		);
		printf(
			'<td><label class="screen-reader-text" for="lk-pkg-%1$d-summary">%2$s</label><input type="text" id="lk-pkg-%1$d-summary" name="%3$s[summary]" value="%4$s" class="large-text">'
			. '<label class="screen-reader-text" for="lk-pkg-%1$d-items">%5$s</label><textarea id="lk-pkg-%1$d-items" name="%3$s[items]" rows="4" class="large-text">%6$s</textarea></td>',
			(int) $i,
			/* translators: %s: package name. */
			esc_html( sprintf( __( 'Summary of %s', 'lk' ), $label ) ),
			esc_attr( $pre ),
			esc_attr( (string) $pkg['summary'] ),
			/* translators: %s: package name. */
			esc_html( sprintf( __( 'Included items of %s, one per line', 'lk' ), $label ) ),
			esc_textarea( implode( "\n", (array) $pkg['items'] ) )
		);
		printf(
			'<td><label><input type="radio" name="%1$s[popular]" value="%2$d"%3$s><span class="screen-reader-text">%4$s</span></label></td>',
			esc_attr( LK_CORE_SETTINGS ),
			(int) $i,
			checked( ! empty( $pkg['popular'] ), true, false ),
			/* translators: %s: package name. */
			esc_html( sprintf( __( 'Mark %s as most popular', 'lk' ), $label ) )
		);
		printf(
			'<td>%1$s</td>',
			$new ? '' : sprintf(
				'<label><input type="checkbox" name="%1$s[remove]" value="1"><span class="screen-reader-text">%2$s</span></label>',
				esc_attr( $pre ),
				/* translators: %s: package name. */
				esc_html( sprintf( __( 'Remove %s', 'lk' ), $label ) )
			)
		);
		echo '</tr>';
	}
	printf(
		'</tbody></table><p><label><input type="radio" name="%1$s[popular]" value="none"%2$s> %3$s</label></p>',
		esc_attr( LK_CORE_SETTINGS ),
		checked( ! in_array( true, array_map( static fn( $p ) => ! empty( $p['popular'] ), $packages ), true ), true, false ),
		esc_html__( 'No "Most popular" badge', 'lk' )
	);
}

/**
 * Settings page.
 *
 * @return void
 */
function lk_core_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( "Lan's Kitchen settings", 'lk' ); ?></h1>
		<p><?php esc_html_e( 'One place for the facts shown across the site. Inside page content (Elementor HTML or Text Editor widgets, or the block editor) use the shortcodes [lk_phone], [lk_email], [lk_address], [lk_hours_text], [lk_last_seating], [lk_limit field="…"] and [lk_price_from] instead of typing them again.', 'lk' ); ?></p>
		<form action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" method="post">
			<?php
			settings_fields( 'lk_core_settings' );
			do_settings_sections( 'lk-settings' );
			submit_button();
			?>
		</form>
	</div>
	<?php
}

/**
 * Report an invalid value (admin screen only; WP-CLI just keeps the old value).
 *
 * @param string $key     Field key.
 * @param string $message Message.
 * @return void
 */
function lk_core_settings_error( $key, $message ) {
	if ( function_exists( 'add_settings_error' ) ) {
		add_settings_error( LK_CORE_SETTINGS, 'lk-set-' . $key, $message );
	}
}

/**
 * Plain text from a submitted value (arrays and objects → '').
 *
 * @param mixed $value Value.
 * @return string
 */
function lk_core_settings_text( $value ) {
	return is_string( $value ) || is_int( $value ) || is_float( $value ) ? trim( sanitize_text_field( (string) $value ) ) : '';
}

/**
 * Time "HH:MM" (24 h) or '' when invalid.
 *
 * @param mixed $value Value.
 * @return string
 */
function lk_core_settings_time( $value ) {
	$value = lk_core_settings_text( $value );
	if ( preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)(?::\d\d)?$/', $value, $m ) ) {
		return sprintf( '%02d:%02d', (int) $m[1], (int) $m[2] );
	}
	return '';
}

/**
 * Whole number in a range, or null when invalid.
 *
 * @param mixed $value Value.
 * @param int   $min   Min.
 * @param int   $max   Max.
 * @return int|null
 */
function lk_core_settings_int( $value, $min, $max ) {
	$value = lk_core_settings_text( $value );
	if ( ! preg_match( '/^\d+$/', $value ) ) {
		return null;
	}
	$int = (int) $value;
	return $int >= $min && $int <= $max ? $int : null;
}

/**
 * Sanitize the submitted package rows.
 *
 * @param mixed $rows    Submitted rows.
 * @param mixed $popular Index of the "Most popular" row or "none".
 * @param array $old     Saved packages (kept when nothing valid is left).
 * @return array
 */
function lk_core_sanitize_packages( $rows, $popular, $old ) {
	if ( ! is_array( $rows ) ) {
		return $old;
	}
	$clean = array();
	$keys  = array();
	// null = no radio submitted (WP-CLI or a second sanitize pass): keep each row's own flag.
	$pop = null === $popular ? null : ( is_string( $popular ) && ctype_digit( $popular ) ? (int) $popular : ( is_int( $popular ) ? $popular : -1 ) );
	foreach ( $rows as $i => $row ) {
		if ( ! is_array( $row ) || ! empty( $row['remove'] ) ) {
			continue;
		}
		$name = lk_core_settings_text( $row['name'] ?? '' );
		if ( '' === $name ) {
			continue;
		}
		if ( count( $clean ) >= 6 ) {
			lk_core_settings_error( 'packages', __( 'Up to 6 catering packages: the extra row was not saved.', 'lk' ) );
			break;
		}
		$key   = sanitize_key( lk_core_settings_text( $row['key'] ?? '' ) );
		$price = lk_core_settings_int( $row['price'] ?? '', 1, 10000 );
		if ( null === $price ) {
			$prev = '' !== $key ? wp_list_filter( $old, array( 'key' => $key ) ) : array();
			/* translators: %s: package name. */
			lk_core_settings_error( 'packages', sprintf( __( 'Package "%s" needs a price per person between 1 and 10,000 whole dollars.', 'lk' ), $name ) . ' ' . ( $prev ? __( 'Its previous price was kept.', 'lk' ) : __( 'It was not saved.', 'lk' ) ) );
			if ( ! $prev ) {
				continue;
			}
			$price = (int) reset( $prev )['price'];
		}
		$key = '' !== $key ? $key : sanitize_key( sanitize_title( $name ) );
		$key = '' !== $key ? $key : 'package';
		$try = $key;
		for ( $n = 2; isset( $keys[ $try ] ); $n++ ) {
			$try = $key . '-' . $n;
		}
		$keys[ $try ] = true;
		$items_raw    = $row['items'] ?? '';
		$items        = is_string( $items_raw ) ? preg_split( '/\R/', $items_raw ) : ( is_array( $items_raw ) ? $items_raw : array() );
		$items        = array_slice( array_values( array_filter( array_map( 'lk_core_settings_text', (array) $items ), 'strlen' ) ), 0, 10 );
		$clean[]      = array(
			'key'     => $try,
			'name'    => mb_substr( $name, 0, 60 ),
			'price'   => $price,
			'summary' => mb_substr( lk_core_settings_text( $row['summary'] ?? '' ), 0, 200 ),
			'items'   => $items,
			'popular' => null === $pop ? ! empty( $row['popular'] ) : (int) $i === $pop,
		);
	}
	if ( ! $clean ) {
		lk_core_settings_error( 'packages', __( 'Keep at least one catering package. The packages were not changed.', 'lk' ) );
		return $old;
	}
	return $clean;
}

/**
 * Sanitize callback of the option: validate every value by its type, keep the old value when invalid.
 *
 * @param mixed $input Submitted value.
 * @return array
 */
function lk_core_sanitize_settings( $input ) {
	$old = lk_core_settings();
	if ( ! is_array( $input ) ) {
		return $old;
	}
	$out    = $old;
	$labels = array();
	foreach ( lk_core_settings_schema() as $section ) {
		foreach ( $section['fields'] as $key => $field ) {
			$labels[ $key ] = $field[0];
		}
	}

	// Plain one-line texts (required).
	foreach ( array( 'name', 'street', 'city', 'region', 'postal', 'phone', 'cuisine', 'price_range', 'newsletter_title', 'copyright' ) as $key ) {
		if ( ! array_key_exists( $key, $input ) ) {
			continue;
		}
		$value = mb_substr( lk_core_settings_text( $input[ $key ] ), 0, 160 );
		if ( '' === $value ) {
			/* translators: %s: field label. */
			lk_core_settings_error( $key, sprintf( __( '"%s" cannot be empty. The previous value was kept.', 'lk' ), $labels[ $key ] ?? $key ) );
			continue;
		}
		$out[ $key ] = $value;
	}
	if ( isset( $out['phone'] ) && strlen( (string) preg_replace( '/\D+/', '', $out['phone'] ) ) < 7 ) {
		lk_core_settings_error( 'phone', __( 'The phone number needs at least 7 digits. The previous number was kept.', 'lk' ) );
		$out['phone'] = $old['phone'];
	}

	if ( array_key_exists( 'country', $input ) ) {
		$country = strtoupper( lk_core_settings_text( $input['country'] ) );
		if ( preg_match( '/^[A-Z]{2}$/', $country ) ) {
			$out['country'] = $country;
		} else {
			lk_core_settings_error( 'country', __( 'The country code must be two letters, for example US.', 'lk' ) );
		}
	}

	if ( array_key_exists( 'email', $input ) ) {
		$email = sanitize_email( lk_core_settings_text( $input['email'] ) );
		if ( is_email( $email ) ) {
			$out['email'] = $email;
		} else {
			lk_core_settings_error( 'email', __( 'Please enter a valid email address. The previous one was kept.', 'lk' ) );
		}
	}

	if ( array_key_exists( 'directions', $input ) ) {
		$url               = lk_core_settings_text( $input['directions'] );
		$out['directions'] = '' === $url ? '' : esc_url_raw( $url, array( 'http', 'https' ) );
	}

	foreach ( array(
		'map_lat' => 90,
		'map_lon' => 180,
	) as $key => $limit ) {
		if ( ! array_key_exists( $key, $input ) ) {
			continue;
		}
		$value = lk_core_settings_text( $input[ $key ] );
		if ( is_numeric( $value ) && abs( (float) $value ) <= $limit ) {
			$out[ $key ] = $value;
		} else {
			/* translators: %d: 90 or 180. */
			lk_core_settings_error( $key, sprintf( __( 'Map coordinates must be numbers between -%1$d and %1$d.', 'lk' ), $limit ) );
		}
	}

	// Short paragraphs: text with a few inline tags.
	$inline = array(
		'a'      => array( 'href' => true ),
		'strong' => array(),
		'em'     => array(),
		'br'     => array(),
	);
	foreach ( array( 'footer_about', 'newsletter_text' ) as $key ) {
		if ( array_key_exists( $key, $input ) && is_string( $input[ $key ] ) ) {
			$out[ $key ] = trim( wp_kses( mb_substr( $input[ $key ], 0, 600 ), $inline ) );
		}
	}

	// Opening hours.
	if ( array_key_exists( 'open_days', $input ) || array_key_exists( 'opens', $input ) ) {
		$days = is_array( $input['open_days'] ?? null ) ? $input['open_days'] : array();
		$days = array_values( array_intersect( array_keys( lk_core_week_days() ), array_map( 'lk_core_settings_text', $days ) ) );
		if ( $days ) {
			$out['open_days'] = $days;
		} else {
			lk_core_settings_error( 'open_days', __( 'Tick at least one opening day. The previous days were kept.', 'lk' ) );
		}
	}
	$times = array();
	foreach ( array( 'opens', 'closes', 'last_seating' ) as $key ) {
		$times[ $key ] = array_key_exists( $key, $input ) ? lk_core_settings_time( $input[ $key ] ) : $out[ $key ];
	}
	if ( in_array( '', $times, true ) ) {
		lk_core_settings_error( 'opens', __( 'Opening, closing and last seating times must be valid times. The previous hours were kept.', 'lk' ) );
	} elseif ( ! ( $times['opens'] < $times['closes'] && $times['last_seating'] >= $times['opens'] && $times['last_seating'] <= $times['closes'] ) ) {
		lk_core_settings_error( 'opens', __( 'The restaurant must open before it closes, and the last table must be seated between those times. The previous hours were kept.', 'lk' ) );
	} else {
		$out = array_merge( $out, $times );
	}

	// Whole numbers with ranges, then the min ≤ default ≤ max rule of each group.
	foreach ( lk_core_settings_schema() as $section ) {
		foreach ( $section['fields'] as $key => $field ) {
			if ( 'int' !== $field[1] || ! array_key_exists( $key, $input ) ) {
				continue;
			}
			$value = lk_core_settings_int( $input[ $key ], (int) $field[2]['min'], (int) $field[2]['max'] );
			if ( null === $value ) {
				/* translators: 1: field label, 2: minimum, 3: maximum. */
				lk_core_settings_error( $key, sprintf( __( '%1$s must be a whole number from %2$d to %3$d. The previous value was kept.', 'lk' ), $field[0], $field[2]['min'], $field[2]['max'] ) );
				continue;
			}
			$out[ $key ] = $value;
		}
	}
	foreach ( array( 'party', 'guests' ) as $group ) {
		if ( ! ( $out[ $group . '_min' ] <= $out[ $group . '_default' ] && $out[ $group . '_default' ] <= $out[ $group . '_max' ] ) ) {
			lk_core_settings_error( $group . '_min', __( 'The smallest number must not be larger than the preselected one, and that one not larger than the largest. The previous limits were kept.', 'lk' ) );
			foreach ( array( '_min', '_default', '_max' ) as $suffix ) {
				$out[ $group . $suffix ] = $old[ $group . $suffix ];
			}
		}
	}

	if ( array_key_exists( 'packages', $input ) ) {
		$out['packages'] = lk_core_sanitize_packages( $input['packages'], $input['popular'] ?? null, (array) $old['packages'] );
	}

	// Only known keys are stored.
	return array_intersect_key( $out, lk_core_settings_defaults() );
}
