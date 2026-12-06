<?php
/**
 * Inquiries (PLAN T17, section 3): private records created by the reservation, catering, contact and
 * newsletter forms.
 *
 * - Post type `lk_inquiry`: not public, not queryable, no REST, not in the sitemap, status `private`;
 *   every capability maps to `manage_options` and `create_posts` = `do_not_allow` (RV-203: personal data,
 *   only administrators see it; editors such as lan.nguyen do not).
 * - Meta `lk_inquiry_type` = reservation | catering | contact | newsletter, plus `lk_<field>` per form.
 * - Admin: Type / Name / Email / Date / Ref columns, a Type filter and a read-only details box.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Inquiry types and their admin labels.
 *
 * @return array<string,string>
 */
function lk_core_inquiry_types() {
	return array(
		'reservation' => __( 'Reservation', 'lk' ),
		'catering'    => __( 'Catering', 'lk' ),
		'contact'     => __( 'Contact', 'lk' ),
		'newsletter'  => __( 'Newsletter', 'lk' ),
	);
}

/**
 * Capabilities of `lk_inquiry`: every primitive capability maps to manage_options; nobody creates one by hand.
 *
 * @return array<string,string>
 */
function lk_core_inquiry_caps() {
	$admin = 'manage_options';

	return array(
		'edit_posts'             => $admin,
		'edit_others_posts'      => $admin,
		'edit_private_posts'     => $admin,
		'edit_published_posts'   => $admin,
		'publish_posts'          => $admin,
		'read_private_posts'     => $admin,
		'delete_posts'           => $admin,
		'delete_private_posts'   => $admin,
		'delete_published_posts' => $admin,
		'delete_others_posts'    => $admin,
		'create_posts'           => 'do_not_allow',
	);
}

/**
 * Register the `lk_inquiry` post type.
 *
 * @return void
 */
