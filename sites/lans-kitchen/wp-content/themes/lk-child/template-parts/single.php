<?php
/**
 * Singular content (overrides Hello Elementor's template part): one <main id="main"> for the skip link.
 * Elementor layouts carry their own H1 and hide the page title (page setting hide_title).
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

while ( have_posts() ) :
	the_post();
	?>
<main id="main" <?php post_class( 'site-main' ); ?>>
	<?php if ( apply_filters( 'hello_elementor_page_title', true ) ) : // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Parent theme (Hello Elementor) filter, kept so the Elementor "Hide title" setting works. ?>
		<div class="page-head plain"><div class="wrap"><?php the_title( '<h1 class="entry-title">', '</h1>' ); ?></div></div>
		<div class="wrap page-content">
			<?php the_content(); ?>
		</div>
	<?php else : ?>
		<?php the_content(); ?>
	<?php endif; ?>
</main>
	<?php
endwhile;
