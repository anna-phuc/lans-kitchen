<?php
/**
 * Catering (PLAN T18b): package data (filter `lk_core_catering_packages`), [lk_catering_packages] (the three
 * package cards) and [lk_catering_form] (the #quote block with the live estimate) + admin-post handler.
 *
 * Estimate = price per person × guests. assets/forms.js updates it while the visitor types (aria-live region);
 * the server always recalculates it and stores it in lk_estimate. Without JavaScript the form still submits.
 * A quote request is a lead only: no payment, no email to the visitor.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'lk_core_register_catering_shortcodes' );
add_action( 'admin_post_nopriv_lk_core_catering', 'lk_core_catering_handle' );
add_action( 'admin_post_lk_core_catering', 'lk_core_catering_handle' );

/**
 * Register the shortcodes.
 *
 * @return void
 */
function lk_core_register_catering_shortcodes() {
	add_shortcode( 'lk_catering_packages', 'lk_core_catering_packages_shortcode' );
	add_shortcode( 'lk_catering_form', 'lk_core_catering_shortcode' );
}

/**
 * Catering packages (fictional prices in USD per person), edited in Settings → Lan's Kitchen → Catering
 * (includes/settings.php). The filter still runs on top of the saved packages.
 *
 * @return array<string,array{name:string,price:int,summary:string,items:string[],popular:bool}>
 */
function lk_core_catering_packages() {
	$packages = array();
	foreach ( (array) lk_core_setting( 'packages' ) as $row ) {
		if ( is_array( $row ) && isset( $row['key'], $row['name'], $row['price'] ) ) {
			$packages[ (string) $row['key'] ] = array(
				'name'    => (string) $row['name'],
				'price'   => (int) $row['price'],
				'summary' => (string) ( $row['summary'] ?? '' ),
				'items'   => array_map( 'strval', (array) ( $row['items'] ?? array() ) ),
				'popular' => ! empty( $row['popular'] ),
			);
		}
	}

	/**
	 * Filter the catering packages.
	 *
	 * @param array $packages Packages keyed by slug.
	 */
	$filtered = apply_filters( 'lk_core_catering_packages', $packages );
	if ( ! is_array( $filtered ) ) {
		return $packages;
	}
	$clean = array();
	foreach ( $filtered as $key => $pkg ) {
		if ( is_string( $key ) && is_array( $pkg ) && isset( $pkg['name'], $pkg['price'] ) && is_numeric( $pkg['price'] ) && $pkg['price'] > 0 ) {
			$clean[ sanitize_key( $key ) ] = array(
				'name'    => (string) $pkg['name'],
				'price'   => (int) $pkg['price'],
				'summary' => isset( $pkg['summary'] ) ? (string) $pkg['summary'] : '',
				'items'   => isset( $pkg['items'] ) ? array_map( 'strval', (array) $pkg['items'] ) : array(),
				'popular' => ! empty( $pkg['popular'] ),
			);
		}
	}
	return $clean ? $clean : $packages;
}

/**
 * Guest limits (Settings → Lan's Kitchen → Catering).
 *
 * @return array{min:int,max:int,default:int}
 */
function lk_core_catering_guest_limits() {
	$set = lk_core_settings();
	return array(
		'min'     => (int) $set['guests_min'],
		'max'     => (int) $set['guests_max'],
		'default' => (int) $set['guests_default'],
	);
}

/**
 * Last date an event can be booked (Y-m-d, site timezone): two years ahead. Catering has no closed weekdays (events
 * happen at the client's venue), only past dates and this limit are refused. Used by the server check and printed as
 * the `max` of the Event date field (date picker), so both always agree.
 *
 * @return string
 */
function lk_core_catering_max_date() {
	return wp_date( 'Y-m-d', strtotime( '+2 years' ) );
}

/**
 * Key of the package preselected in the form: the "Most popular" one, else the first.
 *
 * @param array $packages Packages keyed by slug.
 * @return string
 */
function lk_core_catering_default_package( $packages ) {
	foreach ( $packages as $key => $pkg ) {
		if ( ! empty( $pkg['popular'] ) ) {
			return (string) $key;
		}
	}
	return (string) array_key_first( $packages );
}

/**
 * Lowest price per person (for "from $24 per person" in page text, [lk_price_from]).
 *
 * @return int
 */
function lk_core_catering_price_from() {
	$prices = wp_list_pluck( lk_core_catering_packages(), 'price' );
	return $prices ? (int) min( $prices ) : 0;
}

