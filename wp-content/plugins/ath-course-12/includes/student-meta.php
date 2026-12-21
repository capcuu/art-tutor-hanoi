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

/**
 * Meta: this student's Active strip, in order.
 * Each row is {sid, lessonId, artworkId}. lessonId is the assigned catalog card.
 * Shared artworkId on neighbors is a continue pair. Keyed by this learner post.
 */
const ATH_C12_META_ACTIVE = '_ath_c12_active';

/**
 * Legacy per-student guide JSON. Live guides live in the shared catalog option.
 * Kept so the one-time migration can copy older saves.
 */
const ATH_C12_META_GUIDES = '_ath_c12_guides';

/**
 * Legacy per-student bank JSON. Live card definitions live in the shared catalog option.
 */
const ATH_C12_META_BANK = '_ath_c12_bank';

/** Meta: JSON After class evaluations { lessonId: { marks, note } }. Per student. */
const ATH_C12_META_REVIEWS = '_ath_c12_reviews';

/** Option: shared catalog {v, courses, templates, guides}. Not keyed by student. */
const ATH_C12_OPTION_CATALOG = 'ath_c12_catalog';

/** Option: 1 after the one-time copy from legacy per-student bank/guides meta. */
const ATH_C12_OPTION_CATALOG_MIGRATED = 'ath_c12_catalog_migrated';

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
 * Sanitize Active strip rows for one student.
 *
 * Order is the assignment: each lessonId is a catalog card placed on this learner.
 *
 * @param mixed $slots Raw slots.
 * @return array<int, array<string, string>>
 */
/**
 * Lesson ids. Plain numbers stay as they are. A Course###### id keeps its casing.
 *
 * @param mixed $id Raw id.
 * @return string
 */
function ath_c12_sanitize_lesson_id( $id ) {
	$id = trim( (string) $id );
	if ( preg_match( '/^Course\d{6,}$/', $id ) ) {
		return $id;
	}
	if ( preg_match( '/^course(\d{6,})$/i', $id, $match ) ) {
		return 'Course' . $match[1];
	}
	return sanitize_key( $id );
}

function ath_c12_sanitize_active_slots( $slots ) {
	if ( ! is_array( $slots ) ) {
		return array();
	}
	$out = array();
	foreach ( $slots as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$lesson_id = '';
		if ( isset( $row['lessonId'] ) ) {
			$lesson_id = ath_c12_sanitize_lesson_id( $row['lessonId'] );
		} elseif ( isset( $row['id'] ) ) {
			$lesson_id = ath_c12_sanitize_lesson_id( $row['id'] );
		}
		if ( $lesson_id === '' ) {
			continue;
		}
		$sid = isset( $row['sid'] ) ? sanitize_text_field( (string) $row['sid'] ) : '';
		$art = isset( $row['artworkId'] ) ? sanitize_text_field( (string) $row['artworkId'] ) : '';
		if ( $sid === '' ) {
			$sid = 'slot-' . count( $out );
		}
		if ( $art === '' ) {
			$art = 'art-' . count( $out );
		}
		$out[] = array(
			'sid'       => substr( $sid, 0, 80 ),
			'lessonId'  => $lesson_id,
			'artworkId' => substr( $art, 0, 80 ),
		);
		if ( count( $out ) >= 200 ) {
			break;
		}
	}
	return $out;
}

/**
 * Active slots from this student post, or null when unset.
 *
 * @param int $post_id Post ID.
 * @return array<int, array<string, string>>|null
 */
function ath_c12_get_active_slots( $post_id ) {
	$raw = get_post_meta( (int) $post_id, ATH_C12_META_ACTIVE, true );
	if ( is_string( $raw ) && $raw !== '' ) {
		$data = json_decode( $raw, true );
	} elseif ( is_array( $raw ) ) {
		$data = $raw;
	} else {
		return null;
	}
	$out = ath_c12_sanitize_active_slots( $data );
	return $out ? $out : null;
}

/**
 * Whether this student has a saved Active strip.
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function ath_c12_has_active_meta( $post_id ) {
	return metadata_exists( 'post', (int) $post_id, ATH_C12_META_ACTIVE );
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
		$id = ath_c12_sanitize_lesson_id( $lesson_id );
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
		$id = isset( $row['id'] ) ? ath_c12_sanitize_lesson_id( $row['id'] ) : '';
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
 * Decode the shared catalog option. Does not migrate.
 *
 * @return array<string, mixed>|null
 */
