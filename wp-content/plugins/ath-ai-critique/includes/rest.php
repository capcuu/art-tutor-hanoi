<?php
defined( 'ABSPATH' ) || exit;

add_action(
	'rest_api_init',
	static function () {
		$args = array(
			'sid' => array( 'required' => true, 'sanitize_callback' => 'absint' ),
			't'   => array( 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
		);

		// POST /wp-json/ath/v1/critique  {sid, t}  → runs (once) and returns the critique.
		register_rest_route(
			'ath/v1',
			'/critique',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true', // auth = per-submission random token
				'args'                => $args,
				'callback'            => static function ( WP_REST_Request $req ) {
					$row = ath_aic_get_row_by_token( $req['sid'], $req['t'] );
					if ( ! $row ) {
						return new WP_REST_Response( array( 'ai_status' => 'not_found' ), 404 );
					}
					$res = rest_ensure_response( ath_aic_run( $row ) );
					$res->header( 'Cache-Control', 'no-store, private' );
					return $res;
				},
			)
		);

		// POST /wp-json/ath/v1/critique/server-run {id, key} — loopback / ops worker (HMAC of n8n secret).
		register_rest_route(
			'ath/v1',
			'/critique/server-run',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => static function ( WP_REST_Request $req ) {
					$id  = absint( $req->get_param( 'id' ) );
					$key = (string) $req->get_param( 'key' );
					$json = $req->get_json_params();
					if ( is_array( $json ) ) {
						if ( ! $id ) {
							$id = absint( $json['id'] ?? 0 );
						}
						if ( $key === '' ) {
							$key = (string) ( $json['key'] ?? '' );
						}
					}
					$secret = ath_aic_n8n_secret();
					$expect = ( $secret !== '' && $id > 0 ) ? hash_hmac( 'sha256', 'run:' . $id, $secret ) : '';
					if ( $id < 1 || $expect === '' || ! hash_equals( $expect, $key ) ) {
						return new WP_REST_Response( array( 'ok' => false ), 403 );
					}
					ath_aic_cron_run_handler( $id );
					$row = ath_aic_get_row( $id );
					return new WP_REST_Response(
						array(
							'ok'        => true,
							'id'        => $id,
							'ai_status' => is_array( $row ) ? (string) ( $row['ai_status'] ?? '' ) : '',
							'ai_error'  => is_array( $row ) ? (string) ( $row['ai_error'] ?? '' ) : '',
						),
						200
					);
				},
			)
		);

		// GET|POST /wp-json/ath/v1/critique/free-quota {sid, t} — pool state + free picks used in the rolling 30 days (evaluates the row once if needed).
		register_rest_route(
			'ath/v1',
			'/critique/free-quota',
			array(
				'methods'             => array( 'GET', 'POST' ),
				'permission_callback' => '__return_true',
				'args'                => $args,
				'callback'            => static function ( WP_REST_Request $req ) {
					$row = ath_aic_get_row_by_token( $req['sid'], $req['t'] );
					if ( ! $row ) {
						return new WP_REST_Response( array( 'ok' => false, 'error' => 'not_found' ), 404 );
					}
					$res = rest_ensure_response( ath_aic_free_artist_status( $row ) );
					$res->header( 'Cache-Control', 'no-store, private' );
					return $res;
				},
			)
		);

		// POST /wp-json/ath/v1/critique/click {sid, t, choice: express29|coaching279}  (legacy 'free' / 'no' are no-ops)
		register_rest_route(
			'ath/v1',
			'/critique/click',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'args'                => array_merge(
					$args,
					array( 'choice' => array( 'required' => true, 'sanitize_callback' => 'sanitize_key' ) )
				),
				'callback'            => static function ( WP_REST_Request $req ) {
					global $wpdb;
					$row = ath_aic_get_row_by_token( $req['sid'], $req['t'] );
					if ( ! $row ) {
						return new WP_REST_Response( array( 'ok' => false ), 404 );
					}
					$raw = (string) $req['choice'];
					$n8n_choice = '';
					$out        = array( 'ok' => true );

					// Removed buttons: "free artist request" (1.2.1) and "No thanks" (1.2.3). Every submission is already in the
					// weekly pool at submit, so a stale page that still sends them only gets the pool state back.
					// Nothing is written (no paid_click, no pool change) and the click webhook is not called.
					if ( in_array( $raw, array( 'free', 'free_artist', 'free_artist_request', 'no', 'declined' ), true ) ) {
						$out = array_merge( $out, ath_aic_free_artist_status( $row ), array( 'deprecated' => true ) );
						return rest_ensure_response( $out );
					}

					$map    = array( 'yes' => 'express29', 'express' => 'express29', 'express29' => 'express29', 'coaching' => 'coaching279', 'coaching279' => 'coaching279' );
					$choice = $map[ $raw ] ?? '';
					if ( '' === $choice ) {
						return new WP_REST_Response( array( 'ok' => false ), 400 );
					}
					$wpdb->update(
						ath_aic_table(),
						array( 'paid_click' => $choice, 'paid_click_at' => current_time( 'mysql', true ) ),
						array( 'id' => (int) $row['id'] )
					);
					// A paid click always puts the row in the weekly artist pool.
					ath_aic_artist_pool_set( (int) $row['id'], 1, 'paid' );
					$n8n_choice = $choice;
					do_action( 'ath_aic_paid_click', (int) $row['id'], $choice );

					// Refresh the row so intake_sheet_row is current, then notify n8n (never fail the guest).
					$fresh = ath_aic_get_row( (int) $row['id'] );
					if ( is_array( $fresh ) ) {
						$row = $fresh;
					}
					if ( $n8n_choice && function_exists( 'ath_aic_notify_n8n_click' ) ) {
						$n8n = ath_aic_notify_n8n_click( $row, $n8n_choice );
						if ( is_array( $n8n ) ) {
							if ( isset( $n8n['already_requested'] ) ) {
								$out['already_requested'] = (bool) $n8n['already_requested'];
							}
							if ( isset( $n8n['code'] ) ) {
								$out['n8n_code'] = (int) $n8n['code'];
							}
						}
					}
					return rest_ensure_response( $out );
				},
			)
		);
	}
);
