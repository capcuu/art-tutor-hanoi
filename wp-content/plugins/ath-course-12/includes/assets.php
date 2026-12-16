<?php
/**
 * Front-end CSS/JS for the course block.
 *
 * @package ATH_Course_12
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the course stylesheet and script. Does not build the catalog.
 */
function ath_c12_enqueue_handles() {
	$css_path  = ATH_C12_DIR . 'assets/css/course.css';
	$js_path   = ATH_C12_DIR . 'assets/js/course-roadmap.js';
	$css_stamp = is_readable( $css_path ) ? (string) filemtime( $css_path ) : '';
	$js_stamp  = is_readable( $js_path ) ? (string) filemtime( $js_path ) : '';
	$css_ver   = ATH_C12_VERSION . ( $css_stamp !== '' ? '.' . $css_stamp : '' );
	$js_ver    = ATH_C12_VERSION . ( $js_stamp !== '' ? '.' . $js_stamp : '' );

	wp_enqueue_style(
		'ath-course-12',
		ATH_C12_URL . 'assets/css/course.css',
		array(),
		$css_ver
	);

	wp_enqueue_script(
		'ath-course-12-roadmap',
		ATH_C12_URL . 'assets/js/course-roadmap.js',
		array(),
		$js_ver,
		true
	);
}

/**
 * Enqueue course assets once when a block will render.
 *
 * @param array<string, mixed> $config Front config for localize.
 */
function ath_c12_enqueue_assets( $config ) {
	static $printed = null;

	ath_c12_enqueue_handles();

	$json = wp_json_encode( $config );
	if ( null === $printed ) {
		wp_add_inline_script(
			'ath-course-12-roadmap',
			'window.ATH_COURSE_12 = ' . $json . ';',
			'before'
		);
		$printed = $json;
		return;
	}

	// Same catalog already printed (early enqueue plus the block). Do not send it again.
	if ( $printed === $json ) {
		return;
	}

	// A later block on this page is a different student. Replace the config, then redraw.
	wp_add_inline_script(
		'ath-course-12-roadmap',
		'window.ATH_COURSE_12 = ' . $json . '; if (window.ATH_renderRoadmap) { window.ATH_renderRoadmap(); }',
		'after'
	);
	$printed = $json;
}
