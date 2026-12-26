<?php
defined( 'ABSPATH' ) || exit;

/* ---------------------------------------------------------------------------
 * Settings
 * ------------------------------------------------------------------------- */

function ath_aic_defaults() {
	return array(
		'ath_ai_critique_mode'          => 'off',
		'ath_ai_critique_form_id'       => 41,
		'ath_ai_critique_page_id'       => 0,
		'ath_ai_critique_express_link'  => 'https://www.paypal.com/ncp/payment/GNMYEVXUPJYBQ',
		'ath_ai_critique_coaching_link' => 'https://www.paypal.com/ncp/payment/X86NQLKQX63GC',
		'ath_ai_critique_daily_limit'   => 2,
	);
}

function ath_aic_opt( $key ) {
	$d = ath_aic_defaults();
	return get_option( $key, $d[ $key ] ?? '' );
}


/** Date (Y-m-d, Asia/Saigon) through which critique text is stored in WordPress. Empty or past = off. */
function ath_aic_store_wp_until() {
	$until = trim( (string) get_option( 'ath_ai_critique_store_wp_until', '' ) );
	return $until;
}

/** True through the end of ath_ai_critique_store_wp_until in the site timezone (Asia/Saigon). */
function ath_aic_store_wp_enabled() {
	$until = ath_aic_store_wp_until();
	if ( $until === '' || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $until ) ) {
		return false;
	}
	try {
		$tz  = function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'Asia/Saigon' );
		$end = new DateTimeImmutable( $until . ' 23:59:59', $tz );
		$now = new DateTimeImmutable( 'now', $tz );
		return $now <= $end;
	} catch ( Exception $e ) {
		return false;
	}
}

function ath_aic_payload_from_stored( $row ) {
	if ( ! is_array( $row ) ) {
		return null;
	}
	$raw = isset( $row['ai_critique'] ) ? trim( (string) $row['ai_critique'] ) : '';
	if ( $raw === '' ) {
		return null;
	}
	$json = json_decode( $raw, true );
	if ( ! is_array( $json ) ) {
		return null;
	}
	$norm = ath_aic_normalize( $json );
	if ( ! $norm ) {
		return null;
	}
	unset( $norm['cta'] );
	return $norm;
}

function ath_aic_mode() {
	$m = (string) ath_aic_opt( 'ath_ai_critique_mode' );
	return in_array( $m, array( 'off', 'admin_test', 'live' ), true ) ? $m : 'off';
}

/** Is the AI flow active for the current request? */
function ath_aic_active_for_request() {
	$mode = ath_aic_mode();
	if ( 'live' === $mode ) {
		return true;
	}
	if ( 'admin_test' === $mode ) {
		return is_user_logged_in() && current_user_can( 'manage_options' );
	}
	return false;
}

function ath_aic_n8n_url() {
	return defined( 'ATH_N8N_CRITIQUE_URL' ) ? (string) ATH_N8N_CRITIQUE_URL : '';
}

function ath_aic_n8n_secret() {
	return defined( 'ATH_N8N_CRITIQUE_SECRET' ) ? (string) ATH_N8N_CRITIQUE_SECRET : '';
}

function ath_aic_table() {
	global $wpdb;
	return $wpdb->prefix . 'ath_ai_critique';
}

/* ---------------------------------------------------------------------------
 * Install
 * ------------------------------------------------------------------------- */

function ath_aic_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t       = ath_aic_table();
	$charset = $wpdb->get_charset_collate();
	$sql     = "CREATE TABLE {$t} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		token varchar(64) NOT NULL DEFAULT '',
		entry_id bigint(20) unsigned NOT NULL DEFAULT 0,
		sheet_row int(11) NOT NULL DEFAULT 0,
		name varchar(190) NOT NULL DEFAULT '',
		email varchar(190) NOT NULL DEFAULT '',
		ip_hash varchar(64) NOT NULL DEFAULT '',
		image_url text NULL,
		description text NULL,
		display_name varchar(190) NOT NULL DEFAULT '',
		medium varchar(100) NOT NULL DEFAULT '',
		age_group varchar(20) NOT NULL DEFAULT '',
		question text NULL,
		ai_status varchar(20) NOT NULL DEFAULT 'pending',
		ai_error varchar(190) NOT NULL DEFAULT '',
		ai_critique longtext NULL,
		ai_started_at datetime NULL,
		ai_created_at datetime NULL,
		ai_attempts tinyint(3) unsigned NOT NULL DEFAULT 0,
		paid_click varchar(20) NOT NULL DEFAULT 'no',
		paid_click_at datetime NULL,
		free_artist_request tinyint(1) NOT NULL DEFAULT 0,
		free_artist_request_at datetime NULL,
		in_artist_pool tinyint(1) NULL DEFAULT NULL,
		artist_pool_reason varchar(20) NOT NULL DEFAULT '',
		artist_pool_at datetime NULL,
		intake_sheet_row int(11) NOT NULL DEFAULT 0,
		is_test tinyint(1) NOT NULL DEFAULT 0,
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY email (email),
		KEY ip_hash (ip_hash),
		KEY created_at (created_at),
		KEY ai_started_at (ai_started_at),
		KEY in_artist_pool (in_artist_pool, created_at)
	) {$charset};";
	dbDelta( $sql );
	ath_aic_ensure_display_name_column();
	update_option( 'ath_ai_critique_db_version', ATH_AIC_DB_VERSION, false );
	ath_aic_ensure_store_wp_option();
	foreach ( ath_aic_defaults() as $k => $v ) {
		if ( false === get_option( $k, false ) ) {
			add_option( $k, $v, '', false );
		}
	}
}


