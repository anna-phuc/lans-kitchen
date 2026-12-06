<?php
/**
 * Admin notification for the site forms (PLAN T17, section 8 #13).
 *
 * Every accepted submission sends ONE plain-text email to the WordPress admin email (filter
 * `lk_core_form_recipient`). There is no confirmation email to the visitor: a public form that mails any address
 * a visitor types in can be abused. Locally the mu-plugin / mail catcher keeps the message on the machine
 * (runtime/mail/lans-kitchen/); SMTP is never configured here.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Email the site owner about a new inquiry.
 *
 * @param string $type     Form type (passed to the recipient filter).
 * @param string $subject  Subject without the "[Site name]" prefix.
 * @param array  $lines    Label => value lines of the body (empty values are skipped).
 * @param string $reply_to Visitor email for Reply-To (optional).
 * @return bool Whether wp_mail() accepted the message.
 */
function lk_core_notify( $type, $subject, $lines, $reply_to = '' ) {
	/**
	 * Filter the recipient of form notifications.
	 *
	 * @param string $email Admin email.
	 * @param string $type  Form type.
	 */
	$to = (string) apply_filters( 'lk_core_form_recipient', get_option( 'admin_email' ), $type );
	if ( ! is_email( $to ) ) {
		return false;
	}

	$site    = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$subject = wp_specialchars_decode( sprintf( '[%s] %s', $site, $subject ), ENT_QUOTES );
	// No line breaks in a header.
	$subject = trim( preg_replace( '/[\r\n]+/', ' ', $subject ) );

	$body = '';
	foreach ( $lines as $label => $value ) {
		$value = (string) $value;
		if ( '' === trim( $value ) ) {
			continue;
		}
		$body .= $label . ': ' . $value . "\n";
	}
	$body .= "\n-- \n" . sprintf( /* translators: %s: site URL. */ __( 'Sent by the form on %s', 'lk' ), home_url( '/' ) ) . "\n";

	$headers  = array( 'Content-Type: text/plain; charset=UTF-8' );
	$reply_to = sanitize_email( $reply_to );
	if ( '' !== $reply_to && is_email( $reply_to ) ) {
		$headers[] = 'Reply-To: ' . $reply_to;
	}

	// The default "wordpress@<host>" is invalid on a dot-less host such as localhost: fall back to the admin address.
	$from = static function ( $address ) {
		return is_email( $address ) ? $address : (string) get_option( 'admin_email' );
	};
	$name = static function ( $label ) use ( $site ) {
		return 'WordPress' === $label ? $site : $label;
	};
	add_filter( 'wp_mail_from', $from );
	add_filter( 'wp_mail_from_name', $name );
	$sent = wp_mail( $to, $subject, $body, $headers );
	remove_filter( 'wp_mail_from', $from );
	remove_filter( 'wp_mail_from_name', $name );

	return (bool) $sent;
}
