<?php
/**
 * Kids exhibition register page UI polish (EN + VN).
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

/**
 * Kids exhibition registration pages (EN + VN).
 *
 * @param int|WP_Post|null $post Optional post. Defaults to current queried object.
 */
function ath_is_kids_exhibition_register_page( $post = null ) {
	$post = get_post( $post );
	if ( ! ( $post instanceof WP_Post ) || $post->post_type !== 'page' ) {
		return false;
	}

	if ( in_array( (int) $post->ID, array( 23001, 23002 ), true ) ) {
		return true;
	}

	if ( ! in_array( $post->post_name, array( 'register', 'dang-ky' ), true ) ) {
		return false;
	}

	$parent = get_post( (int) $post->post_parent );
	return $parent instanceof WP_Post
		&& in_array( $parent->post_name, array( 'kids-art-exhibition-en', 'kids-art-exhibition' ), true );
}

/**
 * Enqueue kids-register-ui.css on register pages.
 */
function ath_kids_register_ui_enqueue() {
	if ( ! ath_is_kids_exhibition_register_page() ) {
		return;
	}

	$rel  = '/assets/css/kids-register-ui.css';
	$path = ATH_THEME_DIR . $rel;
	if ( ! is_readable( $path ) ) {
		return;
	}

	wp_enqueue_style(
		'ath-kids-register-ui',
		ATH_THEME_URI . $rel,
		array( 'ath-main' ),
		(string) filemtime( $path )
	);
}
add_action( 'wp_enqueue_scripts', 'ath_kids_register_ui_enqueue', 99 );
