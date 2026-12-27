<?php
/**
 * Legacy URL 301 redirects — old slugs → current theme URLs.
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

/**
 * Map legacy path (no leading/trailing slash) → absolute redirect URL.
 *
 * @return array<string, string>
 */
function ath_legacy_redirect_paths() {
	$map = array(
		'book-a-trial-art-session-art-tutor-hanoi' => ath_page_url( 'book' ),
		'last-minute-art-class-hanoi'              => ath_page_url( 'book' ),
		'meet-the-artists'                         => ath_page_url( 'about' ),
		'art-tutor-fine-art-courses-hanoi'         => ath_page_url( 'courses' ),
		'art-class-pricing-in-hanoi'               => ath_page_url( 'pricing' ),
		'art-tutor-for-kids-eng'                   => ath_page_url( 'kids-courses' ),
		'nude-drawing-class'                       => ath_experience_url( 'life-drawing' ),
		'nude-model-drawing-class-hanoi'           => ath_experience_url( 'life-drawing' ),
		'dare-to-draw-nude-drawing-class'          => ath_experience_url( 'life-drawing' ),
		'life-drawing-in-hanoi-join-live-model-session' => ath_experience_url( 'life-drawing' ),
		'art-classes-in-hanoi'                     => ath_page_url( 'courses' ),
		'the-best-english-speaking-art-classes-in-hanoi-2025' => ath_page_url( 'courses' ),
		'best-art-classes-in-hanoi-for-beginners-expats-2026-guide' => ath_page_url( 'courses' ),
		'1-day-creative-workshops-in-hanoi'        => ath_page_url( 'workshops' ),
		'top-5-art-workshops-in-hanoi-for-expats-travelers' => ath_page_url( 'workshops' ),
		'art-workshops-in-hanoi-for-travelers-2025' => ath_page_url( 'workshops' ),
		'art-class-in-hanoi-for-japanese-korean-students' => ath_page_url( 'kids-academic-west-lake' ),
		'drawing-and-painting-lessons-for-japanese-and-korean-families' => ath_page_url( 'kids-academic-west-lake' ),
		'best-place-for-japanese-women-learning-art-in-hanoi' => ath_page_url( 'kids-academic-west-lake' ),
		'best-korean-students-in-hanoi-art-classes' => ath_page_url( 'kids-academic-west-lake' ),
		'art-workshops-in-hanoi-for-japanesekoreanexpats' => ath_page_url( 'workshops' ),
		'ai-art-critique-trained-by-artists'              => ath_page_url( 'art-feedback' ),
	);

	return apply_filters( 'ath_legacy_redirect_paths', $map );
}

/**
 * Redirect legacy single-segment paths (301).
 */
function ath_handle_legacy_redirects() {
	if ( is_admin() ) {
		return;
	}

	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
	$path = wp_parse_url( $uri, PHP_URL_PATH );

	if ( ! is_string( $path ) || $path === '' ) {
		return;
	}

	$path = trim( $path, '/' );
	if ( $path === '' ) {
		return;
	}

	$map = ath_legacy_redirect_paths();
	if ( ! isset( $map[ $path ] ) ) {
		return;
	}

	$target = $map[ $path ];
	if ( ! $target || ! is_string( $target ) ) {
		return;
	}

	$query = wp_parse_url( $uri, PHP_URL_QUERY );
	if ( is_string( $query ) && $query !== '' ) {
		$target = $target . ( strpos( $target, '?' ) !== false ? '&' : '?' ) . $query;
	}

	wp_safe_redirect( $target, 301 );
	exit;
}

add_action( 'init', 'ath_handle_legacy_redirects', 1 );

/**
 * Redirect legacy Learner's artworks category archives → /students-artworks/.
 */
function ath_redirect_learner_artworks_category_archive() {
	if ( is_admin() ) {
		return;
	}

	$uri    = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
	$path   = wp_parse_url( $uri, PHP_URL_PATH );
	$target = null;

	if ( is_string( $path ) && $path !== '' ) {
		$path = trim( $path, '/' );
		foreach ( ath_learner_artwork_category_slugs() as $slug ) {
			$pattern = '#^category/' . preg_quote( $slug, '#' ) . '(?:/page/\d+)?$#';
			if ( $path === 'category/' . $slug || preg_match( $pattern, $path ) ) {
				$target = ath_students_artworks_url();
				break;
			}
		}
	}

	if ( ! $target && is_category() && ath_is_learner_artwork_category() ) {
		$target = ath_students_artworks_url();
	}

	if ( ! $target ) {
		return;
	}

	$query = wp_parse_url( $uri, PHP_URL_QUERY );
	if ( is_string( $query ) && $query !== '' ) {
		$target = $target . ( strpos( $target, '?' ) !== false ? '&' : '?' ) . $query;
	}

	wp_safe_redirect( $target, 301 );
	exit;
}

add_action( 'template_redirect', 'ath_redirect_learner_artworks_category_archive', 0 );

/**
 * 301 temporary Bluehost hostnames (*.mybluehost.me) to https://arttutorhanoi.com.
 * Path preserved. Canonical domain is never redirected.
 */
function ath_redirect_temp_bluehost_host() {
	if ( is_admin() || ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) || ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) ) {
		return;
	}

	// Prefer the early mu-plugin when present.
	if ( function_exists( 'ath_canonical_host_redirect' ) ) {
		return;
	}

	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : '';
	$host = preg_replace( '/:\d+$/', '', $host );
	if ( $host === '' || false === strpos( $host, 'mybluehost.me' ) ) {
		return;
	}
	if ( 'arttutorhanoi.com' === $host || 'www.arttutorhanoi.com' === $host ) {
		return;
	}

	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
	$path = wp_parse_url( $uri, PHP_URL_PATH );
	$path = is_string( $path ) ? $path : '/';

	if ( 0 === strpos( $path, '/website_c1e4d7c9/' ) ) {
		$path = substr( $path, strlen( '/website_c1e4d7c9' ) );
	} elseif ( '/website_c1e4d7c9' === $path ) {
		$path = '/';
	}

	$query  = wp_parse_url( $uri, PHP_URL_QUERY );
	$target = 'https://arttutorhanoi.com' . ( $path !== '' ? $path : '/' );
	if ( is_string( $query ) && $query !== '' ) {
		$target .= '?' . $query;
	}

	wp_redirect( $target, 301 );
	exit;
}

add_action( 'init', 'ath_redirect_temp_bluehost_host', 0 );
