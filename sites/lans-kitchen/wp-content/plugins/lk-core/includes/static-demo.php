<?php
/**
 * Static copy only (Vercel, no PHP): demo forms. Nothing here runs on a normal request.
 *
 * While scripts/static-export.sh exports the site (wpp_is_static_export(), shared mu-plugin), every form printed
 * on the page gets templates in the footer: the success box rendered by lk_core_form_status() exactly as after a
 * real submit (with a demo reference of the same shape "LK-<year><number>"; catering also shows the estimate the
 * visitor saw), the error summary, the field error line and the same checks + messages as the handlers – taken
 * from the shared validators (lk_core_name_error(), lk_core_email_error(), lk_core_phone_error(),
 * lk_core_reservation_when_errors()) where they exist. shared/static-demo/static-demo-forms.js (added to the
 * exported pages only) validates in the browser and shows them – no request is sent, nothing is stored.
 * Search (no results page in the static copy) shows a short notice instead. Docs: docs/static-demo-forms.md.
 *
 * When a handler message changes, change it here too (same msgid, so translations stay shared).
 *
 * @package Lk_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Remember that a form was printed on this page (called from lk_core_form_hidden_fields() while exporting).
 *
 * @param string|null $type Form type to add; null only reads.
 * @return string[] Form types printed so far.
 */
function lk_core_static_demo_mark( $type = null ) {
	static $types = array();

	if ( null !== $type && ! in_array( $type, $types, true ) ) {
		$types[] = $type;
	}

	return $types;
}

/**
 * Captured output of lk_core_form_status() for a given state.
 *
 * @param string $type    Form type.
 * @param string $status  sent|error.
 * @param string $success Success message.
 * @return string HTML.
 */
function lk_core_static_demo_status( $type, $status, $success = '' ) {
	ob_start();
	lk_core_form_status(
		$type,
		array(
			'status'   => $status,
			'values'   => array(),
			'errors'   => array(),
			'ref'      => '',
			'estimate' => 0,
		),
		$success
	);
	return (string) ob_get_clean();
}

/**
 * Checks of each form, in field order: the same rules and messages as the handlers.
 *
 * @param string $type Form type.
 * @return array<string,array> Field name => list of [ rule, …args, message ].
 */
function lk_core_static_demo_rules( $type ) {
	$name    = array(
		array( 'required', lk_core_name_error( '' ) ),
		array( 'length', 2, 80, lk_core_name_error( 'x' ) ),
	);
	$email   = array(
		array( 'required', lk_core_email_error( '' ) ),
		array( 'email', lk_core_email_error( 'x' ) ),
	);
	$phone   = array( 'pattern', '^(?=(?:\\D*\\d){3})[0-9 +\\-().]{7,20}$', lk_core_phone_error( 'x', false ) );
	$consent = __( 'Please agree to the privacy policy so we can prepare your quote.', 'lk' );

	if ( 'newsletter' === $type ) {
		return array( 'email' => $email );
	}

	if ( 'contact' === $type ) {
		return array(
			'name'    => $name,
			'email'   => $email,
			'message' => array(
				array( 'required', __( 'Please write a message.', 'lk' ) ),
				array( 'length', 20, 1000000, __( 'Your message is a little short. Please use at least 20 characters.', 'lk' ) ),
				array( 'length', 0, 2000, __( 'Your message is too long. Please keep it under 2,000 characters.', 'lk' ) ),
			),
			'consent' => array(
				array( 'checked', __( 'Please agree to the privacy policy so we can store your message.', 'lk' ) ),
			),
		);
	}

	if ( 'catering' === $type ) {
		$limits = lk_core_catering_guest_limits();
		return array(
			'guests'     => array(
				/* translators: 1: minimum guests, 2: maximum guests. */
				array( 'int', $limits['min'], $limits['max'], sprintf( __( 'Catering is for %1$s to %2$s guests. For a smaller group, please reserve a table.', 'lk' ), number_format( $limits['min'] ), number_format( $limits['max'] ) ) ),
			),
			'package'    => array(
				array( 'required', __( 'Please choose a package.', 'lk' ) ),
			),
			'event_date' => array(
				array( 'required', __( 'Please choose the date of your event.', 'lk' ) ),
				array( 'date', __( 'Please enter the date as YYYY-MM-DD.', 'lk' ) ),
				array( 'minDate', array( 'days' => 0 ), __( 'That date is in the past. Please choose today or a later date.', 'lk' ) ),
				array( 'maxDate', array( 'years' => 2 ), __( 'We plan events up to two years ahead. Please choose an earlier date.', 'lk' ) ),
			),
			'name'       => $name,
			'email'      => $email,
			'phone'      => array( array( 'optional' ), $phone ),
			'notes'      => array(
				array( 'optional' ),
				array( 'length', 0, 1000, __( 'Your notes are too long. Please keep them under 1,000 characters.', 'lk' ) ),
			),
			'consent'    => array( array( 'checked', $consent ) ),
		);
	}

	// Reservation: date and time messages from lk_core_reservation_when_errors() itself.
	$empty  = lk_core_reservation_when_errors( '', '' );
	$closed = array();
	$days   = array();
	foreach ( lk_core_weekday_numbers() as $day => $number ) {
		if ( lk_core_reservation_is_closed_on( $day ) ) {
			$days[] = $number;
			/* translators: %s: closed day, e.g. Monday. */
			$closed[ (string) $number ] = sprintf( __( 'We are closed on %ss. Please choose another day.', 'lk' ), $day );
		}
	}
	$limits = lk_core_reservation_party_limits();
	$date   = array(
		array( 'required', $empty['date'] ),
		array( 'date', lk_core_reservation_when_errors( 'x', '' )['date'] ),
		array( 'minDate', array( 'days' => 0 ), lk_core_reservation_when_errors( '2000-01-01', '' )['date'] ),
	);
	if ( $days ) {
		$date[] = array( 'weekdayNot', $days, $closed );
	}
	/* translators: %d: number of days. */
	$date[] = array( 'maxDate', array( 'days' => lk_core_reservation_days_ahead() ), sprintf( __( 'Online bookings open %d days ahead. Please choose an earlier date or call us.', 'lk' ), lk_core_reservation_days_ahead() ) );

	return array(
		'date'    => $date,
		'time'    => array(
			array( 'required', $empty['time'] ),
			array( 'timeAfterNow', 'date', __( 'That time has already passed today. Please choose a later time.', 'lk' ) ),
		),
		'party'   => array(
			/* translators: 1: smallest party, 2: largest party. */
			array( 'int', $limits['min'], $limits['max'], sprintf( __( 'Party size must be between %1$s and %2$s. For a larger group, please request catering.', 'lk' ), number_format( $limits['min'] ), number_format( $limits['max'] ) ) ),
		),
		'name'    => $name,
		'phone'   => array( array( 'required', lk_core_phone_error( '', true ) ), $phone ),
		'email'   => $email,
		'notes'   => array(
			array( 'optional' ),
			array( 'length', 0, 1000, __( 'Your note is too long. Please keep it under 1,000 characters.', 'lk' ) ),
		),
		'consent' => array(
			array( 'checked', __( 'Please agree to the privacy policy so we can store your reservation.', 'lk' ) ),
		),
	);
}