function ath_c12_read_catalog_array() {
	$raw = get_option( ATH_C12_OPTION_CATALOG, '' );
	if ( ! is_string( $raw ) || $raw === '' ) {
		return null;
	}
	$data = json_decode( $raw, true );
	return is_array( $data ) ? $data : null;
}

/**
 * Course names stored in the shared catalog.
 *
 * @return array<int, array{id: string, name: string}>
 */
function ath_c12_sanitize_courses( $courses ) {
	if ( ! is_array( $courses ) ) {
		return array();
	}
	$out = array();
	foreach ( $courses as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$id   = isset( $row['id'] ) ? sanitize_key( (string) $row['id'] ) : '';
		$name = isset( $row['name'] ) ? sanitize_text_field( (string) $row['name'] ) : '';
		if ( $id === '' || $name === '' ) {
			continue;
		}
		$out[] = array(
			'id'   => $id,
			'name' => $name,
		);
	}
	return $out;
}

/**
 * Saved course names, or an empty list when the catalog has none yet.
 *
 * @return array<int, array{id: string, name: string}>
 */
function ath_c12_saved_courses() {
	$data = ath_c12_read_catalog_array();
	if ( ! $data || empty( $data['courses'] ) || ! is_array( $data['courses'] ) ) {
		return array();
	}
	return ath_c12_sanitize_courses( $data['courses'] );
}

/**
 * Merge a catalog patch into the shared option.
 *
 * @param array<string, mixed> $patch Keys: courses, templates, guides.
 * @return array<string, mixed>
 */
function ath_c12_write_catalog( $patch ) {
	$current = ath_c12_read_catalog_array();
	if ( ! is_array( $current ) ) {
		$current = array(
			'v'         => 1,
			'courses'   => array(),
			'templates' => array(),
			'guides'    => array(),
		);
	}
	if ( isset( $patch['courses'] ) ) {
		$current['courses'] = ath_c12_sanitize_courses( $patch['courses'] );
	}
	if ( isset( $patch['templates'] ) ) {
		$current['templates'] = ath_c12_sanitize_bank( $patch['templates'] );
	}
	if ( isset( $patch['guides'] ) ) {
		$current['guides'] = ath_c12_sanitize_guides( $patch['guides'] );
	}
	if ( empty( $current['courses'] ) ) {
		$current['courses'] = ath_c12_courses();
	}
	$current['v'] = 1;
	if ( empty( $current['guides'] ) || ! is_array( $current['guides'] ) ) {
		$current['guides'] = array();
	}
	update_option( ATH_C12_OPTION_CATALOG, ath_c12_encode_catalog( $current ), false );
	return $current;
}

/**
 * JSON for the catalog. Guides stay an object so lesson ids like "1" are not reindexed.
 *
 * @param array<string, mixed> $data Catalog.
 * @return string
 */
function ath_c12_encode_catalog( $data ) {
	if ( isset( $data['guides'] ) && is_array( $data['guides'] ) ) {
		$data['guides'] = (object) $data['guides'];
	}
	return wp_json_encode( $data );
}

/**
 * Copy legacy per-student bank and guides into the shared catalog once.
 */
