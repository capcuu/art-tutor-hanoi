<?php
/**
 * Runtime course data on learner artwork student posts.
 *
 * Students are normal posts in the Learner's artworks category (theme helper
 * ath_is_learner_artwork_post). There is no separate student CPT.
 *
 * Google Sheet is not read at runtime.
 *
 * @package ATH_Course_12
 */

defined( 'ABSPATH' ) || exit;

/** Meta: course enabled on this student page. */
const ATH_C12_META_ENABLED = '_ath_c12_enabled';

/** Meta: today's session number (1-based Active index). */
const ATH_C12_META_TODAY = '_ath_c12_today';

/** Meta: new | continue. */
const ATH_C12_META_MODE = '_ath_c12_mode';

/** Meta: JSON active slots {sid, lessonId, artworkId}[]. Optional; UI may still use localStorage. */
const ATH_C12_META_ACTIVE = '_ath_c12_active';

/**
 * Whether a post is a student profile the plugin can attach to.
 *
 * @param WP_Post|int|null $post Post.
 * @return bool
 */
function ath_c12_is_student_post( $post = null ) {
	$post = get_post( $post );
	if ( ! $post || 'post' !== $post->post_type ) {
		return false;
	}

	if ( function_exists( 'ath_is_learner_artwork_post' ) ) {
		return ath_is_learner_artwork_post( $post );
	}

	$slugs = array( 'learners-artworks', 'learner-s-artworks', 'learners-artwork' );
	foreach ( $slugs as $slug ) {
		if ( has_category( $slug, $post ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Course enabled for this student.
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function ath_c12_is_enabled( $post_id ) {
	return (string) get_post_meta( (int) $post_id, ATH_C12_META_ENABLED, true ) === '1';
}

/**
 * Today's session number.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function ath_c12_get_today( $post_id ) {
	$today = (string) get_post_meta( (int) $post_id, ATH_C12_META_TODAY, true );
	if ( $today === '' || (int) $today < 1 ) {
		return '2';
	}
	return $today;
}

/**
 * Mode: new or continue.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function ath_c12_get_mode( $post_id ) {
	$mode = (string) get_post_meta( (int) $post_id, ATH_C12_META_MODE, true );
	return $mode === 'new' ? 'new' : 'continue';
}

/**
 * Active slots from post meta, or null when unset (JS falls back to default / localStorage).
 *
 * @param int $post_id Post ID.
 * @return array<int, array<string, string>>|null
 */
function ath_c12_get_active_slots( $post_id ) {
	$raw = get_post_meta( (int) $post_id, ATH_C12_META_ACTIVE, true );
	if ( ! is_string( $raw ) || $raw === '' ) {
		return null;
	}
	$data = json_decode( $raw, true );
	if ( ! is_array( $data ) ) {
		return null;
	}
	$out = array();
	foreach ( $data as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$lesson_id = isset( $row['lessonId'] ) ? (string) $row['lessonId'] : ( isset( $row['id'] ) ? (string) $row['id'] : '' );
		if ( $lesson_id === '' ) {
			continue;
		}
		$out[] = array(
			'sid'       => isset( $row['sid'] ) ? (string) $row['sid'] : ( 'slot-' . count( $out ) ),
			'lessonId'  => $lesson_id,
			'artworkId' => isset( $row['artworkId'] ) ? (string) $row['artworkId'] : ( 'art-' . count( $out ) ),
		);
	}
	return empty( $out ) ? null : $out;
}

/**
 * Persist enabled / today / mode / optional active JSON.
 *
 * @param int                  $post_id Post ID.
 * @param array<string, mixed> $data    Keys: enabled, today, mode, active.
 */
function ath_c12_save_student_state( $post_id, $data ) {
	$post_id = (int) $post_id;
	if ( $post_id < 1 ) {
		return;
	}

	if ( array_key_exists( 'enabled', $data ) ) {
		update_post_meta( $post_id, ATH_C12_META_ENABLED, ! empty( $data['enabled'] ) ? '1' : '0' );
	}
	if ( array_key_exists( 'today', $data ) ) {
		$today = max( 1, (int) $data['today'] );
		update_post_meta( $post_id, ATH_C12_META_TODAY, (string) $today );
	}
	if ( array_key_exists( 'mode', $data ) ) {
		$mode = ( $data['mode'] === 'new' ) ? 'new' : 'continue';
		update_post_meta( $post_id, ATH_C12_META_MODE, $mode );
	}
	if ( array_key_exists( 'active', $data ) ) {
		if ( null === $data['active'] || '' === $data['active'] ) {
			delete_post_meta( $post_id, ATH_C12_META_ACTIVE );
		} elseif ( is_array( $data['active'] ) ) {
			update_post_meta( $post_id, ATH_C12_META_ACTIVE, wp_json_encode( array_values( $data['active'] ) ) );
		} elseif ( is_string( $data['active'] ) ) {
			update_post_meta( $post_id, ATH_C12_META_ACTIVE, $data['active'] );
		}
	}
}

/**
 * Front-end config object for the course block JS.
 *
 * @param int    $post_id Post ID.
 * @param string $role    parent|teacher|admin.
 * @return array<string, mixed>
 */
function ath_c12_front_config( $post_id, $role ) {
	$post_id = (int) $post_id;
	$active  = ath_c12_get_active_slots( $post_id );

	$cld_cloud = defined( 'ATH_C12_CLD_CLOUD' ) ? (string) ATH_C12_CLD_CLOUD : '';
	if ( $cld_cloud === '' ) {
		$cld_cloud = (string) get_option( 'ath_c12_cld_cloud', defined( 'CLD_CLOUD' ) ? (string) CLD_CLOUD : '' );
	}
	$cld_preset = defined( 'ATH_C12_CLD_UPLOAD_PRESET' ) ? (string) ATH_C12_CLD_UPLOAD_PRESET : '';
	if ( $cld_preset === '' ) {
		$cld_preset = (string) get_option( 'ath_c12_cld_upload_preset', '' );
	}
	$cld_folder = defined( 'ATH_C12_CLD_FOLDER' ) ? (string) ATH_C12_CLD_FOLDER : '';
	if ( $cld_folder === '' ) {
		$cld_folder = (string) get_option( 'ath_c12_cld_folder', 'ATH Course' );
	}

	return array(
		'postId'          => $post_id,
		'role'            => $role,
		'today'           => ath_c12_get_today( $post_id ),
		'mode'            => ath_c12_get_mode( $post_id ),
		'active'          => $active,
		'storagePrefix'   => 'ath-c12-' . $post_id . '-',
		'studentName'     => get_the_title( $post_id ),
		'courseTitle'     => ath_c12_course_title(),
		// Active strip reorder / bank replace still prefers browser localStorage
		// until an AJAX save path writes ATH_C12_META_ACTIVE from the admin UI.
		'mockAssignment'  => true,
		'canGrowActive'   => true,
		'cloudinary'      => apply_filters(
			'ath_c12_cloudinary',
			array(
				'cloudName'    => $cld_cloud,
				'uploadPreset' => $cld_preset,
				'folder'       => $cld_folder,
			)
		),
	);
}
