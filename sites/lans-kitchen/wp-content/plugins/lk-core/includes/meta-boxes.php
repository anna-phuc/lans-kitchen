<?php
/**
 * Dish details meta box (T11): price, Vietnamese name, dietary labels, featured on Home.
 *
 * Saved only with a valid nonce and the edit_post capability; every POST value is type-checked
 * before it is sanitized (lesson RV-201: an array in a text field must not raise a warning).
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'add_meta_boxes_lk_dish', 'lk_core_add_dish_meta_box' );
add_action( 'save_post_lk_dish', 'lk_core_save_dish_meta', 10, 2 );

/**
 * Register the meta box.
 */
function lk_core_add_dish_meta_box() {
	add_meta_box( 'lk-dish-details', __( 'Dish details', 'lk' ), 'lk_core_render_dish_meta_box', 'lk_dish', 'side', 'high' );
}

/**
 * Render the meta box.
 *
 * @param WP_Post $post Dish.
 */
function lk_core_render_dish_meta_box( $post ) {
	wp_nonce_field( 'lk_core_save_dish', 'lk_core_dish_nonce' );
	$price    = (float) get_post_meta( $post->ID, 'lk_price', true );
	$name_vi  = (string) get_post_meta( $post->ID, 'lk_name_vi', true );
	$dietary  = lk_core_dish_dietary( $post->ID );
	$featured = (bool) get_post_meta( $post->ID, 'lk_featured', true );
	?>
	<p>
		<label for="lk-price"><strong><?php esc_html_e( 'Price (USD)', 'lk' ); ?></strong></label><br>
		<input type="number" id="lk-price" name="lk_price" min="0" step="0.01" value="<?php echo esc_attr( number_format( $price, 2, '.', '' ) ); ?>" class="widefat">
	</p>
	<p>
		<label for="lk-name-vi"><strong><?php esc_html_e( 'Vietnamese name', 'lk' ); ?></strong></label><br>
		<input type="text" id="lk-name-vi" name="lk_name_vi" value="<?php echo esc_attr( $name_vi ); ?>" class="widefat" lang="vi">
	</p>
	<fieldset>
		<legend><strong><?php esc_html_e( 'Dietary labels', 'lk' ); ?></strong></legend>
		<?php foreach ( lk_core_dietary_labels() as $slug => $label ) : ?>
			<label style="display:block">
				<input type="checkbox" name="lk_dietary[]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( in_array( $slug, $dietary, true ) ); ?>>
				<?php echo esc_html( $label ); ?>
			</label>
		<?php endforeach; ?>
	</fieldset>
	<p>
		<label>
			<input type="checkbox" name="lk_featured" value="1" <?php checked( $featured ); ?>>
			<?php esc_html_e( 'Featured on the Home page', 'lk' ); ?>
		</label>
	</p>
	<p class="description"><?php esc_html_e( 'The excerpt is the short text on Home cards; the content is the full menu description.', 'lk' ); ?></p>
	<?php
}

/**
 * Save the meta box.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post.
 */
function lk_core_save_dish_meta( $post_id, $post ) {
	if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || 'lk_dish' !== $post->post_type ) {
		return;
	}
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Type-checked, then verified.
	$nonce = isset( $_POST['lk_core_dish_nonce'] ) && is_string( $_POST['lk_core_dish_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['lk_core_dish_nonce'] ) ) : '';
	if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'lk_core_save_dish' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	// Each field: string (or array for checkboxes) expected; anything else is treated as empty.
	$price = isset( $_POST['lk_price'] ) && is_string( $_POST['lk_price'] ) ? sanitize_text_field( wp_unslash( $_POST['lk_price'] ) ) : '0';
	update_post_meta( $post_id, 'lk_price', lk_core_sanitize_price( $price ) );

	$name_vi = isset( $_POST['lk_name_vi'] ) && is_string( $_POST['lk_name_vi'] ) ? sanitize_text_field( wp_unslash( $_POST['lk_name_vi'] ) ) : '';
	update_post_meta( $post_id, 'lk_name_vi', $name_vi );

	$dietary = array();
	if ( isset( $_POST['lk_dietary'] ) && is_array( $_POST['lk_dietary'] ) ) {
		foreach ( wp_unslash( $_POST['lk_dietary'] ) as $item ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each item is type-checked and sanitized below.
			if ( is_string( $item ) ) {
				$dietary[] = sanitize_key( $item );
			}
		}
	}
	update_post_meta( $post_id, 'lk_dietary', lk_core_sanitize_dietary( $dietary ) );

	$featured = isset( $_POST['lk_featured'] ) && is_string( $_POST['lk_featured'] ) && '1' === $_POST['lk_featured'];
	update_post_meta( $post_id, 'lk_featured', $featured );
}
