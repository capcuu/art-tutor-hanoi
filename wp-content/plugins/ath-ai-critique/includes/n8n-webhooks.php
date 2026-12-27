<?php
/**
 * n8n webhook helpers: intake (parallel to Apps Script) and quota compare (log only).
 * Apps Script remains the authority for Sheet1 writes and for allowing/blocking submissions.
 */
defined( 'ABSPATH' ) || exit;

function ath_aic_webhook_host() {
	if ( defined( 'ATH_N8N_WEBHOOK_HOST' ) && ATH_N8N_WEBHOOK_HOST ) {
		return untrailingslashit( (string) ATH_N8N_WEBHOOK_HOST );
	}
	return 'https://ath-webhook.taild219b6.ts.net';
}

function ath_aic_intake_url() {
	if ( defined( 'ATH_N8N_INTAKE_URL' ) && ATH_N8N_INTAKE_URL ) {
		return (string) ATH_N8N_INTAKE_URL;
	}
	$path = defined( 'ATH_N8N_INTAKE_PATH' ) && ATH_N8N_INTAKE_PATH
		? (string) ATH_N8N_INTAKE_PATH
		: '/webhook/ath-feedback-intake-87b77674a923354ba757965c';
	if ( $path === '' || $path[0] !== '/' ) {
		$path = '/' . ltrim( $path, '/' );
	}
	return ath_aic_webhook_host() . $path;
}

function ath_aic_quota_url() {
	if ( defined( 'ATH_N8N_QUOTA_URL' ) && ATH_N8N_QUOTA_URL ) {
		return (string) ATH_N8N_QUOTA_URL;
	}
	$path = defined( 'ATH_N8N_QUOTA_PATH' ) && ATH_N8N_QUOTA_PATH
		? (string) ATH_N8N_QUOTA_PATH
		: '/webhook/ath-feedback-quota-148fc8fe4b37ed6001831604';
	if ( $path === '' || $path[0] !== '/' ) {
		$path = '/' . ltrim( $path, '/' );
	}
	return ath_aic_webhook_host() . $path;
}

function ath_aic_click_url() {
	if ( defined( 'ATH_N8N_CLICK_URL' ) && ATH_N8N_CLICK_URL ) {
		return (string) ATH_N8N_CLICK_URL;
	}
	$path = defined( 'ATH_N8N_CLICK_PATH' ) && ATH_N8N_CLICK_PATH
		? (string) ATH_N8N_CLICK_PATH
		: '/webhook/ath-feedback-click-d9331832d533c3827118118d';
	if ( $path === '' || $path[0] !== '/' ) {
		$path = '/' . ltrim( $path, '/' );
	}
	return ath_aic_webhook_host() . $path;
}

function ath_aic_click_enabled() {
	if ( defined( 'ATH_N8N_CLICK_ENABLED' ) ) {
		return (bool) ATH_N8N_CLICK_ENABLED;
	}
	return ath_aic_click_url() !== '';
}

function ath_aic_intake_enabled() {
	return defined( 'ATH_N8N_INTAKE_ENABLED' ) && ATH_N8N_INTAKE_ENABLED;
}

/** Log-only comparison; never used to allow or block a submission. */
function ath_aic_quota_compare_enabled() {
	if ( defined( 'ATH_N8N_QUOTA_COMPARE' ) ) {
		return (bool) ATH_N8N_QUOTA_COMPARE;
	}
	return defined( 'ATH_N8N_QUOTA_ENABLED' ) && ATH_N8N_QUOTA_ENABLED;
}

/**
 * Flag a submission as a test. Name starting with "TEST" (e.g. "TEST Grok Bot"), or admin_test mode.
 */
function ath_aic_is_test_submission( $name, $email = '', $description = '' ) {
	if ( function_exists( 'ath_aic_mode' ) && 'admin_test' === ath_aic_mode() ) {
		return true;
	}
	$name = trim( (string) $name );
	if ( $name !== '' && preg_match( '/^test(\b|[\s_\-]|$)/i', $name ) ) {
		return true;
	}
	$email = strtolower( trim( (string) $email ) );
	if ( $email !== '' && preg_match( '/\+aitest[0-9]*@/i', $email ) ) {
		return true;
	}
	return false;
}