/**
 * Ensure display_name column exists (Sheet1 col F / gallery anonymity choice).
 */
function ath_aic_ensure_display_name_column() {
	global $wpdb;
	$t = ath_aic_table();
	$col = $wpdb->get_results( $wpdb->prepare( 'SHOW COLUMNS FROM `' . str_replace( '`', '', $t ) . '` LIKE %s', 'display_name' ) );
	if ( ! empty( $col ) ) {
		return;
	}
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( "ALTER TABLE `{$t}` ADD COLUMN display_name varchar(190) NOT NULL DEFAULT '' AFTER description" );
}

function ath_aic_ensure_store_wp_option() {
	if ( false === get_option( 'ath_ai_critique_store_wp_until', false ) ) {
		add_option( 'ath_ai_critique_store_wp_until', '2027-01-02', '', false );
	}
}

add_action(
	'plugins_loaded',
	static function () {
		if ( get_option( 'ath_ai_critique_db_version' ) !== ATH_AIC_DB_VERSION ) {
			ath_aic_install();
		}
		ath_aic_ensure_display_name_column();
		ath_aic_ensure_store_wp_option();
	}
);

/* ---------------------------------------------------------------------------
 * Helpers
 * ------------------------------------------------------------------------- */

function ath_aic_client_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
	foreach ( array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR' ) as $h ) {
		if ( ! empty( $_SERVER[ $h ] ) ) {
			$parts = explode( ',', (string) $_SERVER[ $h ] );
			$cand  = trim( $parts[0] );
			if ( filter_var( $cand, FILTER_VALIDATE_IP ) ) {
				$ip = $cand;
				break;
			}
		}
	}
	return $ip;
}

function ath_aic_ip_hash( $ip = null ) {
	$ip = null === $ip ? ath_aic_client_ip() : $ip;
	return $ip === '' ? '' : hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) );
}

function ath_aic_get_row( $id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . ath_aic_table() . ' WHERE id = %d', (int) $id ), ARRAY_A );
}

/** Validate submission id + token. Returns row or null. */
function ath_aic_get_row_by_token( $id, $token ) {
	$id    = (int) $id;
	$token = (string) $token;
	if ( $id < 1 || strlen( $token ) < 20 ) {
		return null;
	}
	$row = ath_aic_get_row( $id );
	if ( ! $row || ! hash_equals( (string) $row['token'], $token ) ) {
		return null;
	}
	return $row;
}

/** AI runs in the last 24h for this email or IP (excluding a row). */
function ath_aic_recent_runs( $email, $ip_hash, $exclude_id = 0 ) {
	global $wpdb;
	$since = gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS );
	$t     = ath_aic_table();
	$where = array();
	$args  = array();
	if ( $email !== '' ) {
		$where[] = 'email = %s';
		$args[]  = $email;
	}
	if ( $ip_hash !== '' ) {
		$where[] = 'ip_hash = %s';
		$args[]  = $ip_hash;
	}
	if ( ! $where ) {
		return 0;
	}
	$args[] = $since;
	$args[] = (int) $exclude_id;
	$sql    = "SELECT COUNT(*) FROM {$t} WHERE (" . implode( ' OR ', $where ) . ') AND ai_attempts > 0 AND ai_started_at >= %s AND id <> %d';
	return (int) $wpdb->get_var( $wpdb->prepare( $sql, $args ) );
}

function ath_aic_thank_you_url( $row ) {
	$page_id = (int) ath_aic_opt( 'ath_ai_critique_page_id' );
	$base    = $page_id ? get_permalink( $page_id ) : home_url( '/free-art-feedback/thank-you/' );
	return add_query_arg(
		array(
			'sid' => (int) $row['id'],
			't'   => rawurlencode( $row['token'] ),
		),
		$base
	);
}

/** Checkout URL for a paid offer, with submission_id so the teacher can match the artwork. */
function ath_aic_checkout_url( $link, $row ) {
	$link = trim( (string) $link );
	if ( $link === '' ) {
		return '';
	}
	return add_query_arg( 'submission_id', (int) $row['id'], $link );
}

/** $29 Express PayPal link (main “Yes, get artist feedback in 24h” button). */
function ath_aic_express_url( $row ) {
	$link = (string) ath_aic_opt( 'ath_ai_critique_express_link' );
	if ( $link === '' ) {
		$link = 'https://www.paypal.com/ncp/payment/GNMYEVXUPJYBQ';
	}
	return ath_aic_checkout_url( $link, $row );
}

/** $279 Coaching PayPal link. */
function ath_aic_coaching_url( $row ) {
	$link = (string) ath_aic_opt( 'ath_ai_critique_coaching_link' );
	if ( $link === '' ) {
		$link = 'https://www.paypal.com/ncp/payment/X86NQLKQX63GC';
	}
	return ath_aic_checkout_url( $link, $row );
}

/* ---------------------------------------------------------------------------
 * Fluent Form #41 hooks (no-op unless mode allows)
 * ------------------------------------------------------------------------- */

