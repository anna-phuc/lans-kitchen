<?php
/**
 * DEFECT-4: reservation form with a fake success message (before state only).
 *
 * Shortcode [lk_legacy_reservation]. The form always says "Thanks, we will confirm shortly", but nothing
 * is stored and the notification mail silently fails (pre_wp_mail returns false), like the old site whose
 * mail settings were broken for months without anyone noticing.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'lk_legacy_reservation', 'lk_legacy_reservation_shortcode' );

/**
 * Render the old reservation form or the fake thank-you message.
 *
 * @return string
 */
function lk_legacy_reservation_shortcode() {
	$submitted = isset( $_POST['lk_legacy_reservation'], $_POST['lk_legacy_nonce'] )
		&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lk_legacy_nonce'] ) ), 'lk_legacy_reservation' );

	if ( $submitted ) {
		lk_legacy_reservation_fake_send();
		// DEFECT-4a: success is shown no matter what happened to the mail.
		return '<p class="lk-legacy-thanks" role="status">' . esc_html__( 'Thanks, we will confirm shortly', 'lk' ) . '</p>';
	}

	$fields = array(
		'lk_name'  => array( __( 'Your name', 'lk' ), 'text' ),
		'lk_email' => array( __( 'Email', 'lk' ), 'email' ),
		'lk_phone' => array( __( 'Phone', 'lk' ), 'tel' ),
		'lk_date'  => array( __( 'Date', 'lk' ), 'text' ),
		'lk_time'  => array( __( 'Time', 'lk' ), 'text' ),
		'lk_party' => array( __( 'How many people', 'lk' ), 'text' ),
	);

	ob_start();
	?>
	<form class="lk-legacy-reservation" method="post" action="">
		<?php foreach ( $fields as $name => $field ) : ?>
			<label for="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $field[0] ); ?></label>
			<input id="<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>" type="<?php echo esc_attr( $field[1] ); ?>">
		<?php endforeach; ?>
		<label for="lk_message"><?php esc_html_e( 'Message', 'lk' ); ?></label>
		<textarea id="lk_message" name="lk_message" rows="3"></textarea>
		<input type="hidden" name="lk_legacy_reservation" value="1">
		<?php wp_nonce_field( 'lk_legacy_reservation', 'lk_legacy_nonce' ); ?>
		<button type="submit"><?php esc_html_e( 'BOOK NOW', 'lk' ); ?></button>
	</form>
	<?php
	return (string) ob_get_clean();
}

/**
 * Try to notify the restaurant. The mail never leaves: the broken transport makes wp_mail() return false,
 * the result is ignored and nothing is saved.
 */
function lk_legacy_reservation_fake_send() {
	// DEFECT-4b: broken mail transport, every message is dropped without an error for the visitor.
	add_filter( 'pre_wp_mail', '__return_false', 1 );
	// DEFECT-4c: the return value is ignored and the booking is not stored anywhere.
	wp_mail(
		get_option( 'admin_email' ),
		__( 'New table booking', 'lk' ),
		__( 'A visitor asked for a table. Details were not included by the old form.', 'lk' )
	);
	remove_filter( 'pre_wp_mail', '__return_false', 1 );
}