function ath_aic_n8n_post( $url, array $body, $timeout = 20 ) {
	$secret = function_exists( 'ath_aic_n8n_secret' ) ? ath_aic_n8n_secret() : '';
	if ( $url === '' || $secret === '' ) {
		return array( 'ok' => false, 'error' => 'not_configured', 'code' => 0, 'body' => null );
	}
	$resp = wp_remote_post(
		$url,
		array(
			'timeout'     => $timeout,
			'redirection' => 0,
			'headers'     => array(
				'Content-Type' => 'application/json',
				'X-ATH-Secret' => $secret,
			),
			'body'        => wp_json_encode( $body ),
		)
	);
	if ( is_wp_error( $resp ) ) {
		return array( 'ok' => false, 'error' => 'http: ' . $resp->get_error_code(), 'code' => 0, 'body' => null );
	}
	$code = (int) wp_remote_retrieve_response_code( $resp );
	$json = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
	return array(
		'ok'    => ( $code >= 200 && $code < 300 && is_array( $json ) ),
		'error' => ( $code >= 200 && $code < 300 ) ? '' : 'http_' . $code,
		'code'  => $code,
		'body'  => is_array( $json ) ? $json : null,
	);
}

/**
 * After Apps Script append (primary Sheet1 writer), POST the same payload to n8n intake
 * (currently writes only to test tabs). Failures must not block the customer.
 *
 * @param int                  $entry_id
 * @param array<string,mixed>  $payload Same fields sent to Apps Script, plus is_test.
 * @param array<string,mixed>  $sheet   Apps Script result (sheet_row).
 */
function ath_aic_on_after_sheet_append( $entry_id, $payload, $sheet = array() ) {
	$entry_id = (int) $entry_id;
	$payload  = is_array( $payload ) ? $payload : array();
	if ( ! ath_aic_intake_enabled() ) {
		return;
	}

	$name    = (string) ( $payload['name'] ?? '' );
	$is_test = ! empty( $payload['is_test'] ) || ath_aic_is_test_submission( $name, (string) ( $payload['email'] ?? '' ), (string) ( $payload['description'] ?? '' ) );

	$body = array(
		'entry_id'     => (string) $entry_id,
		'created_at'   => (string) ( $payload['created_at'] ?? current_time( 'mysql' ) ),
		'name'         => $name,
		'email'        => (string) ( $payload['email'] ?? '' ),
		'image_url'    => (string) ( $payload['image_url'] ?? '' ),
		'description'  => (string) ( $payload['description'] ?? '' ),
		'display_name' => (string) ( $payload['display_name'] ?? '' ),
		'is_test'      => (bool) $is_test,
	);

	$result = ath_aic_n8n_post( ath_aic_intake_url(), $body, 20 );
	$intake_row = 0;
	if ( ! empty( $result['ok'] ) && is_array( $result['body'] ) && isset( $result['body']['sheet_row'] ) ) {
		$intake_row = (int) $result['body']['sheet_row'];
	}

	$record = array(
		'entry_id'         => $entry_id,
		'intake_sheet_row' => $intake_row,
		'duplicate'        => ! empty( $result['body']['duplicate'] ),
		'ok'               => ! empty( $result['ok'] ),
		'error'            => (string) ( $result['error'] ?? '' ),
		'code'             => (int) ( $result['code'] ?? 0 ),
		'at'               => current_time( 'mysql' ),
		'is_test'          => $is_test ? 1 : 0,
		'apps_script_row'  => (int) ( is_array( $sheet ) ? ( $sheet['sheet_row'] ?? 0 ) : 0 ),
	);
	update_option( 'ath_af_v2_last_intake', $record, false );
	$GLOBALS['ath_aic_last_intake'] = $record;

	if ( ath_aic_quota_compare_enabled() && ! empty( $payload['email'] ) ) {
		$apps = function_exists( 'ath_af_v2_quota_status' ) ? ath_af_v2_quota_status( (string) $payload['email'] ) : array();
		ath_aic_quota_compare_log( (string) $payload['email'], is_array( $apps ) ? $apps : array() );
	}

	if ( function_exists( 'ath_af_v2_log' ) ) {
		// Do not log email or image URL.
		ath_af_v2_log(
			'n8n intake',
			array(
				'entry_id'         => $entry_id,
				'ok'               => $record['ok'],
				'code'             => $record['code'],
				'error'            => $record['error'],
				'intake_sheet_row' => $intake_row,
				'duplicate'        => $record['duplicate'],
				'is_test'          => $record['is_test'],
			)
		);
	}
}
add_action( 'ath_af_v2_after_sheet_append', 'ath_aic_on_after_sheet_append', 10, 3 );

/**
 * Fallback if the ingest hook is not present: rebuild the payload after last_ingest is saved (priority 26).
 */
