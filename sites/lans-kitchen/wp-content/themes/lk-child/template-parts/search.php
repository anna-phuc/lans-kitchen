<?php
/**
 * Search results (overrides Hello Elementor's template part). Pages only, no blog. Results are noindex (lk-core).
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<main id="main" class="site-main">
	<div class="wrap page-head plain">
		<h1>
			<?php
			/* translators: %s: search terms. */
			printf( esc_html__( 'Search results for: %s', 'lk' ), '<span>' . esc_html( get_search_query() ) . '</span>' );
			?>
		</h1>
	</div>
	<div class="wrap search-results">
		<?php if ( have_posts() ) : ?>
			<ul class="grid c2">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<li class="card"><div class="card-body">
						<h2 class="h3"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<?php
						$lk_child_desc = function_exists( 'lk_core_seo_trim' ) ? lk_core_seo_trim( (string) get_post_meta( get_the_ID(), 'lk_meta_description', true ) ) : '';
						if ( '' !== $lk_child_desc ) {
							echo '<p>' . esc_html( $lk_child_desc ) . '</p>';
						}
						?>
					</div></li>
				<?php endwhile; ?>
			</ul>
		<?php else : ?>
			<p class="lead"><?php esc_html_e( 'Nothing matched your search. Try another word, or see the menu.', 'lk' ); ?></p>
			<p><a class="btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to home', 'lk' ); ?></a></p>
		<?php endif; ?>
	</div>
</main>
