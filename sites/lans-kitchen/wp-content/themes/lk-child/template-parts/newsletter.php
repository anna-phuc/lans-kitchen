<?php
/**
 * Footer newsletter column (PLAN T19, design.md Component: one-row form). The form itself (fields, nonce,
 * handler) and the heading/text (Settings → Lan's Kitchen → Footer) live in lk-core; without lk-core the column is left out. Home shows the newsletter as a band instead.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'lk_core_newsletter_form' ) ) {
	return;
}
?>
<?php $lk_child_nl_texts = lk_child_footer_texts(); ?>
<h2><?php echo esc_html( $lk_child_nl_texts['newsletter_title'] ); ?></h2>
<p><?php echo wp_kses_post( $lk_child_nl_texts['newsletter_text'] ); ?></p>
<?php
lk_core_newsletter_form( 'footer' );