function ath_c12_migrate_catalog_once() {
	static $ran = false;
	if ( $ran ) {
		return;
	}
	$ran = true;
	if ( get_option( ATH_C12_OPTION_CATALOG_MIGRATED ) ) {
		return;
	}
	if ( ath_c12_read_catalog_array() ) {
		update_option( ATH_C12_OPTION_CATALOG_MIGRATED, '1', false );
		return;
	}

	$ids = get_posts(
		array(
			'post_type'              => 'post',
			'post_status'            => array( 'publish', 'draft', 'private', 'pending' ),
			'posts_per_page'         => 100,
			'fields'                 => 'ids',
			'orderby'                => 'modified',
			'order'                  => 'ASC',
			'no_found_rows'          => true,
			'suppress_filters'       => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'meta_query'             => array(
				'relation' => 'OR',
				array(
					'key'     => ATH_C12_META_BANK,
					'compare' => 'EXISTS',
				),
				array(
					'key'     => ATH_C12_META_GUIDES,
					'compare' => 'EXISTS',
				),
			),
		)
	);

	$by_id     = array();
	$order     = array();
	$guides    = array();
	$has_cards = false;
	foreach ( $ids as $post_id ) {
		$bank_raw = get_post_meta( (int) $post_id, ATH_C12_META_BANK, true );
		$bank     = null;
		if ( is_string( $bank_raw ) && $bank_raw !== '' ) {
			$bank = json_decode( $bank_raw, true );
		} elseif ( is_array( $bank_raw ) ) {
			$bank = $bank_raw;
		}
		$clean_bank = is_array( $bank ) ? ath_c12_sanitize_bank( $bank ) : array();
		foreach ( $clean_bank as $row ) {
			$lid = $row['id'];
			if ( ! isset( $by_id[ $lid ] ) ) {
				$order[] = $lid;
			}
			$by_id[ $lid ] = $row;
			$has_cards     = true;
		}

		$guide_raw = get_post_meta( (int) $post_id, ATH_C12_META_GUIDES, true );
		$guide     = null;
		if ( is_string( $guide_raw ) && $guide_raw !== '' ) {
			$guide = json_decode( $guide_raw, true );
		} elseif ( is_array( $guide_raw ) ) {
			$guide = $guide_raw;
		}
		$clean_guides = is_array( $guide ) ? ath_c12_sanitize_guides( $guide ) : array();
		foreach ( $clean_guides as $lesson_id => $row ) {
			$guides[ $lesson_id ] = $row;
		}
	}

	if ( $has_cards || $guides ) {
		$templates = array();
		foreach ( $order as $lid ) {
			$templates[] = $by_id[ $lid ];
		}
		update_option(
			ATH_C12_OPTION_CATALOG,
			ath_c12_encode_catalog(
				array(
					'v'         => 1,
					'courses'   => ath_c12_courses(),
					'templates' => $templates,
					'guides'    => $guides ? $guides : array(),
				)
			),
			false
		);
	}
	update_option( ATH_C12_OPTION_CATALOG_MIGRATED, '1', false );
}

/**
 * Whether the shared catalog has saved cards or guides.
 *
 * @return bool
 */
function ath_c12_catalog_saved() {
	ath_c12_migrate_catalog_once();
	$data = ath_c12_read_catalog_array();
	if ( ! $data ) {
		return false;
	}
	$templates = ! empty( $data['templates'] ) && is_array( $data['templates'] );
	$guides    = ! empty( $data['guides'] ) && is_array( $data['guides'] );
	return $templates || $guides;
}

/**
 * Shared session guides (card teaching content).
 *
 * The post id is unused. Guides are not stored per student.
 *
 * @param int $post_id Unused. Kept so older callers stay valid.
 * @return array<string, array<string, mixed>>
 */
function ath_c12_get_guides( $post_id ) {
	unset( $post_id );
	ath_c12_migrate_catalog_once();
	$data = ath_c12_read_catalog_array();
	if ( ! $data || empty( $data['guides'] ) || ! is_array( $data['guides'] ) ) {
		return array();
	}
	return ath_c12_sanitize_guides( $data['guides'] );
}

/**
 * Whether the saved bank already has a card for every kids id A1–A12.
 *
 * Name and order are the editor's. A renamed or reordered card is still current.
 * Requiring the built-in title used to delete every kids card's goal, done, and pictures.
 *
 * @param array<int, array<string, mixed>> $templates Templates.
 * @return bool
 */
