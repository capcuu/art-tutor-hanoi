<?php
/**
 * Snapshot of the live course database for the Google Sheet.
 *
 * The sheet write itself runs in n8n (daily 12:00 Asia/Ho_Chi_Minh, and when an
 * editor presses Save to Google Sheet). This file only builds the rows and
 * starts that job. It does not rebuild lessons from the curriculum.
 *
 * @package ATH_Course_12
 */

defined( 'ABSPATH' ) || exit;

const ATH_C12_SHEET_ID = '1zlX22CDcJuLDZEjTzWsVaTIpp_KJZ56ZCMPAuRweSdg';

/**
 * Stable course codes. kids is Course001, pencil basic 1 is Course002.
 *
 * @param string $course_id Catalog course id.
 * @return string
 */
function ath_c12_sheet_course_code( $course_id ) {
	static $map = null;
	if ( null === $map ) {
		$map  = array(
			'kids'            => 'Course001',
			'pencil-basic-1' => 'Course002',
		);
		$used = array_fill_keys( array_values( $map ), true );
		$n    = 3;
		foreach ( ath_c12_courses() as $row ) {
			$id = isset( $row['id'] ) ? (string) $row['id'] : '';
			if ( $id === '' || isset( $map[ $id ] ) ) {
				continue;
			}
			do {
				$code = 'Course' . str_pad( (string) $n, 3, '0', STR_PAD_LEFT );
				$n++;
			} while ( isset( $used[ $code ] ) );
			$map[ $id ]  = $code;
			$used[ $code ] = true;
		}
	}
	$course_id = (string) $course_id;
	return isset( $map[ $course_id ] ) ? $map[ $course_id ] : '';
}

/**
 * @param string $src Image URL.
 * @return string
 */
function ath_c12_sheet_image_line( $img ) {
	if ( ! is_array( $img ) ) {
		return '';
	}
	$src = isset( $img['src'] ) ? trim( (string) $img['src'] ) : '';
	return $src;
}

/**
 * Guide text for one saved guide. Empty when no guide is stored.
 *
 * @param array<string, mixed>|null $guide Guide.
 * @return array{goal:string,done:string,prepare:string,inclass:string,prepareImages:string,inclassImages:string}
 */
function ath_c12_sheet_guide_cells( $guide ) {
	$empty = array(
		'goal'           => '',
		'done'           => '',
		'prepare'        => '',
		'inclass'        => '',
		'prepareImages'  => '',
		'inclassImages'  => '',
	);
	if ( ! is_array( $guide ) || ! $guide ) {
		return $empty;
	}
	$prepare_images = array();
	foreach ( isset( $guide['examples'] ) && is_array( $guide['examples'] ) ? $guide['examples'] : array() as $img ) {
		$line = ath_c12_sheet_image_line( $img );
		if ( $line !== '' ) {
			$prepare_images[] = $line;
		}
	}
	$steps          = array();
	$inclass_images = array();
	$n              = 0;
	foreach ( isset( $guide['steps'] ) && is_array( $guide['steps'] ) ? $guide['steps'] : array() as $step ) {
		if ( ! is_array( $step ) ) {
			continue;
		}
		$n++;
		$block = $n . '. ' . trim( (string) ( $step['summary'] ?? '' ) );
		$body  = trim( (string) ( $step['body'] ?? '' ) );
		if ( $body !== '' && $body !== trim( (string) ( $step['summary'] ?? '' ) ) ) {
			$block .= "\n" . $body;
		}
		$steps[] = $block;
		foreach ( isset( $step['images'] ) && is_array( $step['images'] ) ? $step['images'] : array() as $img ) {
			$line = ath_c12_sheet_image_line( $img );
			if ( $line !== '' ) {
				$inclass_images[] = $n . '. ' . $line;
			}
		}
	}
	$prepare = array();
	foreach ( isset( $guide['prepare'] ) && is_array( $guide['prepare'] ) ? $guide['prepare'] : array() as $line ) {
		$line = trim( (string) $line );
		if ( $line !== '' ) {
			$prepare[] = $line;
		}
	}
	return array(
		'goal'    => trim( (string) ( $guide['goal'] ?? '' ) ),
		'done'    => trim( (string) ( $guide['done'] ?? '' ) ),
		'prepare'        => implode( "\n", $prepare ),
		'inclass'        => implode( "\n\n", $steps ),
		'prepareImages'  => implode( "\n", $prepare_images ),
		'inclassImages'  => implode( "\n", $inclass_images ),
	);
}