$GLOBALS['ath_aic_current_row'] = null;

/**
 * Runs after ATH AF V2 ingest (priority 25) so the Cloudinary URL + sheet row are known.
 */
function ath_aic_on_submission_inserted( $entry_id, $form_data, $form ) {
	$form_id = is_object( $form ) ? (int) ( $form->id ?? 0 ) : 0;
	if ( $form_id !== (int) ath_aic_opt( 'ath_ai_critique_form_id' ) || ! ath_aic_active_for_request() ) {
		return;
	}
	$form_data = is_array( $form_data ) ? $form_data : array();

	if ( function_exists( 'ath_af_v2_parse_form_data' ) ) {
		$p = ath_af_v2_parse_form_data( $form_data );
	} else {
		$p = array(
			'email'        => strtolower( trim( (string) ( $form_data['email'] ?? '' ) ) ),
			'name'         => is_array( $form_data['name'] ?? '' ) ? implode( ' ', $form_data['name'] ) : (string) ( $form_data['name'] ?? '' ),
			'description'  => (string) ( $form_data['description'] ?? '' ),
			'display_name' => (string) ( $form_data['display_name'] ?? $form_data['input_radio'] ?? '' ),
			'image_url'    => is_array( $form_data['image-upload'] ?? '' ) ? (string) reset( $form_data['image-upload'] ) : (string) ( $form_data['image-upload'] ?? '' ),
		);
	}

	$image_url = (string) $p['image_url'];
	$sheet_row = 0;
	$last      = get_option( 'ath_af_v2_last_ingest' );
	if ( is_array( $last ) && (int) ( $last['entry_id'] ?? 0 ) === (int) $entry_id ) {
		if ( ! empty( $last['email_url'] ) ) {
			$image_url = (string) $last['email_url'];
		} elseif ( ! empty( $last['image_url'] ) ) {
			$image_url = ath_aic_image_url_for_ai( (string) $last['image_url'] );
		}
		$sheet_row = (int) ( $last['sheet_row'] ?? 0 );
	} else {
		$image_url = ath_aic_image_url_for_ai( $image_url );
	}

	global $wpdb;
	$intake     = $GLOBALS['ath_aic_last_intake'] ?? get_option( 'ath_af_v2_last_intake' );
	$intake_row = 0;
	if ( is_array( $intake ) && (int) ( $intake['entry_id'] ?? 0 ) === (int) $entry_id ) {
		$intake_row = (int) ( $intake['intake_sheet_row'] ?? 0 );
	}

	$is_test = 0;
	if ( function_exists( 'ath_aic_is_test_submission' ) ) {
		$is_test = ath_aic_is_test_submission( (string) $p['name'], (string) $p['email'], (string) ( $p['description'] ?? '' ) ) ? 1 : 0;
	} elseif ( 'admin_test' === ath_aic_mode() ) {
		$is_test = 1;
	}

	$row = array(
		'token'              => wp_generate_password( 40, false, false ),
		'entry_id'           => (int) $entry_id,
		'sheet_row'          => $sheet_row,
		'intake_sheet_row'   => $intake_row,
		'name'               => sanitize_text_field( (string) $p['name'] ),
		'email'              => sanitize_email( (string) $p['email'] ),
		'ip_hash'            => ath_aic_ip_hash(),
		'image_url'          => esc_url_raw( $image_url ),
		'description'        => sanitize_textarea_field( (string) $p['description'] ),
		'display_name'       => sanitize_text_field( (string) ( $p['display_name'] ?? '' ) ),
		'medium'             => sanitize_text_field( (string) ( $form_data['medium'] ?? '' ) ),
		'age_group'          => sanitize_key( (string) ( $form_data['age_group'] ?? '' ) ),
		'question'           => sanitize_textarea_field( (string) ( $form_data['question'] ?? '' ) ),
		'ai_status'          => 'pending',
		'is_test'            => $is_test,
		'created_at'         => current_time( 'mysql', true ),
	);
	if ( $wpdb->insert( ath_aic_table(), $row ) ) {
		$row['id']                     = (int) $wpdb->insert_id;
		$GLOBALS['ath_aic_current_row'] = $row;
		// Weekly artist-pick pool: decided here, once, without any click (see includes/free-limit.php).
		if ( function_exists( 'ath_aic_artist_pool_evaluate' ) ) {
			ath_aic_artist_pool_evaluate( $row );
		}
		// Server-side AI: do not depend on the guest staying on the results page / clicking.
		ath_aic_schedule_server_run( (int) $row['id'] );
	}
}
add_action( 'fluentform/submission_inserted', 'ath_aic_on_submission_inserted', 30, 3 );

/**
 * Queue a server-side critique run. Prefer Action Scheduler (Fluent Forms ships it);
 * fall back to a single WP-Cron event + loopback. ath_aic_run() still owns locking / attempt cap.
 *
 * @param int $id Plugin row id.
 */
