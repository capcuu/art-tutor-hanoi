<?php
/**
 * Learner artwork header UI — portrait/name polish + admin control styles.
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

/**
 * Enqueue student header styles on learner artwork singles.
 */
function ath_student_header_ui_enqueue() {
	if ( ! is_singular( 'post' ) || ! function_exists( 'ath_is_learner_artwork_post' ) || ! ath_is_learner_artwork_post() ) {
		return;
	}

	$rel  = '/assets/css/student-header-ui.css';
	$path = ATH_THEME_DIR . $rel;
	if ( ! is_readable( $path ) ) {
		return;
	}

	wp_enqueue_style(
		'ath-student-header-ui',
		ATH_THEME_URI . $rel,
		array( 'ath-main' ),
		(string) filemtime( $path )
	);
}
add_action( 'wp_enqueue_scripts', 'ath_student_header_ui_enqueue', 120 );
