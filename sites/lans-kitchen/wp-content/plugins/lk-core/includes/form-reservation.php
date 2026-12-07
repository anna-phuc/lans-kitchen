<?php
/**
 * Table reservation (PLAN T18a): shortcode [lk_reservation_form] on /reservations/ + admin-post handler.
 *
 * Fields: Date*, Time* (opening hours, 30-minute slots up to the last seating), Party size* (limits in Settings), Full name*,
 * Phone*, Email*, Occasion, Notes (≤ 1,000), Consent*. The server refuses past dates, closed days (Monday) and
 * slots outside the opening hours. A stored reservation gets the reference LK-<year><ID>; the admin is emailed
 * "[Lan's Kitchen] New reservation – <ref>". No email goes to the guest (PLAN section 8 #13).
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'lk_core_register_reservation_shortcode' );
add_action( 'admin_post_nopriv_lk_core_reservation', 'lk_core_reservation_handle' );
add_action( 'admin_post_lk_core_reservation', 'lk_core_reservation_handle' );

/**
 * Register the shortcode (before the retired-shortcode fallbacks run at priority 99).
 *
 * @return void
 */
function lk_core_register_reservation_shortcode() {
	add_shortcode( 'lk_reservation_form', 'lk_core_reservation_shortcode' );
}

/**
 * Bookable time slots: opening time to the last seating, every 30 minutes ("HH:MM" => "6:30 PM").
 *
 * @return array<string,string>
 */
function lk_core_reservation_slots() {
	$hours = lk_core_opening_hours();
	$slots = array();
	$start = strtotime( '2000-01-01 ' . $hours['opens'] );
	$end   = strtotime( '2000-01-01 ' . $hours['last_seating'] );
	if ( false === $start || false === $end ) {
		return $slots;
	}
	for ( $t = $start; $t <= $end; $t += 30 * MINUTE_IN_SECONDS ) {
		$slots[ gmdate( 'H:i', $t ) ] = gmdate( 'g:i A', $t );
	}
	return $slots;
}

/**
 * Occasion choices.
 *
 * @return array<string,string>
 */
function lk_core_reservation_occasions() {
	return array(
		''            => __( 'None', 'lk' ),
		'birthday'    => __( 'Birthday', 'lk' ),
		'anniversary' => __( 'Anniversary', 'lk' ),
		'business'    => __( 'Business meal', 'lk' ),
		'other'       => __( 'Other', 'lk' ),
	);
}

/**
 * Party size limits (Settings → Lan's Kitchen → Table reservations).
 *
 * @return array{min:int,max:int,default:int}
 */
function lk_core_reservation_party_limits() {
	$set = lk_core_settings();
	return array(
		'min'     => (int) $set['party_min'],
		'max'     => (int) $set['party_max'],
		'default' => (int) $set['party_default'],
	);
}

/**
 * How many days ahead a table can be booked (Settings → Lan's Kitchen; filter on top).
 *
 * @return int
 */
function lk_core_reservation_days_ahead() {
	return (int) apply_filters( 'lk_core_reservation_days_ahead', (int) lk_core_setting( 'days_ahead' ) );
}

/**
 * Last bookable date (Y-m-d, site timezone): today + lk_core_reservation_days_ahead(). Used by the server check
 * and printed as the `max` of the date field (date picker), so both always agree.
 *
 * @return string
 */
function lk_core_reservation_max_date() {
	return wp_date( 'Y-m-d', time() + lk_core_reservation_days_ahead() * DAY_IN_SECONDS );
}

/**
 * Whether the restaurant is closed on a weekday (same rule for the server check and the date picker).
 *
 * @param string $weekday English day name, e.g. "Monday" (DateTimeInterface::format( 'l' )).
 * @return bool
 */
function lk_core_reservation_is_closed_on( $weekday ) {
	return in_array( $weekday, (array) lk_core_opening_hours()['closed_days'], true );
}

