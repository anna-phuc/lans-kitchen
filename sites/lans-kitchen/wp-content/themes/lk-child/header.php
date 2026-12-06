<?php
/**
 * Site header (design.md, Component: Header): brand, primary menu from 1024 px, "Reserve a table",
 * "Explore" button with a full-width panel below 1024 px (aria-expanded / aria-controls, Esc closes: nav.js).
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main"><?php esc_html_e( 'Skip to content', 'lk' ); ?></a>
<header class="site-header">
	<div class="wrap">
		<?php lk_child_print_brand( 'header' ); ?>
		<nav class="nav" aria-label="<?php esc_attr_e( 'Primary', 'lk' ); ?>"><?php lk_child_nav_list( 'menu-1' ); ?></nav>
		<a class="btn head-cta" href="<?php echo esc_url( lk_child_reserve_url() ); ?>"><?php esc_html_e( 'Reserve a table', 'lk' ); ?></a>
		<button class="menu-btn" type="button" aria-expanded="false" aria-controls="mpanel" data-menu-btn>
			<?php echo lk_child_icon( 'menu', 'icon-open' ) . lk_child_icon( 'close', 'icon-close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lk_child_icon(). ?>
			<span><?php esc_html_e( 'Explore', 'lk' ); ?></span>
		</button>
	</div>
	<div class="mpanel" id="mpanel" data-menu-panel hidden>
		<nav aria-label="<?php esc_attr_e( 'Primary (mobile)', 'lk' ); ?>"><?php lk_child_nav_list( 'menu-1' ); ?></nav>
		<a class="btn block" href="<?php echo esc_url( lk_child_reserve_url() ); ?>"><?php esc_html_e( 'Reserve a table', 'lk' ); ?></a>
	</div>
</header>
