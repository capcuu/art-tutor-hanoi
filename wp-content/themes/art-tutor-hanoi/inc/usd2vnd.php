<?php
/**
 * USD→VND rate saved from the staff form on /book/.
 *
 * Option key: ath_usd2vnd
 * Staff field name: ath_usd2vnd
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'ATH_USD2VND_OPTION' ) ) {
	define( 'ATH_USD2VND_OPTION', 'ath_usd2vnd' );
}

if ( ! defined( 'ATH_USD2VND_DEFAULT' ) ) {
	define( 'ATH_USD2VND_DEFAULT', 26500 );
}

/**
 * Parse a staff-entered rate. Keeps digits only.
 *
 * @param string $raw Raw input.
 */
function ath_usd2vnd_parse_input( $raw ) {
	$digits = preg_replace( '/\D+/', '', (string) $raw );

	return (int) $digits;
}

/**
 * Current USD→VND rate. Falls back to 26500 until staff save one.
 *
 * @return int
 */
function ath_usd2vnd_get() {
	$stored = get_option( ATH_USD2VND_OPTION, ATH_USD2VND_DEFAULT );
	$rate   = (int) $stored;

	return $rate > 0 ? $rate : (int) ATH_USD2VND_DEFAULT;
}

/**
 * Persist the staff rate.
 *
 * @param int $rate Positive integer.
 * @return bool
 */
function ath_usd2vnd_save( $rate ) {
	$rate = (int) $rate;
	if ( $rate < 1 ) {
		return false;
	}

	return (bool) update_option( ATH_USD2VND_OPTION, $rate, false );
}