function ath_aic_schedule_server_run( $id ) {
	$id = (int) $id;
	if ( $id < 1 ) {
		return;
	}
	if ( function_exists( 'as_enqueue_async_action' ) ) {
		if ( function_exists( 'as_has_scheduled_action' ) && as_has_scheduled_action( 'ath_aic_cron_run', array( 'id' => $id ), 'ath-ai-critique' ) ) {
			return;
		}
		as_enqueue_async_action( 'ath_aic_cron_run', array( 'id' => $id ), 'ath-ai-critique' );
		return;
	}
	$hook = 'ath_aic_cron_run';
	if ( ! wp_next_scheduled( $hook, array( $id ) ) ) {
		wp_schedule_single_event( time() + 3, $hook, array( $id ) );
	}
	if ( function_exists( 'spawn_cron' ) ) {
		spawn_cron();
	}
	// Belt-and-suspenders when DISABLE_WP_CRON is set: non-blocking loopback.
	$secret = ath_aic_n8n_secret();
	$key    = $secret !== '' ? hash_hmac( 'sha256', 'run:' . $id, $secret ) : '';
	if ( $key !== '' ) {
		wp_remote_post(
			rest_url( 'ath/v1/critique/server-run' ),
			array(
				'timeout'   => 0.01,
				'blocking'  => false,
				'sslverify' => apply_filters( 'https_local_ssl_verify', false ),
				'headers'   => array( 'Content-Type' => 'application/json' ),
				'body'      => wp_json_encode(
					array(
						'id'  => $id,
						'key' => $key,
					)
				),
			)
		);
	}
}

/**
 * Cron / Action Scheduler / REST worker: run AI if still pending.
 *
 * @param int $id
 */
function ath_aic_cron_run_handler( $id ) {
	$id  = (int) $id;
	$row = ath_aic_get_row( $id );
	if ( ! $row ) {
		return;
	}
	if ( (string) ( $row['ai_status'] ?? '' ) !== 'pending' ) {
		return;
	}
	$row = ath_aic_ensure_compact_image_url( $row );
	ath_aic_run( $row );
}
add_action( 'ath_aic_cron_run', 'ath_aic_cron_run_handler', 10, 1 );

/**
 * Point the AJAX redirect at the AI page (only when a row was created in this request).
 */
function ath_aic_submission_confirmation( $return_data, $form = null, $confirmation = null, $insert_id = 0, $form_data = array() ) {
	$row = $GLOBALS['ath_aic_current_row'] ?? null;
	if ( ! is_array( $row ) || ! is_object( $form ) || (int) $form->id !== (int) ath_aic_opt( 'ath_ai_critique_form_id' ) ) {
		return $return_data;
	}
	if ( (int) $insert_id && (int) $row['entry_id'] !== (int) $insert_id ) {
		return $return_data;
	}
	$return_data                = is_array( $return_data ) ? $return_data : array();
	$return_data['redirectUrl'] = esc_url_raw( ath_aic_thank_you_url( $row ) );
	unset( $return_data['action'] );
	return $return_data;
}
add_filter( 'fluentform/submission_confirmation', 'ath_aic_submission_confirmation', 200, 5 );

/* ---------------------------------------------------------------------------
 * Page status follows mode: live => publish, otherwise private.
 * ------------------------------------------------------------------------- */

function ath_aic_sync_page_status( $mode ) {
	$page_id = (int) ath_aic_opt( 'ath_ai_critique_page_id' );
	if ( ! $page_id || ! get_post( $page_id ) ) {
		return;
	}
	$want = 'live' === $mode ? 'publish' : 'private';
	if ( get_post_status( $page_id ) !== $want ) {
		wp_update_post( array( 'ID' => $page_id, 'post_status' => $want ) );
	}
}
add_action( 'update_option_ath_ai_critique_mode', static function ( $old, $new ) { ath_aic_sync_page_status( (string) $new ); }, 10, 2 );
add_action( 'add_option_ath_ai_critique_mode', static function ( $name, $value ) { ath_aic_sync_page_status( (string) $value ); }, 10, 2 );

/* ---------------------------------------------------------------------------
 * n8n call + normalisation
 * ------------------------------------------------------------------------- */

function ath_aic_clean_text( $v, $max = 2000 ) {
	if ( is_array( $v ) ) {
		$v = implode( "\n", array_map( 'strval', array_filter( $v, 'is_scalar' ) ) );
	}
	$v = sanitize_textarea_field( (string) $v );
	return function_exists( 'mb_substr' ) ? mb_substr( $v, 0, $max ) : substr( $v, 0, $max );
}

