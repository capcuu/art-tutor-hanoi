<?php
/**
 * Publish the static course sample at /sample/.
 *
 * The pages stay in this theme's sample/ folder. The public /sample/ path is
 * already a real directory on the site, so Apache serves it before WordPress.
 * This copies the whitelist into that directory, and serves the same files
 * when a request still reaches WordPress.
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

/**
 * Files allowed at /sample/.
 *
 * @return array<string, string> Filename => Content-Type.
 */
function ath_sample_ui_files() {
	return array(
		'index.html'          => 'text/html; charset=UTF-8',
		'teacher.html'        => 'text/html; charset=UTF-8',
		'teacher-buoi-1.html' => 'text/html; charset=UTF-8',
		'teacher-buoi-3.html' => 'text/html; charset=UTF-8',
		'parent.html'         => 'text/html; charset=UTF-8',
		'admin.html'          => 'text/html; charset=UTF-8',
		'course.css'          => 'text/css; charset=UTF-8',
		'course-roadmap.js'   => 'text/javascript; charset=UTF-8',
	);
}

/**
 * Absolute path of one whitelisted sample file inside the theme.
 *
 * @param string $file Basename.
 * @return string Empty when the file is not allowed or not readable.
 */
function ath_sample_ui_source( $file ) {
	$files = ath_sample_ui_files();
	if ( ! isset( $files[ $file ] ) ) {
		return '';
	}

	$root = realpath( ATH_THEME_DIR . '/sample' );
	$path = realpath( ATH_THEME_DIR . '/sample/' . $file );
	if ( ! $root || ! $path || ! str_starts_with( $path, $root . DIRECTORY_SEPARATOR ) || ! is_readable( $path ) ) {
		return '';
	}

	return $path;
}

/**
 * Copy the sample into the web-root /sample/ directory once the theme copies change.
 */
function ath_sample_ui_publish_to_web_root() {
	if ( ! defined( 'ABSPATH' ) ) {
		return;
	}

	$stamp_parts = array();
	foreach ( array_keys( ath_sample_ui_files() ) as $file ) {
		$src = ath_sample_ui_source( $file );
		if ( '' === $src ) {
			return;
		}
		$hash = md5_file( $src );
		if ( ! is_string( $hash ) ) {
			return;
		}
		$stamp_parts[] = $file . ':' . $hash;
	}
	$stamp = md5( implode( '|', $stamp_parts ) );
	if ( get_option( 'ath_sample_ui_stamp' ) === $stamp ) {
		return;
	}

	$dest_root = trailingslashit( ABSPATH ) . 'sample';
	if ( ! is_dir( $dest_root ) && ! wp_mkdir_p( $dest_root ) ) {
		return;
	}

	$index = $dest_root . '/index.html';
	$keep  = $dest_root . '/scroll-homepage.html';
	if ( is_readable( $index ) && ! is_readable( $keep ) ) {
		$handle  = fopen( $index, 'rb' );
		$snippet = $handle ? fread( $handle, 1200 ) : '';
		if ( $handle ) {
			fclose( $handle );
		}
		if ( is_string( $snippet ) && str_contains( $snippet, 'Sample scroll homepage' ) ) {
			copy( $index, $keep );
		}
	}

	foreach ( array_keys( ath_sample_ui_files() ) as $file ) {
		$src  = ath_sample_ui_source( $file );
		$dest = $dest_root . '/' . $file;
		$tmp  = $dest . '.ath-tmp';
		if ( '' === $src || ! copy( $src, $tmp ) ) {
			return;
		}
		if ( ! rename( $tmp, $dest ) ) {
			wp_delete_file( $tmp );
			return;
		}
	}

	update_option( 'ath_sample_ui_stamp', $stamp, false );
}

/**
 * Basename requested under /sample/, or null when this request is not that path.
 *
 * @return string|null index.html for /sample/ itself.
 */
function ath_sample_ui_requested_file() {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	if ( ! is_string( $uri ) || '' === $uri ) {
		return null;
	}

	$path = wp_parse_url( $uri, PHP_URL_PATH );
	if ( ! is_string( $path ) ) {
		return null;
	}
	$path = rawurldecode( $path );

	$home = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	if ( is_string( $home ) ) {
		$home = untrailingslashit( $home );
		if ( '' !== $home && str_starts_with( $path, $home ) ) {
			$path = substr( $path, strlen( $home ) );
		}
	}

	if ( ! preg_match( '#^/sample(?:/([^/]+))?/?$#', $path, $matches ) ) {
		return null;
	}

	$file = isset( $matches[1] ) ? $matches[1] : '';
	return '' === $file ? 'index.html' : $file;
}

/**
 * Serve a whitelisted sample file when WordPress received the request.
 */
function ath_sample_ui_maybe_serve() {
	$file = ath_sample_ui_requested_file();
	if ( null === $file ) {
		return;
	}

	$files = ath_sample_ui_files();
	if ( ! isset( $files[ $file ] ) ) {
		return;
	}

	$src = ath_sample_ui_source( $file );
	if ( '' === $src ) {
		return;
	}

	status_header( 200 );
	header( 'Content-Type: ' . $files[ $file ] );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Robots-Tag: noindex, nofollow' );
	header( 'Cache-Control: no-cache, must-revalidate' );
	header( 'Content-Length: ' . (string) filesize( $src ) );
	readfile( $src );
	exit;
}

add_action(
	'init',
	static function () {
		if ( wp_doing_ajax() || wp_doing_cron() || ( defined( 'WP_INSTALLING' ) && WP_INSTALLING ) ) {
			return;
		}
		ath_sample_ui_publish_to_web_root();
		ath_sample_ui_maybe_serve();
	},
	0
);