/**
 * Footer: demo templates for every form printed on the page.
 *
 * @return void
 */
function lk_core_static_demo_print() {
	$forms = array(
		'contact'     => array( '#lk-contact-form', __( 'Thank you, your message has been sent. We will reply within one business day.', 'lk' ) ),
		'newsletter'  => array( '#newsletter', __( "You're on the list. Thank you for subscribing!", 'lk' ) ),
		// The real handlers sign a reference "LK-<year><record id>"; the demo makes one of the same shape.
		'reservation' => array( '#lk-reservation-form', lk_core_reservation_success_message( '{{ref}}' ) ),
		'catering'    => array( '#lk-catering-form', lk_core_catering_success_message( '{{ref}}', '{{estimate}}' ) ),
	);

	foreach ( lk_core_static_demo_mark() as $type ) {
		if ( ! isset( $forms[ $type ] ) ) {
			continue;
		}
		$form_cfg = lk_core_form_config( $type );
		$config   = array(
			'rules'       => lk_core_static_demo_rules( $type ),
			'wrap'        => '.field',
			'wrapClass'   => 'has-error',
			'describedBy' => 'first',
			'anchor'      => $form_cfg['anchor'],
			'tz'          => wp_timezone_string(),
		);
		if ( 'newsletter' === $type ) {
			$config['fields'] = array(
				'email' => array(
					'wrap'  => '.nl-row',
					'place' => 'after',
				),
			);
		}
		if ( in_array( $type, array( 'reservation', 'catering' ), true ) ) {
			$config['ref'] = 'LK-{Y}{9}{9}{9}';
		}
		if ( 'catering' === $type ) {
			$config['fields'] = array(
				'package' => array(
					'id'         => 'lk-cat-package',
					'describeOn' => 'wrap',
				),
			);
			// The estimate the visitor saw (forms.js keeps it up to date), without the dollar sign.
			$config['vars'] = array(
				'estimate' => array(
					'sel'   => '[data-est-amt]',
					'strip' => '^\\$',
				),
			);
		}

		echo wpp_static_demo_templates( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup escaped by lk_core_form_status() / lk_core_form_error_html(); config escaped inside.
			$forms[ $type ][0],
			array(
				'success' => lk_core_static_demo_status( $type, 'sent', $forms[ $type ][1] ),
				'summary' => lk_core_static_demo_status( $type, 'error' ),
				'error'   => lk_core_form_error_html( '{{id}}', '{{message}}' ),
			),
			$config
		);
	}
}

/**
 * Site settings of the demo script: words and look of the notice for search (no results page in the static copy).
 *
 * @param array $config Settings.
 * @return array
 */
function lk_core_static_demo_site( $config ) {
	return array_merge(
		(array) $config,
		array(
			'strings'   => array(
				'note'    => __( '(Demo – this preview does not send or store data.)', 'lk' ),
				'search'  => __( "Search runs only in the full WordPress version of Lan's Kitchen. Use the menu to find the menu, reservations and catering instead.", 'lk' ),
				'generic' => __( "This feature runs only in the full WordPress version of Lan's Kitchen.", 'lk' ),
				'close'   => __( 'Close message', 'lk' ),
			),
			'noticeTpl' => '<div class="note"><p>{{message}}</p></div>',
		)
	);
}

if ( function_exists( 'wpp_is_static_export' ) && wpp_is_static_export() ) {
	add_action( 'wp_footer', 'lk_core_static_demo_print', 20 );
	add_filter( 'wpp_static_demo_site_config', 'lk_core_static_demo_site' );
}
