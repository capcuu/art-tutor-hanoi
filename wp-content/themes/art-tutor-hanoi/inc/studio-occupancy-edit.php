<?php
/**
 * Editable studio occupancy cell marks (closed / open / class label).
 * Editor: WordPress user "art tutor hanoi" / arttutorhanoi@gmail.com.
 * - Date overlays: one day only (Y-m-d|HH:MM)
 * - Weekly rules: every same weekday + time (Mon|18:30)
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

const ATH_OCC_OVERLAYS_OPTION = 'ath_occ_cell_overlays';
const ATH_OCC_WEEKLY_OPTION   = 'ath_occ_weekly_rules';
const ATH_OCC_EDITOR_LOGIN    = 'art tutor hanoi';
const ATH_OCC_EDITOR_EMAIL    = 'arttutorhanoi@gmail.com';

/**
 * Whether the current user may edit occupancy cell marks.
 */
function ath_occ_can_edit() {
	if ( ! is_user_logged_in() ) {
		return false;
	}

	$user  = wp_get_current_user();
	$login = strtolower( trim( (string) $user->user_login ) );
	$email = strtolower( trim( (string) $user->user_email ) );

	return $login === ATH_OCC_EDITOR_LOGIN || $email === ATH_OCC_EDITOR_EMAIL;
}

/**
 * @return array<string, array{mode: string, text?: string}>
 */
function ath_occ_get_overlays() {
	return ath_occ_normalize_map( get_option( ATH_OCC_OVERLAYS_OPTION, array() ), 'date' );
}

/**
 * @return array<string, array{mode: string, text?: string}>
 */
function ath_occ_get_weekly_rules() {
	return ath_occ_normalize_map( get_option( ATH_OCC_WEEKLY_OPTION, array() ), 'weekly' );
}

/**
 * @param mixed  $raw  Option value.
 * @param string $kind date|weekly.
 * @return array<string, array{mode: string, text?: string}>
 */
function ath_occ_normalize_map( $raw, $kind ) {
	if ( ! is_array( $raw ) ) {
		return array();
	}

	$out = array();
	foreach ( $raw as $key => $row ) {
		$norm = ath_occ_normalize_entry( $key, $row, $kind );
		if ( $norm ) {
			$out[ $norm['key'] ] = $norm['value'];
		}
	}

	return $out;
}

/**
 * @param mixed  $key  Entry key.
 * @param mixed  $row  Entry row.
 * @param string $kind date|weekly.
 * @return array{key: string, value: array{mode: string, text?: string}}|null
 */
function ath_occ_normalize_entry( $key, $row, $kind ) {
	$key = is_string( $key ) ? trim( $key ) : '';
	if ( 'weekly' === $kind ) {
		if ( ! preg_match( '/^(Mon|Tue|Wed|Thu|Fri|Sat|Sun)\|\d{2}:\d{2}$/', $key ) ) {
			return null;
		}
	} elseif ( ! preg_match( '/^\d{4}-\d{2}-\d{2}\|\d{2}:\d{2}$/', $key ) ) {
		return null;
	}

	if ( ! is_array( $row ) ) {
		return null;
	}

	$mode = isset( $row['mode'] ) ? sanitize_key( (string) $row['mode'] ) : '';
	if ( ! in_array( $mode, array( 'open', 'closed', 'label' ), true ) ) {
		return null;
	}

	$value = array( 'mode' => $mode );
	if ( 'label' === $mode ) {
		$text = isset( $row['text'] ) ? sanitize_text_field( (string) $row['text'] ) : '';
		$text = trim( $text );
		if ( $text === '' ) {
			return null;
		}
		$value['text'] = $text;
	}

	// F = Full (no more students). Not used with X (closed).
	if ( 'closed' !== $mode && ! empty( $row['full'] ) ) {
		$value['full'] = true;
	}

	return array(
		'key'   => $key,
		'value' => $value,
	);
}

/**
 * Weekday abbrev (Mon…Sun) for a Y-m-d date in Vietnam time.
 *
 * @param string $date Y-m-d.
 * @return string
 */
function ath_occ_weekday_from_date( $date ) {
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
		return '';
	}

	try {
		$dt = new DateTimeImmutable( $date . ' 12:00:00', new DateTimeZone( 'Asia/Ho_Chi_Minh' ) );
	} catch ( Exception $e ) {
		return '';
	}

	return $dt->format( 'D' ); // Mon, Tue, …
}

/**
 * Persist a date-only overlay.
 *
 * @param string $date Y-m-d.
 * @param string $time HH:MM.
 * @param string $mode open|closed|label.
 * @param string $text Label text.
 * @return true|WP_Error
 */
