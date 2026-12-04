<?php
/**
 * Weekly artist-pick pool (since 1.2.1).
 *
 * Every submission is in the pool automatically, except:
 *   - (legacy rows only) the customer had clicked "No thanks" -> reason 'declined'; the button was removed in 1.2.3
 *   - the email already has 3 free pool entries in the rolling 30 days -> reason 'over_limit'
 * A paid click (express29 / coaching279) always puts the row in the pool (reason 'paid') and paid rows never count toward the limit.
 *
 * Stored on the row: in_artist_pool (NULL = not evaluated yet, 1 = in pool, 0 = not), artist_pool_reason, artist_pool_at.
 * The decision is made once (at submit, or at first page load as a fallback) and is never recomputed, so it is idempotent.
 * The AI critique itself is not limited here.
 */
defined( 'ABSPATH' ) || exit;

/** Paid click values: always in the pool, never counted toward the free limit. */
function ath_aic_paid_tiers() {
	return array( 'express29', 'coaching279', 'express', 'coaching', 'yes' );
}

/**
 * @return int
 */
function ath_aic_free_artist_limit() {
	$n = (int) get_option( 'ath_ai_critique_free_artist_limit', 3 );
	return max( 1, $n );
}

/**
 * Rolling window length in days.
 *
 * @return int
 */
function ath_aic_free_artist_window_days() {
	$n = (int) get_option( 'ath_ai_critique_free_artist_window_days', 30 );
	return max( 1, $n );
}

/**
 * @param string $email Raw or stored email.
 * @return string Lowercased sanitized email, or ''.
 */
function ath_aic_free_artist_normalize_email( $email ) {
	return strtolower( sanitize_email( (string) $email ) );
}

/**
 * UTC cutoff for the rolling window (all timestamps in the table are UTC, written with current_time( 'mysql', true )).
 *
 * @return string MySQL datetime in UTC.
 */
function ath_aic_free_artist_window_start_utc() {
	return gmdate( 'Y-m-d H:i:s', time() - ( ath_aic_free_artist_window_days() * DAY_IN_SECONDS ) );
}

/**
 * How many free pool entries this email already has in the rolling window.
 * Counts earlier rows (id < $before_id) that are in the pool and are not paid and not declined.
 * Legacy 1.1.8 rows (in_artist_pool IS NULL) count when free_artist_request = 1.
 *
 * @param string $email     Customer email.
 * @param int    $before_id Plugin row id being judged (only earlier rows count). 0 = all rows.
 * @return int
 */