/**
 * @param array<string, mixed> $row Lesson card.
 * @return array{0:int,1:int,2:string}
 */
function ath_c12_sheet_lesson_sort( $row ) {
	$id     = (string) ( $row['id'] ?? '' );
	$course = ath_c12_normalize_course( isset( $row['course'] ) ? (string) $row['course'] : '', $id );
	$group  = 2;
	if ( 'kids' === $course ) {
		$group = 0;
	} elseif ( 'pencil-basic-1' === $course ) {
		$group = 1;
	}
	$n = 0;
	if ( preg_match( '/^a(\d+)$/', $id, $match ) ) {
		$n = (int) $match[1];
	} elseif ( ctype_digit( $id ) ) {
		$n = (int) $id;
	}
	return array( $group, $n, $id );
}

/**
 * Learner posts that already have course data. Does not invent students.
 *
 * @return array<int, array{id:int,name:string,active:array,today:string,reviews:array}>
 */
function ath_c12_sheet_students() {
	global $wpdb;
	$ids = $wpdb->get_col(
		"SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key IN ('_ath_c12_enabled','_ath_c12_active','_ath_c12_reviews','_ath_c12_today')"
	);
	$out = array();
	foreach ( $ids as $post_id ) {
		$post_id = (int) $post_id;
		$post    = get_post( $post_id );
		if ( ! $post || 'publish' !== $post->post_status ) {
			continue;
		}
		$active = ath_c12_get_active_slots( $post_id );
		$raw_reviews = get_post_meta( $post_id, '_ath_c12_reviews', true );
		$reviews     = array();
		if ( is_string( $raw_reviews ) && $raw_reviews !== '' ) {
			$decoded = json_decode( $raw_reviews, true );
			if ( is_array( $decoded ) ) {
				$reviews = ath_c12_sanitize_reviews( $decoded );
			}
		}
		$out[] = array(
			'id'      => $post_id,
			'name'    => get_the_title( $post_id ),
			'active'  => is_array( $active ) ? $active : array(),
			'today'   => ath_c12_has_today_meta( $post_id ) ? ath_c12_get_today( $post_id ) : '',
			'reviews' => $reviews,
		);
	}
	usort(
		$out,
		static function ( $a, $b ) {
			return $a['id'] <=> $b['id'];
		}
	);
	return $out;
}

/**
 * @param array<string, mixed> $review Review.
 * @return array{0:string,1:string}
 */
function ath_c12_sheet_review_cells( $review ) {
	if ( ! is_array( $review ) ) {
		return array( '', '' );
	}
	$stars = array();
	foreach ( isset( $review['marks'] ) && is_array( $review['marks'] ) ? $review['marks'] : array() as $mark ) {
		if ( ! is_array( $mark ) ) {
			continue;
		}
		$stars[] = trim( (string) ( $mark['label'] ?? '' ) ) . ': ' . (string) ( $mark['stars'] ?? '' );
	}
	$notes = array();
	foreach ( isset( $review['note'] ) && is_array( $review['note'] ) ? $review['note'] : array() as $part ) {
		if ( ! is_array( $part ) ) {
			continue;
		}
		$notes[] = trim( (string) ( $part['label'] ?? '' ) ) . ': ' . trim( (string) ( $part['text'] ?? '' ) );
	}
	return array( implode( "\n", $stars ), implode( "\n", $notes ) );
}

/**
 * Rows for the six live tabs, plus one stacked copy for the dated tab.
 *
 * @return array<string, mixed>
 */
