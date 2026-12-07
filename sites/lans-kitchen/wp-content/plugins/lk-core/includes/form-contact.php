<?php
/**
 * Contact form (PLAN T18c, cross-site requirement 1): shortcode [lk_contact_form] on /contact/ + admin-post handler.
 * Name*, Email*, Topic, Message* (20–2,000), Consent*. Stored as a private lk_inquiry, the admin is emailed.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'lk_core_register_contact_shortcode' );
add_action( 'admin_post_nopriv_lk_core_contact', 'lk_core_contact_handle' );
add_action( 'admin_post_lk_core_contact', 'lk_core_contact_handle' );

/**
 * Register the shortcode.
 *
 * @return void
 */
function lk_core_register_contact_shortcode() {
	add_shortcode( 'lk_contact_form', 'lk_core_contact_shortcode' );
}

/**
 * Topic choices.
 *
 * @return array<string,string>
 */
function lk_core_contact_topics() {
	return array(
		'general'   => __( 'General question', 'lk' ),
		'allergies' => __( 'Allergies and diets', 'lk' ),
		'event'     => __( 'Private event', 'lk' ),
		'feedback'  => __( 'Feedback', 'lk' ),
	);
}

/**
 * Shortcode output: the form card with id="contact-form".
 *
 * @return string
 */
function lk_core_contact_shortcode() {
	$state = lk_core_form_state( 'contact' );

	ob_start();
	?>
	<div class="form-card" id="contact-form">
		<h2><?php esc_html_e( 'Send a message', 'lk' ); ?></h2>
		<?php lk_core_form_status( 'contact', $state, __( 'Thank you, your message has been sent. We will reply within one business day.', 'lk' ) ); ?>
		<form class="form" id="lk-contact-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" novalidate>
			<?php lk_core_form_hidden_fields( 'contact' ); ?>
			<p class="form-note"><?php esc_html_e( 'Fields marked * are required.', 'lk' ); ?></p>
			<div class="row2">
				<?php
				lk_core_form_field(
					array(
						'form'     => 'contact',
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
						'form'     => 'contact',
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
			</div>
			<?php
			lk_core_form_field(
				array(
					'form'    => 'contact',
					'name'    => 'topic',
					'label'   => __( 'Topic', 'lk' ),
					'type'    => 'select',
					'value'   => lk_core_form_value( $state, 'topic', 'general' ),
					'error'   => lk_core_form_error( $state, 'topic' ),
					'options' => lk_core_contact_topics(),
				)
			);
			lk_core_form_field(
				array(
					'form'     => 'contact',
					'name'     => 'message',
					'label'    => __( 'Message', 'lk' ),
					'type'     => 'textarea',
					'required' => true,
					'error'    => lk_core_form_error( $state, 'message' ),
					'hint'     => esc_html__( '20 to 2,000 characters.', 'lk' ),
					'attrs'    => array(
						'minlength' => 20,
						'maxlength' => 2000,
						'rows'      => 6,
					),
				)
			);
			lk_core_form_field(
				array(
					'form'     => 'contact',
					'name'     => 'consent',
					'label'    => lk_core_consent_label( __( "I agree that Lan's Kitchen stores my message to reply to me.", 'lk' ) ),
					'type'     => 'checkbox',
					'required' => true,
					'value'    => lk_core_form_value( $state, 'consent' ),
					'error'    => lk_core_form_error( $state, 'consent' ),
				)
			);
			?>
			<button class="btn block" type="submit"><?php esc_html_e( 'Send message', 'lk' ); ?></button>
		</form>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Handle a contact message.
 *
 * @return void
 */
function lk_core_contact_handle() {
	lk_core_form_guard( 'contact' );
	lk_core_form_check_content( 'contact', array( 'name' ), array( 'message' ) );
	lk_core_form_header_fields( 'contact', array( 'name', 'email' ) );

	$topics    = lk_core_contact_topics();
	$raw_email = trim( lk_core_post_string( 'email' ) );
	$values    = array(
		'name'    => trim( lk_core_post_string( 'name' ) ),
		'email'   => $raw_email,
		'topic'   => sanitize_key( lk_core_post_string( 'topic' ) ),
		'message' => trim( lk_core_post_string( 'message', 'sanitize_textarea_field' ) ),
		'consent' => '1' === lk_core_post_string( 'consent' ) ? '1' : '',
	);

	$errors = array();
	$error  = lk_core_name_error( $values['name'], lk_core_post_raw( 'name' ) );
	if ( $error ) {
		$errors['name'] = $error;
	}
	$error = lk_core_email_error( $raw_email, lk_core_post_raw( 'email' ) );
	if ( $error ) {
		$errors['email'] = $error;
	}
	if ( ! isset( $topics[ $values['topic'] ] ) ) {
		$values['topic'] = 'general';
	}
	$len = lk_core_strlen( $values['message'] );
	if ( 0 === $len ) {
		$errors['message'] = __( 'Please write a message.', 'lk' );
	} elseif ( $len < 20 ) {
		$errors['message'] = __( 'Your message is a little short. Please use at least 20 characters.', 'lk' );
	} elseif ( $len > 2000 ) {
		$errors['message'] = __( 'Your message is too long. Please keep it under 2,000 characters.', 'lk' );
	}
	if ( '1' !== $values['consent'] ) {
		$errors['consent'] = __( 'Please agree to the privacy policy so we can store your message.', 'lk' );
	}

	if ( $errors ) {
		lk_core_form_fail( 'contact', $values, $errors );
	}

	lk_core_form_check_rate( 'contact' );

	$email = sanitize_email( $raw_email );
	$id    = lk_core_create_inquiry(
		'contact',
		/* translators: %s: sender name. */
		sprintf( __( 'Message from %s', 'lk' ), $values['name'] ),
		array(
			'name'    => $values['name'],
			'email'   => $email,
			'topic'   => $topics[ $values['topic'] ],
			'message' => $values['message'],
			'consent' => time(),
			'source'  => lk_core_form_return_url(),
		)
	);
	if ( ! $id ) {
		lk_core_form_fail( 'contact', $values, array( '_form' => __( 'Sorry, your message could not be saved. Please call us or try again later.', 'lk' ) ) );
	}
	lk_core_rate_hit();

	lk_core_notify(
		'contact',
		/* translators: %s: sender name. */
		sprintf( __( 'New message from %s', 'lk' ), $values['name'] ),
		array(
			__( 'Name', 'lk' )    => $values['name'],
			__( 'Email', 'lk' )   => $email,
			__( 'Topic', 'lk' )   => $topics[ $values['topic'] ],
			__( 'Message', 'lk' ) => "\n" . $values['message'] . "\n",
			__( 'Admin', 'lk' )   => admin_url( 'post.php?post=' . $id . '&action=edit' ),
		),
		$email
	);

	lk_core_form_redirect( 'contact', 'sent' );
}