function ath_aic_intake_fallback_on_submit( $entry_id, $form_data, $form ) {
	if ( ! ath_aic_intake_enabled() ) {
		return;
	}
	if ( ! empty( $GLOBALS['ath_aic_last_intake'] ) && (int) ( $GLOBALS['ath_aic_last_intake']['entry_id'] ?? 0 ) === (int) $entry_id ) {
		return; // already ran via ath_af_v2_after_sheet_append
	}
	$form_id = is_object( $form ) ? (int) ( $form->id ?? 0 ) : 0;
	$want    = function_exists( 'ath_aic_opt' ) ? (int) ath_aic_opt( 'ath_ai_critique_form_id' ) : 41;
	if ( $form_id !== $want ) {
		return;
	}
	$last = get_option( 'ath_af_v2_last_ingest' );
	if ( ! is_array( $last ) || (int) ( $last['entry_id'] ?? 0 ) !== (int) $entry_id ) {
		return;
	}
	if ( function_exists( 'ath_af_v2_parse_form_data' ) ) {
		$p = ath_af_v2_parse_form_data( is_array( $form_data ) ? $form_data : array() );
	} else {
		$p = array(
			'name'         => (string) ( $form_data['name'] ?? '' ),
			'email'        => (string) ( $form_data['email'] ?? '' ),
			'description'  => (string) ( $form_data['description'] ?? '' ),
			'display_name' => (string) ( $form_data['display_name'] ?? '' ),
		);
	}
	$payload = array(
		'entry_id'     => (int) $entry_id,
		'created_at'   => (string) ( $last['at'] ?? current_time( 'mysql' ) ),
		'name'         => (string) ( $p['name'] ?? '' ),
		'email'        => (string) ( $p['email'] ?? '' ),
		'image_url'    => (string) ( $last['image_url'] ?? '' ),
		'description'  => (string) ( $p['description'] ?? '' ),
		'display_name' => (string) ( $p['display_name'] ?? '' ),
		'is_test'      => ath_aic_is_test_submission( (string) ( $p['name'] ?? '' ) ),
	);
	ath_aic_on_after_sheet_append( (int) $entry_id, $payload, array( 'sheet_row' => (int) ( $last['sheet_row'] ?? 0 ) ) );
}
add_action( 'fluentform/submission_inserted', 'ath_aic_intake_fallback_on_submit', 26, 3 );

/**
 * Log n8n quota vs Apps Script quota. Never changes validation result.
 */
function ath_aic_quota_compare_log( $email, $apps = array() ) {
	if ( ! ath_aic_quota_compare_enabled() ) {
		return;
	}
	$email = strtolower( trim( (string) $email ) );
	if ( $email === '' || ! is_email( $email ) ) {
		return;
	}
	$result = ath_aic_n8n_post( ath_aic_quota_url(), array( 'email' => $email ), 12 );
	$body   = is_array( $result['body'] ) ? $result['body'] : array();
	$log    = array(
		'ok'           => ! empty( $result['ok'] ),
		'code'         => (int) ( $result['code'] ?? 0 ),
		'error'        => (string) ( $result['error'] ?? '' ),
		'n8n_count'    => isset( $body['count'] ) ? (int) $body['count'] : null,
		'n8n_quota'    => isset( $body['quota'] ) ? (int) $body['quota'] : ( isset( $body['limit'] ) ? (int) $body['limit'] : null ),
		'n8n_allowed'  => isset( $body['allowed'] ) ? (bool) $body['allowed'] : null,
		'apps_count'   => isset( $apps['count'] ) ? (int) $apps['count'] : null,
		'apps_quota'   => isset( $apps['quota'] ) ? (int) $apps['quota'] : null,
		'apps_allowed' => isset( $apps['allowed'] ) ? (bool) $apps['allowed'] : null,
	);
	update_option( 'ath_af_v2_last_quota_compare', $log, false );
	if ( function_exists( 'ath_af_v2_log' ) ) {
		ath_af_v2_log( 'n8n quota compare', $log );
	}
}


/**
 * If this plugin row is missing intake_sheet_row, try last_intake for the same entry.
 */
function ath_aic_refresh_intake_sheet_row( array $row ) {
	$current = (int) ( $row['intake_sheet_row'] ?? 0 );
	if ( $current > 0 ) {
		return $row;
	}
	$entry  = (int) ( $row['entry_id'] ?? 0 );
	$intake = $GLOBALS['ath_aic_last_intake'] ?? get_option( 'ath_af_v2_last_intake' );
	if ( ! is_array( $intake ) || (int) ( $intake['entry_id'] ?? 0 ) !== $entry ) {
		return $row;
	}
	$found = (int) ( $intake['intake_sheet_row'] ?? 0 );
	if ( $found < 1 ) {
		return $row;
	}
	global $wpdb;
	$wpdb->update( ath_aic_table(), array( 'intake_sheet_row' => $found ), array( 'id' => (int) $row['id'] ) );
	$row['intake_sheet_row'] = $found;
	return $row;
}

