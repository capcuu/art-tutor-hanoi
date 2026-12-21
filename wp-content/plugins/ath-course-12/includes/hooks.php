<?php
/**
 * Auto-inject course block on enabled student pages.
 *
 * @package ATH_Course_12
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register content filter and action hook.
 */
function ath_c12_register_hooks() {
	// After wpautop (10) and do_shortcode (11), so paragraph formatting cannot rewrite the block.
	add_filter( 'the_content', 'ath_c12_prepend_to_content', 12 );
	add_filter( 'the_content', 'ath_c12_defer_chartjs', 13 );
	add_action( 'ath_course_12_render', 'ath_c12_do_render_action', 10, 2 );
	add_filter( 'body_class', 'ath_c12_body_class' );
	add_action( 'wp_enqueue_scripts', 'ath_c12_maybe_enqueue_on_singular', 20 );
	add_action( 'wp_enqueue_scripts', 'ath_c12_dequeue_unused_student_css', 100 );
}

/**
 * Enqueue early on enabled student singulars (styles in head).
 */
function ath_c12_maybe_enqueue_on_singular() {
	if ( ! is_singular( 'post' ) ) {
		return;
	}
	$post_id = (int) get_queried_object_id();
	if ( $post_id < 1 || ! ath_c12_is_student_post( $post_id ) || ! ath_c12_is_enabled( $post_id ) ) {
		return;
	}
	// Styles and the script only. The block render attaches the catalog once.
	ath_c12_enqueue_handles();
}

/**
 * Drop Bluehost/Newfold utility CSS on student pages. The markup does not use it.
 */
function ath_c12_dequeue_unused_student_css() {
	if ( ! is_singular( 'post' ) ) {
		return;
	}
	$post_id = (int) get_queried_object_id();
	if ( $post_id < 1 || ! ath_c12_is_student_post( $post_id ) || ! ath_c12_is_enabled( $post_id ) ) {
		return;
	}
	wp_dequeue_style( 'nfd-wonder-blocks-utilities' );
	wp_deregister_style( 'nfd-wonder-blocks-utilities' );
	wp_dequeue_script( 'nfd-wonder-blocks-utilities' );
	wp_deregister_script( 'nfd-wonder-blocks-utilities' );
}

/**
 * The score chart boots on window load, so the library does not need to block parsing.
 *
 * @param string $content Post content.
 * @return string
 */
function ath_c12_defer_chartjs( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$post_id = (int) get_the_ID();
	if ( $post_id < 1 || ! ath_c12_is_enabled( $post_id ) ) {
		return $content;
	}
	return (string) preg_replace(
		'#<script src="https://cdn\.jsdelivr\.net/npm/chart\.js"></script>#',
		'<script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>',
		$content,
		1
	);
}

/**
 * Add sample body classes so ported CSS matches.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function ath_c12_body_class( $classes ) {
	if ( ! is_singular( 'post' ) ) {
		return $classes;
	}
	$post_id = get_the_ID();
	if ( ! $post_id || ! ath_c12_is_enabled( $post_id ) ) {
		return $classes;
	}
	$classes[] = 'sample';
	$classes[] = 'sample--suki';
	$classes[] = 'ath-course-12-page';
	$classes[] = 'sample--' . ath_c12_resolve_role();
	return $classes;
}

/**
 * Prepend the course block above the student gallery/body when enabled.
 *
 * Skips when the post content already contains the shortcode or a rendered block.
 *
 * @param string $content Post content.
 * @return string
 */
function ath_c12_prepend_to_content( $content ) {
	if ( is_admin() || ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	$post_id = get_the_ID();
	if ( ! $post_id || ! ath_c12_is_student_post( $post_id ) || ! ath_c12_is_enabled( $post_id ) ) {
		return $content;
	}

	if ( has_shortcode( (string) $content, 'ath_course_12' ) || false !== strpos( (string) $content, 'ath-course-12' ) ) {
		return $content;
	}

	/**
	 * Filter whether the plugin auto-prepends the course block.
	 *
	 * @param bool $auto    Default true.
	 * @param int  $post_id Student post ID.
	 */
	if ( ! apply_filters( 'ath_course_12_auto_inject', true, (int) $post_id ) ) {
		return $content;
	}

	$block = ath_c12_render_block( (int) $post_id );
	if ( $block === '' ) {
		return $content;
	}

	return $block . $content;
}

/**
 * Action: do_action( 'ath_course_12_render', $post_id, $role );
 *
 * @param int    $post_id Post ID.
 * @param string $role    Optional role.
 */
function ath_c12_do_render_action( $post_id = 0, $role = '' ) {
	$post_id = $post_id ? (int) $post_id : (int) get_the_ID();
	if ( $post_id < 1 ) {
		return;
	}
	if ( ! ath_c12_is_enabled( $post_id ) ) {
		return;
	}
	echo ath_c12_render_block( $post_id, $role ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- template escapes.
}
