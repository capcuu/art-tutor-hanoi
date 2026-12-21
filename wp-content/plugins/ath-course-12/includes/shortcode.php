<?php
/**
 * Shortcode [ath_course_12] and render helper.
 *
 * @package ATH_Course_12
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register shortcode.
 */
function ath_c12_register_shortcode() {
	add_shortcode( 'ath_course_12', 'ath_c12_shortcode' );
}

/**
 * Render the course block.
 *
 * Attributes:
 * - post_id: student post (default: current)
 * - role: parent|teacher|admin (default: auto)
 * - force: 1 to show even when meta not enabled (editor preview)
 *
 * @param array<string, string>|string $atts Shortcode atts.
 * @return string
 */
function ath_c12_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'post_id' => '0',
			'role'    => '',
			'force'   => '0',
		),
		$atts,
		'ath_course_12'
	);

	$post_id = (int) $atts['post_id'];
	if ( $post_id < 1 ) {
		$post_id = get_the_ID() ? (int) get_the_ID() : 0;
	}

	if ( $post_id < 1 ) {
		return '';
	}

	$force = $atts['force'] === '1' || $atts['force'] === 'true';
	if ( ! $force && ! ath_c12_is_enabled( $post_id ) ) {
		return '';
	}

	return ath_c12_render_block( $post_id, $atts['role'] );
}

/**
 * Build HTML for the course block and enqueue assets.
 *
 * @param int    $post_id Student post ID.
 * @param string $role    Optional forced role.
 * @return string
 */
function ath_c12_render_block( $post_id, $role = '' ) {
	$post_id = (int) $post_id;
	$role    = ath_c12_resolve_role( $role );
	$config  = ath_c12_front_config( $post_id, $role );

	ath_c12_enqueue_assets( $config );

	ob_start();
	$template = ATH_C12_DIR . 'templates/course-block.php';
	if ( is_readable( $template ) ) {
		include $template;
	}
	return (string) ob_get_clean();
}