/**
 * Closed weekdays for the date picker (data-lk-fc-closed-days on the date field) as JavaScript day numbers
 * (0 = Sunday … 6 = Saturday), comma-separated. Same source as lk_core_reservation_when_errors():
 * lk_core_reservation_is_closed_on() over the closed days of the opening hours (Settings → Lan's Kitchen).
 *
 * @return string Such as "1", or '' when the restaurant opens every day.
 */
function lk_core_reservation_closed_weekdays() {
	$closed = array();
	foreach ( lk_core_weekday_numbers() as $day => $number ) {
		if ( lk_core_reservation_is_closed_on( $day ) ) {
			$closed[] = $number;
		}
	}

	return implode( ',', $closed );
}

/**
 * URL of the catering quote form.
 *
 * @return string
 */
function lk_core_catering_quote_url() {
	$page = get_page_by_path( 'catering' );
	return ( $page ? get_permalink( $page ) : home_url( '/catering/' ) ) . '#quote';
}

/**
 * Message after a reservation was sent (also used by the static demo, includes/static-demo.php).
 *
 * @param string $ref Reference such as LK-2026123, or '' (hand-made URL: generic thank-you).
 * @return string Plain text.
 */
function lk_core_reservation_success_message( $ref ) {
	return '' !== (string) $ref
		/* translators: %s: reference such as LK-2026123. */
		? sprintf( __( 'Thank you, we have received your reservation. Your reference is %s. We will confirm by phone or email.', 'lk' ), $ref )
		: __( 'Thank you, we have received your reservation. We will confirm by phone or email.', 'lk' );
}

/**
 * Shortcode output: the white form card with id="reserve".
 *
 * @return string
 */