function ath_aic_free_artist_used_count( $email, $before_id = 0 ) {
	global $wpdb;

	$email = ath_aic_free_artist_normalize_email( $email );
	if ( $email === '' || ! is_email( $email ) ) {
		return 0;
	}

	$table = ath_aic_table();
	$paid  = ath_aic_paid_tiers();
	$ph    = implode( ',', array_fill( 0, count( $paid ), '%s' ) );
	$sql   = "SELECT COUNT(*) FROM {$table}
		WHERE LOWER(email) = %s
		  AND ( in_artist_pool = 1 OR ( in_artist_pool IS NULL AND free_artist_request = 1 ) )
		  AND paid_click NOT IN ({$ph})
		  AND paid_click <> 'declined'
		  AND COALESCE(artist_pool_at, free_artist_request_at, created_at) >= %s";
	$args  = array_merge( array( $email ), $paid, array( ath_aic_free_artist_window_start_utc() ) );

	$before_id = (int) $before_id;
	if ( $before_id > 0 ) {
		$sql   .= ' AND id < %d';
		$args[] = $before_id;
	}

	return (int) $wpdb->get_var( $wpdb->prepare( $sql, $args ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

/**
 * @param array $row Plugin row (needs email, id).
 * @return bool True when this row is still within the free limit (earlier free entries < limit).
 */
function ath_aic_free_artist_allowed( array $row ) {
	$used = ath_aic_free_artist_used_count( (string) ( $row['email'] ?? '' ), (int) ( $row['id'] ?? 0 ) );
	return $used < ath_aic_free_artist_limit();
}

/**
 * Pool decision for a row that has not been evaluated yet.
 *
 * @param array $row Plugin row.
 * @return array{0:int,1:string} [ in_artist_pool, reason ]
 */
function ath_aic_artist_pool_decide( array $row ) {
	$click = (string) ( $row['paid_click'] ?? '' );
	if ( in_array( $click, ath_aic_paid_tiers(), true ) ) {
		return array( 1, 'paid' );
	}
	// Legacy only: 1.2.1 / 1.2.2 "No thanks" rows. Nothing writes 'declined' any more; the value stays readable for old rows.
	if ( 'declined' === $click ) {
		return array( 0, 'declined' );
	}
	return ath_aic_free_artist_allowed( $row ) ? array( 1, 'free' ) : array( 0, 'over_limit' );
}

/**
 * Put the row in (or keep it out of) the weekly pool. Safe to call any number of times: only the first call
 * on an unevaluated row writes. Returns the stored pool state.
 *
 * @param array $row Plugin row (needs id).
 * @return array{in_artist_pool:int,reason:string}
 */
function ath_aic_artist_pool_evaluate( array $row ) {
	global $wpdb;
	$id    = (int) ( $row['id'] ?? 0 );
	$fresh = $id > 0 ? ath_aic_get_row( $id ) : null;
	if ( ! is_array( $fresh ) ) {
		return array( 'in_artist_pool' => 0, 'reason' => '' );
	}
	if ( null === $fresh['in_artist_pool'] || '' === $fresh['in_artist_pool'] ) {
		list( $in, $reason ) = ath_aic_artist_pool_decide( $fresh );
		$changed             = $wpdb->query(
			$wpdb->prepare(
				'UPDATE ' . ath_aic_table() . ' SET in_artist_pool = %d, artist_pool_reason = %s, artist_pool_at = %s WHERE id = %d AND in_artist_pool IS NULL',
				$in,
				$reason,
				current_time( 'mysql', true ),
				$id
			)
		);
		if ( 1 === (int) $changed ) {
			do_action( 'ath_aic_artist_pool_changed', $id, $in, $reason );
		}
		$fresh = ath_aic_get_row( $id );
	}
	return array(
		'in_artist_pool' => (int) $fresh['in_artist_pool'],
		'reason'         => (string) $fresh['artist_pool_reason'],
	);
}

/**
 * Explicit override after a paid click ('paid', always in). Writes only when the state changes.
 *
 * @param int    $id     Plugin row id.
 * @param int    $in     1 or 0.
 * @param string $reason paid.
 * @return void
 */
function ath_aic_artist_pool_set( $id, $in, $reason ) {
	global $wpdb;
	$id  = (int) $id;
	$row = $id > 0 ? ath_aic_get_row( $id ) : null;
	if ( ! is_array( $row ) ) {
		return;
	}
	if ( null !== $row['in_artist_pool'] && (int) $row['in_artist_pool'] === (int) $in && (string) $row['artist_pool_reason'] === (string) $reason ) {
		return;
	}
	$wpdb->update(
		ath_aic_table(),
		array(
			'in_artist_pool'     => (int) $in,
			'artist_pool_reason' => (string) $reason,
			'artist_pool_at'     => current_time( 'mysql', true ),
		),
		array( 'id' => $id )
	);
	do_action( 'ath_aic_artist_pool_changed', $id, (int) $in, (string) $reason );
}

/**
 * Public pool/quota payload (no email).
 *
 * @param array $row Plugin row.
 * @return array
 */
function ath_aic_free_artist_status( array $row ) {
	$pool  = ath_aic_artist_pool_evaluate( $row );
	$used  = ath_aic_free_artist_used_count( (string) ( $row['email'] ?? '' ), (int) ( $row['id'] ?? 0 ) );
	$limit = ath_aic_free_artist_limit();
	return array(
		'ok'                 => true,
		'in_artist_pool'     => (bool) $pool['in_artist_pool'],
		'artist_pool_reason' => $pool['reason'],
		'allowed'            => $used < $limit,
		'used'               => $used,
		'limit'              => $limit,
		'remaining'          => max( 0, $limit - $used ),
		'window_days'        => ath_aic_free_artist_window_days(),
	);
}

/**
 * Pool rows for the admin plugin (ath-artists-tab).
 *
 * @param array $args since (UTC 'Y-m-d H:i:s'), include_test (bool, default false), limit (int, default 500).
 * @return array[] Rows from the plugin table, newest first. Never includes ai_critique text.
 */
function ath_aic_get_artist_pool_rows( array $args = array() ) {
	global $wpdb;
	$where  = array( '( in_artist_pool = 1 OR ( in_artist_pool IS NULL AND free_artist_request = 1 AND paid_click <> \'declined\' ) )' );
	$params = array();
	if ( empty( $args['include_test'] ) ) {
		$where[] = 'is_test = 0';
	}
	if ( ! empty( $args['since'] ) ) {
		$where[]  = 'created_at >= %s';
		$params[] = (string) $args['since'];
	}
	$limit    = max( 1, min( 5000, (int) ( $args['limit'] ?? 500 ) ) );
	$params[] = $limit;
	$sql      = 'SELECT id, entry_id, intake_sheet_row, sheet_row, name, email, image_url, description, display_name, medium, age_group, question, paid_click, paid_click_at, in_artist_pool, artist_pool_reason, artist_pool_at, is_test, created_at FROM '
		. ath_aic_table() . ' WHERE ' . implode( ' AND ', $where ) . ' ORDER BY created_at DESC, id DESC LIMIT %d';
	return (array) $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

/**
 * Note shown on the result page when the row is not in the pool because of the limit.
 *
 * @return string
 */
function ath_aic_free_artist_limit_note() {
	return sprintf(
		/* translators: 1: free pool entries allowed, 2: rolling window in days */
		__( "You've used your %1\$d free artist picks in the last %2\$d days, so this artwork is not in this week's free pool.", 'ath-ai-critique' ),
		ath_aic_free_artist_limit(),
		ath_aic_free_artist_window_days()
	);
}

/**
 * Legacy (1.1.8): clear the old free-request flag. Kept for callers that still use it.
 *
 * @param int $id Plugin row id.
 * @return void
 */
function ath_aic_clear_free_artist_request( $id ) {
	global $wpdb;
	$id = (int) $id;
	if ( $id <= 0 ) {
		return;
	}
	$wpdb->query(
		$wpdb->prepare(
			'UPDATE ' . ath_aic_table() . ' SET free_artist_request = 0, free_artist_request_at = NULL WHERE id = %d',
			$id
		)
	);
}