function ath_c12_sheet_snapshot() {
	$tz   = new DateTimeZone( 'Asia/Ho_Chi_Minh' );
	$now  = new DateTime( 'now', $tz );
	$date = $now->format( 'Y-m-d' );

	$cat       = ath_c12_read_catalog_array();
	$templates = ( is_array( $cat ) && ! empty( $cat['templates'] ) && is_array( $cat['templates'] ) ) ? ath_c12_sanitize_bank( $cat['templates'] ) : array();
	$guides    = ( is_array( $cat ) && ! empty( $cat['guides'] ) && is_array( $cat['guides'] ) ) ? ath_c12_sanitize_guides( $cat['guides'] ) : array();
	$by_id     = array();
	foreach ( $templates as $row ) {
		$by_id[ (string) $row['id'] ] = $row;
	}
	usort(
		$templates,
		static function ( $a, $b ) {
			return ath_c12_sheet_lesson_sort( $a ) <=> ath_c12_sheet_lesson_sort( $b );
		}
	);

	$courses = array( array( 'Course code', 'Name' ) );
	foreach ( ath_c12_courses() as $row ) {
		$id = (string) ( $row['id'] ?? '' );
		$courses[] = array( ath_c12_sheet_course_code( $id ), (string) ( $row['name'] ?? '' ) );
	}

	$lessons = array( array( 'Course code', 'Lesson id', 'Name', 'Name (Vietnamese)', 'Goal', 'Done', 'Prepare', 'In class', 'Prepare images', 'In class images' ) );
	foreach ( $templates as $row ) {
		$id     = (string) $row['id'];
		$course = ath_c12_normalize_course( isset( $row['course'] ) ? (string) $row['course'] : '', $id );
		$guide  = isset( $guides[ $id ] ) ? ath_c12_sheet_guide_cells( $guides[ $id ] ) : ath_c12_sheet_guide_cells( null );
		$lessons[] = array(
			ath_c12_sheet_course_code( $course ),
			$id,
			(string) ( $row['name'] ?? '' ),
			(string) ( $row['nameVi'] ?? '' ),
			$guide['goal'],
			$guide['done'],
			$guide['prepare'],
			$guide['inclass'],
			$guide['prepareImages'],
			$guide['inclassImages'],
		);
	}

	$students = ath_c12_sheet_students();
	$student_rows = array( array( 'Student code', 'Name', 'Post id' ) );
	$session_rows = array( array( 'Student code', 'Position', 'Today', 'Lesson id', 'Course id', 'Card name' ) );
	$review_rows  = array( array( 'Student code', 'Lesson id', 'Stars', 'Note' ) );
	foreach ( $students as $student ) {
		$code = (string) $student['id'];
		$student_rows[] = array( $code, $student['name'], $code );
		$position = 0;
		foreach ( $student['active'] as $slot ) {
			$position++;
			$lesson_id = (string) ( $slot['lessonId'] ?? '' );
			$card      = isset( $by_id[ $lesson_id ] ) ? $by_id[ $lesson_id ] : array();
			$course    = ath_c12_normalize_course( isset( $card['course'] ) ? (string) $card['course'] : '', $lesson_id );
			$session_rows[] = array(
				$code,
				(string) $position,
				( (string) $student['today'] === (string) $position ) ? 'yes' : '',
				$lesson_id,
				ath_c12_sheet_course_code( $course ),
				(string) ( $card['name'] ?? '' ),
			);
			$saved = isset( $student['reviews'][ $lesson_id ] ) ? $student['reviews'][ $lesson_id ] : null;
			list( $stars, $note ) = ath_c12_sheet_review_cells( $saved );
			$review_rows[] = array( $code, $lesson_id, $stars, $note );
		}
	}

	$sheet = ATH_C12_SHEET_ID;
	$base  = 'https://docs.google.com/spreadsheets/d/' . $sheet . '/edit#gid=';
	$link  = static function ( $gid, $label ) use ( $base ) {
		return '=HYPERLINK("' . $base . $gid . '","' . $label . '")';
	};
	$index = array(
		array( 'Course database' ),
		array( 'Live WordPress catalog and the learner posts with a saved course. Blank goal, done, prepare, in class, and image cells mean no guide is saved. Prepare images are one URL per line. In class images start with the step number. Snapshot ' . $date . ' Asia/Saigon.' ),
		array( '' ),
		array( 'Tables' ),
		array( 'Table', 'What it holds', 'Open' ),
		array( 'Courses', 'One row per course', $link( '2059296552', 'Open Courses' ) ),
		array( 'Lessons', 'Every lesson, with its course code', $link( '47350056', 'Open Lessons' ) ),
		array( 'Students', 'One row per learner', $link( '2096924658', 'Open Students' ) ),
		array( 'Sessions', 'Session order for every learner', $link( '2100653187', 'Open Sessions' ) ),
		array( 'Reviews', 'After class stars and notes', $link( '857443269', 'Open Reviews' ) ),
		array( '' ),
		array( 'Courses' ),
		array( 'Course code', 'Name' ),
	);
	foreach ( array_slice( $courses, 1 ) as $row ) {
		$index[] = $row;
	}
	$index[] = array( '' );
	$index[] = array( count( $students ) === 1 ? 'Learner with a saved course' : 'Learners with a saved course' );
	$index[] = array( 'Student code', 'Name', 'Post id' );
	foreach ( array_slice( $student_rows, 1 ) as $row ) {
		$index[] = $row;
	}
	$orphans = array();
	foreach ( $guides as $guide_id => $guide ) {
		if ( isset( $by_id[ (string) $guide_id ] ) || ! is_array( $guide ) ) {
			continue;
		}
		$orphans[] = array( (string) $guide_id, trim( (string) ( $guide['title'] ?? '' ) ) );
	}
	if ( $orphans ) {
		$index[] = array( '' );
		$index[] = array( 'Guides saved with no course card' );
		$index[] = array( 'Guide id', 'Title' );
		foreach ( $orphans as $row ) {
			$index[] = $row;
		}
	}

	$tabs = array(
		'Index'    => $index,
		'Courses'  => $courses,
		'Lessons'  => $lessons,
		'Students' => $student_rows,
		'Sessions' => $session_rows,
		'Reviews'  => $review_rows,
	);

	$backup = array( array( 'Snapshot ' . $date . ' Asia/Saigon' ) );
	foreach ( $tabs as $name => $rows ) {
		$backup[] = array( '' );
		$backup[] = array( $name );
		foreach ( $rows as $row ) {
			$backup[] = $row;
		}
	}

	return array(
		'ok'          => true,
		'date'        => $date,
		'spreadsheetId' => $sheet,
		'tabs'        => $tabs,
		'backupRows'  => $backup,
	);
}

