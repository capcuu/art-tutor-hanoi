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

/** Meta: JSON active slots {sid, lessonId, artworkId}[]. Saved from a logged-in editor's browser. */
const ATH_C12_META_ACTIVE = '_ath_c12_active';

/** Meta: JSON session guides map { lessonId: { title, goal, done, unfinished, prepare, examples, steps, video, tip } }. */
const ATH_C12_META_GUIDES = '_ath_c12_guides';

/** Meta: JSON sessions bank templates [{ id, name, nameVi, goal, done, examples, course }]. */
const ATH_C12_META_BANK = '_ath_c12_bank';

/** Meta: JSON After class evaluations { lessonId: { marks, note } }. Parent sees a lesson only after it is complete. */
const ATH_C12_META_REVIEWS = '_ath_c12_reviews';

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
 * Whether today session meta is explicitly stored (vs PHP default).
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function ath_c12_has_today_meta( $post_id ) {
	$raw = get_post_meta( (int) $post_id, ATH_C12_META_TODAY, true );
	return is_string( $raw ) && $raw !== '' && (int) $raw >= 1;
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
 * Sanitize one media image row.
 *
 * @param mixed $img Raw image.
 * @return array{src:string,alt:string}|null
 */
function ath_c12_sanitize_media_image( $img ) {
	if ( ! is_array( $img ) ) {
		return null;
	}
	$raw_src = isset( $img['src'] ) ? (string) $img['src'] : '';
	if ( $raw_src === '' && isset( $img['url'] ) ) {
		$raw_src = (string) $img['url'];
	}
	// Prefer https Cloudinary URLs; allow data:image fallback from local FileReader.
	if ( strpos( $raw_src, 'data:image/' ) === 0 ) {
		$src = $raw_src;
	} else {
		$src = esc_url_raw( $raw_src );
	}
	if ( $src === '' ) {
		return null;
	}
	return array(
		'src' => $src,
		'alt' => isset( $img['alt'] ) ? sanitize_text_field( (string) $img['alt'] ) : '',
	);
}

/**
 * Sanitize guides map for post meta.
 *
 * @param mixed $guides Raw guides.
 * @return array<string, array<string, mixed>>
 */
function ath_c12_sanitize_guides( $guides ) {
	if ( ! is_array( $guides ) ) {
		return array();
	}
	$out = array();
	foreach ( $guides as $lesson_id => $guide ) {
		$id = sanitize_key( (string) $lesson_id );
		if ( $id === '' || ! is_array( $guide ) ) {
			continue;
		}
		$steps = array();
		if ( ! empty( $guide['steps'] ) && is_array( $guide['steps'] ) ) {
			foreach ( $guide['steps'] as $step ) {
				if ( ! is_array( $step ) ) {
					continue;
				}
				$images = array();
				if ( ! empty( $step['images'] ) && is_array( $step['images'] ) ) {
					foreach ( $step['images'] as $img ) {
						$clean = ath_c12_sanitize_media_image( $img );
						if ( $clean ) {
							$images[] = $clean;
						}
					}
				}
				$steps[] = array(
					'summary' => isset( $step['summary'] ) ? sanitize_text_field( (string) $step['summary'] ) : '',
					'body'    => isset( $step['body'] ) ? sanitize_textarea_field( (string) $step['body'] ) : '',
					'images'  => $images,
					'video'   => isset( $step['video'] ) ? esc_url_raw( (string) $step['video'] ) : '',
				);
			}
		}
		$row = array(
			'steps' => $steps,
			'video' => isset( $guide['video'] ) ? esc_url_raw( (string) $guide['video'] ) : '',
			'tip'   => isset( $guide['tip'] ) ? sanitize_textarea_field( (string) $guide['tip'] ) : '',
		);
		// Only write keys the payload actually has. Older saves omitted Prepare;
		// leaving the key off lets the front end keep the built-in teacher list.
		foreach ( array( 'title' ) as $text_key ) {
			if ( array_key_exists( $text_key, $guide ) ) {
				$row[ $text_key ] = sanitize_text_field( (string) $guide[ $text_key ] );
			}
		}
		foreach ( array( 'goal', 'done', 'unfinished' ) as $area_key ) {
			if ( array_key_exists( $area_key, $guide ) ) {
				$row[ $area_key ] = sanitize_textarea_field( (string) $guide[ $area_key ] );
			}
		}
		if ( array_key_exists( 'prepare', $guide ) && is_array( $guide['prepare'] ) ) {
			$prepare = array();
			foreach ( $guide['prepare'] as $item ) {
				$line = sanitize_text_field( (string) $item );
				if ( $line !== '' ) {
					$prepare[] = $line;
				}
			}
			$row['prepare'] = $prepare;
		}
		if ( array_key_exists( 'examples', $guide ) && is_array( $guide['examples'] ) ) {
			$examples = array();
			foreach ( $guide['examples'] as $img ) {
				$clean = ath_c12_sanitize_media_image( $img );
				if ( $clean ) {
					$examples[] = $clean;
				}
			}
			$row['examples'] = $examples;
		}
		$out[ $id ] = $row;
	}
	return $out;
}

/**
 * Sanitize bank templates for post meta.
 *
 * @param mixed $templates Raw templates.
 * @return array<int, array<string, mixed>>
 */
function ath_c12_sanitize_bank( $templates ) {
	if ( ! is_array( $templates ) ) {
		return array();
	}
	$out = array();
	foreach ( $templates as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$id = isset( $row['id'] ) ? sanitize_key( (string) $row['id'] ) : '';
		if ( $id === '' ) {
			continue;
		}
		$examples = array();
		if ( ! empty( $row['examples'] ) && is_array( $row['examples'] ) ) {
			foreach ( $row['examples'] as $img ) {
				$clean = ath_c12_sanitize_media_image( $img );
				if ( $clean ) {
					$examples[] = $clean;
				}
			}
		}
		$out[] = array(
			'id'       => $id,
			'name'     => isset( $row['name'] ) ? sanitize_text_field( (string) $row['name'] ) : $id,
			'nameVi'   => isset( $row['nameVi'] ) ? sanitize_text_field( (string) $row['nameVi'] ) : '',
			'goal'     => isset( $row['goal'] ) ? sanitize_textarea_field( (string) $row['goal'] ) : '',
			'done'     => isset( $row['done'] ) ? sanitize_textarea_field( (string) $row['done'] ) : '',
			'examples' => $examples,
			'course'   => ath_c12_normalize_course( isset( $row['course'] ) ? (string) $row['course'] : '', $id ),
		);
	}
	return $out;
}

/**
 * Guides from post meta, or empty array.
 *
 * @param int $post_id Post ID.
 * @return array<string, array<string, mixed>>
 */
function ath_c12_get_guides( $post_id ) {
	$raw = get_post_meta( (int) $post_id, ATH_C12_META_GUIDES, true );
	if ( is_string( $raw ) && $raw !== '' ) {
		$data = json_decode( $raw, true );
		return ath_c12_sanitize_guides( $data );
	}
	if ( is_array( $raw ) ) {
		return ath_c12_sanitize_guides( $raw );
	}
	return array();
}

/**
 * Whether the saved bank already has kids cards A1–A12 in order.
 *
 * @param array<int, array<string, mixed>> $templates Templates.
 * @return bool
 */
function ath_c12_bank_kids_current( $templates ) {
	$kids = array();
	foreach ( $templates as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$id     = isset( $row['id'] ) ? (string) $row['id'] : '';
		$course = isset( $row['course'] ) ? (string) $row['course'] : '';
		if ( 'kids' === $course || strpos( $id, 'c2-' ) === 0 || preg_match( '/^a\d+$/', $id ) ) {
			$kids[] = $row;
		}
	}
	$want = ath_c12_course2_lessons();
	if ( count( $kids ) !== count( $want ) ) {
		return false;
	}
	foreach ( $want as $i => $lesson ) {
		$kid_id   = isset( $kids[ $i ]['id'] ) ? (string) $kids[ $i ]['id'] : '';
		$kid_name = isset( $kids[ $i ]['name'] ) ? (string) $kids[ $i ]['name'] : '';
		if ( $kid_id !== $lesson['id'] || $kid_name !== $lesson['name'] ) {
			return false;
		}
	}
	return true;
}

/**
 * Drop saved kids cards and append the A1–A12 curriculum. Pencil basic 1 stays.
 *
 * @param array<int, array<string, mixed>> $templates Templates.
 * @return array<int, array<string, mixed>>
 */
function ath_c12_replace_kids_bank( $templates ) {
	$kept = array();
	foreach ( $templates as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$id     = isset( $row['id'] ) ? (string) $row['id'] : '';
		$course = isset( $row['course'] ) ? (string) $row['course'] : '';
		if ( 'kids' === $course || strpos( $id, 'c2-' ) === 0 || preg_match( '/^a\d+$/', $id ) ) {
			continue;
		}
		$kept[] = $row;
	}
	return array_merge( $kept, ath_c12_course2_lessons() );
}

function ath_c12_get_bank( $post_id ) {
	$post_id = (int) $post_id;
	$raw     = get_post_meta( $post_id, ATH_C12_META_BANK, true );
	$data    = array();
	if ( is_string( $raw ) && $raw !== '' ) {
		$decoded = json_decode( $raw, true );
		$data    = is_array( $decoded ) ? $decoded : array();
	} elseif ( is_array( $raw ) ) {
		$data = $raw;
	}
	if ( ! $data ) {
		return array();
	}
	$clean = ath_c12_sanitize_bank( $data );
	if ( $clean && ! ath_c12_bank_kids_current( $clean ) ) {
		$clean = ath_c12_sanitize_bank( ath_c12_replace_kids_bank( $clean ) );
		update_post_meta( $post_id, ATH_C12_META_BANK, wp_json_encode( $clean ) );
	}
	return $clean;
}

/**
 * Persist guides JSON into post meta.
 *
 * @param int   $post_id Post ID.
 * @param mixed $guides  Guides map.
 * @return array<string, array<string, mixed>> Sanitized guides written.
 */
/**
 * Keep only complete After class evaluations (at least 3 starred lines).
 *
 * @param mixed $reviews Raw reviews map.
 * @return array<string, array<string, mixed>>
 */
function ath_c12_sanitize_reviews( $reviews ) {
	if ( ! is_array( $reviews ) ) {
		return array();
	}
	$out = array();
	foreach ( $reviews as $lesson_id => $review ) {
		$id = sanitize_key( (string) $lesson_id );
		if ( $id === '' || ! is_array( $review ) ) {
			continue;
		}
		$marks = array();
		if ( ! empty( $review['marks'] ) && is_array( $review['marks'] ) ) {
			foreach ( $review['marks'] as $mark ) {
				if ( ! is_array( $mark ) ) {
					continue;
				}
				$stars = isset( $mark['stars'] ) ? (int) $mark['stars'] : 0;
				$label = isset( $mark['label'] ) ? sanitize_text_field( (string) $mark['label'] ) : '';
				if ( $label === '' || $stars < 1 || $stars > 3 ) {
					continue;
				}
				$marks[] = array(
					'label' => $label,
					'stars' => $stars,
				);
			}
		}
		if ( count( $marks ) < 3 ) {
			continue;
		}
		$note = array();
		if ( ! empty( $review['note'] ) && is_array( $review['note'] ) ) {
			foreach ( $review['note'] as $part ) {
				if ( ! is_array( $part ) ) {
					continue;
				}
				$label = isset( $part['label'] ) ? sanitize_text_field( (string) $part['label'] ) : '';
				$text  = isset( $part['text'] ) ? sanitize_text_field( (string) $part['text'] ) : '';
				if ( $label === '' || $text === '' ) {
					continue;
				}
				$note[] = array(
					'label' => $label,
					'text'  => $text,
				);
			}
		}
		$out[ $id ] = array(
			'marks' => $marks,
			'note'  => $note,
		);
	}
	return $out;
}

/**
 * After class evaluations from post meta.
 *
 * @param int $post_id Post ID.
 * @return array<string, array<string, mixed>>
 */
function ath_c12_get_reviews( $post_id ) {
	$raw = get_post_meta( (int) $post_id, ATH_C12_META_REVIEWS, true );
	if ( is_string( $raw ) && $raw !== '' ) {
		$data = json_decode( $raw, true );
		return ath_c12_sanitize_reviews( $data );
	}
	if ( is_array( $raw ) ) {
		return ath_c12_sanitize_reviews( $raw );
	}
	return array();
}

/**
 * Persist After class evaluations.
 *
 * @param int   $post_id Post ID.
 * @param mixed $reviews Reviews map.
 * @return array<string, array<string, mixed>>
 */
function ath_c12_save_reviews( $post_id, $reviews ) {
	$post_id = (int) $post_id;
	$clean   = ath_c12_sanitize_reviews( $reviews );
	update_post_meta( $post_id, ATH_C12_META_REVIEWS, wp_json_encode( $clean ) );
	return $clean;
}

/**
 * Persist guides JSON into post meta.
 *
 * @param int   $post_id Post ID.
 * @param mixed $guides  Guides map.
 * @return array<string, array<string, mixed>> Sanitized guides written.
 */
function ath_c12_save_guides( $post_id, $guides ) {
	$post_id = (int) $post_id;
	$clean   = ath_c12_sanitize_guides( $guides );
	update_post_meta( $post_id, ATH_C12_META_GUIDES, wp_json_encode( $clean ) );
	return $clean;
}

/**
 * Persist bank templates JSON into post meta.
 *
 * @param int   $post_id    Post ID.
 * @param mixed $templates  Templates list.
 * @return array<int, array<string, mixed>> Sanitized bank written.
 */
function ath_c12_save_bank( $post_id, $templates ) {
	$post_id = (int) $post_id;
	$clean   = ath_c12_sanitize_bank( $templates );
	update_post_meta( $post_id, ATH_C12_META_BANK, wp_json_encode( $clean ) );
	return $clean;
}

/**
 * Sanitize active-strip slots. Unknown or empty lesson ids are dropped.
 *
 * @param mixed $active Raw slots.
 * @return array<int, array{sid: string, lessonId: string, artworkId: string}>
 */
function ath_c12_sanitize_active_slots( $active ) {
	if ( ! is_array( $active ) ) {
		return array();
	}
	$out = array();
	foreach ( $active as $row ) {
		if ( ! is_array( $row ) || count( $out ) >= 80 ) {
			continue;
		}
		$lesson_id = isset( $row['lessonId'] ) ? sanitize_key( (string) $row['lessonId'] ) : '';
		if ( $lesson_id === '' && isset( $row['id'] ) ) {
			$lesson_id = sanitize_key( (string) $row['id'] );
		}
		if ( $lesson_id === '' ) {
			continue;
		}
		$sid = isset( $row['sid'] ) ? sanitize_key( (string) $row['sid'] ) : '';
		$art = isset( $row['artworkId'] ) ? sanitize_key( (string) $row['artworkId'] ) : '';
		$out[] = array(
			'sid'       => $sid !== '' ? $sid : ( 'slot-' . count( $out ) ),
			'lessonId'  => $lesson_id,
			'artworkId' => $art !== '' ? $art : ( 'art-' . count( $out ) ),
		);
	}
	return $out;
}

/**
 * Persist the active strip. An empty list does not wipe a previous save.
 *
 * @param int   $post_id Post ID.
 * @param mixed $active  Slots.
 * @return array<int, array{sid: string, lessonId: string, artworkId: string}>
 */
function ath_c12_save_active_slots( $post_id, $active ) {
	$clean = ath_c12_sanitize_active_slots( $active );
	if ( ! $clean ) {
		return array();
	}
	ath_c12_save_student_state(
		(int) $post_id,
		array(
			'active' => $clean,
		)
	);
	$stored = ath_c12_get_active_slots( (int) $post_id );
	return is_array( $stored ) ? $stored : array();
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

	$guides  = ath_c12_get_guides( $post_id );
	$bank    = ath_c12_get_bank( $post_id );
	$reviews = ath_c12_get_reviews( $post_id );

	$has_today = ath_c12_has_today_meta( $post_id );

	return array(
		'postId'          => $post_id,
		'version'         => ATH_C12_VERSION,
		'role'            => $role,
		// Null when unset so front-end can prefer localStorage until Admin saves Today.
		'today'           => $has_today ? ath_c12_get_today( $post_id ) : null,
		'todaySaved'      => $has_today,
		'mode'            => ath_c12_get_mode( $post_id ),
		'active'          => $active,
		'guides'          => $guides ? $guides : (object) array(),
		'reviews'         => $reviews ? $reviews : (object) array(),
		'bank'            => $bank,
		'storagePrefix'   => 'ath-c12-' . $post_id . '-',
		'studentName'     => get_the_title( $post_id ),
		'courseTitle'     => ath_c12_course_title(),
		'restUrl'         => esc_url_raw( rest_url() ),
		'restNonce'       => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
		// Logged-in editors can write the active strip. Guests still only have this browser.
		'canSave'         => is_user_logged_in() && current_user_can( 'edit_post', $post_id ),
		'mockAssignment'  => ! ( is_user_logged_in() && current_user_can( 'edit_post', $post_id ) ),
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
