<?php
/**
 * 404 page (design/wireframes/404.html): big "404", short English message, "Back to home", link to the menu and
 * a one-row search form. The page is noindex (lk-core SEO).
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
$lk_child_menu_page = get_page_by_path( 'menu' );
?>
<main id="main" class="site-main">
	<section class="nf" aria-labelledby="nf-h">
		<div class="wrap">
			<p class="big" aria-hidden="true">404</p>
			<h1 id="nf-h"><?php esc_html_e( 'This page is not on the menu', 'lk' ); ?></h1>
			<p class="lead"><?php esc_html_e( 'The page you were looking for has moved or never existed. Try the menu, or search the site below.', 'lk' ); ?></p>
			<div class="btn-row">
				<a class="btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to home', 'lk' ); ?></a>
				<?php if ( $lk_child_menu_page ) : ?>
					<a class="btn secondary" href="<?php echo esc_url( get_permalink( $lk_child_menu_page ) ); ?>"><?php esc_html_e( 'See the menu', 'lk' ); ?></a>
				<?php endif; ?>
			</div>
			<form class="nl-wrap" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<label class="nl-label" for="nf-search"><?php esc_html_e( 'Search the site', 'lk' ); ?></label>
				<div class="nl-row">
					<input id="nf-search" name="s" type="search" autocomplete="off" placeholder="<?php esc_attr_e( 'Pho, catering, opening hours…', 'lk' ); ?>">
					<button class="btn" type="submit"><?php esc_html_e( 'Search', 'lk' ); ?></button>
				</div>
			</form>
		</div>
	</section>
</main>
<?php
get_footer();