function ath_occ_save_overlay( $date, $time, $mode, $text = '', $full = false ) {
	$date = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : '';
	$time = preg_match( '/^\d{2}:\d{2}$/', $time ) ? $time : '';
	if ( $date === '' || $time === '' ) {
		return new WP_Error( 'ath_occ_bad_key', 'Invalid date or time.', array( 'status' => 400 ) );
	}

	$key  = $date . '|' . $time;
	$norm = ath_occ_normalize_entry(
		$key,
		array(
			'mode' => $mode,
			'text' => $text,
			'full' => (bool) $full,
		),
		'date'
	);
	if ( ! $norm ) {
		return new WP_Error( 'ath_occ_bad_value', 'Invalid overlay.', array( 'status' => 400 ) );
	}

	$all         = ath_occ_get_overlays();
	$all[ $key ] = $norm['value'];
	$all         = ath_occ_prune_overlays( $all );
	update_option( ATH_OCC_OVERLAYS_OPTION, $all, false );

	return true;
}

/**
 * Persist a weekly rule (every same weekday + time). Clears same-day date overlay so weekly applies.
 *
 * @param string $date Y-m-d (used to derive weekday).
 * @param string $time HH:MM.
 * @param string $mode open|closed|label.
 * @param string $text Label text.
 * @return true|WP_Error
 */
function ath_occ_save_weekly_rule( $date, $time, $mode, $text = '', $full = false ) {
	$date = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : '';
	$time = preg_match( '/^\d{2}:\d{2}$/', $time ) ? $time : '';
	$day  = ath_occ_weekday_from_date( $date );
	if ( $date === '' || $time === '' || $day === '' ) {
		return new WP_Error( 'ath_occ_bad_key', 'Invalid date or time.', array( 'status' => 400 ) );
	}

	$key  = $day . '|' . $time;
	$norm = ath_occ_normalize_entry(
		$key,
		array(
			'mode' => $mode,
			'text' => $text,
			'full' => (bool) $full,
		),
		'weekly'
	);
	if ( ! $norm ) {
		return new WP_Error( 'ath_occ_bad_value', 'Invalid weekly rule.', array( 'status' => 400 ) );
	}

	$all         = ath_occ_get_weekly_rules();
	$all[ $key ] = $norm['value'];
	update_option( ATH_OCC_WEEKLY_OPTION, $all, false );

	// Drop date override for this cell so the weekly rule shows immediately.
	$overlays = ath_occ_get_overlays();
	$date_key = $date . '|' . $time;
	if ( isset( $overlays[ $date_key ] ) ) {
		unset( $overlays[ $date_key ] );
		update_option( ATH_OCC_OVERLAYS_OPTION, $overlays, false );
	}

	return true;
}

/**
 * @param array<string, array{mode: string, text?: string}> $all Overlays.
 * @return array<string, array{mode: string, text?: string}>
 */
function ath_occ_prune_overlays( $all ) {
	$cutoff = gmdate( 'Y-m-d', time() - 90 * DAY_IN_SECONDS );
	$out    = array();
	foreach ( $all as $key => $row ) {
		$date = substr( $key, 0, 10 );
		if ( $date < $cutoff ) {
			continue;
		}
		$out[ $key ] = $row;
	}

	return $out;
}

/**
 * REST API for cell overlays / weekly rules.
 */
function ath_occ_register_rest() {
	register_rest_route(
		'ath/v1',
		'/occ-cell',
		array(
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => 'ath_occ_rest_get',
				'permission_callback' => '__return_true',
			),
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => 'ath_occ_rest_save',
				'permission_callback' => 'ath_occ_can_edit',
				'args'                => array(
					'date'   => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'time'   => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'mode'   => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_key',
					),
					'text'   => array(
						'required'          => false,
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'weekly' => array(
						'required' => false,
						'type'     => 'boolean',
						'default'  => false,
					),
					'full'   => array(
						'required' => false,
						'type'     => 'boolean',
						'default'  => false,
					),
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'ath_occ_register_rest' );

/**
 * @return WP_REST_Response
 */
function ath_occ_rest_get() {
	return rest_ensure_response(
		array(
			'overlays'    => ath_occ_get_overlays(),
			'weeklyRules' => ath_occ_get_weekly_rules(),
			'canEdit'     => ath_occ_can_edit(),
		)
	);
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function ath_occ_rest_save( WP_REST_Request $request ) {
	$weekly = rest_sanitize_boolean( $request->get_param( 'weekly' ) );
	$date   = (string) $request->get_param( 'date' );
	$time   = (string) $request->get_param( 'time' );
	$mode   = (string) $request->get_param( 'mode' );
	$text   = (string) $request->get_param( 'text' );
	$full   = rest_sanitize_boolean( $request->get_param( 'full' ) );

	// F applies to the selected date only; never save it as a weekly rule.
	if ( $full ) {
		$weekly = false;
	}

	$result = $weekly
		? ath_occ_save_weekly_rule( $date, $time, $mode, $text, $full )
		: ath_occ_save_overlay( $date, $time, $mode, $text, $full );

	if ( is_wp_error( $result ) ) {
		return $result;
	}

	return rest_ensure_response(
		array(
			'ok'          => true,
			'overlays'    => ath_occ_get_overlays(),
			'weeklyRules' => ath_occ_get_weekly_rules(),
		)
	);
}
