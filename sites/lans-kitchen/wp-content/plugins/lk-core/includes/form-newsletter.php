<?php
/**
 * Newsletter sign-up (PLAN T19, cross-site requirement 2): one-row form (label on top, email + "Subscribe" on one
 * row), printed by lk_core_newsletter_form() from the theme footer (template-parts/newsletter.php) and by the
 * shortcode [lk_newsletter_form context="band"] in the Home band. One lk_inquiry (type newsletter) per address:
 * a repeated address gets the same friendly answer, no second record and no second email.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'lk_core_register_newsletter_shortcode' );
add_action( 'admin_post_nopriv_lk_core_subscribe', 'lk_core_newsletter_handle' );
add_action( 'admin_post_lk_core_subscribe', 'lk_core_newsletter_handle' );

/**
 * Register the shortcode (replaces the T14 placeholder in retired-shortcodes.php).
 *
 * @return void
 */
function lk_core_register_newsletter_shortcode() {
	add_shortcode( 'lk_newsletter_form', 'lk_core_newsletter_shortcode' );
}

/**
 * Shortcode output.
 *
 * @param array|string $atts Attributes (context = band|footer).
 * @return string
 */
function lk_core_newsletter_shortcode( $atts = array() ) {
	$atts = shortcode_atts( array( 'context' => 'band' ), $atts, 'lk_newsletter_form' );
	ob_start();
	lk_core_newsletter_form( (string) $atts['context'] );
	return (string) ob_get_clean();
}

/**
 * Print the sign-up form. Only one per page (Home: band; other pages: footer), so the ids are fixed.
 *
 * @param string $context band|footer (CSS hook only).
 * @return void
 */
function lk_core_newsletter_form( $context = 'footer' ) {
	$context = 'band' === $context ? 'band' : 'footer';
	$state   = lk_core_form_state( 'newsletter' );
	$value   = lk_core_form_value( $state, 'email' );
	$error   = lk_core_form_error( $state, 'email' );

	$described = array( 'lk-nl-note' );
	if ( $error ) {
		array_unshift( $described, 'lk-nl-email-err' );
	}
	?>
	<form class="nl-wrap nl-<?php echo esc_attr( $context ); ?>" id="newsletter" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" novalidate>
		<?php lk_core_form_hidden_fields( 'newsletter' ); ?>
		<label class="nl-label" for="lk-nl-email"><?php esc_html_e( 'Email address', 'lk' ); ?></label>
		<div class="nl-row<?php echo $error ? ' has-error' : ''; ?>">
			<input id="lk-nl-email" type="email" name="email" value="<?php echo esc_attr( $value ); ?>" autocomplete="email" maxlength="100" placeholder="<?php esc_attr_e( 'you@example.com', 'lk' ); ?>" required aria-describedby="<?php echo esc_attr( implode( ' ', $described ) ); ?>"<?php echo $error ? ' aria-invalid="true"' : ''; ?>>
			<button class="btn" type="submit"><?php esc_html_e( 'Subscribe', 'lk' ); ?></button>
		</div>
		<?php if ( $error ) : ?>
			<?php echo lk_core_form_error_html( 'lk-nl-email-err', $error ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in lk_core_form_error_html(). ?>
		<?php endif; ?>
		<p class="nl-note" id="lk-nl-note"><?php esc_html_e( "We'll only use your email to send the newsletter.", 'lk' ); ?></p>
		<?php lk_core_form_status( 'newsletter', $state, __( "You're on the list. Thank you for subscribing!", 'lk' ) ); ?>
	</form>
	<?php
}

/**
 * Existing newsletter inquiry for an email address.
 *
 * @param string $email Lower-case email.
 * @return int Post ID or 0.
 */
function lk_core_find_subscriber( $email ) {
	$ids = get_posts(
		array(
			'post_type'        => 'lk_inquiry',
			'post_status'      => array( 'private', 'publish', 'draft', 'pending', 'trash' ),
			'posts_per_page'   => 1,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one lookup per accepted sign-up (after the rate limit) on the small private type; prevents duplicates.
			'meta_query'       => array(
				'relation' => 'AND',
				array(
					'key'   => 'lk_inquiry_type',
					'value' => 'newsletter',
				),
				array(
					'key'   => 'lk_email',
					'value' => $email,
				),
			),
		)
	);

	return $ids ? (int) $ids[0] : 0;
}

/**
 * Handle a sign-up.
 *
 * @return void
 */
function lk_core_newsletter_handle() {
	lk_core_form_guard( 'newsletter' );
	lk_core_form_header_fields( 'newsletter', array( 'email' ) );

	$raw    = trim( lk_core_post_string( 'email' ) );
	$values = array( 'email' => $raw );
	$error  = lk_core_email_error( $raw, lk_core_post_raw( 'email' ) );
	if ( $error ) {
		lk_core_form_fail( 'newsletter', $values, array( 'email' => $error ) );
	}
	$email = strtolower( sanitize_email( $raw ) );

	// Rate limit first, so a blocked visitor cannot learn which addresses are already on the list.
	lk_core_form_check_rate( 'newsletter' );

	if ( lk_core_find_subscriber( $email ) ) {
		lk_core_form_redirect( 'newsletter', 'sent' );
	}

	$id = lk_core_create_inquiry(
		'newsletter',
		/* translators: %s: email address. */
		sprintf( __( 'Subscriber %s', 'lk' ), $email ),
		array(
			'email'   => $email,
			'consent' => time(),
			'source'  => lk_core_form_return_url(),
		)
	);
	if ( ! $id ) {
		lk_core_form_fail( 'newsletter', $values, array( '_form' => __( 'Sorry, we could not save your sign-up. Please try again later.', 'lk' ) ) );
	}
	lk_core_rate_hit();

	lk_core_notify(
		'newsletter',
		__( 'New subscriber', 'lk' ),
		array(
			__( 'Email', 'lk' ) => $email,
			__( 'Admin', 'lk' ) => admin_url( 'post.php?post=' . $id . '&action=edit' ),
		),
		$email
	);

	lk_core_form_redirect( 'newsletter', 'sent' );
}
