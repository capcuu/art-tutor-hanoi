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
		'/posts/(?P<id>\d+)/today',
		array(
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => 'ath_c12_rest_get_today',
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
				'callback'            => 'ath_c12_rest_save_today',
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
		'/posts/(?P<id>\d+)/reviews',
		array(
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => 'ath_c12_rest_get_reviews',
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
				'callback'            => 'ath_c12_rest_save_reviews',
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
		'/posts/(?P<id>\d+)/active',
		array(
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => 'ath_c12_rest_get_active',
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
				'callback'            => 'ath_c12_rest_save_active',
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
function ath_c12_rest_get_reviews( $request ) {
	$post_id = (int) $request['id'];
	return rest_ensure_response(
		array(
			'postId'  => $post_id,
			'reviews' => ath_c12_get_reviews( $post_id ),
		)
	);
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function ath_c12_rest_save_reviews( $request ) {
	$post_id = (int) $request['id'];
	$body    = $request->get_json_params();
	if ( ! is_array( $body ) ) {
		$body = array();
	}
	$reviews = isset( $body['reviews'] ) ? $body['reviews'] : $body;
	$clean   = ath_c12_save_reviews( $post_id, $reviews );
	return rest_ensure_response(
		array(
			'ok'      => true,
			'postId'  => $post_id,
			'reviews' => $clean,
		)
	);
}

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
function ath_c12_rest_get_today( $request ) {
	$post_id = (int) $request['id'];
	return rest_ensure_response(
		array(
			'postId'     => $post_id,
			'today'      => ath_c12_get_today( $post_id ),
			'todaySaved' => ath_c12_has_today_meta( $post_id ),
			'mode'       => ath_c12_get_mode( $post_id ),
		)
	);
}

/**
 * Persist Mark as Today into `_ath_c12_today` / `_ath_c12_mode`.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function ath_c12_rest_save_today( $request ) {
	$post_id = (int) $request['id'];
	$body    = $request->get_json_params();
	if ( ! is_array( $body ) ) {
		$body = array();
	}
	$today = isset( $body['today'] ) ? (int) $body['today'] : ( isset( $body['session'] ) ? (int) $body['session'] : 0 );
	if ( $today < 1 ) {
		return new WP_Error( 'ath_c12_bad_today', __( 'Invalid today session number.', 'ath-course-12' ), array( 'status' => 400 ) );
	}
	$mode = isset( $body['mode'] ) ? sanitize_key( (string) $body['mode'] ) : 'continue';
	ath_c12_save_student_state(
		$post_id,
		array(
			'today' => $today,
			'mode'  => $mode,
		)
	);
	return rest_ensure_response(
		array(
			'ok'         => true,
			'postId'     => $post_id,
			'today'      => ath_c12_get_today( $post_id ),
			'todaySaved' => true,
			'mode'       => ath_c12_get_mode( $post_id ),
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
 * @return WP_REST_Response
 */
function ath_c12_rest_get_active( $request ) {
	$post_id = (int) $request['id'];
	$active  = ath_c12_get_active_slots( $post_id );
	return rest_ensure_response(
		array(
			'postId' => $post_id,
			'active' => is_array( $active ) ? $active : array(),
		)
	);
}

/**
 * Persist the active session strip into `_ath_c12_active`.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function ath_c12_rest_save_active( $request ) {
	$post_id = (int) $request['id'];
	$body    = $request->get_json_params();
	if ( ! is_array( $body ) ) {
		$body = array();
	}
	$active = isset( $body['active'] ) ? $body['active'] : $body;
	$clean  = ath_c12_save_active_slots( $post_id, $active );
	if ( ! $clean ) {
		return new WP_Error( 'ath_c12_bad_active', __( 'No sessions to save.', 'ath-course-12' ), array( 'status' => 400 ) );
	}
	return rest_ensure_response(
		array(
			'ok'     => true,
			'postId' => $post_id,
			'active' => $clean,
		)
	);
}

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
