<?php
/**
 * Fixes and hardening of the "after" state (PLAN T22, spec phase C steps 6 and 7; audit DEFECT-5, DEFECT-6,
 * SEC-2, SEC-3).
 *
 * - 301 redirects for the two dead URLs of the old site (/events/ → /catering/, /catering-menu-2022/ → /menu/),
 *   only when WordPress has nothing at that URL (404), filter `lk_core_redirects`.
 * - lk_core_maybe_force_https(): 301 to https when option `lk_force_https` = 1 and the site is not a local copy
 *   (an https request behind a proxy that sends X-Forwarded-Proto: https is respected). Off by default here; switched
 *   on at the host (handoff/RELEASE.md). HSTS header on https responses when it is on.
 * - XML-RPC off: `xmlrpc_enabled` false, no methods, no X-Pingback header, /xmlrpc.php answers 403.
 * - REST users endpoint (/wp/v2/users…) answers 401 to visitors (logged-in editors keep it for the editor UI).
 * Login limits and 2FA come from the plugins limit-login-attempts-reloaded and two-factor (owner decision
 * 2026-12-04, plan/cross-site-requirements.md section 7); DISALLOW_FILE_EDIT is set in wp-config.php by seed/setup.sh.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'template_redirect', 'lk_core_legacy_redirects', 0 );
add_action( 'init', 'lk_core_https_on_init', 1 );
add_action( 'send_headers', 'lk_core_hsts_header' );
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', 'lk_core_xmlrpc_methods' );
add_filter( 'wp_headers', 'lk_core_remove_pingback_header' );
add_action( 'init', 'lk_core_block_xmlrpc', 0 );
add_filter( 'rest_pre_dispatch', 'lk_core_rest_hide_users', 10, 3 );

/**
 * Old URL (path without slashes) => slug of the page that replaces it.
 *
 * @return array<string,string>
 */
function lk_core_redirect_map() {
	$map = apply_filters(
		'lk_core_redirects',
		array(
			'events'             => 'catering',
			'catering-menu-2022' => 'menu',
		)
	);
	return is_array( $map ) ? $map : array();
}

/**
 * Target URL of an old path, or '' when the path is not in the map.
 *
 * @param string $request Request path, e.g. "events" or "/events/".
 * @return string
 */
function lk_core_redirect_target( $request ) {
	$key = trim( strtolower( (string) $request ), '/' );
	$map = lk_core_redirect_map();
	if ( '' === $key || ! isset( $map[ $key ] ) || ! is_string( $map[ $key ] ) ) {
		return '';
	}
	$page = get_page_by_path( $map[ $key ] );
	return $page ? (string) get_permalink( $page ) : home_url( '/' . trim( $map[ $key ], '/' ) . '/' );
}

/**
 * 301 for the old dead links (only when the URL is a 404, so a real page always wins).
 */
function lk_core_legacy_redirects() {
	if ( ! is_404() ) {
		return;
	}
	global $wp;
	$target = lk_core_redirect_target( isset( $wp->request ) ? (string) $wp->request : '' );
	if ( '' === $target ) {
		return;
	}
	wp_safe_redirect( $target, 301, 'Lans Kitchen' );
	exit;
}

/**
 * True when this copy runs on a developer machine (environment type local/development or a local host name).
 *
 * @param string|null $host Host name to check (null = current request).
 * @return bool
 */
function lk_core_is_local_site( $host = null ) {
	if ( null === $host ) {
		$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
	}
	$host  = strtolower( preg_replace( '/:\d+$/', '', (string) $host ) );
	$local = in_array( wp_get_environment_type(), array( 'local', 'development' ), true )
		|| in_array( $host, array( '', 'localhost', '127.0.0.1', '[::1]' ), true )
		|| (bool) preg_match( '/\.(local|test|localhost)$/', $host );
	return (bool) apply_filters( 'lk_core_is_local_site', $local, $host );
}

/**
 * True when the current request reached the visitor over https (directly or through a proxy that says so).
 *
 * @return bool
 */
function lk_core_request_is_https() {
	if ( is_ssl() ) {
		return true;
	}
	$proto = isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) ) : '';
	return 'https' === strtolower( trim( explode( ',', $proto )[0] ) );
}

/**
 * HTTPS redirect (audit DEFECT-5). Returns the https URL the request should go to ('' when no redirect applies)
 * and, when $redirect is true, sends the 301 and stops.
 *
 * @param bool $redirect Send the redirect (false = only compute, used by tests).
 * @return string
 */
function lk_core_maybe_force_https( $redirect = true ) {
	if ( '1' !== (string) get_option( 'lk_force_https', '0' ) ) {
		return '';
	}
	if ( lk_core_is_local_site() || lk_core_request_is_https() ) {
		return '';
	}
	if ( ( defined( 'WP_CLI' ) && WP_CLI && $redirect ) || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
		return '';
	}
	$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
	$home = wp_parse_url( home_url(), PHP_URL_HOST );
	// Only redirect to the site's own host name (never to a host taken from a forged header).
	if ( '' === $host || strtolower( preg_replace( '/:\d+$/', '', $host ) ) !== strtolower( (string) $home ) ) {
		$host = (string) $home;
	}
	$target = 'https://' . $host . ( '' !== $uri && '/' === $uri[0] ? $uri : '/' );
	if ( $redirect ) {
		wp_safe_redirect( $target, 301, 'Lans Kitchen' );
		exit;
	}
	return $target;
}

/**
 * Run the HTTPS check early on front-end and admin requests.
 */
function lk_core_https_on_init() {
	lk_core_maybe_force_https( true );
}

/**
 * HSTS on https responses when HTTPS is forced (1 year; no preload, that is the owner's decision).
 */
function lk_core_hsts_header() {
	if ( '1' === (string) get_option( 'lk_force_https', '0' ) && ! lk_core_is_local_site() && lk_core_request_is_https() && ! headers_sent() ) {
		header( 'Strict-Transport-Security: max-age=31536000' );
	}
}

/**
 * No XML-RPC methods (the site uses no app or pingbacks).
 *
 * @return array
 */
function lk_core_xmlrpc_methods() {
	return array();
}

/**
 * Remove the X-Pingback header.
 *
 * @param array $headers Headers.
 * @return array
 */
function lk_core_remove_pingback_header( $headers ) {
	if ( is_array( $headers ) ) {
		unset( $headers['X-Pingback'] );
	}
	return $headers;
}

/**
 * /xmlrpc.php answers 403 (xmlrpc.php loads WordPress, so init runs before the server is created).
 */
function lk_core_block_xmlrpc() {
	if ( ! defined( 'XMLRPC_REQUEST' ) || ! XMLRPC_REQUEST ) {
		return;
	}
	status_header( 403 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	echo esc_html__( 'XML-RPC is disabled on this site.', 'lk' );
	exit;
}

/**
 * REST /wp/v2/users… is not public (audit SEC-2): visitors get 401, logged-in users keep it (editor UI).
 *
 * @param mixed           $result  Response so far.
 * @param WP_REST_Server  $server  Server.
 * @param WP_REST_Request $request Request.
 * @return mixed
 */
function lk_core_rest_hide_users( $result, $server, $request ) {
	if ( null !== $result || ! $request instanceof WP_REST_Request ) {
		return $result;
	}
	$route = strtolower( (string) $request->get_route() );
	if ( 0 !== strpos( $route, '/wp/v2/users' ) || is_user_logged_in() ) {
		return $result;
	}
	return new WP_Error(
		'lk_rest_users_hidden',
		__( 'Sorry, you are not allowed to list users.', 'lk' ),
		array( 'status' => 401 )
	);
}
