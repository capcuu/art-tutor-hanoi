<?php
/**
 * Temporary Bluehost hostnames (*.mybluehost.me) — 301 to the canonical domain, noindex otherwise.
 *
 * Server-level rules live in the repo-root .htaccess; this is the WordPress fallback
 * for installs where .htaccess is not applied.
 *
 * Live Bluehost may already define these functions via an untracked inc/legacy-redirects.php
 * or the mu-plugin ath-canonical-host-redirect.php, so every declaration is guarded and the
 * redirect hook is skipped when another implementation is present.
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

$ath_temp_host_redirect_elsewhere = function_exists( 'ath_redirect_temp_bluehost_host' )
	|| function_exists( 'ath_canonical_host_redirect' );

if ( ! function_exists( 'ath_canonical_origin' ) ) {
	/**
	 * Canonical public origin.
	 *
	 * @return string
	 */
	function ath_canonical_origin() {
		return (string) apply_filters( 'ath_canonical_origin', 'https://arttutorhanoi.com' );
	}
}

if ( ! function_exists( 'ath_is_temp_bluehost_host' ) ) {
	/**
	 * Whether the request host is a temporary Bluehost hostname.
	 *
	 * @return bool
	 */
	function ath_is_temp_bluehost_host() {
		$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
		$host = preg_replace( '/:\d+$/', '', $host );

		return is_string( $host ) && (bool) preg_match( '/(^|\.)mybluehost\.me$/', $host );
	}
}

if ( ! function_exists( 'ath_redirect_temp_bluehost_host' ) ) {
	/**
	 * 301 *.mybluehost.me to https://arttutorhanoi.com, same path and query.
	 * Skips WP-CLI, cron, AJAX, REST, wp-admin and wp-login so admin/dev work keeps running.
	 */
	function ath_redirect_temp_bluehost_host() {
		if ( ! ath_is_temp_bluehost_host() ) {
			return;
		}

		if ( ( defined( 'WP_CLI' ) && WP_CLI )
			|| ( defined( 'DOING_CRON' ) && DOING_CRON )
			|| ( defined( 'DOING_AJAX' ) && DOING_AJAX )
			|| ( defined( 'REST_REQUEST' ) && REST_REQUEST )
			|| is_admin()
		) {
			return;
		}

		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
		$path = wp_parse_url( $uri, PHP_URL_PATH );
		$path = is_string( $path ) && '' !== $path ? $path : '/';

		if ( preg_match( '#^/(wp-login\.php|wp-cron\.php|xmlrpc\.php|wp-json/)#', $path ) ) {
			return;
		}

		$path  = preg_replace( '#^/website_[a-z0-9]+(?=/|$)#i', '', $path );
		$path  = '' === $path ? '/' : $path;
		$query = wp_parse_url( $uri, PHP_URL_QUERY );

		$target = untrailingslashit( ath_canonical_origin() ) . $path;
		if ( is_string( $query ) && '' !== $query ) {
			$target .= '?' . $query;
		}

		wp_redirect( $target, 301, 'ATH Canonical Host' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- fixed canonical origin.
		exit;
	}
}

if ( ! $ath_temp_host_redirect_elsewhere ) {
	add_action( 'init', 'ath_redirect_temp_bluehost_host', 0 );
}

unset( $ath_temp_host_redirect_elsewhere );

if ( ! function_exists( 'ath_temp_bluehost_noindex_header' ) ) {
	/**
	 * X-Robots-Tag noindex for any temp-host response that is not redirected (admin, REST, AJAX).
	 */
	function ath_temp_bluehost_noindex_header() {
		if ( ! ath_is_temp_bluehost_host() || headers_sent() ) {
			return;
		}

		header( 'X-Robots-Tag: noindex, nofollow', true );
	}
}

add_action( 'send_headers', 'ath_temp_bluehost_noindex_header', 1 );
add_action( 'admin_init', 'ath_temp_bluehost_noindex_header', 1 );

if ( ! function_exists( 'ath_temp_bluehost_robots' ) ) {
	/**
	 * Robots meta and robots.txt noindex on temp hosts.
	 *
	 * @param array<string, mixed> $robots Robots directives.
	 * @return array<string, mixed>
	 */
	function ath_temp_bluehost_robots( $robots ) {
		if ( ath_is_temp_bluehost_host() ) {
			$robots['index']  = 'noindex';
			$robots['follow'] = 'nofollow';
		}

		return $robots;
	}
}

add_filter( 'wp_robots', 'ath_temp_bluehost_robots', 99 );
add_filter( 'rank_math/frontend/robots', 'ath_temp_bluehost_robots', 99 );
