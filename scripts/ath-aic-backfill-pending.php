<?php
/**
 * One-shot ops: backfill AI critique for specific Fluent entry_ids.
 *
 * Usage (on server, from WP root):
 *   wp eval-file scripts/ath-aic-backfill-pending.php
 * or:
 *   php -r 'require "wp-load.php"; require "wp-content/plugins/ath-ai-critique/...";'
 *
 * Does NOT send WordPress customer emails. Passes notify_customer=false to n8n;
 * if n8n still emails guests on critique completion, stop and fix the workflow first.
 *
 * Never prints emails/names.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit( "Load via wp-load / wp eval-file only.\n" );
}

if ( ! function_exists( 'ath_aic_run' ) ) {
	fwrite( STDERR, "ath-ai-critique plugin not loaded\n" );
	exit( 1 );
}

$entry_ids = array( 1452, 1453, 1454, 1448 );
$cloud_fix = array(
	// entry 1448 lost local file; Cloudinary public id still exists.
	1448 => 'https://res.cloudinary.com/hpeyuphb/image/upload/c_limit,w_1600,q_auto,f_jpg/Free%20Art%20Feedback/ff41-1448.webp',
);

global $wpdb;
$t = ath_aic_table();

foreach ( $entry_ids as $entry_id ) {
	$row = $wpdb->get_row(
		$wpdb->prepare( "SELECT * FROM {$t} WHERE entry_id = %d ORDER BY id DESC LIMIT 1", $entry_id ),
		ARRAY_A
	);
	if ( ! $row ) {
		echo "entry={$entry_id} missing_row\n";
		continue;
	}
	$id = (int) $row['id'];
	$st = (string) $row['ai_status'];

	$updates = array();
	if ( isset( $cloud_fix[ $entry_id ] ) ) {
		$updates['image_url'] = esc_url_raw( $cloud_fix[ $entry_id ] );
	} elseif ( function_exists( 'ath_aic_image_url_for_ai' ) ) {
		$compact = ath_aic_image_url_for_ai( (string) $row['image_url'] );
		if ( $compact !== '' && $compact !== (string) $row['image_url'] ) {
			$updates['image_url'] = esc_url_raw( $compact );
		}
	}

	// Reset error/pending so ath_aic_run can lock from pending.
	if ( in_array( $st, array( 'error', 'pending', 'rate_limited' ), true ) ) {
		$updates['ai_status']   = 'pending';
		$updates['ai_error']    = '';
		$updates['ai_critique'] = null;
		// Keep attempt history visible but allow one more lock from pending.
		// ath_aic_run increments ai_attempts on lock.
	}

	if ( $updates ) {
		$wpdb->update( $t, $updates, array( 'id' => $id ) );
		$row = ath_aic_get_row( $id );
	}

	$row['_ath_aic_backfill'] = 1;
	$result                   = ath_aic_run( $row );
	$fresh                    = ath_aic_get_row( $id );
	echo sprintf(
		"entry=%d id=%d before=%s after=%s error=%s critique_len=%d result_status=%s\n",
		$entry_id,
		$id,
		$st,
		(string) ( $fresh['ai_status'] ?? '' ),
		(string) ( $fresh['ai_error'] ?? '' ),
		(int) strlen( (string) ( $fresh['ai_critique'] ?? '' ) ),
		(string) ( $result['ai_status'] ?? '' )
	);
}
