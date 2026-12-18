<?php
/**
 * REST: per-student Active / today / reviews, and the shared course catalog.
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
/**
 * Version string on a save request. Old cached scripts send neither.
 *
 * @param WP_REST_Request $request Request.
 * @return string
 */
function ath_c12_rest_client_version( $request ) {
	$header = (string) $request->get_header( 'x-ath-c12-client' );
	if ( $header !== '' ) {
		return $header;
	}
	$body = $request->get_json_params();
	if ( is_array( $body ) && isset( $body['clientVersion'] ) ) {
		return (string) $body['clientVersion'];
	}
	return '';
}

/**
 * True only when the open page is this plugin build.
 * A cached older script does not send the current version, so its save is refused.
 *
 * @param WP_REST_Request $request Request.
 * @return bool
 */
function ath_c12_rest_client_is_current( $request ) {
	$sent    = ath_c12_rest_client_version( $request );
	$current = ATH_C12_VERSION;
	if ( $sent === '' || strlen( $sent ) !== strlen( $current ) ) {
		return false;
	}
	return hash_equals( $current, $sent );
}

/**
 * Admin/editor can write session media into meta.
 * A save from a script older than this server is refused before any write.
 *
 * @param WP_REST_Request $request Request.
 * @return bool|WP_Error
 */
function ath_c12_rest_can_edit_post( $request ) {
	$post_id = (int) $request['id'];
	$post    = get_post( $post_id );
	if ( ! $post || ! ath_c12_is_student_post( $post ) ) {
		return false;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return false;
	}
	if ( ! ath_c12_rest_client_is_current( $request ) ) {
		return new WP_Error(
			'ath_c12_stale_client',
			__( 'This page is out of date. Reload it, then save again.', 'ath-course-12' ),
			array( 'status' => 409 )
		);
	}
	return true;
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
			'scope'  => 'catalog',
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
			'scope'  => 'catalog',
			'guides' => $clean,
		)
	);
}

/**
 * This student's Active strip (assigned sessions, in order).
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function ath_c12_rest_get_active( $request ) {
	$post_id = (int) $request['id'];
	return rest_ensure_response( ath_c12_active_rest_payload( $post_id, false ) );
}

/**
 * Save Active order and assigned sessions onto this student post.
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
	$active = null;
	if ( isset( $body['active'] ) ) {
		$active = $body['active'];
	} elseif ( isset( $body['slots'] ) ) {
		$active = $body['slots'];
	}
	if ( ! is_array( $active ) ) {
		return new WP_Error( 'ath_c12_bad_active', __( 'Active strip is missing.', 'ath-course-12' ), array( 'status' => 400 ) );
	}
	$clean = ath_c12_sanitize_active_slots( $active );
	if ( ! $clean ) {
		return new WP_Error( 'ath_c12_bad_active', __( 'Active strip is empty.', 'ath-course-12' ), array( 'status' => 400 ) );
	}
	ath_c12_save_student_state(
		$post_id,
		array(
			'active' => $clean,
		)
	);
	return rest_ensure_response( ath_c12_active_rest_payload( $post_id, true ) );
}

/**
 * @param int  $post_id Post ID.
 * @param bool $ok      Include ok on writes.
 * @return array<string, mixed>
 */
function ath_c12_active_rest_payload( $post_id, $ok ) {
	$slots = ath_c12_get_active_slots( $post_id );
	$assigned = array();
	if ( $slots ) {
		foreach ( $slots as $slot ) {
			$assigned[] = $slot['lessonId'];
		}
	}
	$payload = array(
		'postId'      => $post_id,
		'studentName' => get_the_title( $post_id ),
		'active'      => $slots ? $slots : array(),
		'assigned'    => $assigned,
		'today'       => ath_c12_has_today_meta( $post_id ) ? ath_c12_get_today( $post_id ) : null,
		'mode'        => ath_c12_get_mode( $post_id ),
	);
	if ( $ok ) {
		$payload['ok'] = true;
	}
	return $payload;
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
			'postId'    => $post_id,
			'scope'     => 'catalog',
			'templates' => ath_c12_get_bank( $post_id ),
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
			'ok'        => true,
			'postId'    => $post_id,
			'scope'     => 'catalog',
			'templates' => $clean,
		)
	);
}