function lk_core_reservation_shortcode() {
	$state  = lk_core_form_state( 'reservation' );
	$party  = lk_core_reservation_party_limits();
	$today  = lk_core_today();
	$max    = lk_core_reservation_max_date();
	$closed = implode( ', ', (array) lk_core_opening_hours()['closed_days'] );
	$c_days = lk_core_reservation_closed_weekdays();

	$success = lk_core_reservation_success_message( $state['ref'] );

	$party_options = array();
	for ( $i = $party['min']; $i <= $party['max']; $i++ ) {
		$party_options[ (string) $i ] = (string) $i;
	}
	$more_open = '' !== lk_core_form_error( $state, 'occasion' ) || '' !== lk_core_form_error( $state, 'notes' ) || '' !== lk_core_form_value( $state, 'occasion' );

	// Date picker limits (form-controls.js) from the same helpers as the server check; the server checks again.
	$date_attrs = array(
		'min' => $today,
		'max' => $max,
	);
	if ( '' !== $c_days ) {
		$date_attrs['data-lk-fc-closed-days'] = $c_days;
	}

	ob_start();
	?>
	<div class="form-card" id="reserve">
		<h2><?php esc_html_e( 'Book your table', 'lk' ); ?></h2>
		<?php lk_core_form_status( 'reservation', $state, $success ); ?>
		<form class="form" id="lk-reservation-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" novalidate>
			<?php lk_core_form_hidden_fields( 'reservation' ); ?>
			<p class="form-note"><?php esc_html_e( 'Fields marked * are required.', 'lk' ); ?></p>
			<fieldset class="fgroup">
				<legend><?php esc_html_e( 'Your table', 'lk' ); ?></legend>
				<div class="row3">
					<?php
					lk_core_form_field(
						array(
							'form'     => 'reservation',
							'name'     => 'date',
							'label'    => __( 'Date', 'lk' ),
							'type'     => 'date',
							'required' => true,
							'value'    => lk_core_form_value( $state, 'date' ),
							'error'    => lk_core_form_error( $state, 'date' ),
							/* translators: %s: closed day(s), e.g. Monday. */
							'hint'     => esc_html( sprintf( __( 'We are closed on %ss.', 'lk' ), $closed ) ),
							'attrs'    => $date_attrs,
						)
					);
					lk_core_form_field(
						array(
							'form'     => 'reservation',
							'name'     => 'time',
							'label'    => __( 'Time', 'lk' ),
							'type'     => 'select',
							'required' => true,
							'value'    => lk_core_form_value( $state, 'time' ),
							'error'    => lk_core_form_error( $state, 'time' ),
							'options'  => array( '' => __( 'Choose a time', 'lk' ) ) + lk_core_reservation_slots(),
							// front.js disables the slots that have passed when the date is today in this timezone
							// (the page may come from the cache, so the clock is read in the browser).
							'attrs'    => array( 'data-lk-slot-tz' => wp_timezone_string() ),
						)
					);
					lk_core_form_field(
						array(
							'form'     => 'reservation',
							'name'     => 'party',
							'label'    => __( 'Party size', 'lk' ),
							'type'     => 'select',
							'required' => true,
							'value'    => lk_core_form_value( $state, 'party', (string) $party['default'] ),
							'error'    => lk_core_form_error( $state, 'party' ),
							'options'  => $party_options,
							/* translators: 1: largest party that can book online, 2: link to the catering quote form. */
							'hint'     => sprintf( __( 'More than %1$s? Use %2$s.', 'lk' ), number_format( $party['max'] ), '<a href="' . esc_url( lk_core_catering_quote_url() ) . '">' . esc_html__( 'catering', 'lk' ) . '</a>' ),
						)
					);
					?>
				</div>
			</fieldset>
			<fieldset class="fgroup">
				<legend><?php esc_html_e( 'Your details', 'lk' ); ?></legend>
				<div class="row2">
					<?php
					lk_core_form_field(
						array(
							'form'     => 'reservation',
							'name'     => 'name',
							'label'    => __( 'Full name', 'lk' ),
							'required' => true,
							'value'    => lk_core_form_value( $state, 'name' ),
							'error'    => lk_core_form_error( $state, 'name' ),
							'attrs'    => array(
								'autocomplete' => 'name',
								'maxlength'    => 80,
							),
						)
					);
					lk_core_form_field(
						array(
							'form'     => 'reservation',
							'name'     => 'phone',
							'label'    => __( 'Phone', 'lk' ),
							'type'     => 'tel',
							'required' => true,
							'value'    => lk_core_form_value( $state, 'phone' ),
							'error'    => lk_core_form_error( $state, 'phone' ),
							'attrs'    => array(
								'autocomplete' => 'tel',
								'maxlength'    => 20,
							),
						)
					);
					?>
				</div>
				<?php
				lk_core_form_field(
					array(
						'form'     => 'reservation',
						'name'     => 'email',
						'label'    => __( 'Email', 'lk' ),
						'type'     => 'email',
						'required' => true,
						'value'    => lk_core_form_value( $state, 'email' ),
						'error'    => lk_core_form_error( $state, 'email' ),
						'attrs'    => array(
							'autocomplete' => 'email',
							'maxlength'    => 100,
						),
					)
				);
				?>
			</fieldset>
			<details class="more"<?php echo $more_open ? ' open' : ''; ?>>
				<summary><?php echo lk_core_icon( 'chevron-down' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><?php esc_html_e( 'Add an occasion or note (optional)', 'lk' ); ?></summary>
				<div class="form">
					<?php
					lk_core_form_field(
						array(
							'form'    => 'reservation',
							'name'    => 'occasion',
							'label'   => __( 'Occasion', 'lk' ),
							'type'    => 'select',
							'value'   => lk_core_form_value( $state, 'occasion' ),
							'error'   => lk_core_form_error( $state, 'occasion' ),
							'options' => lk_core_reservation_occasions(),
						)
					);
					lk_core_form_field(
						array(
							'form'     => 'reservation',
							'name'     => 'notes',
							'label'    => __( 'Notes', 'lk' ),
							'type'     => 'textarea',
							'optional' => __( '(up to 1,000 characters)', 'lk' ),
							'error'    => lk_core_form_error( $state, 'notes' ),
							'attrs'    => array(
								'maxlength' => 1000,
								'rows'      => 4,
							),
						)
					);
					?>
				</div>
			</details>
			<?php
			lk_core_form_field(
				array(
					'form'     => 'reservation',
					'name'     => 'consent',
					'label'    => lk_core_consent_label( __( "I agree that Lan's Kitchen stores these details to manage my reservation.", 'lk' ) ),
					'type'     => 'checkbox',
					'required' => true,
					'value'    => lk_core_form_value( $state, 'consent' ),
					'error'    => lk_core_form_error( $state, 'consent' ),
				)
			);
			?>
			<button class="btn block" type="submit"><?php esc_html_e( 'Reserve a table', 'lk' ); ?></button>
		</form>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Validate a reservation date and time.
 *
 * @param string $date Y-m-d.
 * @param string $time HH:MM.
 * @return array<string,string> Field => error.
 */
function lk_core_reservation_when_errors( $date, $time ) {
	$errors = array();
	$hours  = lk_core_opening_hours();
	$parsed = lk_core_parse_date( $date );
	$today  = lk_core_today();

	if ( '' === $date ) {
		$errors['date'] = __( 'Please choose a date.', 'lk' );
	} elseif ( ! $parsed ) {
		$errors['date'] = __( 'Please enter the date as YYYY-MM-DD.', 'lk' );
	} elseif ( $date < $today ) {
		$errors['date'] = __( 'That date is in the past. Please choose today or a later date.', 'lk' );
	} elseif ( lk_core_reservation_is_closed_on( $parsed->format( 'l' ) ) ) {
		/* translators: %s: closed day, e.g. Monday. */
		$errors['date'] = sprintf( __( 'We are closed on %ss. Please choose another day.', 'lk' ), $parsed->format( 'l' ) );
	} elseif ( $date > lk_core_reservation_max_date() ) {
		/* translators: %d: number of days. */
		$errors['date'] = sprintf( __( 'Online bookings open %d days ahead. Please choose an earlier date or call us.', 'lk' ), lk_core_reservation_days_ahead() );
	}

	$slots = lk_core_reservation_slots();
	if ( '' === $time ) {
		$errors['time'] = __( 'Please choose a time.', 'lk' );
	} elseif ( ! isset( $slots[ $time ] ) ) {
		$errors['time'] = sprintf(
			/* translators: 1: first slot, 2: last slot. */
			__( 'Please choose a time between %1$s and %2$s.', 'lk' ),
			lk_core_format_time( $hours['opens'] ),
			lk_core_format_time( $hours['last_seating'] )
		);
	} elseif ( ! isset( $errors['date'] ) && $date === $today && $time <= wp_date( 'H:i' ) ) {
		$errors['time'] = __( 'That time has already passed today. Please choose a later time.', 'lk' );
	}

	return $errors;
}

/**
 * Handle a reservation (logged-in or not).
 *
 * @return void
 */
function lk_core_reservation_handle() {
	lk_core_form_guard( 'reservation' );
	lk_core_form_check_content( 'reservation', array( 'name' ), array( 'notes' ) );
	lk_core_form_header_fields( 'reservation', array( 'name', 'email' ) );

	$limits    = lk_core_reservation_party_limits();
	$occasions = lk_core_reservation_occasions();
	$raw_email = trim( lk_core_post_string( 'email' ) );
	$values    = array(
		'date'     => trim( lk_core_post_string( 'date' ) ),
		'time'     => trim( lk_core_post_string( 'time' ) ),
		'party'    => trim( lk_core_post_string( 'party' ) ),
		'name'     => trim( lk_core_post_string( 'name' ) ),
		'phone'    => trim( lk_core_post_string( 'phone' ) ),
		'email'    => $raw_email,
		'occasion' => sanitize_key( lk_core_post_string( 'occasion' ) ),
		'notes'    => trim( lk_core_post_string( 'notes', 'sanitize_textarea_field' ) ),
		'consent'  => '1' === lk_core_post_string( 'consent' ) ? '1' : '',
	);

	$errors = lk_core_reservation_when_errors( $values['date'], $values['time'] );
	$party  = lk_core_post_int( 'party', $limits['min'], $limits['max'] );
	if ( null === $party ) {
		/* translators: 1: smallest party, 2: largest party. */
		$errors['party'] = sprintf( __( 'Party size must be between %1$s and %2$s. For a larger group, please request catering.', 'lk' ), number_format( $limits['min'] ), number_format( $limits['max'] ) );
	}
	$error = lk_core_name_error( $values['name'], lk_core_post_raw( 'name' ) );
	if ( $error ) {
		$errors['name'] = $error;
	}
	$error = lk_core_phone_error( $values['phone'], true );
	if ( $error ) {
		$errors['phone'] = $error;
	}
	$error = lk_core_email_error( $raw_email, lk_core_post_raw( 'email' ) );
	if ( $error ) {
		$errors['email'] = $error;
	}
	if ( ! isset( $occasions[ $values['occasion'] ] ) ) {
		$values['occasion'] = '';
	}
	if ( lk_core_strlen( $values['notes'] ) > 1000 ) {
		$errors['notes'] = __( 'Your note is too long. Please keep it under 1,000 characters.', 'lk' );
	}
	if ( '1' !== $values['consent'] ) {
		$errors['consent'] = __( 'Please agree to the privacy policy so we can store your reservation.', 'lk' );
	}

	if ( $errors ) {
		lk_core_form_fail( 'reservation', $values, $errors );
	}

	lk_core_form_check_rate( 'reservation' );

	$email    = sanitize_email( $raw_email );
	$occasion = '' !== $values['occasion'] ? $occasions[ $values['occasion'] ] : '';
	$id       = lk_core_create_inquiry(
		'reservation',
		/* translators: 1: guest name, 2: date, 3: time. */
		sprintf( __( 'Reservation – %1$s – %2$s %3$s', 'lk' ), $values['name'], $values['date'], $values['time'] ),
		array(
			'name'     => $values['name'],
			'email'    => $email,
			'phone'    => $values['phone'],
			'date'     => $values['date'],
			'time'     => $values['time'],
			'party'    => (int) $party,
			'occasion' => $occasion,
			'notes'    => $values['notes'],
			'consent'  => time(),
			'source'   => lk_core_form_return_url(),
		)
	);
	if ( ! $id ) {
		lk_core_form_fail( 'reservation', $values, array( '_form' => __( 'Sorry, we could not save your reservation. Please call us or try again later.', 'lk' ) ) );
	}
	lk_core_rate_hit();

	$ref = 'LK-' . wp_date( 'Y' ) . $id;
	update_post_meta( $id, 'lk_ref', $ref );
	wp_update_post(
		array(
			'ID'         => $id,
			/* translators: 1: reference, 2: guest name, 3: date, 4: time. */
			'post_title' => sprintf( __( '%1$s – Reservation – %2$s – %3$s %4$s', 'lk' ), $ref, $values['name'], $values['date'], $values['time'] ),
		)
	);

	$day = lk_core_parse_date( $values['date'] );
	lk_core_notify(
		'reservation',
		/* translators: %s: reference. */
		sprintf( __( 'New reservation – %s', 'lk' ), $ref ),
		array(
			__( 'Reference', 'lk' )  => $ref,
			__( 'Name', 'lk' )       => $values['name'],
			__( 'Date', 'lk' )       => $day ? $day->format( 'l, F j, Y' ) : $values['date'],
			__( 'Time', 'lk' )       => lk_core_format_time( $values['time'] ),
			__( 'Party size', 'lk' ) => (string) (int) $party,
			__( 'Phone', 'lk' )      => $values['phone'],
			__( 'Email', 'lk' )      => $email,
			__( 'Occasion', 'lk' )   => $occasion,
			__( 'Notes', 'lk' )      => '' !== $values['notes'] ? "\n" . $values['notes'] . "\n" : '',
			__( 'Admin', 'lk' )      => admin_url( 'post.php?post=' . $id . '&action=edit' ),
		),
		$email
	);

	lk_core_form_redirect( 'reservation', 'sent', lk_core_form_ref_args( $ref ) );
}