function ath_c12_bank_kids_current( $templates ) {
	$ids = array();
	foreach ( $templates as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$id = isset( $row['id'] ) ? (string) $row['id'] : '';
		if ( preg_match( '/^a\d+$/', $id ) ) {
			$ids[ $id ] = true;
		}
	}
	foreach ( ath_c12_course2_lessons() as $lesson ) {
		if ( empty( $ids[ $lesson['id'] ] ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Keep saved A1–A12 cards. Add a curriculum card only for an id that is missing.
 * Pencil basic 1 stays. Old c2- kids rows are left out.
 *
 * @param array<int, array<string, mixed>> $templates Templates.
 * @return array<int, array<string, mixed>>
 */
function ath_c12_replace_kids_bank( $templates ) {
	$kept  = array();
	$by_id = array();
	foreach ( $templates as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$id     = isset( $row['id'] ) ? (string) $row['id'] : '';
		$course = isset( $row['course'] ) ? (string) $row['course'] : '';
		if ( preg_match( '/^a\d+$/', $id ) ) {
			if ( ! isset( $by_id[ $id ] ) ) {
				$by_id[ $id ] = $row;
			}
			continue;
		}
		if ( 'kids' === $course || strpos( $id, 'c2-' ) === 0 ) {
			continue;
		}
		$kept[] = $row;
	}
	foreach ( ath_c12_course2_lessons() as $lesson ) {
		$id = $lesson['id'];
		$kept[] = isset( $by_id[ $id ] ) ? $by_id[ $id ] : $lesson;
	}
	return $kept;
}

/**
 * Shared session cards. The post id is unused.
 *
 * @param int $post_id Unused. Kept so older callers stay valid.
 * @return array<int, array<string, mixed>>
 */
function ath_c12_get_bank( $post_id ) {
	unset( $post_id );
	ath_c12_migrate_catalog_once();
	$data      = ath_c12_read_catalog_array();
	$templates = ( $data && ! empty( $data['templates'] ) && is_array( $data['templates'] ) ) ? $data['templates'] : array();
	if ( ! $templates ) {
		return array();
	}
	$clean = ath_c12_sanitize_bank( $templates );
	if ( $clean && ! ath_c12_bank_kids_current( $clean ) ) {
		$clean = ath_c12_sanitize_bank( ath_c12_replace_kids_bank( $clean ) );
		ath_c12_write_catalog( array( 'templates' => $clean ) );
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
		$id = ath_c12_sanitize_lesson_id( $lesson_id );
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
 * Persist guides into the shared catalog.
 *
 * @param int   $post_id Post ID of the page that saved. Not the storage key.
 * @param mixed $guides  Guides map.
 * @return array<string, array<string, mixed>> Sanitized guides written.
 */
function ath_c12_save_guides( $post_id, $guides ) {
	unset( $post_id );
	ath_c12_migrate_catalog_once();
	$clean = ath_c12_sanitize_guides( $guides );
	if ( ! $clean ) {
		return ath_c12_get_guides( 0 );
	}
	ath_c12_write_catalog( array( 'guides' => $clean ) );
	return $clean;
}

/**
 * Persist session cards into the shared catalog.
 *
 * @param int   $post_id   Post ID of the page that saved. Not the storage key.
 * @param mixed $templates Templates list.
 * @return array<int, array<string, mixed>> Sanitized bank written.
 */
function ath_c12_save_bank( $post_id, $templates ) {
	unset( $post_id );
	ath_c12_migrate_catalog_once();
	$clean = ath_c12_sanitize_bank( $templates );
	if ( ! $clean ) {
		return ath_c12_get_bank( 0 );
	}
	if ( ! ath_c12_bank_kids_current( $clean ) ) {
		$clean = ath_c12_sanitize_bank( ath_c12_replace_kids_bank( $clean ) );
	}
	ath_c12_write_catalog( array( 'templates' => $clean ) );
	return $clean;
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
		$slots = $data['active'];
		if ( is_string( $slots ) && $slots !== '' ) {
			$decoded = json_decode( $slots, true );
			$slots   = is_array( $decoded ) ? $decoded : array();
		}
		if ( null === $data['active'] || '' === $data['active'] ) {
			delete_post_meta( $post_id, ATH_C12_META_ACTIVE );
		} elseif ( is_array( $slots ) ) {
			$clean = ath_c12_sanitize_active_slots( $slots );
			if ( $clean ) {
				update_post_meta( $post_id, ATH_C12_META_ACTIVE, wp_json_encode( $clean ) );
			}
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

	$has_today   = ath_c12_has_today_meta( $post_id );
	$has_active  = ath_c12_has_active_meta( $post_id );
	$has_reviews = metadata_exists( 'post', $post_id, ATH_C12_META_REVIEWS );

	return array(
		'postId'          => $post_id,
		'version'         => ATH_C12_VERSION,
		'role'            => $role,
		// Null when unset so this browser can upload a not-yet-saved today mark once.
		'today'           => $has_today ? ath_c12_get_today( $post_id ) : null,
		'todaySaved'      => $has_today,
		'mode'            => ath_c12_get_mode( $post_id ),
		'active'          => $has_active ? $active : null,
		'activeSaved'     => $has_active && ! empty( $active ),
		'guides'          => $guides ? $guides : (object) array(),
		'reviews'         => $reviews ? $reviews : (object) array(),
		'reviewsSaved'    => $has_reviews,
		'bank'            => $bank,
		'courses'         => ath_c12_courses(),
		'catalogSaved'    => ath_c12_catalog_saved(),
		'storagePrefix'   => 'ath-c12-' . $post_id . '-',
		'studentName'     => get_the_title( $post_id ),
		'courseTitle'     => ath_c12_course_title(),
		'restUrl'         => esc_url_raw( rest_url() ),
		'restNonce'       => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
		'canSaveSheet'    => current_user_can( 'edit_posts' ),
		'mockAssignment'  => false,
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
