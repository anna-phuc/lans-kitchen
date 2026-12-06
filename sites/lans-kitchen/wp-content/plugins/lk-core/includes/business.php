<?php
/**
 * Business facts of Lan's Kitchen (fictional): name, address, phone, opening hours.
 *
 * One source for schema (T12), the hours table, the [lk_*] info shortcodes, the forms and the theme footer.
 * The values are edited in Settings → Lan's Kitchen (includes/settings.php, option lk_site_settings); the defaults
 * are the values the site was built with. The filters below still work on top of the saved values.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Phone in E.164 form for tel: links and JSON-LD, built from the digits of the displayed number (US numbers get +1).
 *
 * @param string $phone Displayed phone number.
 * @return string
 */
function lk_core_phone_e164( $phone ) {
	$digits = (string) preg_replace( '/\D+/', '', $phone );
	if ( str_starts_with( trim( $phone ), '+' ) ) {
		return '+' . $digits;
	}
	if ( 10 === strlen( $digits ) ) {
		return '+1' . $digits;
	}
	return ( 11 === strlen( $digits ) && str_starts_with( $digits, '1' ) ) ? '+' . $digits : $digits;
}

/**
 * Business details (fictional address and phone, PLAN section 7) from Settings → Lan's Kitchen.
 *
 * @return array{name:string,street:string,city:string,region:string,postal:string,country:string,phone:string,phone_e164:string,email:string,price_range:string,cuisine:string,directions:string,map_lat:float,map_lon:float}
 */
function lk_core_business() {
	$set  = lk_core_settings();
	$data = array(
		'name'        => (string) $set['name'],
		'street'      => (string) $set['street'],
		'city'        => (string) $set['city'],
		'region'      => (string) $set['region'],
		'postal'      => (string) $set['postal'],
		'country'     => (string) $set['country'],
		'phone'       => (string) $set['phone'],
		'phone_e164'  => lk_core_phone_e164( (string) $set['phone'] ),
		'email'       => (string) $set['email'],
		'price_range' => (string) $set['price_range'],
		'cuisine'     => (string) $set['cuisine'],
		'directions'  => (string) $set['directions'],
		'map_lat'     => (float) $set['map_lat'],
		'map_lon'     => (float) $set['map_lon'],
	);
	if ( '' === $data['directions'] ) {
		$data['directions'] = 'https://www.openstreetmap.org/search?query=' . rawurlencode( lk_core_address_line( $data ) );
	}

	/**
	 * Filter the business details.
	 *
	 * @param array $data Business details.
	 */
	$filtered = apply_filters( 'lk_core_business', $data );
	return is_array( $filtered ) ? array_merge( $data, $filtered ) : $data;
}

/**
 * One-line address: "123 Demo Street, Westminster, CA 92683".
 *
 * @param array|null $biz Business details (default: current).
 * @return string
 */
function lk_core_address_line( $biz = null ) {
	$biz = is_array( $biz ) ? $biz : lk_core_business();
	return $biz['street'] . ', ' . $biz['city'] . ', ' . $biz['region'] . ' ' . $biz['postal'];
}

/**
 * Opening hours (PLAN section 3: Tue–Sun 11:00–21:00, closed Monday, last table 20:30) from the settings.
 *
 * @return array{days:string[],opens:string,closes:string,last_seating:string,closed_days:string[]}
 */
function lk_core_opening_hours() {
	$set   = lk_core_settings();
	$open  = array_values( array_intersect( array_keys( lk_core_week_days() ), (array) $set['open_days'] ) );
	$hours = array(
		'days'         => $open,
		'opens'        => (string) $set['opens'],
		'closes'       => (string) $set['closes'],
		'last_seating' => (string) $set['last_seating'],
		'closed_days'  => array_values( array_diff( array_keys( lk_core_week_days() ), $open ) ),
	);

	/**
	 * Filter the opening hours.
	 *
	 * @param array $hours Opening hours.
	 */
	$filtered = apply_filters( 'lk_core_opening_hours', $hours );
	return is_array( $filtered ) ? array_merge( $hours, $filtered ) : $hours;
}

