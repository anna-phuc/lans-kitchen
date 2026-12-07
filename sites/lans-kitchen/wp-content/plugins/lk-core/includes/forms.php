<?php
/**
 * Shared form pipeline (PLAN T17) for the reservation, catering, contact and newsletter forms.
 *
 * Flow: a form posts to admin-post.php (admin_post_nopriv_* and admin_post_*) → lk_core_form_guard() checks the
 * nonce, the honeypot and the signed time stamp (sent in under 3 s = rejected, older than 24 h = expired) → the
 * form handler validates every field on the server → on success one private `lk_inquiry` is stored, the admin is
 * emailed (lk_core_notify(), includes/mail.php) and the rate counter is bumped → Post/Redirect/Get back to the page
 * with `lk_status=sent|error` and the form's #anchor.
 *
 * Lessons from the reference site (RV-201/202/203):
 * - every POST field is read through lk_core_post_string(): arrays (`name[]=x`) and other non-strings become '',
 *   so no TypeError and no "Array to string conversion" warning can reach a sanitizer;
 * - nothing is stored (transient or rate counter) before the nonce, the honeypot and the time trap have passed;
 * - after a failed submission only a few short fields are kept for redisplay (never `message` / `notes`), for
 *   5 minutes, read once; the error codes for the whole form travel in the URL and store nothing;
 * - the rate limit counts a keyed hash of the visitor IP (the raw IP is never stored).
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Per form: admin-post action, page anchor (PRG target) and DOM id prefix.
 *
 * @param string $type reservation|catering|contact|newsletter.
 * @return array{action:string,anchor:string,prefix:string}
 */
function lk_core_form_config( $type ) {
	$forms = array(
		'reservation' => array(
			'action' => 'lk_core_reservation',
			'anchor' => 'reserve',
			'prefix' => 'lk-res',
		),
		'catering'    => array(
			'action' => 'lk_core_catering',
			'anchor' => 'quote',
			'prefix' => 'lk-cat',
		),
		'contact'     => array(
			'action' => 'lk_core_contact',
			'anchor' => 'contact-form',
			'prefix' => 'lk-con',
		),
		'newsletter'  => array(
			'action' => 'lk_core_subscribe',
			'anchor' => 'newsletter',
			'prefix' => 'lk-nl',
		),
	);

	return isset( $forms[ $type ] ) ? $forms[ $type ] : $forms['contact'];
}

/*
 * ------------------------------------------------------------------------------------------------------------
 * Reading input (type-checked first, then sanitized).
 * ------------------------------------------------------------------------------------------------------------
 */

/**
 * One single-value POST field as a sanitized string.
 *
 * Only a string value is accepted. A missing field, an array (`name[]=x`), or a non-string key all give '',
 * so the field fails validation like an empty one instead of reaching the sanitizer.
 *
 * @param mixed    $key      Field name (anything other than a non-empty string gives '').
 * @param callable $sanitize Sanitizer that receives a string (default sanitize_text_field).
 * @return string
 */
