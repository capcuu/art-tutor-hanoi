<?php
/**
 * Plugin Name: ATH Canonical Host Redirect
 * Description: 301 redirect temporary Bluehost hostnames to https://arttutorhanoi.com (path preserved).
 * Author: Art Tutor Hanoi
 */

defined( 'ABSPATH' ) || exit;

/**
 * Redirect mybluehost.me hosts to the public canonical domain.
 */
function ath_canonical_host_redirect() {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
		return;
	}

	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : '';
	$host = preg_replace( '/:\d+$/', '', $host );
	if ( $host === '' || false === strpos( $host, 'mybluehost.me' ) ) {
		return;
	}

	// Never touch the real public domain.
	if ( 'arttutorhanoi.com' === $host || 'www.arttutorhanoi.com' === $host ) {
		return;
	}

	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
	$path = wp_parse_url( $uri, PHP_URL_PATH );
	$path = is_string( $path ) ? $path : '/';

	// Temp URL shape: https://zmu.xib.mybluehost.me/website_c1e4d7c9/...
	if ( 0 === strpos( $path, '/website_c1e4d7c9/' ) ) {
		$path = substr( $path, strlen( '/website_c1e4d7c9' ) );
	} elseif ( '/website_c1e4d7c9' === $path ) {
		$path = '/';
	}

	$query = wp_parse_url( $uri, PHP_URL_QUERY );
	$target = 'https://arttutorhanoi.com' . ( $path !== '' ? $path : '/' );
	if ( is_string( $query ) && $query !== '' ) {
		$target .= '?' . $query;
	}

	wp_redirect( $target, 301 );
	exit;
}

// Run on init before theme legacy slug redirects (which also fire on init).
add_action( 'init', 'ath_canonical_host_redirect', 0 );