/**
 * Format a 24 h "HH:MM" time as "11:00 AM".
 *
 * @param string $time Time in 24 h format.
 * @return string
 */
function lk_core_format_time( $time ) {
	$stamp = strtotime( '2000-01-01 ' . $time );
	return false === $stamp ? $time : gmdate( 'g:i A', $stamp );
}

/**
 * Short time for compact lines: "11 AM", "8:30 PM".
 *
 * @param string $time Time in 24 h format.
 * @return string
 */
function lk_core_format_time_short( $time ) {
	$stamp = strtotime( '2000-01-01 ' . $time );
	if ( false === $stamp ) {
		return $time;
	}
	return gmdate( '00' === gmdate( 'i', $stamp ) ? 'g A' : 'g:i A', $stamp );
}

/**
 * Opening days as words: "Tuesday to Sunday", "every day" or a single day.
 *
 * @param bool $short Three-letter day names joined by an en dash ("Tue–Sun").
 * @return string
 */
function lk_core_days_text( $short = false ) {
	$days = (array) lk_core_opening_hours()['days'];
	if ( ! $days ) {
		return '';
	}
	if ( 7 === count( $days ) ) {
		return $short ? __( 'Daily', 'lk' ) : __( 'every day', 'lk' );
	}
	$first = (string) reset( $days );
	$last  = (string) end( $days );
	if ( $short ) {
		$first = substr( $first, 0, 3 );
		$last  = substr( $last, 0, 3 );
		return $first === $last ? $first : $first . '–' . $last;
	}
	/* translators: 1: first opening day, 2: last opening day. */
	return $first === $last ? $first : sprintf( __( '%1$s to %2$s', 'lk' ), $first, $last );
}

/**
 * Opening-hours sentence used inside pages: "Open Tuesday to Sunday, 11:00 AM to 9:00 PM" (+ ". Closed Monday.").
 *
 * @param bool $with_closed Add the closed days.
 * @return string
 */
function lk_core_hours_text( $with_closed = false ) {
	$hours = lk_core_opening_hours();
	/* translators: 1: opening days, 2: opening time, 3: closing time. */
	$text = sprintf( __( 'Open %1$s, %2$s to %3$s', 'lk' ), lk_core_days_text(), lk_core_format_time( $hours['opens'] ), lk_core_format_time( $hours['closes'] ) );
	if ( $with_closed && $hours['closed_days'] ) {
		/* translators: %s: closed day(s). */
		$text .= '. ' . sprintf( __( 'Closed %s.', 'lk' ), implode( ', ', (array) $hours['closed_days'] ) );
	}
	return $text;
}

/**
 * Compact footer lines: "Tue–Sun 11 AM–9 PM" and "Closed Monday" ('' when open every day).
 *
 * @return array{open:string,closed:string}
 */
function lk_core_hours_summary() {
	$hours = lk_core_opening_hours();
	return array(
		'open'   => lk_core_days_text( true ) . ' ' . lk_core_format_time_short( $hours['opens'] ) . '–' . lk_core_format_time_short( $hours['closes'] ),
		/* translators: %s: closed day(s). */
		'closed' => $hours['closed_days'] ? sprintf( __( 'Closed %s', 'lk' ), implode( ', ', (array) $hours['closed_days'] ) ) : '',
	);
}

/**
 * Footer texts (about, newsletter heading and text, copyright with the current year).
 *
 * @return array{about:string,newsletter_title:string,newsletter_text:string,copyright:string}
 */
function lk_core_footer_texts() {
	$set = lk_core_settings();
	return array(
		'about'            => (string) $set['footer_about'],
		'newsletter_title' => (string) $set['newsletter_title'],
		'newsletter_text'  => (string) $set['newsletter_text'],
		'copyright'        => str_replace( '{year}', wp_date( 'Y' ), (string) $set['copyright'] ),
	);
}

/**
 * Format a price in US dollars with two decimals, e.g. "$14.00".
 *
 * @param float|int|string $amount Amount.
 * @return string
 */
function lk_core_format_price( $amount ) {
	return '$' . number_format( (float) $amount, 2, '.', ',' );
}