/**
 * Estimate in USD.
 *
 * @param string $package Package key.
 * @param int    $guests  Guests.
 * @return int 0 when the package is unknown.
 */
function lk_core_catering_estimate( $package, $guests ) {
	$packages = lk_core_catering_packages();
	return isset( $packages[ $package ] ) ? (int) $packages[ $package ]['price'] * (int) $guests : 0;
}

/**
 * Sentence under the estimate.
 *
 * @param int    $guests Guests.
 * @param int    $price  Price per person.
 * @param string $name   Package name.
 * @return string
 */
function lk_core_catering_estimate_text( $guests, $price, $name ) {
	/* translators: 1: guests, 2: price per person, 3: package name. */
	return sprintf( __( '%1$s guests x $%2$s per person (%3$s). Our team confirms the final price.', 'lk' ), number_format( $guests ), number_format( $price ), $name );
}

/**
 * [lk_catering_packages] Three package cards (Most popular badge on the middle one).
 *
 * @return string
 */
function lk_core_catering_packages_shortcode() {
	$html = '<div class="grid c3 pkgs">';
	foreach ( lk_core_catering_packages() as $pkg ) {
		$html .= '<article class="card pkg lk-reveal' . ( $pkg['popular'] ? ' pop' : '' ) . '">';
		if ( $pkg['popular'] ) {
			$html .= '<span class="badge">' . esc_html__( 'Most popular', 'lk' ) . '</span>';
		}
		$html .= '<h3>' . esc_html( $pkg['name'] ) . '</h3><p class="muted">' . esc_html( $pkg['summary'] ) . '</p>';
		$html .= '<p class="big">$' . esc_html( number_format( $pkg['price'] ) ) . ' <small>' . esc_html__( 'per person', 'lk' ) . '</small></p><ul>';
		foreach ( $pkg['items'] as $item ) {
			$html .= '<li>' . lk_core_icon( 'check' ) . '<span>' . esc_html( $item ) . '</span></li>';
		}
		$html .= '</ul></article>';
	}
	return $html . '</div>';
}

/**
 * The estimate box (two copies: beside the form from 1024 px, inside the form below; only one is displayed).
 *
 * @param string $css_class est-desktop estimate-side | est-mobile.
 * @param int    $amount    Estimate.
 * @param string $text      Sentence.
 * @return string
 */
function lk_core_catering_estimate_box( $css_class, $amount, $text ) {
	return '<div class="estimate ' . esc_attr( $css_class ) . '" role="status" aria-live="polite"><span class="lab">' . esc_html__( 'Estimated from', 'lk' ) . '</span>'
		. '<span class="amt" data-est-amt>$' . esc_html( number_format( $amount ) ) . '</span><p data-est-txt>' . esc_html( $text ) . '</p></div>';
}

/**
 * Message after a catering request was sent (also used by the static demo, includes/static-demo.php).
 *
 * @param string $ref      Reference such as LK-2026123, or '' (hand-made URL: generic thank-you).
 * @param string $estimate Estimate in US dollars, already formatted (e.g. "1,260"), or ''.
 * @return string Plain text.
 */
function lk_core_catering_success_message( $ref, $estimate ) {
	if ( '' === (string) $ref ) {
		return __( 'Thank you, we have received your catering request. Our team confirms the final price by email within one business day.', 'lk' );
	}

	return '' !== (string) $estimate
		/* translators: 1: reference, 2: estimate in US dollars. */
		? sprintf( __( 'Thank you, we have received your catering request. Your reference is %1$s. Estimated from $%2$s; our team confirms the final price by email within one business day.', 'lk' ), $ref, $estimate )
		/* translators: %s: reference. */
		: sprintf( __( 'Thank you, we have received your catering request. Your reference is %s. Our team confirms the final price by email within one business day.', 'lk' ), $ref );
}

/**
 * [lk_catering_form] The quote block (id="quote"): intro + estimate on the left, form card on the right.
 *
 * @return string
 */