/**
 * Shared secret for the n8n job. Not the WordPress nonce.
 *
 * @return string
 */
function ath_c12_sheet_backup_key() {
	$key = (string) get_option( 'ath_c12_sheet_backup_key', '' );
	return $key;
}

/**
 * @param WP_REST_Request $request Request.
 * @return bool
 */
function ath_c12_sheet_backup_header_ok( $request ) {
	$key = ath_c12_sheet_backup_key();
	if ( $key === '' ) {
		return false;
	}
	$sent = (string) $request->get_header( 'x-ath-c12-backup' );
	if ( $sent === '' || strlen( $sent ) !== strlen( $key ) ) {
		return false;
	}
	return hash_equals( $key, $sent );
}

/**
 * Register the snapshot route.
 */
function ath_c12_register_sheet_backup() {
	register_rest_route(
		'ath-course-12/v1',
		'/sheet-backup',
		array(
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => 'ath_c12_rest_sheet_snapshot',
				'permission_callback' => 'ath_c12_sheet_backup_header_ok',
			),
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => 'ath_c12_rest_sheet_backup_now',
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
			),
		)
	);
}
add_action( 'rest_api_init', 'ath_c12_register_sheet_backup' );

/**
 * @return WP_REST_Response
 */
function ath_c12_rest_sheet_snapshot() {
	return rest_ensure_response( ath_c12_sheet_snapshot() );
}

/**
 * Ask n8n to write the snapshot now.
 *
 * @return WP_REST_Response|WP_Error
 */
function ath_c12_rest_sheet_backup_now() {
	$hook = (string) get_option( 'ath_c12_sheet_backup_hook', '' );
	$key  = ath_c12_sheet_backup_key();
	if ( $hook === '' || $key === '' ) {
		return new WP_Error( 'ath_c12_sheet_unconfigured', 'Google Sheet backup is not configured yet.', array( 'status' => 500 ) );
	}
	$response = wp_remote_post(
		$hook,
		array(
			'timeout' => 120,
			'headers' => array(
				'X-ATH-C12-Backup' => $key,
			),
		)
	);
	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'ath_c12_sheet_failed', $response->get_error_message(), array( 'status' => 502 ) );
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
	if ( $code < 200 || $code >= 300 || ! is_array( $body ) ) {
		return new WP_Error( 'ath_c12_sheet_failed', 'Google Sheet backup did not finish.', array( 'status' => 502 ) );
	}
	return rest_ensure_response( $body );
}