/** Normalise n8n JSON into the public critique shape. Returns null if unusable. */
function ath_aic_normalize( $data ) {
	if ( is_array( $data ) && isset( $data[0] ) && is_array( $data[0] ) ) {
		$data = $data[0];
	}
	foreach ( array( 'critique', 'output', 'json', 'data' ) as $k ) {
		if ( is_array( $data ) && isset( $data[ $k ] ) && is_array( $data[ $k ] ) && ! isset( $data['is_artwork'] ) ) {
			$data = $data[ $k ];
		}
	}
	if ( ! is_array( $data ) ) {
		return null;
	}
	// n8n signals failure — treat as busy (do not render a critique).
	if ( isset( $data['ai_status'] ) && strtolower( (string) $data['ai_status'] ) === 'error' ) {
		return array( 'ai_status' => 'error' );
	}
	if ( ! array_key_exists( 'is_artwork', $data ) ) {
		return null;
	}
	$is_art = filter_var( $data['is_artwork'], FILTER_VALIDATE_BOOLEAN );

	$strengths = $data['strengths'] ?? array();
	if ( is_string( $strengths ) ) {
		$strengths = array( $strengths );
	}
	$strengths = array_values( array_filter( array_map( static function ( $s ) { return ath_aic_clean_text( $s, 800 ); }, (array) $strengths ) ) );

	$issues = array();
	foreach ( array_slice( (array) ( $data['issues'] ?? array() ), 0, 5 ) as $it ) {
		if ( ! is_array( $it ) ) {
			$it = array( 'what_and_why' => $it );
		}
		$issues[] = array(
			'title'        => ath_aic_clean_text( $it['title'] ?? '', 200 ),
			'where'        => ath_aic_clean_text( $it['where'] ?? '', 300 ),
			'what_and_why' => ath_aic_clean_text( $it['what_and_why'] ?? '', 1200 ),
			'try'          => ath_aic_clean_text( $it['try'] ?? '', 800 ),
		);
	}

	$ex       = $data['exercise'] ?? array();
	$exercise = null;
	if ( is_array( $ex ) && ( ! empty( $ex['title'] ) || ! empty( $ex['instructions'] ) ) ) {
		$exercise = array(
			'title'        => ath_aic_clean_text( $ex['title'] ?? '', 200 ),
			'minutes'      => isset( $ex['minutes'] ) ? (int) $ex['minutes'] : 0,
			'instructions' => ath_aic_clean_text( $ex['instructions'] ?? '', 1500 ),
		);
	} elseif ( is_string( $ex ) && $ex !== '' ) {
		$exercise = array( 'title' => '', 'minutes' => 0, 'instructions' => ath_aic_clean_text( $ex, 1500 ) );
	}

	$kid = filter_var( $data['kid_mode'] ?? false, FILTER_VALIDATE_BOOLEAN );
	return array(
		'ai_status'            => $is_art ? 'ok' : 'refused',
		'is_artwork'           => $is_art,
		'kid_mode'             => $kid,
		'strengths'            => $strengths,
		'issues'               => $issues,
		'exercise'             => $exercise,
		'image_quality_note'   => ath_aic_clean_text( $data['image_quality_note'] ?? '', 600 ),
		'refusal_message'      => ath_aic_clean_text( $data['refusal_message'] ?? ( $data['message'] ?? '' ), 600 ),
		'needs_teacher_review' => $kid ? true : filter_var( $data['needs_teacher_review'] ?? false, FILTER_VALIDATE_BOOLEAN ),
	);
}

