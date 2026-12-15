<?php
/**
 * Plugin Name: ATH Dev Host Noindex
 * Description: Force noindex/nofollow on the DEV host (dev.arttutorhanoi.com) so it is not indexed as a duplicate of production. Does not affect arttutorhanoi.com. Logged-in editors keep normal access.
 * Author: Art Tutor Hanoi
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the current request is on the DEV hostname.
 *
 * @return bool
 */
function ath_is_dev_arttutor_host() {
	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : '';
	$host = preg_replace( '/:\d+$/', '', $host );

	return in_array( $host, array( 'dev.arttutorhanoi.com', 'www.dev.arttutorhanoi.com' ), true );
}

/**
 * HTTP header for crawlers (works even when SEO plugins rewrite meta tags).
 */
add_action(
	'send_headers',
	static function () {
		if ( ! ath_is_dev_arttutor_host() || headers_sent() ) {
			return;
		}
		header( 'X-Robots-Tag: noindex, nofollow', true );
	},
	0
);

/**
 * Core robots API (WP 5.7+).
 *
 * @param array<string, mixed> $robots Robots directives.
 * @return array<string, mixed>
 */
add_filter(
	'wp_robots',
	static function ( $robots ) {
		if ( ! ath_is_dev_arttutor_host() ) {
			return $robots;
		}
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
		unset( $robots['index'], $robots['follow'] );
		return $robots;
	},
	99
);

/**
 * Rank Math robots (DEV install uses seo-by-rank-math).
 *
 * @param array<string, string> $robots Rank Math robots array.
 * @return array<string, string>
 */
add_filter(
	'rank_math/frontend/robots',
	static function ( $robots ) {
		if ( ! ath_is_dev_arttutor_host() ) {
			return $robots;
		}
		$robots['index']  = 'noindex';
		$robots['follow'] = 'nofollow';
		return $robots;
	},
	99
);

/**
 * Treat DEV host as "Discourage search engines" without changing the stored option for other hosts.
 *
 * @param mixed $pre Short-circuit value.
 * @return mixed
 */
add_filter(
	'pre_option_blog_public',
	static function ( $pre ) {
		if ( ath_is_dev_arttutor_host() ) {
			return '0';
		}
		return $pre;
	}
);

/**
 * robots.txt: disallow all on DEV host.
 *
 * @param string $output robots.txt body.
 * @param bool   $public Whether the site is public.
 * @return string
 */
add_filter(
	'robots_txt',
	static function ( $output, $public ) {
		if ( ! ath_is_dev_arttutor_host() ) {
			return $output;
		}
		return "User-agent: *\nDisallow: /\n";
	},
	99,
	2
);