function lk_core_post_string( $key, $sanitize = 'sanitize_text_field' ) {
	if ( ! is_string( $key ) || '' === $key ) {
		return '';
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the nonce is checked in lk_core_form_guard(); this only reads.
	if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) {
		return '';
	}
	if ( ! is_callable( $sanitize ) ) {
		$sanitize = 'sanitize_text_field';
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- see above; sanitized by $sanitize.
	$raw = wp_unslash( $_POST[ $key ] );
	// Bound the work done on oversized input; real fields are far shorter (longest: message, 2,000 characters).
	$raw = substr( $raw, 0, 20000 );

	return (string) call_user_func( $sanitize, $raw );
}

/**
 * Whether a POST field was sent with any content (a non-empty string, or any non-string value).
 * Used for the honeypot, so a bot that fills it, even as `lk_website[]=x`, is caught.
 *
 * @param string $key Field name.
 * @return bool
 */
function lk_core_post_filled( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- presence check only, nonce checked first in the guard.
	if ( ! isset( $_POST[ $key ] ) ) {
		return false;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only compared with ''.
	return ! is_string( $_POST[ $key ] ) || '' !== trim( wp_unslash( $_POST[ $key ] ) );
}

/**
 * One GET query arg as a sanitized string ('' when missing or not a string, e.g. `lk_token[]=x`).
 *
 * @param string $key Query arg.
 * @return string
 */
function lk_core_get_string( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only status args, nothing is changed.
	if ( ! isset( $_GET[ $key ] ) || ! is_string( $_GET[ $key ] ) ) {
		return '';
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- see above.
	$value = sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
	return mb_substr( $value, 0, 200 );
}

/**
 * Integer POST field within limits.
 *
 * @param string $key Field name.
 * @param int    $min Minimum.
 * @param int    $max Maximum.
 * @return int|null Null when missing, not a whole number or out of range.
 */
function lk_core_post_int( $key, $min, $max ) {
	$raw = trim( lk_core_post_string( $key ) );
	if ( '' === $raw || ! preg_match( '/^\d{1,6}$/', $raw ) ) {
		return null;
	}
	$num = (int) $raw;

	return ( $num < $min || $num > $max ) ? null : $num;
}

/**
 * Length of a string in characters.
 *
 * @param string $text Text.
 * @return int
 */
function lk_core_strlen( $text ) {
	return function_exists( 'mb_strlen' ) ? mb_strlen( $text ) : strlen( $text );
}

/**
 * Cut a string to a number of characters.
 *
 * @param string $text  Text.
 * @param int    $limit Characters.
 * @return string
 */
function lk_core_cut( $text, $limit ) {
	return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $limit ) : substr( $text, 0, $limit );
}

/**
 * Validate a visitor email: required, valid, unchanged by sanitize_email(). With the value as sent ($sent, from
 * lk_core_post_raw()), a line break or encoded line break, or anything sanitize_email() would change, is also
 * rejected – never cleaned and accepted (anti-bot audit BOT-03).
 *
 * @param string      $raw  Raw (text-sanitized) value.
 * @param string|null $sent Value exactly as sent (null = not checked, e.g. the static demo rules).
 * @return string Error message or ''.
 */
function lk_core_email_error( $raw, $sent = null ) {
	if ( '' === $raw ) {
		return __( 'Please enter your email address.', 'lk' );
	}
	$email = sanitize_email( $raw );
	if ( ! is_email( $email ) || $email !== $raw || ( null !== $sent && ! lk_core_form_email_ok( $sent ) ) ) {
		return __( 'Please enter a valid email address, like name@example.com.', 'lk' );
	}
	return '';
}

/**
 * Validate a visitor name (2–80 characters, one line).
 *
 * @param string      $name Name.
 * @param string|null $sent Value exactly as sent (null = not checked); a line break in it is an error.
 * @return string Error message or ''.
 */
function lk_core_name_error( $name, $sent = null ) {
	$len = lk_core_strlen( $name );
	if ( 0 === $len ) {
		return __( 'Please enter your name.', 'lk' );
	}
	if ( null !== $sent && lk_core_has_line_break( $sent ) ) {
		return __( 'Please enter your name on one line.', 'lk' );
	}
	if ( $len < 2 || $len > 80 ) {
		return __( 'Your name should be between 2 and 80 characters.', 'lk' );
	}
	return '';
}

/**
 * Validate a phone number (7–20 characters: digits, spaces, + - ( ) .).
 *
 * @param string $phone    Phone.
 * @param bool   $required Whether the field is required.
 * @return string Error message or ''.
 */
function lk_core_phone_error( $phone, $required ) {
	if ( '' === $phone ) {
		return $required ? __( 'Please enter a phone number so we can reach you.', 'lk' ) : '';
	}
	if ( ! preg_match( '/^[0-9 +\-().]{7,20}$/', $phone ) || ! preg_match( '/\d{3}/', preg_replace( '/\D/', '', $phone ) ) ) {
		return __( 'Please use 7 to 20 characters: digits, spaces, +, -, dots and brackets.', 'lk' );
	}
	return '';
}

/**
 * Today in the site timezone (Y-m-d).
 *
 * @return string
 */
function lk_core_today() {
	return wp_date( 'Y-m-d' );
}

/**
 * Parse a Y-m-d date strictly in the site timezone.
 *
 * @param string $value Date string.
 * @return DateTimeImmutable|null
 */
function lk_core_parse_date( $value ) {
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
		return null;
	}
	$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $value, wp_timezone() );

	return ( $date && $date->format( 'Y-m-d' ) === $value ) ? $date : null;
}

/*
 * ------------------------------------------------------------------------------------------------------------
 * Rendering helpers.
 * ------------------------------------------------------------------------------------------------------------
 */

/**
 * Query args the forms add to the return URL (stripped before the next redirect).
 *
 * @return string[]
 */
function lk_core_form_query_keys() {
	return array( 'lk_status', 'lk_form', 'lk_token', 'lk_ref', 'lk_est', 'lk_sig', 'lk_err' );
}

/**
 * URL of the page being rendered, built from the path WordPress resolved for this request
 * (home_url( $wp->request ): no Host header, no repeated sub-directory), without the status args.
 *
 * @return string
 */
function lk_core_form_current_url() {
	global $wp;

	$path = ( $wp instanceof WP && '' !== $wp->request ) ? user_trailingslashit( $wp->request ) : '/';

	return remove_query_arg( lk_core_form_query_keys(), home_url( $path ) );
}

/**
 * Keyed signature (16 hex characters) of a string, for the time stamp and the reference on the thank-you message.
 *
 * @param string $context Context label.
 * @param string $data    Data.
 * @return string
 */
function lk_core_form_sig( $context, $data ) {
	return substr( hash_hmac( 'sha256', $context . '|' . $data, wp_salt( 'nonce' ) ), 0, 16 );
}

/**
 * Signed time stamp for the time trap: "<unix time>.<signature>".
 *
 * @return string
 */
function lk_core_form_timestamp() {
	$now = (string) time();
	return $now . '.' . lk_core_form_sig( 'lk_form_ts', $now );
}

/**
 * REST route GET /lk/v1/form-token: a fresh signed time stamp for the time trap (QC-LK-005 / QC r1 BUG-005).
 * Pages are served from the WP Super Cache, so a stamp printed in the HTML would be frozen at cache time; the
 * forms keep the field empty and assets/front.js asks this route for the stamp after the page loads.
 *
 * @return void
 */
