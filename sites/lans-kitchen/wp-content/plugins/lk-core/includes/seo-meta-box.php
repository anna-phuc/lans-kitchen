<?php
/**
 * "SEO" box on the edit screen of pages and posts (QC-BACKEND BE-LK-07, minor-fix brief A2): SEO title (≤ 70) and
 * meta description (≤ 160) with a character counter. Shown in the block editor (meta box area below the content),
 * also for pages built with Elementor (Pages → Edit, not inside the Elementor editor).
 *
 * Empty fields keep the automatic behaviour of includes/seo.php (page title + site name; description from the page
 * excerpt or the site default). Saved only with a valid nonce and the edit_post capability; POST values are
 * type-checked before they are sanitized (RV-201).
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'add_meta_boxes', 'lk_core_seo_add_meta_box', 10, 2 );
add_action( 'save_post', 'lk_core_seo_save_meta_box', 10, 2 );
add_action( 'admin_enqueue_scripts', 'lk_core_seo_meta_box_script' );

/**
 * Register the box.
 *
 * @param string $post_type Post type.
 * @return void
 */
function lk_core_seo_add_meta_box( $post_type ) {
	if ( ! in_array( $post_type, lk_core_seo_post_types(), true ) ) {
		return;
	}
	add_meta_box( 'lk-seo', __( 'SEO', 'lk' ), 'lk_core_seo_render_meta_box', $post_type, 'normal', 'default' );
}

/**
 * Render the box.
 *
 * @param WP_Post $post Post.
 * @return void
 */
function lk_core_seo_render_meta_box( $post ) {
	wp_nonce_field( 'lk_core_save_seo', 'lk_core_seo_nonce' );
	$limits = lk_core_seo_limits();
	$title  = (string) get_post_meta( $post->ID, 'lk_seo_title', true );
	$desc   = (string) get_post_meta( $post->ID, 'lk_meta_description', true );
	?>
	<p>
		<label for="lk-seo-title"><strong><?php esc_html_e( 'SEO title', 'lk' ); ?></strong></label><br>
		<input type="text" id="lk-seo-title" name="lk_seo_title" class="widefat" maxlength="<?php echo esc_attr( (string) $limits['title'] ); ?>" value="<?php echo esc_attr( $title ); ?>" data-lk-count="<?php echo esc_attr( (string) $limits['title'] ); ?>">
		<span class="description">
			<?php
			printf(
				/* translators: 1: characters used, 2: maximum. */
				esc_html__( '%1$s of %2$s characters. Empty = page title and site name.', 'lk' ),
				'<span data-lk-count-for="lk-seo-title">' . esc_html( (string) mb_strlen( $title ) ) . '</span>',
				esc_html( (string) $limits['title'] )
			);
			?>
		</span>
	</p>
	<p>
		<label for="lk-meta-description"><strong><?php esc_html_e( 'Meta description', 'lk' ); ?></strong></label><br>
		<textarea id="lk-meta-description" name="lk_meta_description" class="widefat" rows="3" data-lk-count="<?php echo esc_attr( (string) $limits['description'] ); ?>"><?php echo esc_textarea( $desc ); ?></textarea>
		<span class="description">
			<?php
			printf(
				/* translators: 1: characters used, 2: maximum. */
				esc_html__( '%1$s of %2$s characters (aim for 70 to 160). Empty = the page excerpt or the site description. Restaurant details such as [lk_phone] or [lk_hours_text] are filled in from Settings › Lan’s Kitchen.', 'lk' ),
				'<span data-lk-count-for="lk-meta-description">' . esc_html( (string) mb_strlen( $desc ) ) . '</span>',
				esc_html( (string) $limits['description'] )
			);
			?>
		</span>
	</p>
	<?php
}

/**
 * Save the box.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post.
 * @return void
 */
function lk_core_seo_save_meta_box( $post_id, $post ) {
	if ( ! $post instanceof WP_Post || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! in_array( $post->post_type, lk_core_seo_post_types(), true ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Type-checked, then verified.
	$nonce = isset( $_POST['lk_core_seo_nonce'] ) && is_string( $_POST['lk_core_seo_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['lk_core_seo_nonce'] ) ) : '';
	if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'lk_core_save_seo' ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach (
		array(
			'lk_seo_title'        => 'lk_core_sanitize_seo_title',
			'lk_meta_description' => 'lk_core_sanitize_seo_description',
		) as $key => $sanitize
	) {
		if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) {
			continue; // Field not sent (or not a string): leave the stored value alone.
		}
		$value = call_user_func( $sanitize, wp_unslash( $_POST[ $key ] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by the callback.
		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, wp_slash( $value ) );
		}
	}
}

/**
 * Character counter (a few lines, only on the edit screens of pages and posts).
 *
 * @param string $hook Admin page.
 * @return void
 */
function lk_core_seo_meta_box_script( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->post_type, lk_core_seo_post_types(), true ) ) {
		return;
	}
	wp_register_script( 'lk-core-seo-box', false, array(), LK_CORE_VERSION, true );
	wp_enqueue_script( 'lk-core-seo-box' );
	wp_add_inline_script(
		'lk-core-seo-box',
		'document.addEventListener("input",function(e){var f=e.target;if(!f||!f.getAttribute||!f.getAttribute("data-lk-count")){return;}'
		. 'var o=document.querySelector("[data-lk-count-for=\""+f.id+"\"]");if(o){o.textContent=f.value.length;o.style.color=f.value.length>+f.getAttribute("data-lk-count")?"#b32d2e":"";}});'
	);
}
