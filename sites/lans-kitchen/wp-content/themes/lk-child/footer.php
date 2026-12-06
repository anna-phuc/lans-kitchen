<?php
/**
 * Site footer (design.md, Component: Footer): brand, Visit us, Explore (footer menu), demo line;
 * sticky Call / Directions / Reserve bar below 1024 px (DR-01).
 * Newsletter column (T19, template-parts/newsletter.php + lk-core form) on every page except Home, which has the band.
 * Back to top button (T20, motion.js).
 * About text, hours, newsletter texts and copyright come from Settings → Lan's Kitchen (lk-core, BE-LK-03); the demo
 * line is fixed on purpose (required on every page of the portfolio).
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lk_child_biz      = lk_child_business();
$lk_child_texts    = lk_child_footer_texts();
$lk_child_nl_part  = locate_template( 'template-parts/newsletter.php' );
$lk_child_show_nl  = '' !== $lk_child_nl_part && function_exists( 'lk_core_newsletter_form' ) && ! is_front_page();
$lk_child_two_btns = is_page( array( 'reservations', 'catering' ) );
?>
<footer class="site-footer">
	<div class="wrap">
		<div class="foot-grid<?php echo $lk_child_show_nl ? '' : ' no-nl'; ?>">
			<div>
				<?php lk_child_print_brand( 'footer' ); ?>
				<p><?php echo wp_kses_post( $lk_child_texts['about'] ); ?></p>
			</div>
			<div>
				<h2><?php esc_html_e( 'Visit us', 'lk' ); ?></h2>
				<p><?php echo esc_html( $lk_child_biz['street'] ); ?><br><?php echo esc_html( $lk_child_biz['city'] . ', ' . $lk_child_biz['region'] . ' ' . $lk_child_biz['postal'] ); ?></p>
				<p><a href="<?php echo esc_url( 'tel:' . $lk_child_biz['phone_e164'] ); ?>"><?php echo esc_html( $lk_child_biz['phone'] ); ?></a></p>
				<p><?php echo esc_html( $lk_child_texts['hours'] ) . ( '' !== $lk_child_texts['closed'] ? '<br>' . esc_html( $lk_child_texts['closed'] ) : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- both parts escaped. ?></p>
			</div>
			<nav aria-label="<?php esc_attr_e( 'Footer', 'lk' ); ?>">
				<h2><?php esc_html_e( 'Explore', 'lk' ); ?></h2>
				<?php lk_child_nav_list( 'footer' ); ?>
			</nav>
			<?php
			if ( $lk_child_show_nl ) {
				echo '<div class="foot-nl">';
				get_template_part( 'template-parts/newsletter', null, array( 'context' => 'footer' ) );
				echo '</div>';
			}
			?>
		</div>
		<div class="foot-bar">
			<p class="demo"><?php esc_html_e( 'Portfolio demo website – not a real business', 'lk' ); ?></p>
			<p><?php echo esc_html( $lk_child_texts['copyright'] ); ?></p>
		</div>
	</div>
</footer>
<div class="m-actions<?php echo $lk_child_two_btns ? ' two' : ''; ?>" role="region" aria-label="<?php esc_attr_e( 'Quick actions', 'lk' ); ?>">
	<a class="btn secondary" href="<?php echo esc_url( 'tel:' . $lk_child_biz['phone_e164'] ); ?>"><?php echo lk_child_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lk_child_icon(). ?><?php esc_html_e( 'Call', 'lk' ); ?></a>
	<a class="btn secondary" href="<?php echo esc_url( $lk_child_biz['directions'] ); ?>" target="_blank" rel="noopener"><?php echo lk_child_icon( 'map-pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lk_child_icon(). ?><?php esc_html_e( 'Directions', 'lk' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'lk' ); ?></span></a>
	<?php if ( ! $lk_child_two_btns ) : ?>
		<a class="btn" href="<?php echo esc_url( lk_child_reserve_url() ); ?>"><?php esc_html_e( 'Reserve', 'lk' ); ?></a>
	<?php endif; ?>
</div>
<button class="to-top" type="button" aria-label="<?php esc_attr_e( 'Back to top', 'lk' ); ?>" data-top><?php echo lk_child_icon( 'arrow-up' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lk_child_icon(). ?></button>
<?php wp_footer(); ?>
</body>
</html>
