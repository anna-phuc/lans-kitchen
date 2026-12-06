<?php
/**
 * Author archive privacy (T12, audit SEC-1): login names must not leak.
 *
 * WordPress turns /?author=N into a redirect to /author/<user_nicename>/, and user_nicename is derived from the
 * login (the audit found /?author=1 revealing the administrator account). The site has no blog, so author
 * archives are not needed (PLAN section 3: author pages go to Home):
 * - every author request (/?author=N, /author/<anything>/) gets the same 301 to Home, whether the user exists
 *   or not, so nothing can be enumerated;
 * - author links printed by WordPress (oEmbed, feeds) point to Home.
 * The REST users endpoint is handled with the other hardening in T22.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'template_redirect', 'lk_core_author_archive_redirect', 1 );
add_filter( 'author_link', 'lk_core_author_link' );

/**
 * Redirect author archives to Home before redirect_canonical() can reveal a slug.
 */
function lk_core_author_archive_redirect() {
	if ( is_admin() ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check of public query vars.
	$asked = is_author() || isset( $_GET['author'] ) || isset( $_GET['author_name'] ) || '' !== (string) get_query_var( 'author_name' );
	if ( ! $asked ) {
		return;
	}
	remove_action( 'template_redirect', 'redirect_canonical' );
	wp_safe_redirect( home_url( '/' ), 301, 'Lans Kitchen' );
	exit;
}

/**
 * Author links point to Home.
 *
 * @return string
 */
function lk_core_author_link() {
	return home_url( '/' );
}