function lk_core_register_inquiry_type() {
	register_post_type(
		'lk_inquiry',
		array(
			'labels'              => array(
				'name'               => __( 'Inquiries', 'lk' ),
				'singular_name'      => __( 'Inquiry', 'lk' ),
				'menu_name'          => __( 'Inquiries', 'lk' ),
				'all_items'          => __( 'All inquiries', 'lk' ),
				'edit_item'          => __( 'Inquiry details', 'lk' ),
				'view_item'          => __( 'View inquiry', 'lk' ),
				'search_items'       => __( 'Search inquiries', 'lk' ),
				'not_found'          => __( 'No inquiries yet.', 'lk' ),
				'not_found_in_trash' => __( 'No inquiries in the trash.', 'lk' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_nav_menus'   => false,
			'show_in_admin_bar'   => false,
			'show_in_rest'        => false,
			'has_archive'         => false,
			'rewrite'             => false,
			'query_var'           => false,
			'menu_position'       => 26,
			'menu_icon'           => 'dashicons-email-alt',
			'supports'            => false,
			'capability_type'     => array( 'lk_inquiry', 'lk_inquiries' ),
			'capabilities'        => lk_core_inquiry_caps(),
			'map_meta_cap'        => true,
		)
	);
}
add_action( 'init', 'lk_core_register_inquiry_type' );

/**
 * Keep inquiries out of the core sitemap (the type is not public anyway).
 *
 * @param array $post_types Post types in the sitemap.
 * @return array
 */
function lk_core_inquiry_sitemap( $post_types ) {
	unset( $post_types['lk_inquiry'] );
	return $post_types;
}
add_filter( 'wp_sitemaps_post_types', 'lk_core_inquiry_sitemap' );

/**
 * A new inquiry changes no public page, so it must not empty the WP Super Cache (T23).
 *
 * @param bool    $clear Whether WP Super Cache may clear the cache for this post.
 * @param WP_Post $post  Post being saved.
 * @return bool
 */
function lk_core_inquiry_keep_page_cache( $clear, $post ) {
	if ( $post instanceof WP_Post && 'lk_inquiry' === $post->post_type ) {
		return false;
	}
	return $clear;
}
add_filter( 'wp_super_cache_clear_post_cache', 'lk_core_inquiry_keep_page_cache', 10, 2 );

/**
 * Labels of every stored field, in display order (meta key = lk_<field>).
 *
 * @return array<string,string>
 */
function lk_core_inquiry_fields() {
	return array(
		'ref'        => __( 'Reference', 'lk' ),
		'name'       => __( 'Name', 'lk' ),
		'email'      => __( 'Email', 'lk' ),
		'phone'      => __( 'Phone', 'lk' ),
		'date'       => __( 'Date', 'lk' ),
		'time'       => __( 'Time', 'lk' ),
		'party'      => __( 'Party size', 'lk' ),
		'occasion'   => __( 'Occasion', 'lk' ),
		'event_date' => __( 'Event date', 'lk' ),
		'guests'     => __( 'Guests', 'lk' ),
		'package'    => __( 'Package', 'lk' ),
		'estimate'   => __( 'Estimate (USD)', 'lk' ),
		'topic'      => __( 'Topic', 'lk' ),
		'message'    => __( 'Message', 'lk' ),
		'notes'      => __( 'Notes', 'lk' ),
		'consent'    => __( 'Consent given', 'lk' ),
		'source'     => __( 'Sent from', 'lk' ),
		'no_js'      => __( 'Sent without JavaScript (no time check)', 'lk' ),
	);
}

/**
 * Create one private inquiry and store its fields as `lk_<key>` meta.
 *
 * @param string $type   reservation|catering|contact|newsletter.
 * @param string $title  Admin title.
 * @param array  $fields Sanitized values keyed like lk_core_inquiry_fields().
 * @return int Post ID, 0 on failure.
 */
function lk_core_create_inquiry( $type, $title, $fields ) {
	$known = lk_core_inquiry_fields();
	$id    = wp_insert_post(
		array(
			'post_type'      => 'lk_inquiry',
			'post_status'    => 'private',
			'post_title'     => wp_strip_all_tags( $title ),
			'post_author'    => 0,
			'comment_status' => 'closed',
			'ping_status'    => 'closed',
		),
		true
	);
	if ( is_wp_error( $id ) || ! $id ) {
		return 0;
	}

	update_post_meta( $id, 'lk_inquiry_type', $type );
	if ( function_exists( 'lk_core_form_no_js' ) && lk_core_form_no_js() ) {
		// QC-LK-005: the time trap could not run (no stamp); flag it for the owner.
		$fields['no_js'] = __( 'yes', 'lk' );
	}
	foreach ( $fields as $key => $value ) {
		if ( ! isset( $known[ $key ] ) || '' === $value || null === $value || ! is_scalar( $value ) ) {
			continue;
		}
		update_post_meta( $id, 'lk_' . $key, wp_slash( $value ) );
	}

	return (int) $id;
}

/**
 * Display value of one stored field (plain text; escaped by the caller).
 *
 * @param int    $post_id Inquiry ID.
 * @param string $key     Field key.
 * @return string
 */
function lk_core_inquiry_value( $post_id, $key ) {
	if ( 'type' === $key ) {
		$type  = (string) get_post_meta( $post_id, 'lk_inquiry_type', true );
		$types = lk_core_inquiry_types();
		return isset( $types[ $type ] ) ? $types[ $type ] : $type;
	}

	$value = get_post_meta( $post_id, 'lk_' . $key, true );
	if ( ! is_scalar( $value ) ) {
		return '';
	}
	switch ( $key ) {
		case 'time':
			return '' !== (string) $value ? lk_core_format_time( (string) $value ) : '';
		case 'estimate':
			return '' !== (string) $value ? '$' . number_format( (float) $value, 0, '.', ',' ) : '';
		case 'consent':
			return $value ? wp_date( 'Y-m-d H:i', (int) $value ) : '';
		default:
			return (string) $value;
	}
}

/**
 * Admin list columns.
 *
 * @param array $columns Columns.
 * @return array
 */
function lk_core_inquiry_columns( $columns ) {
	return array(
		'cb'       => isset( $columns['cb'] ) ? $columns['cb'] : '<input type="checkbox" />',
		'title'    => __( 'Inquiry', 'lk' ),
		'lk_type'  => __( 'Type', 'lk' ),
		'lk_name'  => __( 'Name', 'lk' ),
		'lk_email' => __( 'Email', 'lk' ),
		'lk_when'  => __( 'Date / Event date', 'lk' ),
		'lk_ref'   => __( 'Ref', 'lk' ),
		'date'     => __( 'Created', 'lk' ),
	);
}
add_filter( 'manage_lk_inquiry_posts_columns', 'lk_core_inquiry_columns' );

/**
 * Admin list cells.
 *
 * @param string $column  Column key.
 * @param int    $post_id Inquiry ID.
 * @return void
 */
function lk_core_inquiry_column( $column, $post_id ) {
	switch ( $column ) {
		case 'lk_type':
			$value = lk_core_inquiry_value( $post_id, 'type' );
			break;
		case 'lk_name':
			$value = lk_core_inquiry_value( $post_id, 'name' );
			break;
		case 'lk_email':
			$value = lk_core_inquiry_value( $post_id, 'email' );
			if ( is_email( $value ) ) {
				printf( '<a href="%s">%s</a>', esc_url( 'mailto:' . $value ), esc_html( $value ) );
				return;
			}
			break;
		case 'lk_when':
			$value = lk_core_inquiry_value( $post_id, 'date' );
			$value = '' !== $value ? trim( $value . ' ' . lk_core_inquiry_value( $post_id, 'time' ) ) : lk_core_inquiry_value( $post_id, 'event_date' );
			break;
		case 'lk_ref':
			$value = lk_core_inquiry_value( $post_id, 'ref' );
			break;
		default:
			return;
	}
	echo '' === $value ? '&mdash;' : esc_html( $value );
}
add_action( 'manage_lk_inquiry_posts_custom_column', 'lk_core_inquiry_column', 10, 2 );

/**
 * "All types" filter above the admin list.
 *
 * @param string $post_type Current post type.
 * @return void
 */
function lk_core_inquiry_type_filter( $post_type ) {
	if ( 'lk_inquiry' !== $post_type ) {
		return;
	}
	$current = sanitize_key( lk_core_get_string( 'lk_type' ) );
	?>
	<label class="screen-reader-text" for="lk-type-filter"><?php esc_html_e( 'Filter by type', 'lk' ); ?></label>
	<select name="lk_type" id="lk-type-filter">
		<option value=""><?php esc_html_e( 'All types', 'lk' ); ?></option>
		<?php foreach ( lk_core_inquiry_types() as $key => $label ) : ?>
			<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $current, $key ); ?>><?php echo esc_html( $label ); ?></option>
		<?php endforeach; ?>
	</select>
	<?php
}
add_action( 'restrict_manage_posts', 'lk_core_inquiry_type_filter' );

/**
 * Apply the Type filter to the admin list query.
 *
 * @param WP_Query $query Query.
 * @return void
 */
function lk_core_inquiry_filter_query( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || 'lk_inquiry' !== $query->get( 'post_type' ) ) {
		return;
	}
	$type = sanitize_key( lk_core_get_string( 'lk_type' ) );
	if ( isset( lk_core_inquiry_types()[ $type ] ) ) {
		$query->set( 'meta_key', 'lk_inquiry_type' ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin list filter on a small private type.
		$query->set( 'meta_value', $type ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- see above.
	}
}
add_action( 'pre_get_posts', 'lk_core_inquiry_filter_query' );

/**
 * Read-only details box on the inquiry screen.
 *
 * @return void
 */
function lk_core_inquiry_meta_box() {
	add_meta_box( 'lk-inquiry-details', __( 'Inquiry details', 'lk' ), 'lk_core_inquiry_meta_box_render', 'lk_inquiry', 'normal', 'high' );
}
add_action( 'add_meta_boxes_lk_inquiry', 'lk_core_inquiry_meta_box' );

/**
 * Render the details box (every value escaped, nothing editable).
 *
 * @param WP_Post $post Inquiry.
 * @return void
 */
function lk_core_inquiry_meta_box_render( $post ) {
	echo '<table class="widefat striped"><tbody>';
	printf( '<tr><th scope="row" style="width:12em">%s</th><td>%s</td></tr>', esc_html__( 'Type', 'lk' ), esc_html( lk_core_inquiry_value( $post->ID, 'type' ) ) );
	foreach ( lk_core_inquiry_fields() as $key => $label ) {
		$value = lk_core_inquiry_value( $post->ID, $key );
		if ( '' === $value ) {
			continue;
		}
		printf( '<tr><th scope="row" style="width:12em">%s</th><td>%s</td></tr>', esc_html( $label ), nl2br( esc_html( $value ) ) );
	}
	echo '</tbody></table>';
	echo '<p class="description">' . esc_html__( 'Submitted through the site form. These details are read-only.', 'lk' ) . '</p>';
}
