<?php
/**
 * Plugin Name: ATH Canonical Host Redirect
 * Description: 301 redirect temporary Bluehost hostnames (*.mybluehost.me) to https://arttutorhanoi.com (path preserved). Runs at mu-plugin load so it wins over WordPress canonical redirects on the DEV install that serves zmu.xib.mybluehost.me.
 * Author: Art Tutor Hanoi
 */

defined( 'ABSPATH' ) || exit;

/**
 * Immediate 301 for any *.mybluehost.me host → https://arttutorhanoi.com{path}?{query}.
 * Must not touch arttutorhanoi.com / www / dev.arttutorhanoi.com.
 */
(static function () {
	// Keep WP-CLI and cron on the install that loaded this file.
	if ( ( defined( 'WP_CLI' ) && WP_CLI ) || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
		return;
	}

	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : '';
	$host = preg_replace( '/:\d+$/', '', $host );
	if ( $host === '' || false === strpos( $host, 'mybluehost.me' ) ) {
		return;
	}

	// Never redirect the real public domain (also listed as alias on the prod vhost).
	if ( 'arttutorhanoi.com' === $host || 'www.arttutorhanoi.com' === $host ) {
		return;
	}

	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
	$path = parse_url( $uri, PHP_URL_PATH );
	$path = is_string( $path ) ? $path : '/';

	// Path-style temp URL: https://zmu.xib.mybluehost.me/website_c1e4d7c9/...
	if ( 0 === strpos( $path, '/website_c1e4d7c9/' ) ) {
		$path = substr( $path, strlen( '/website_c1e4d7c9' ) );
	} elseif ( '/website_c1e4d7c9' === $path ) {
		$path = '/';
	}

	if ( $path === '' ) {
		$path = '/';
	}

	$query  = parse_url( $uri, PHP_URL_QUERY );
	$target = 'https://arttutorhanoi.com' . $path;
	if ( is_string( $query ) && $query !== '' ) {
		$target .= '?' . $query;
	}

	if ( ! headers_sent() ) {
		header( 'X-Redirect-By: ATH Canonical Host', true );
		header( 'Location: ' . $target, true, 301 );
	}
	exit;
})();

/**
 * Named helper kept for theme fallback (legacy-redirects.php) detection.
 */
function ath_canonical_host_redirect() {
	// Redirect already handled at file load for mybluehost hosts.
}