function lk_core_form_token_route() {
	register_rest_route(
		'lk/v1',
		'/form-token',
		array(
			'methods'             => 'GET',
			'callback'            => 'lk_core_form_token_rest',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'lk_core_form_token_route' );

/**
 * Callback of GET /lk/v1/form-token: never cached (DONOTCACHEPAGE for WP Super Cache, Cache-Control: no-store for
 * browsers and proxies). The stamp is the only data; it is signed with wp_salt() and expires after 2 hours.
 *
 * @return WP_REST_Response
 */
function lk_core_form_token_rest() {
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WP Super Cache constant.
	}
	$response = new WP_REST_Response( array( 'ts' => lk_core_form_timestamp() ) );
	$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
	$response->header( 'Expires', 'Wed, 11 Jan 1984 05:00:00 GMT' );
	return $response;
}

/**
 * Whether the request being handled came without a time stamp (JavaScript off): set by the guard, stored on the
 * inquiry as "no_js" so the owner can tell these apart.
 *
 * @param bool|null $flag Set the flag (internal use by the guard).
 * @return bool
 */
function lk_core_form_no_js( $flag = null ) {
	static $no_js = false;

	if ( null !== $flag ) {
		$no_js = (bool) $flag;
	}

	return $no_js;
}

/**
 * Print the hidden fields every form needs: action, nonce, return URL, time stamp (filled by JS) and honeypot.
 * The nonce field has no id attribute: two forms on one page (main form + newsletter) must not repeat an id.
 *
 * @param string $type Form type.
 * @return void
 */
function lk_core_form_hidden_fields( $type ) {
	$config = lk_core_form_config( $type );

	printf( '<input type="hidden" name="action" value="%s">', esc_attr( $config['action'] ) );
	printf( '<input type="hidden" name="_lk_nonce" value="%s">', esc_attr( wp_create_nonce( 'lk_core_form_' . $type ) ) );
	printf( '<input type="hidden" name="lk_return" value="%s">', esc_url( lk_core_form_current_url() ) );
	// The static copy has no REST API: leave out the token URL there so the page makes no failing request.
	if ( function_exists( 'wpp_is_static_export' ) && wpp_is_static_export() ) {
		echo '<input type="hidden" name="lk_ts" value="">';
		lk_core_static_demo_mark( $type ); // Demo templates for this form go into the footer (includes/static-demo.php).
	} else {
		printf( '<input type="hidden" name="lk_ts" value="" data-lk-ts="%s">', esc_url( rest_url( 'lk/v1/form-token' ) ) );
	}
	lk_core_front_script();

	// Honeypot: off screen, hidden from screen readers, out of the tab order; tempting for bots.
	printf(
		'<div class="hp" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden"><label for="%1$s-website">%2$s</label><input type="text" id="%1$s-website" name="lk_website" value="" tabindex="-1" autocomplete="off"></div>',
		esc_attr( $config['prefix'] ),
		esc_html__( 'Leave this field empty', 'lk' )
	);
}

/**
 * Whole-form messages that travel as a short code in the URL (nothing is stored for them).
 *
 * @return array<string,string>
 */
function lk_core_form_error_codes() {
	return array(
		'expired' => __( 'Your session has expired. Please send the form again.', 'lk' ),
		'limit'   => __( 'Too many attempts from your connection. Please wait ten minutes and try again.', 'lk' ),
		'busy'    => __( 'The form is very busy right now. Please try again in a few minutes.', 'lk' ),
	);
}

/**
 * State of a form for the current request (after the redirect back from the handler). Display only.
 *
 * @param string $type Form type.
 * @return array{status:string,values:array,errors:array,ref:string,estimate:int}
 */
function lk_core_form_state( $type ) {
	$state = array(
		'status'   => '',
		'values'   => array(),
		'errors'   => array(),
		'ref'      => '',
		'estimate' => 0,
	);

	if ( sanitize_key( lk_core_get_string( 'lk_form' ) ) !== $type ) {
		return $state;
	}
	$status = sanitize_key( lk_core_get_string( 'lk_status' ) );
	if ( ! in_array( $status, array( 'sent', 'error' ), true ) ) {
		return $state;
	}
	$state['status'] = $status;

	if ( 'sent' === $status ) {
		// Only a reference signed by the handler is shown; a hand-made URL gets the generic thank-you.
		$ref = lk_core_get_string( 'lk_ref' );
		$est = lk_core_get_string( 'lk_est' );
		$est = preg_match( '/^\d{1,6}$/', $est ) ? $est : '';
		if ( preg_match( '/^LK-\d{5,12}$/', $ref ) && hash_equals( lk_core_form_sig( 'lk_ref', $ref . '|' . $est ), lk_core_get_string( 'lk_sig' ) ) ) {
			$state['ref']      = $ref;
			$state['estimate'] = (int) $est;
		}
		return $state;
	}

	$codes = lk_core_form_error_codes();
	$code  = sanitize_key( lk_core_get_string( 'lk_err' ) );
	if ( isset( $codes[ $code ] ) ) {
		$state['errors'] = array( '_form' => $codes[ $code ] );
	}

	$token = preg_replace( '/[^A-Za-z0-9]/', '', lk_core_get_string( 'lk_token' ) );
	$saved = '' !== $token ? lk_core_form_take_state( $token ) : false;
	if ( is_array( $saved ) && isset( $saved['type'] ) && $saved['type'] === $type ) {
		$state['values'] = isset( $saved['values'] ) && is_array( $saved['values'] ) ? $saved['values'] : array();
		$state['errors'] = isset( $saved['errors'] ) && is_array( $saved['errors'] ) ? $saved['errors'] : array();
	}

	return $state;
}

/**
 * Read the saved state of a failed submission once: the transient is removed after the first read
 * (kept in memory for the rest of the request, in case the form is rendered twice).
 *
 * @param string $token Token from the URL (letters and digits only).
 * @return array|false
 */
function lk_core_form_take_state( $token ) {
	static $cache = array();

	if ( ! array_key_exists( $token, $cache ) ) {
		$cache[ $token ] = get_transient( 'lk_fs_' . $token );
		if ( false !== $cache[ $token ] ) {
			delete_transient( 'lk_fs_' . $token );
		}
	}

	return $cache[ $token ];
}

/**
 * The live region of a form: success text, or an error summary. Always printed (empty when idle) so screen
 * readers know the region before it changes.
 *
 * @param string $type    Form type.
 * @param array  $state   From lk_core_form_state().
 * @param string $success Success message (plain text; the first sentence is shown in bold).
 * @return void
 */
function lk_core_form_status( $type, $state, $success ) {
	$config = lk_core_form_config( $type );
	$inner  = '';
	$class  = 'lk-status';

	if ( 'sent' === $state['status'] ) {
		$class .= ' alert ok';
		$parts  = preg_split( '/(?<=[.!])\s+/', $success, 2 );
		$inner  = lk_core_icon( 'check' ) . '<p><strong>' . esc_html( $parts[0] ) . '</strong>' . ( isset( $parts[1] ) ? ' ' . esc_html( $parts[1] ) : '' ) . '</p>';
	} elseif ( 'error' === $state['status'] ) {
		$class .= ' alert bad';
		$text   = isset( $state['errors']['_form'] ) ? (string) $state['errors']['_form'] : __( 'Please check the fields marked below and try again.', 'lk' );
		$inner  = lk_core_icon( 'alert-circle' ) . '<p>' . esc_html( $text ) . '</p>';
	}

	printf(
		'<div id="%1$s-status" class="%2$s" role="status" aria-live="polite">%3$s</div>',
		esc_attr( $config['prefix'] ),
		esc_attr( $class ),
		$inner // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_html() and static SVG above.
	);
}

/**
 * Print one labelled field with hint and error (aria-describedby, aria-invalid).
 *
 * @param array $args {
 *     Field settings.
 *
 *     @type string $form     Form type (id prefix).
 *     @type string $name     Field name.
 *     @type string $label    Visible label.
 *     @type string $type     text|email|tel|number|date|select|textarea|checkbox.
 *     @type bool   $required Required.
 *     @type mixed  $value    Current value.
 *     @type string $error    Error message.
 *     @type string $hint     Hint under the field (limited HTML: links).
 *     @type string $optional Text after the label for optional fields, e.g. "(optional)".
 *     @type array  $attrs    Extra attributes (min, max, maxlength, autocomplete, inputmode…).
 *     @type array  $options  Select options value => label.
 *     @type string $class    Extra wrapper class.
 * }
 * @return void
 */
function lk_core_form_field( $args ) {
	$args   = wp_parse_args(
		$args,
		array(
			'form'     => '',
			'name'     => '',
			'label'    => '',
			'type'     => 'text',
			'required' => false,
			'value'    => '',
			'error'    => '',
			'hint'     => '',
			'optional' => '',
			'attrs'    => array(),
			'options'  => array(),
			'class'    => '',
		)
	);
	$config = lk_core_form_config( $args['form'] );
	$id     = $config['prefix'] . '-' . str_replace( '_', '-', $args['name'] );
	$allow  = array(
		'a' => array( 'href' => true ),
	);

	// Themed select / date picker on desktop (progressive enhancement, see lk_core_register_form_controls()).
	if ( in_array( $args['type'], array( 'select', 'date' ), true ) ) {
		lk_core_form_controls_enqueue();
	}

	$described = array();
	if ( $args['error'] ) {
		$described[] = $id . '-err';
	}
	if ( $args['hint'] ) {
		$described[] = $id . '-hint';
	}

	$attrs = (array) $args['attrs'];
	if ( $args['required'] ) {
		$attrs['required'] = true;
	}
	if ( $args['error'] ) {
		$attrs['aria-invalid'] = 'true';
	}
	if ( $described ) {
		$attrs['aria-describedby'] = implode( ' ', $described );
	}
	$attr_html = '';
	foreach ( $attrs as $key => $val ) {
		$attr_html .= true === $val ? ' ' . esc_attr( $key ) : sprintf( ' %s="%s"', esc_attr( $key ), esc_attr( (string) $val ) );
	}

	$req = $args['required']
		? ' <span class="req" aria-hidden="true">*</span><span class="screen-reader-text"> ' . esc_html__( '(required)', 'lk' ) . '</span>'
		: ( $args['optional'] ? ' <span class="opt">' . esc_html( $args['optional'] ) . '</span>' : '' );

	$wrap = trim( 'field ' . ( 'checkbox' === $args['type'] ? 'field-check ' : '' ) . ( $args['error'] ? 'has-error ' : '' ) . $args['class'] );
	echo '<div class="' . esc_attr( $wrap ) . '">';

	if ( 'checkbox' === $args['type'] ) {
		printf(
			'<label class="check" for="%1$s"><input type="checkbox" id="%1$s" name="%2$s" value="1"%3$s%4$s><span>%5$s%6$s</span></label>',
			esc_attr( $id ),
			esc_attr( $args['name'] ),
			checked( ! empty( $args['value'] ), true, false ),
			$attr_html, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr() above.
			wp_kses( $args['label'], $allow ),
			$req // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup with esc_html().
		);
	} else {
		printf( '<label for="%1$s">%2$s%3$s</label>', esc_attr( $id ), esc_html( $args['label'] ), $req ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $req is static markup.

		if ( 'textarea' === $args['type'] ) {
			printf( '<textarea id="%1$s" name="%2$s"%3$s>%4$s</textarea>', esc_attr( $id ), esc_attr( $args['name'] ), $attr_html, esc_textarea( (string) $args['value'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		} elseif ( 'select' === $args['type'] ) {
			printf( '<select id="%1$s" name="%2$s"%3$s>', esc_attr( $id ), esc_attr( $args['name'] ), $attr_html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			foreach ( (array) $args['options'] as $val => $label ) {
				printf( '<option value="%s"%s>%s</option>', esc_attr( (string) $val ), selected( (string) $args['value'], (string) $val, false ), esc_html( $label ) );
			}
			echo '</select>';
		} else {
			printf(
				'<input type="%1$s" id="%2$s" name="%3$s" value="%4$s"%5$s>',
				esc_attr( $args['type'] ),
				esc_attr( $id ),
				esc_attr( $args['name'] ),
				esc_attr( (string) $args['value'] ),
				$attr_html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			);
		}
	}

	if ( $args['hint'] ) {
		printf( '<span class="hint" id="%s">%s</span>', esc_attr( $id . '-hint' ), wp_kses( $args['hint'], $allow ) );
	}
	if ( $args['error'] ) {
		echo lk_core_form_error_html( $id . '-err', $args['error'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in lk_core_form_error_html().
	}
	echo '</div>';
}

/**
 * Error line under a field or group (also the template of the static demo, includes/static-demo.php).
 *
 * @param string $id      Element id (field id + "-err").
 * @param string $message Error message (plain text).
 * @return string HTML.
 */
function lk_core_form_error_html( $id, $message ) {
	return sprintf( '<p class="err" id="%s">%s<span>%s</span></p>', esc_attr( $id ), lk_core_icon( 'alert-circle' ), esc_html( $message ) );
}

/**
 * Consent label with a link to the privacy policy (limited HTML).
 *
 * @param string $text Sentence before the link.
 * @return string
 */
function lk_core_consent_label( $text ) {
	$privacy = get_privacy_policy_url();
	if ( ! $privacy ) {
		$page    = get_page_by_path( 'privacy-policy' );
		$privacy = ( $page && 'publish' === $page->post_status ) ? get_permalink( $page ) : '';
	}
	if ( ! $privacy ) {
		return esc_html( $text );
	}

	return esc_html( $text ) . ' <a href="' . esc_url( $privacy ) . '">' . esc_html__( 'Privacy Policy', 'lk' ) . '</a>';
}

/**
 * Small helpers for the form templates: value and error of a field from the state.
 *
 * @param array  $state    Form state.
 * @param string $key      Field.
 * @param string $fallback Default value.
 * @return string
 */
function lk_core_form_value( $state, $key, $fallback = '' ) {
	if ( 'error' === $state['status'] && isset( $state['values'][ $key ] ) && is_scalar( $state['values'][ $key ] ) ) {
		return (string) $state['values'][ $key ];
	}
	return $fallback;
}

/**
 * Error message of a field from the state.
 *
 * @param array  $state Form state.
 * @param string $key   Field.
 * @return string
 */
function lk_core_form_error( $state, $key ) {
	return isset( $state['errors'][ $key ] ) && is_string( $state['errors'][ $key ] ) ? $state['errors'][ $key ] : '';
}

/*
 * ------------------------------------------------------------------------------------------------------------
 * Submission helpers.
 * ------------------------------------------------------------------------------------------------------------
 */

/**
 * Safe page to come back to (same site only).
 *
 * @return string
 */
function lk_core_form_return_url() {
	$url = esc_url_raw( lk_core_post_string( 'lk_return', 'trim' ) );
	$url = '' !== $url ? wp_validate_redirect( $url, home_url( '/' ) ) : '';
	$url = '' !== $url ? $url : home_url( '/' );

	return remove_query_arg( lk_core_form_query_keys(), $url );
}

/**
 * Redirect (303, Post/Redirect/Get) back to the form's anchor and stop.
 *
 * @param string $type   Form type.
 * @param string $status sent|error.
 * @param array  $extra  Extra query args.
 * @return never
 */
function lk_core_form_redirect( $type, $status, $extra = array() ) {
	$config = lk_core_form_config( $type );
	$url    = add_query_arg(
		array_merge(
			array(
				'lk_status' => $status,
				'lk_form'   => $type,
			),
			$extra
		),
		lk_core_form_return_url()
	);

	wp_safe_redirect( $url . '#' . $config['anchor'], 303 );
	exit;
}

/**
 * Most characters kept per field when a failed submission is saved for redisplay. Only short fields:
 * the free-text fields `message` and `notes` are never stored (PLAN T17). Unknown keys are dropped.
 *
 * @return array<string,int>
 */
function lk_core_form_value_limits() {
	return array(
		'name'       => 80,
		'email'      => 100,
		'phone'      => 20,
		'date'       => 10,
		'time'       => 5,
		'party'      => 2,
		'occasion'   => 20,
		'guests'     => 3,
		'package'    => 12,
		'event_date' => 10,
		'topic'      => 20,
		'consent'    => 1,
	);
}

/**
 * Whether the request passed the nonce, the honeypot and the time trap (set by lk_core_form_guard()).
 * Nothing is ever stored for a request that did not.
 *
 * @param bool|null $passed Set the flag (internal use by the guard).
 * @return bool
 */
function lk_core_form_trusted( $passed = null ) {
	static $trusted = false;

	if ( null !== $passed ) {
		$trusted = (bool) $passed;
	}

	return $trusted;
}

/**
 * Redirect with status=error and a whole-form message code; nothing is stored.
 *
 * @param string $type Form type.
 * @param string $code Key of lk_core_form_error_codes().
 * @return never
 */
function lk_core_form_fail_code( $type, $code ) {
	lk_core_form_redirect( $type, 'error', array( 'lk_err' => $code ) );
}

/**
 * A trusted submission with errors: keep a few short values and the errors for 5 minutes (read once),
 * then redirect with status=error. Above the per-visitor or site-wide limit only a code is sent.
 *
 * @param string $type   Form type.
 * @param array  $values Entered (sanitized) values.
 * @param array  $errors Field => message ('_form' for a message about the whole form).
 * @return never
 */
function lk_core_form_fail( $type, $values, $errors ) {
	if ( ! lk_core_form_trusted() ) {
		lk_core_form_fail_code( $type, 'expired' );
	}

	$blocked = lk_core_form_state_blocked();
	if ( '' !== $blocked ) {
		lk_core_form_fail_code( $type, $blocked );
	}

	$limits = lk_core_form_value_limits();
	$kept   = array();
	foreach ( (array) $values as $key => $value ) {
		if ( isset( $limits[ $key ] ) && is_scalar( $value ) ) {
			$kept[ $key ] = lk_core_cut( (string) $value, $limits[ $key ] );
		}
	}
	$clean = array();
	foreach ( (array) $errors as $field => $message ) {
		$clean[ sanitize_key( (string) $field ) ] = lk_core_cut( (string) $message, 200 );
	}

	$token = wp_generate_password( 20, false, false );
	set_transient(
		'lk_fs_' . $token,
		array(
			'type'   => $type,
			'values' => $kept,
			'errors' => $clean,
		),
		5 * MINUTE_IN_SECONDS
	);

	lk_core_form_redirect( $type, 'error', array( 'lk_token' => $token ) );
}

/**
 * Visitor IP used by the limits: REMOTE_ADDR only (forwarded headers can be forged). Behind a trusted proxy,
 * return the real client IP through the `lk_core_form_client_ip` filter. Invalid values give ''.
 *
 * @return string
 */
function lk_core_client_ip() {
	$remote = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

	/**
	 * Filter the visitor IP used for the form rate limit.
	 *
	 * @param string $remote REMOTE_ADDR.
	 */
	$ip = apply_filters( 'lk_core_form_client_ip', $remote );

	return is_string( $ip ) && filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
}

/**
 * Part of the IP the limits count: an IPv4 address, or the /64 network of an IPv6 address.
 *
 * @param string $ip Valid IP or ''.
 * @return string
 */
function lk_core_client_network( $ip ) {
	if ( '' === $ip || ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
		return $ip;
	}
	$packed = inet_pton( $ip );
	if ( false === $packed || 16 !== strlen( $packed ) ) {
		return $ip;
	}
	if ( str_repeat( "\0", 10 ) . "\xff\xff" === substr( $packed, 0, 12 ) ) {
		return (string) inet_ntop( substr( $packed, 12 ) );
	}

	return inet_ntop( substr( $packed, 0, 8 ) . str_repeat( "\0", 8 ) ) . '/64';
}

/**
 * Transient name of a limit bucket (keyed hash of the visitor network; the raw IP is never stored).
 *
 * @param string $bucket sent|fail|site.
 * @return string
 */
function lk_core_rate_key( $bucket = 'sent' ) {
	if ( 'site' === $bucket ) {
		return 'lk_core_states_site';
	}
	$prefix = 'fail' === $bucket ? 'lk_fl_' : 'lk_rl_';

	return $prefix . substr( hash_hmac( 'sha256', lk_core_client_network( lk_core_client_ip() ), wp_salt( 'nonce' ) ), 0, 32 );
}

/**
 * Whether this visitor reached the limit of a bucket in the 10-minute window.
 *
 * @param string   $bucket sent|fail|site.
 * @param int|null $max    Limit (null = accepted submissions, filter `lk_core_form_rate_limit`, default 5).
 * @return bool
 */
function lk_core_rate_limited( $bucket = 'sent', $max = null ) {
	$max  = null === $max ? (int) apply_filters( 'lk_core_form_rate_limit', 5 ) : (int) $max;
	$data = get_transient( lk_core_rate_key( $bucket ) );

	return is_array( $data ) && isset( $data['count'] ) && (int) $data['count'] >= $max;
}

/**
 * Count one event in a bucket (fixed 10-minute window).
 *
 * @param string $bucket sent|fail|site.
 * @return void
 */
function lk_core_rate_hit( $bucket = 'sent' ) {
	$key    = lk_core_rate_key( $bucket );
	$window = 10 * MINUTE_IN_SECONDS;
	$data   = get_transient( $key );
	$now    = time();

	if ( ! is_array( $data ) || ! isset( $data['count'], $data['start'] ) || $now - (int) $data['start'] >= $window ) {
		$data = array(
			'count' => 0,
			'start' => $now,
		);
	}
	++$data['count'];

	set_transient( $key, $data, max( 1, $window - ( $now - (int) $data['start'] ) ) );
}

/**
 * Whether one more failed-submission state may be stored (per visitor 60 and site-wide 500 per 10 minutes).
 *
 * @return string '' when allowed, otherwise the message code.
 */
function lk_core_form_state_blocked() {
	if ( lk_core_rate_limited( 'fail', (int) apply_filters( 'lk_core_form_fail_limit', 60 ) ) ) {
		return 'limit';
	}
	if ( lk_core_rate_limited( 'site', (int) apply_filters( 'lk_core_form_state_site_limit', 500 ) ) ) {
		return 'busy';
	}
	lk_core_rate_hit( 'fail' );
	lk_core_rate_hit( 'site' );

	return '';
}

/**
 * Checks shared by every handler; stops with a redirect when the request must not go further.
 *
 * Bot-looking requests are blocked silently and noted in the block log (includes/form-bot-guard.php, anti-bot
 * audit 2026-12-07):
 * - bad or expired nonce, or a time stamp older than 2 hours → "expired", nothing stored;
 * - honeypot filled → silent block (generic thank-you);
 * - time-stamp field missing from the request (BOT-04) → silent block: every form prints the field, empty, so only a
 *   hand-made request leaves it out (a browser without JavaScript still sends it, empty);
 * - forged time stamp → silent block;
 * - sent less than 3 seconds after the stamp was issued (GET /lk/v1/form-token, called when the page loads, so the
 *   check also works on pages served from the WP Super Cache) → silent block (BOT-05: the threshold is not revealed);
 * - empty stamp (JavaScript off, or the token request failed) → accepted like the An Khang Dental reference: honeypot,
 *   the stricter content check (no link at all, lk_core_form_check_content()) and the rate limit apply, and the
 *   inquiry is flagged "no_js".
 * Only after these checks pass is the request trusted (lk_core_form_fail() may then keep values).
 *
 * @param string $type Form type.
 * @return void
 */
function lk_core_form_guard( $type ) {
	lk_core_form_trusted( false );
	lk_core_form_no_js( false );

	if ( ! wp_verify_nonce( lk_core_post_string( '_lk_nonce' ), 'lk_core_form_' . $type ) ) {
		lk_core_form_log_block( $type, 'nonce' );
		lk_core_form_fail_code( $type, 'expired' );
	}

	if ( lk_core_post_filled( 'lk_website' ) ) {
		lk_core_form_block( $type, 'honeypot' );
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked above; presence/type check only.
	if ( ! isset( $_POST['lk_ts'] ) ) {
		lk_core_form_block( $type, 'stamp-missing' );
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- see above.
	if ( ! is_string( $_POST['lk_ts'] ) ) {
		lk_core_form_block( $type, 'stamp' );
	}

	// Empty stamp = JavaScript off (front.js fills it). A real visitor must not be blocked: accept, rely on the
	// honeypot above, the no-link content check and the rate limit of the handler, and flag the inquiry "no_js".
	$stamp = lk_core_post_string( 'lk_ts' );
	lk_core_form_no_js( '' === $stamp );
	if ( '' !== $stamp ) {
		$parts = explode( '.', $stamp, 2 );
		$time  = preg_match( '/^\d{1,12}$/', $parts[0] ) ? (int) $parts[0] : 0;
		$sig   = isset( $parts[1] ) ? $parts[1] : '';
		if ( ! $time || ! hash_equals( lk_core_form_sig( 'lk_form_ts', (string) $time ), $sig ) ) {
			lk_core_form_block( $type, 'stamp' );
		}
		$age = time() - $time;
		if ( $age > (int) apply_filters( 'lk_core_form_stamp_ttl', 2 * HOUR_IN_SECONDS ) ) {
			lk_core_form_log_block( $type, 'expired' );
			lk_core_form_fail_code( $type, 'expired' );
		}
		if ( $age < 3 ) {
			lk_core_form_block( $type, 'too-fast' );
		}
	}

	lk_core_form_trusted( true );
}

/**
 * Stop with an error when the visitor reached the accepted-submission limit (logged as "rate").
 *
 * @param string $type Form type.
 * @return void
 */
function lk_core_form_check_rate( $type ) {
	if ( lk_core_rate_limited() ) {
		lk_core_form_log_block( $type, 'rate' );
		lk_core_form_fail_code( $type, 'limit' );
	}
}

/**
 * Signed query args for the thank-you message (reference and optional estimate).
 *
 * @param string $ref      Reference, e.g. LK-2026123.
 * @param int    $estimate Estimate in USD (0 = none).
 * @return array
 */
function lk_core_form_ref_args( $ref, $estimate = 0 ) {
	$est  = $estimate > 0 ? (string) (int) $estimate : '';
	$args = array(
		'lk_ref' => $ref,
		'lk_sig' => lk_core_form_sig( 'lk_ref', $ref . '|' . $est ),
	);
	if ( '' !== $est ) {
		$args['lk_est'] = $est;
	}
	return $args;
}

/**
 * Front-end form styles: registered always, enqueued on pages whose content holds a form shortcode
 * (the newsletter row is styled by the theme, so it does not need this file).
 *
 * @return void
 */
function lk_core_form_assets() {
	$css = LK_CORE_DIR . 'assets/forms.css';
	$js  = LK_CORE_DIR . 'assets/forms.js';
	wp_register_style( 'lk-core-forms', LK_CORE_URL . 'assets/forms.css', array(), LK_CORE_VERSION . '.' . ( is_readable( $css ) ? (string) filemtime( $css ) : '0' ) );
	wp_register_script(
		'lk-core-forms',
		LK_CORE_URL . 'assets/forms.js',
		array(),
		LK_CORE_VERSION . '.' . ( is_readable( $js ) ? (string) filemtime( $js ) : '0' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	if ( lk_core_page_has_form() ) {
		wp_enqueue_style( 'lk-core-forms' );
	}

	lk_core_register_form_controls();
}
add_action( 'wp_enqueue_scripts', 'lk_core_form_assets', 30 );

/*
 * ------------------------------------------------------------------------------------------------------------
 * Themed select + date picker (assets/form-controls.js + assets/form-controls.css, port of the An Khang Dental
 * reference, docs/form-controls-ux.md in the project root). Desktop with a fine pointer only; phones and tablets keep
 * the native pickers (kept light by forms.css). Without JavaScript the native fields work as before and the server
 * validates everything.
 * ------------------------------------------------------------------------------------------------------------
 */

/**
 * Register the form-controls stylesheet and script. The stylesheet goes into <head> on pages known to hold a form
 * shortcode (every LK form with a select or a date field: reservation, catering, contact); the script and,
 * anywhere else, the stylesheet are enqueued by lk_core_form_field() when such a field is printed.
 *
 * @return void
 */
function lk_core_register_form_controls() {
	$css = LK_CORE_DIR . 'assets/form-controls.css';
	$js  = LK_CORE_DIR . 'assets/form-controls.js';

	wp_register_style(
		'lk-core-form-controls',
		LK_CORE_URL . 'assets/form-controls.css',
		array( 'lk-core-forms' ),
		LK_CORE_VERSION . '.' . ( is_readable( $css ) ? (string) filemtime( $css ) : '0' )
	);

	wp_register_script(
		'lk-core-form-controls',
		LK_CORE_URL . 'assets/form-controls.js',
		array(),
		LK_CORE_VERSION . '.' . ( is_readable( $js ) ? (string) filemtime( $js ) : '0' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_add_inline_script( 'lk-core-form-controls', 'window.lkFormControls = ' . wp_json_encode( lk_core_form_controls_config() ) . ';', 'before' );

	/**
	 * Whether to load the form-controls stylesheet in <head> on this page.
	 *
	 * @param bool $load Default: the page holds the reservation, catering or contact form.
	 */
	if ( apply_filters( 'lk_core_enqueue_form_controls', lk_core_page_has_form() ) ) {
		wp_enqueue_style( 'lk-core-form-controls' );
	}
}

/**
 * Settings and strings for form-controls.js (window.lkFormControls).
 *
 * @return array
 */
function lk_core_form_controls_config() {
	$config = array(
		// Typed / shown date: month, day, year with "/" (en_US); the submitted value is always YYYY-MM-DD.
		'dateOrder'     => 'mdy',
		'dateSeparator' => '/',
		'weekStart'     => (int) get_option( 'start_of_week', 0 ),
		// Popups stay inside <main> (axe "region"); <main> does not clip (no overflow:hidden / transform).
		'popupHost'     => 'main',
		'i18n'          => array(
			'placeholder' => _x( 'MM/DD/YYYY', 'date field placeholder, same order as the typed date', 'lk' ),
			'format'      => __( 'Type the date as MM/DD/YYYY, or use the calendar button.', 'lk' ),
			'choose'      => __( 'Choose date', 'lk' ),
			/* translators: %s: selected date such as "Tuesday, December 15, 2026". */
			'change'      => __( 'Change date, %s', 'lk' ),
			'dialog'      => __( 'Choose date', 'lk' ),
			'prevMonth'   => __( 'Previous month', 'lk' ),
			'nextMonth'   => __( 'Next month', 'lk' ),
			'today'       => __( 'Today', 'lk' ),
			'clear'       => __( 'Clear', 'lk' ),
		),
	);

	/**
	 * Filter the form-controls settings (date order mdy|dmy|ymd, separator, week start, strings).
	 *
	 * @param array $config Settings.
	 */
	return (array) apply_filters( 'lk_core_form_controls_config', $config );
}

/**
 * Enqueue the form controls (called for every select / date field printed by lk_core_form_field()).
 *
 * @return void
 */
function lk_core_form_controls_enqueue() {
	if ( wp_style_is( 'lk-core-form-controls', 'registered' ) && ! wp_style_is( 'lk-core-form-controls', 'enqueued' ) ) {
		wp_enqueue_style( 'lk-core-form-controls' );
	}
	if ( wp_script_is( 'lk-core-form-controls', 'registered' ) && ! wp_script_is( 'lk-core-form-controls', 'enqueued' ) ) {
		wp_enqueue_script( 'lk-core-form-controls' );
	}
}

/**
 * Weekday numbers as used by JavaScript (Date.getDay(): 0 = Sunday … 6 = Saturday), keyed by the English day
 * names of lk_core_week_days() / lk_core_opening_hours().
 *
 * @return array<string,int>
 */
function lk_core_weekday_numbers() {
	return array(
		'Sunday'    => 0,
		'Monday'    => 1,
		'Tuesday'   => 2,
		'Wednesday' => 3,
		'Thursday'  => 4,
		'Friday'    => 5,
		'Saturday'  => 6,
	);
}

/**
 * Enqueue assets/front.js (time-trap stamp of every form, "Load interactive map" button of [lk_map]). Called while
 * a form or the map is printed, so the script goes to the footer only on pages that need it. Deferred, no library.
 *
 * @return void
 */
function lk_core_front_script() {
	$js = LK_CORE_DIR . 'assets/front.js';
	wp_enqueue_script(
		'lk-core-front',
		LK_CORE_URL . 'assets/front.js',
		array(),
		LK_CORE_VERSION . '.' . ( is_readable( $js ) ? (string) filemtime( $js ) : '0' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}

/**
 * Whether the current singular page holds one of the form shortcodes (post content or Elementor data).
 *
 * @return bool
 */
function lk_core_page_has_form() {
	if ( ! is_singular() ) {
		return false;
	}
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) {
		return false;
	}
	$haystack = $post->post_content . (string) get_post_meta( $post->ID, '_elementor_data', true );
	foreach ( array( 'lk_reservation_form', 'lk_catering_form', 'lk_contact_form' ) as $tag ) {
		if ( false !== strpos( $haystack, '[' . $tag ) ) {
			return true;
		}
	}
	return false;
}