/**
 * Notify n8n of a result-page click. Never blocks or fails the guest response.
 * Body: entry_id, sheet_row (= intake_sheet_row), choice, clicked_at (UTC+7), email (match only), is_test.
 *
 * @param array  $row    Plugin row.
 * @param string $choice free|express29|coaching279|no|free_over_limit
 * @return array{ok:bool,code:int,already_requested?:bool,error?:string}
 */
function ath_aic_notify_n8n_click( array $row, $choice ) {
	$choice = (string) $choice;
	if ( ! in_array( $choice, array( 'free', 'express29', 'coaching279', 'no', 'free_over_limit' ), true ) ) {
		return array( 'ok' => false, 'code' => 0, 'error' => 'bad_choice' );
	}
	if ( ! function_exists( 'ath_aic_click_enabled' ) || ! ath_aic_click_enabled() ) {
		return array( 'ok' => false, 'code' => 0, 'error' => 'disabled' );
	}
	$row = ath_aic_refresh_intake_sheet_row( $row );

	$body = array(
		'entry_id'   => (string) (int) ( $row['entry_id'] ?? 0 ),
		'sheet_row'  => (int) ( $row['intake_sheet_row'] ?? 0 ),
		'choice'     => $choice,
		'clicked_at' => current_time( 'mysql' ), // WP local = UTC+7
		'email'      => (string) ( $row['email'] ?? '' ),
		'is_test'    => ! empty( $row['is_test'] ),
	);

	$result = ath_aic_n8n_post( ath_aic_click_url(), $body, 12 );
	$already    = is_array( $result['body'] ) && ! empty( $result['body']['already_requested'] );
	$over_limit = is_array( $result['body'] ) && ! empty( $result['body']['over_limit'] );
	$log        = array(
		'entry_id'         => (int) ( $row['entry_id'] ?? 0 ),
		'plugin_id'        => (int) ( $row['id'] ?? 0 ),
		'intake_sheet_row' => (int) ( $row['intake_sheet_row'] ?? 0 ),
		'choice'           => $choice,
		'ok'               => ! empty( $result['ok'] ),
		'code'             => (int) ( $result['code'] ?? 0 ),
		'error'            => (string) ( $result['error'] ?? '' ),
		'already_requested'=> $already,
		'over_limit'       => $over_limit,
		'is_test'          => ! empty( $row['is_test'] ) ? 1 : 0,
	);
	update_option( 'ath_af_v2_last_click', $log, false );
	if ( function_exists( 'ath_af_v2_log' ) ) {
		ath_af_v2_log( 'n8n click', $log );
	}
	$out = array(
		'ok'    => ! empty( $result['ok'] ),
		'code'  => (int) ( $result['code'] ?? 0 ),
		'error' => (string) ( $result['error'] ?? '' ),
	);
	if ( $already ) {
		$out['already_requested'] = true;
	}
	if ( $over_limit ) {
		$out['over_limit'] = true;
	}
	return $out;
}

/** Internal studio inbox for this project (not the site-wide WP admin_email). */
function ath_aic_admin_emails() {
	$emails = array( 'arthnbk03@gmail.com' );
	return array_values( array_unique( array_filter( array_map( 'sanitize_email', $emails ) ) ) );
}

function ath_aic_mail_admin( $subject, $body ) {
	$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
	foreach ( ath_aic_admin_emails() as $to ) {
		if ( $to && is_email( $to ) ) {
			wp_mail( $to, $subject, $body, $headers );
		}
	}
}

// Free-request admin mail is sent by the n8n click webhook (one mail to the studio inbox). Do not also wp_mail from WordPress.

add_action(
	'ath_aic_after_run',
	static function ( $id, $status ) {
		if ( 'error' !== (string) $status ) {
			return;
		}
		$row = ath_aic_get_row( (int) $id );
		if ( ! $row ) {
			return;
		}
		$subject = sprintf( '[Art Feedback] AI critique error — submission %d%s', (int) $row['id'], ! empty( $row['is_test'] ) ? ' (TEST)' : '' );
		$body    = implode(
			"\n",
			array(
				'The n8n AI webhook returned an error (or timed out). The guest saw the busy state; critique text is not stored in WordPress.',
				'',
				'Submission ID: ' . (int) $row['id'],
				'Fluent entry: ' . (int) $row['entry_id'],
				'AI error: ' . (string) ( $row['ai_error'] ?? '' ),
				'Test flag: ' . ( ! empty( $row['is_test'] ) ? 'yes' : 'no' ),
			)
		);
		ath_aic_mail_admin( $subject, $body );
	},
	10,
	2
);