/** Log through the theme logger when present, else error_log. Never contains secrets or email. */
function ath_aic_log( $message, array $ctx = array() ) {
	if ( function_exists( 'ath_af_v2_log' ) ) {
		ath_af_v2_log( $message, $ctx );
		return;
	}
	error_log( '[ath-ai-critique] ' . $message . ' ' . wp_json_encode( $ctx ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
}

/**
 * True when the n8n JSON body carries the marker, either as a truthy key ({"in_progress":true}) or as a value
 * of a status-like key ({"error":"in_progress"}, {"status":"retry_later"}).
 */
function ath_aic_body_has_flag( $json, array $flags ) {
	if ( ! is_array( $json ) ) {
		return false;
	}
	foreach ( $flags as $f ) {
		if ( ! empty( $json[ $f ] ) ) {
			return true;
		}
	}
	foreach ( array( 'error', 'status', 'code', 'reason', 'message', 'ai_status' ) as $k ) {
		if ( isset( $json[ $k ] ) && is_string( $json[ $k ] ) && in_array( strtolower( $json[ $k ] ), $flags, true ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Public CSV export for Feedback_Automator_v2 Sheet1 (gid=0).
 * Used to resolve the live row for ff41-<entry_id> before n8n AI writes.
 *
 * @return string
 */
function ath_aic_sheet1_csv_url() {
	$url = (string) apply_filters(
		'ath_aic_sheet1_csv_url',
		'https://docs.google.com/spreadsheets/d/1xosQ7qsTyCZMTNvPr4Q3yIp79vKEZghZHScs10OPvdA/export?format=csv&gid=0'
	);
	return $url;
}

/**
 * Map Fluent entry_id → current Sheet1 row number by scanning for ff41-<id>.
 * Returns 0 when missing or ambiguous. Cached briefly to avoid hammering Sheets.
 *
 * @param int $entry_id
 * @return int
 */
function ath_aic_resolve_sheet_row_by_ff41( $entry_id ) {
	$entry_id = (int) $entry_id;
	if ( $entry_id < 1 ) {
		return 0;
	}

	$cache_key = 'ath_aic_ff41_sheet_map_v2';
	$map       = get_transient( $cache_key );
	if ( ! is_array( $map ) ) {
		$map  = array();
		$resp = wp_remote_get(
			ath_aic_sheet1_csv_url(),
			array(
				'timeout'     => 20,
				'redirection' => 3,
				'headers'     => array( 'User-Agent' => 'ATH-AI-Critique/sheet-row-resolve' ),
			)
		);
		if ( ! is_wp_error( $resp ) ) {
			$code = (int) wp_remote_retrieve_response_code( $resp );
			$body = (string) wp_remote_retrieve_body( $resp );
			// Use fgetcsv so quoted cells with newlines still map to one Sheet row.
			if ( $code >= 200 && $code < 300 && $body !== '' && stripos( $body, '<html' ) === false ) {
				$fh = fopen( 'php://temp', 'r+' );
				if ( $fh ) {
					fwrite( $fh, $body );
					rewind( $fh );
					$found   = array(); // entry_id => list of row numbers
					$row_num = 0;
					while ( ( $data = fgetcsv( $fh ) ) !== false ) {
						$row_num++;
						if ( ! is_array( $data ) ) {
							continue;
						}
						$line = implode( "\n", $data );
						if ( preg_match_all( '/ff41-(\d+)/', $line, $mm ) ) {
							foreach ( $mm[1] as $eid ) {
								$eid = (int) $eid;
								if ( $eid > 0 ) {
									$found[ $eid ][] = $row_num;
								}
							}
						}
					}
					fclose( $fh );
					foreach ( $found as $eid => $rows ) {
						$rows = array_values( array_unique( array_map( 'intval', $rows ) ) );
						if ( count( $rows ) === 1 ) {
							$map[ (string) $eid ] = (int) $rows[0];
						}
					}
				}
			}
		}
		set_transient( $cache_key, $map, 5 * MINUTE_IN_SECONDS );
	}

	return isset( $map[ (string) $entry_id ] ) ? (int) $map[ (string) $entry_id ] : 0;
}

/**
 * Refresh stored Sheet1 sheet_row from the live ff41-<entry_id> location when unambiguous.
 *
 * @param array $row
 * @return array
 */
function ath_aic_refresh_sheet_row( array $row ) {
	$entry_id = (int) ( $row['entry_id'] ?? 0 );
	$actual   = ath_aic_resolve_sheet_row_by_ff41( $entry_id );
	if ( $actual < 2 ) {
		return $row;
	}
	$stored = (int) ( $row['sheet_row'] ?? 0 );
	if ( $actual === $stored ) {
		return $row;
	}
	$id = (int) ( $row['id'] ?? 0 );
	if ( $id > 0 ) {
		global $wpdb;
		$wpdb->update( ath_aic_table(), array( 'sheet_row' => $actual ), array( 'id' => $id ) );
		ath_aic_log(
			'sheet_row refreshed from ff41',
			array(
				'plugin_id' => $id,
				'entry_id'  => $entry_id,
				'from'      => $stored,
				'to'        => $actual,
			)
		);
	}
	$row['sheet_row'] = $actual;
	return $row;
}

/**
 * Compact Cloudinary delivery URL for the n8n AI webhook (avoids PROD_IMAGE_TOO_LARGE).
 *
 * @param string $url
 * @return string
 */
function ath_aic_image_url_for_ai( $url ) {
	$url = trim( (string) $url );
	if ( $url === '' ) {
		return $url;
	}
	if ( function_exists( 'ath_af_v2_cloudinary_compact_url' ) ) {
		return ath_af_v2_cloudinary_compact_url( $url );
	}
	if ( strpos( $url, 'res.cloudinary.com' ) === false || ! preg_match( '#^(https?://res\.cloudinary\.com/[^/]+/image/upload/)(.+)$#', $url, $m ) ) {
		return $url;
	}
	$transform = 'c_limit,w_1600,q_auto,f_jpg';
	$rest      = $m[2];
	if ( preg_match( '#^((?:[^/]+/)+)(v\d+/.+)$#', $rest, $mm ) ) {
		$before = rtrim( $mm[1], '/' );
		if ( strpos( $before, ',' ) !== false || preg_match( '#(?:^|_)(?:c_|w_|h_|q_|f_)#', $before ) ) {
			$rest = $mm[2];
		}
	}
	return $m[1] . $transform . '/' . $rest;
}

/**
 * Persist a compact Cloudinary URL on the row when possible (no-op if unchanged).
 *
 * @param array $row
 * @return array
 */
function ath_aic_ensure_compact_image_url( array $row ) {
	$id  = (int) ( $row['id'] ?? 0 );
	$url = (string) ( $row['image_url'] ?? '' );
	$out = ath_aic_image_url_for_ai( $url );
	if ( $id < 1 || $out === '' || $out === $url ) {
		$row['image_url'] = $out !== '' ? $out : $url;
		return $row;
	}
	global $wpdb;
	$wpdb->update( ath_aic_table(), array( 'image_url' => esc_url_raw( $out ) ), array( 'id' => $id ) );
	$row['image_url'] = $out;
	return $row;
}

/**
 * Body for the critique webhook. entry_id is the Fluent Forms entry id saved on the row at submit
 * (fluentform/submission_inserted); it is always sent as a number. A missing one (0) is logged and everything else is still sent.
 */
function ath_aic_critique_request_body( array $row ) {
	$entry_id = (int) ( $row['entry_id'] ?? 0 );
	if ( $entry_id <= 0 ) {
		ath_aic_log(
			'critique request without entry_id',
			array(
				'plugin_id'        => (int) ( $row['id'] ?? 0 ),
				'sheet_row'        => (int) ( $row['sheet_row'] ?? 0 ),
				'intake_sheet_row' => (int) ( $row['intake_sheet_row'] ?? 0 ),
			)
		);
	}
	$image_url = ath_aic_image_url_for_ai( (string) ( $row['image_url'] ?? '' ) );
	$body      = array(
		'submission_id'    => (int) $row['id'],
		'name'             => (string) $row['name'],
		'email'            => (string) $row['email'],
		'image_url'        => $image_url,
		'description'      => (string) $row['description'],
		'medium'           => (string) $row['medium'],
		'age_group'        => (string) $row['age_group'],
		'question'         => (string) $row['question'],
		// Extra context so n8n can write AI columns back to Feedback_Automator_v2.
		'entry_id'         => $entry_id,
		'image_code'       => $entry_id > 0 ? ( 'ff41-' . $entry_id ) : '',
		'sheet_row'        => (int) ( $row['sheet_row'] ?? 0 ),
		'intake_sheet_row' => (int) ( $row['intake_sheet_row'] ?? 0 ),
		'is_test'          => (bool) $row['is_test'],
	);
	// Optional flags for backfill / ops; n8n may ignore unknown keys.
	if ( ! empty( $row['_ath_aic_backfill'] ) ) {
		$body['backfill']            = true;
		$body['notify_customer']     = false;
		$body['skip_customer_email'] = true;
	}
	return $body;
}

/**
 * POST the critique webhook for a row that is already locked as 'running' and store the outcome.
 *
 * - 503 with in_progress / retry_later: the run is still going. The row stays 'running' (marker ai_error = 'in_progress',
 *   ai_created_at = time of this attempt) and the page keeps polling. Never stored as an error.
 * - 502 {error: too_many_attempts, retry_later: false}: final. Stored as error (ai_error = too_many_attempts); the studio error email is sent once.
 * - 429 (too_many_attempts, cap_reached, ...): the row goes back to 'pending' and this attempt is not counted, so the guest can retry later.
 *   Returns ai_status 'busy', which is never stored.
 */
function ath_aic_call_critique( array $row ) {
	global $wpdb;
	$t = ath_aic_table();

	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 120 ); // phpcs:ignore
	}

	// Always re-resolve Sheet1 row by ff41 code (covers resume/poll paths too).
	$row = ath_aic_refresh_sheet_row( $row );

	$resp = wp_remote_post(
		ath_aic_n8n_url(),
		array(
			'timeout'     => 60,
			'redirection' => 0,
			'headers'     => array(
				'Content-Type' => 'application/json',
				'X-ATH-Secret' => ath_aic_n8n_secret(),
			),
			'body'        => wp_json_encode( ath_aic_critique_request_body( $row ) ),
		)
	);

	$update = array(
		'ai_created_at' => current_time( 'mysql', true ),
		'ai_critique'   => null,
	);
	$live = null;
	if ( is_wp_error( $resp ) ) {
		$update['ai_status'] = 'error';
		$update['ai_error']  = substr( 'http: ' . $resp->get_error_code(), 0, 190 );
	} else {
		$code = (int) wp_remote_retrieve_response_code( $resp );
		$raw  = (string) wp_remote_retrieve_body( $resp );
		$json = json_decode( $raw, true );

		if ( 503 === $code && ath_aic_body_has_flag( $json, array( 'in_progress', 'retry_later' ) ) ) {
			$wpdb->update(
				$t,
				array(
					'ai_status'     => 'running',
					'ai_error'      => 'in_progress',
					'ai_created_at' => $update['ai_created_at'],
				),
				array( 'id' => (int) $row['id'] )
			);
			return array( 'ai_status' => 'running' );
		}
		if ( 429 === $code ) {
			$wpdb->update(
				$t,
				array(
					'ai_status'   => 'pending',
					'ai_error'    => '',
					'ai_attempts' => max( 0, (int) ( $row['ai_attempts'] ?? 1 ) - 1 ),
				),
				array( 'id' => (int) $row['id'] )
			);
			return array( 'ai_status' => 'busy', 'reason' => 'too_many_attempts' );
		}

		$norm = ( $code >= 200 && $code < 300 ) ? ath_aic_normalize( $json ) : null;
		if ( 502 === $code && is_array( $json ) && 'too_many_attempts' === ( $json['error'] ?? '' ) && empty( $json['retry_later'] ) ) {
			// n8n gave up after 3 failed attempts for this entry: final, shown to the guest as "couldn't generate".
			$update['ai_status'] = 'error';
			$update['ai_error']  = 'too_many_attempts';
		} elseif ( $code < 200 || $code >= 300 ) {
			$update['ai_status'] = 'error';
			$update['ai_error']  = 'http_' . $code;
		} elseif ( ! $norm || ( 'error' === ( $norm['ai_status'] ?? '' ) && ! isset( $norm['is_artwork'] ) ) ) {
			$update['ai_status'] = 'error';
			$update['ai_error']  = $norm ? 'n8n_error' : 'bad_response_' . $code;
		} else {
			$update['ai_status'] = $norm['ai_status'];
			$update['ai_error']  = '';
			$live                = $norm;
			if ( ath_aic_store_wp_enabled() ) {
				$update['ai_critique'] = wp_json_encode( $norm );
			}
		}
	}
	if ( 'error' === $update['ai_status'] ) {
		// Only the call that moves the row from 'running' to 'error' stores it and raises the studio error email,
		// so the email is sent at most once per row even with two tabs or repeated polls.
		$moved = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$t} SET ai_status = 'error', ai_error = %s, ai_created_at = %s, ai_critique = NULL WHERE id = %d AND ai_status = 'running'",
				(string) $update['ai_error'],
				(string) $update['ai_created_at'],
				(int) $row['id']
			)
		);
		if ( 1 === (int) $moved ) {
			do_action( 'ath_aic_after_run', (int) $row['id'], 'error' );
		}
		return array( 'ai_status' => 'error', 'reason' => (string) $update['ai_error'] );
	}
	$wpdb->update( $t, $update, array( 'id' => (int) $row['id'] ) );
	do_action( 'ath_aic_after_run', (int) $row['id'], $update['ai_status'] );
	if ( is_array( $live ) ) {
		unset( $live['cta'] );
		$live['ai_status'] = $update['ai_status'];
		return $live;
	}
	return array( 'ai_status' => $update['ai_status'] );
}

/**
 * Run (or return) the AI critique for a row. Returns public payload array.
 * Called from POST /critique (results-page JS), server-side cron/Action Scheduler after intake,
 * and ops backfill. Atomic lock + ai_attempts prevent double runs.
 */
function ath_aic_run( array $row ) {
	global $wpdb;
	$t = ath_aic_table();

	// Already finished — return stored critique when present (WP fallback / reload).
	if ( in_array( $row['ai_status'], array( 'ok', 'refused', 'error', 'rate_limited' ), true ) ) {
		$payload                  = ath_aic_public_payload( $row );
		$payload['already_shown'] = true;
		return $payload;
	}

	// Someone else is running it (double tab / retry), or n8n said "still working".
	if ( 'running' === $row['ai_status'] ) {
		$started = $row['ai_started_at'] ? strtotime( $row['ai_started_at'] . ' UTC' ) : 0;
		if ( 'in_progress' === (string) ( $row['ai_error'] ?? '' ) ) {
			// n8n asked us to come back (503 in_progress / retry_later). Ask again, at most every 2 s; the n8n flow is idempotent
			// and returns the finished critique once it exists. After 5 minutes give up quietly: back to pending, not an error.
			if ( $started && time() - $started > 300 ) {
				$wpdb->update( $t, array( 'ai_status' => 'pending', 'ai_error' => '' ), array( 'id' => (int) $row['id'] ) );
				$row['ai_status'] = 'pending';
				$row['ai_error']  = '';
			} else {
				$last = ! empty( $row['ai_created_at'] ) ? strtotime( $row['ai_created_at'] . ' UTC' ) : 0;
				if ( $last && time() - $last < 2 ) {
					return array( 'ai_status' => 'running' );
				}
				return ath_aic_call_critique( $row );
			}
		} else {
			if ( $started && time() - $started < 90 ) {
				return array( 'ai_status' => 'running' );
			}
			$wpdb->update( $t, array( 'ai_status' => 'error', 'ai_error' => 'stale_running' ), array( 'id' => (int) $row['id'] ) );
			return ath_aic_public_payload( ath_aic_get_row( $row['id'] ) );
		}
	}

	$url    = ath_aic_n8n_url();
	$secret = ath_aic_n8n_secret();
	if ( $url === '' || $secret === '' ) {
		// Not configured yet: do not consume quota, keep pending so it can be retried later.
		return array( 'ai_status' => 'error', 'reason' => 'not_configured' );
	}

	// Daily limit per email / IP.
	$limit = max( 1, (int) ath_aic_opt( 'ath_ai_critique_daily_limit' ) );
	if ( ath_aic_recent_runs( (string) $row['email'], (string) $row['ip_hash'], (int) $row['id'] ) >= $limit ) {
		$wpdb->update( $t, array( 'ai_status' => 'rate_limited' ), array( 'id' => (int) $row['id'] ) );
		return ath_aic_public_payload( ath_aic_get_row( $row['id'] ) );
	}

	$row = ath_aic_ensure_compact_image_url( $row );
	// Sheet1 row numbers drift when rows are deleted/inserted; resolve by ff41-<entry_id> before n8n writes.
	$row = ath_aic_refresh_sheet_row( $row );

	// Atomic lock.
	$now    = current_time( 'mysql', true );
	$locked = $wpdb->query(
		$wpdb->prepare(
			"UPDATE {$t} SET ai_status = 'running', ai_started_at = %s, ai_attempts = ai_attempts + 1 WHERE id = %d AND ai_status = 'pending'",
			$now,
			(int) $row['id']
		)
	);
	if ( 1 !== (int) $locked ) {
		return array( 'ai_status' => 'running' );
	}
	$row['ai_attempts'] = (int) ( $row['ai_attempts'] ?? 0 ) + 1;

	return ath_aic_call_critique( $row );
}

/** Only data the visitor is allowed to see. Never includes URL/secret/email, and never n8n's `cta` (the web page owns the artist CTA). */
function ath_aic_public_payload( $row ) {
	if ( ! $row ) {
		return array( 'ai_status' => 'error' );
	}
	$status = (string) $row['ai_status'];
	$stored = ath_aic_payload_from_stored( $row );
	if ( is_array( $stored ) ) {
		$stored['ai_status'] = $status !== '' ? $status : (string) ( $stored['ai_status'] ?? 'ok' );
		return $stored;
	}
	$out = array( 'ai_status' => $status );
	if ( $status === 'error' || $status === 'rate_limited' ) {
		$err = trim( (string) ( $row['ai_error'] ?? '' ) );
		if ( $err !== '' ) {
			$out['reason'] = $err;
		}
	}
	return $out;
}