function lk_core_catering_shortcode() {
	$state    = lk_core_form_state( 'catering' );
	$packages = lk_core_catering_packages();
	$limits   = lk_core_catering_guest_limits();
	$guests   = (int) lk_core_form_value( $state, 'guests', (string) $limits['default'] );
	$guests   = max( $limits['min'], min( $limits['max'], $guests ) );
	$picked   = lk_core_form_value( $state, 'package', lk_core_catering_default_package( $packages ) );
	$picked   = isset( $packages[ $picked ] ) ? $picked : (string) array_key_first( $packages );
	$amount   = lk_core_catering_estimate( $picked, $guests );
	$text     = lk_core_catering_estimate_text( $guests, $packages[ $picked ]['price'], $packages[ $picked ]['name'] );
	$menu     = get_page_by_path( 'menu' );
	$pkg_err  = lk_core_form_error( $state, 'package' );
	$success  = lk_core_catering_success_message( $state['ref'], $state['estimate'] ? number_format( $state['estimate'] ) : '' );

	wp_enqueue_script( 'lk-core-forms' );

	ob_start();
	?>
	<div class="lk-quote split" id="quote">
		<div class="lk-quote-intro">
			<span class="eyebrow"><?php esc_html_e( 'Request a quote', 'lk' ); ?></span>
			<h2><?php esc_html_e( 'Tell us about your event', 'lk' ); ?></h2>
			<p class="lead"><?php esc_html_e( 'The estimate updates as you choose. We confirm the final price by email after reviewing your request.', 'lk' ); ?></p>
			<?php echo lk_core_catering_estimate_box( 'est-desktop estimate-side', $amount, $text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
			<?php if ( $menu ) : ?>
				<p class="muted lk-quote-more">
					<?php
					printf(
						/* translators: %s: link to the menu. */
						esc_html__( 'Looking for a bigger variety? %s and ask us to add dishes.', 'lk' ),
						'<a href="' . esc_url( get_permalink( $menu ) ) . '">' . esc_html__( 'Browse the full menu', 'lk' ) . '</a>'
					);
					?>
				</p>
			<?php endif; ?>
		</div>
		<div class="form-card">
			<?php lk_core_form_status( 'catering', $state, $success ); ?>
			<form class="form" id="lk-catering-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" novalidate data-estimate
				data-tpl="<?php /* translators: 1: guests, 2: price per person, 3: package name (filled in by forms.js). */ echo esc_attr( __( '%1$s guests x $%2$s per person (%3$s). Our team confirms the final price.', 'lk' ) ); ?>"
				data-invalid="<?php /* translators: 1: minimum guests, 2: maximum guests. */ echo esc_attr( sprintf( __( 'Choose a package and %1$s to %2$s guests.', 'lk' ), number_format( $limits['min'] ), number_format( $limits['max'] ) ) ); ?>">
				<?php lk_core_form_hidden_fields( 'catering' ); ?>
				<p class="form-note"><?php esc_html_e( 'Fields marked * are required.', 'lk' ); ?></p>
				<fieldset class="fgroup">
					<legend><?php esc_html_e( 'Your event', 'lk' ); ?></legend>
					<?php
					lk_core_form_field(
						array(
							'form'     => 'catering',
							'name'     => 'guests',
							'label'    => __( 'Number of guests', 'lk' ),
							'type'     => 'number',
							'required' => true,
							'value'    => lk_core_form_value( $state, 'guests', (string) $limits['default'] ),
							'error'    => lk_core_form_error( $state, 'guests' ),
							/* translators: 1: minimum guests, 2: maximum guests. */
							'hint'     => esc_html( sprintf( __( 'Between %1$s and %2$s guests.', 'lk' ), number_format( $limits['min'] ), number_format( $limits['max'] ) ) ),
							'attrs'    => array(
								'min'       => $limits['min'],
								'max'       => $limits['max'],
								'step'      => 1,
								'inputmode' => 'numeric',
							),
						)
					);
					?>
					<fieldset class="field field-set<?php echo $pkg_err ? ' has-error' : ''; ?>"<?php echo $pkg_err ? ' aria-describedby="lk-cat-package-err"' : ''; ?>>
						<legend><?php esc_html_e( 'Package', 'lk' ); ?> <span class="req" aria-hidden="true">*</span><span class="screen-reader-text"> <?php esc_html_e( '(required)', 'lk' ); ?></span></legend>
						<div class="pick">
							<?php foreach ( $packages as $key => $pkg ) : ?>
								<label><input type="radio" name="package" value="<?php echo esc_attr( $key ); ?>" data-price="<?php echo esc_attr( (string) $pkg['price'] ); ?>" data-name="<?php echo esc_attr( $pkg['name'] ); ?>"<?php checked( $picked, $key ); ?> required><span><strong><?php echo esc_html( $pkg['name'] ); ?></strong>
								<?php
								/* translators: %s: price per person. */
								echo esc_html( sprintf( __( '$%s / person', 'lk' ), number_format( $pkg['price'] ) ) );
								?>
								</span></label>
							<?php endforeach; ?>
						</div>
						<?php if ( $pkg_err ) : ?>
							<?php echo lk_core_form_error_html( 'lk-cat-package-err', $pkg_err ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in lk_core_form_error_html(). ?>
						<?php endif; ?>
					</fieldset>
					<?php
					lk_core_form_field(
						array(
							'form'     => 'catering',
							'name'     => 'event_date',
							'label'    => __( 'Event date', 'lk' ),
							'type'     => 'date',
							'required' => true,
							'value'    => lk_core_form_value( $state, 'event_date' ),
							'error'    => lk_core_form_error( $state, 'event_date' ),
							'attrs'    => array(
								'min' => lk_core_today(),
								'max' => lk_core_catering_max_date(),
							),
						)
					);
					?>
				</fieldset>
				<?php echo lk_core_catering_estimate_box( 'est-mobile', $amount, $text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
				<fieldset class="fgroup">
					<legend><?php esc_html_e( 'Your details', 'lk' ); ?></legend>
					<div class="row2">
						<?php
						lk_core_form_field(
							array(
								'form'     => 'catering',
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
								'form'     => 'catering',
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
							'form'     => 'catering',
							'name'     => 'phone',
							'label'    => __( 'Phone', 'lk' ),
							'type'     => 'tel',
							'optional' => __( '(optional)', 'lk' ),
							'value'    => lk_core_form_value( $state, 'phone' ),
							'error'    => lk_core_form_error( $state, 'phone' ),
							'attrs'    => array(
								'autocomplete' => 'tel',
								'maxlength'    => 20,
							),
						)
					);
					lk_core_form_field(
						array(
							'form'     => 'catering',
							'name'     => 'notes',
							'label'    => __( 'Notes', 'lk' ),
							'type'     => 'textarea',
							'optional' => __( '(optional)', 'lk' ),
							'error'    => lk_core_form_error( $state, 'notes' ),
							'hint'     => esc_html__( 'Venue, timing, dietary needs… Up to 1,000 characters.', 'lk' ),
							'attrs'    => array(
								'maxlength' => 1000,
								'rows'      => 4,
							),
						)
					);
					?>
				</fieldset>
				<?php
				lk_core_form_field(
					array(
						'form'     => 'catering',
						'name'     => 'consent',
						'label'    => lk_core_consent_label( __( "I agree that Lan's Kitchen stores these details to prepare my quote.", 'lk' ) ),
						'type'     => 'checkbox',
						'required' => true,
						'value'    => lk_core_form_value( $state, 'consent' ),
						'error'    => lk_core_form_error( $state, 'consent' ),
					)
				);
				?>
				<button class="btn block" type="submit"><?php esc_html_e( 'Request a quote', 'lk' ); ?></button>
			</form>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Handle a catering quote request.
 *
 * @return void
 */
function lk_core_catering_handle() {
	lk_core_form_guard( 'catering' );
	lk_core_form_check_content( 'catering', array( 'name' ), array( 'notes' ) );
	lk_core_form_header_fields( 'catering', array( 'name', 'email' ) );

	$packages  = lk_core_catering_packages();
	$limits    = lk_core_catering_guest_limits();
	$raw_email = trim( lk_core_post_string( 'email' ) );
	$values    = array(
		'guests'     => trim( lk_core_post_string( 'guests' ) ),
		'package'    => sanitize_key( lk_core_post_string( 'package' ) ),
		'event_date' => trim( lk_core_post_string( 'event_date' ) ),
		'name'       => trim( lk_core_post_string( 'name' ) ),
		'email'      => $raw_email,
		'phone'      => trim( lk_core_post_string( 'phone' ) ),
		'notes'      => trim( lk_core_post_string( 'notes', 'sanitize_textarea_field' ) ),
		'consent'    => '1' === lk_core_post_string( 'consent' ) ? '1' : '',
	);

	$errors = array();
	$guests = lk_core_post_int( 'guests', $limits['min'], $limits['max'] );
	if ( null === $guests ) {
		/* translators: 1: minimum guests, 2: maximum guests. */
		$errors['guests'] = sprintf( __( 'Catering is for %1$s to %2$s guests. For a smaller group, please reserve a table.', 'lk' ), number_format( $limits['min'] ), number_format( $limits['max'] ) );
	}
	if ( ! isset( $packages[ $values['package'] ] ) ) {
		$errors['package'] = __( 'Please choose a package.', 'lk' );
		$values['package'] = '';
	}
	$date = lk_core_parse_date( $values['event_date'] );
	if ( '' === $values['event_date'] ) {
		$errors['event_date'] = __( 'Please choose the date of your event.', 'lk' );
	} elseif ( ! $date ) {
		$errors['event_date'] = __( 'Please enter the date as YYYY-MM-DD.', 'lk' );
	} elseif ( $values['event_date'] < lk_core_today() ) {
		$errors['event_date'] = __( 'That date is in the past. Please choose today or a later date.', 'lk' );
	} elseif ( $values['event_date'] > lk_core_catering_max_date() ) {
		$errors['event_date'] = __( 'We plan events up to two years ahead. Please choose an earlier date.', 'lk' );
	}
	$error = lk_core_name_error( $values['name'], lk_core_post_raw( 'name' ) );
	if ( $error ) {
		$errors['name'] = $error;
	}
	$error = lk_core_email_error( $raw_email, lk_core_post_raw( 'email' ) );
	if ( $error ) {
		$errors['email'] = $error;
	}
	$error = lk_core_phone_error( $values['phone'], false );
	if ( $error ) {
		$errors['phone'] = $error;
	}
	if ( lk_core_strlen( $values['notes'] ) > 1000 ) {
		$errors['notes'] = __( 'Your notes are too long. Please keep them under 1,000 characters.', 'lk' );
	}
	if ( '1' !== $values['consent'] ) {
		$errors['consent'] = __( 'Please agree to the privacy policy so we can prepare your quote.', 'lk' );
	}

	if ( $errors ) {
		lk_core_form_fail( 'catering', $values, $errors );
	}

	lk_core_form_check_rate( 'catering' );

	$email    = sanitize_email( $raw_email );
	$pkg      = $packages[ $values['package'] ];
	$estimate = lk_core_catering_estimate( $values['package'], (int) $guests );
	/* translators: 1: package name, 2: price per person. */
	$package_label = sprintf( __( '%1$s ($%2$s per person)', 'lk' ), $pkg['name'], number_format( $pkg['price'] ) );

	$id = lk_core_create_inquiry(
		'catering',
		/* translators: 1: name, 2: event date. */
		sprintf( __( 'Catering – %1$s – %2$s', 'lk' ), $values['name'], $values['event_date'] ),
		array(
			'name'       => $values['name'],
			'email'      => $email,
			'phone'      => $values['phone'],
			'event_date' => $values['event_date'],
			'guests'     => (int) $guests,
			'package'    => $package_label,
			'estimate'   => $estimate,
			'notes'      => $values['notes'],
			'consent'    => time(),
			'source'     => lk_core_form_return_url(),
		)
	);
	if ( ! $id ) {
		lk_core_form_fail( 'catering', $values, array( '_form' => __( 'Sorry, we could not save your request. Please call us or try again later.', 'lk' ) ) );
	}
	lk_core_rate_hit();

	$ref = 'LK-' . wp_date( 'Y' ) . $id;
	update_post_meta( $id, 'lk_ref', $ref );
	wp_update_post(
		array(
			'ID'         => $id,
			/* translators: 1: reference, 2: name, 3: event date. */
			'post_title' => sprintf( __( '%1$s – Catering – %2$s – %3$s', 'lk' ), $ref, $values['name'], $values['event_date'] ),
		)
	);

	lk_core_notify(
		'catering',
		/* translators: %s: reference. */
		sprintf( __( 'New catering request – %s', 'lk' ), $ref ),
		array(
			__( 'Reference', 'lk' )      => $ref,
			__( 'Name', 'lk' )           => $values['name'],
			__( 'Event date', 'lk' )     => $date ? $date->format( 'l, F j, Y' ) : $values['event_date'],
			__( 'Guests', 'lk' )         => (string) (int) $guests,
			__( 'Package', 'lk' )        => $package_label,
			__( 'Estimate (USD)', 'lk' ) => '$' . number_format( $estimate ),
			__( 'Email', 'lk' )          => $email,
			__( 'Phone', 'lk' )          => $values['phone'],
			__( 'Notes', 'lk' )          => '' !== $values['notes'] ? "\n" . $values['notes'] . "\n" : '',
			__( 'Admin', 'lk' )          => admin_url( 'post.php?post=' . $id . '&action=edit' ),
		),
		$email
	);

	lk_core_form_redirect( 'catering', 'sent', lk_core_form_ref_args( $ref, $estimate ) );
}
