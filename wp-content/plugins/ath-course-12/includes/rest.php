<?php
/**
 * REST endpoints to persist session guides / bank into student post meta.
 *
 * @package ATH_Course_12
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register REST routes.
 */
function ath_c12_register_rest() {
	register_rest_route(
		'ath-course-12/v1',
		'/posts/(?P<id>\d+)/guides',
		array(
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => 'ath_c12_rest_get_guides',
				'permission_callback' => 'ath_c12_rest_can_read_post',
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			),
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => 'ath_c12_rest_save_guides',
				'permission_callback' => 'ath_c12_rest_can_edit_post',
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			),
		)
	);

	register_rest_route(
		'ath-course-12/v1',
		'/posts/(?P<id>\d+)/bank',
		array(
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => 'ath_c12_rest_get_bank',
				'permission_callback' => 'ath_c12_rest_can_read_post',
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			),
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => 'ath_c12_rest_save_bank',
				'permission_callback' => 'ath_c12_rest_can_edit_post',
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'ath_c12_register_rest' );

/**
 * @param WP_REST_Request $request Request.
 * @return bool
 */
function ath_c12_rest_can_read_post( $request ) {
	$post_id = (int) $request['id'];
	$post    = get_post( $post_id );
	if ( ! $post || ! ath_c12_is_student_post( $post ) ) {
		return false;
	}
	return 'publish' === $post->post_status || current_user_can( 'read_post', $post_id );
}

/**
 * Admin/editor can write session media into meta.
 *
 * @param WP_REST_Request $request Request.
 * @return bool
 */
function ath_c12_rest_can_edit_post( $request ) {
	$post_id = (int) $request['id'];
	$post    = get_post( $post_id );
	if ( ! $post || ! ath_c12_is_student_post( $post ) ) {
		return false;
	}
	return current_user_can( 'edit_post', $post_id );
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function ath_c12_rest_get_guides( $request ) {
	$post_id = (int) $request['id'];
	return rest_ensure_response(
		array(
			'postId' => $post_id,
			'guides' => ath_c12_get_guides( $post_id ),
		)
	);
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function ath_c12_rest_save_guides( $request ) {
	$post_id = (int) $request['id'];
	$body    = $request->get_json_params();
	if ( ! is_array( $body ) ) {
		$body = array();
	}
	$guides = isset( $body['guides'] ) ? $body['guides'] : $body;
	$clean  = ath_c12_save_guides( $post_id, $guides );
	return rest_ensure_response(
		array(
			'ok'     => true,
			'postId' => $post_id,
			'guides' => $clean,
		)
	);
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function ath_c12_rest_get_bank( $request ) {
	$post_id = (int) $request['id'];
	return rest_ensure_response(
		array(
			'postId'     => $post_id,
			'templates'  => ath_c12_get_bank( $post_id ),
		)
	);
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function ath_c12_rest_save_bank( $request ) {
	$post_id = (int) $request['id'];
	$body    = $request->get_json_params();
	if ( ! is_array( $body ) ) {
		$body = array();
	}
	$templates = isset( $body['templates'] ) ? $body['templates'] : $body;
	$clean     = ath_c12_save_bank( $post_id, $templates );
	return rest_ensure_response(
		array(
			'ok'         => true,
			'postId'     => $post_id,
			'templates'  => $clean,
		)
	);
}
