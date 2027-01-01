<?php
/**
 * Role resolution for the course block.
 *
 * One URL. A shortcode attribute or ?ath_c12_role= wins. Otherwise any
 * logged-in WordPress user sees the admin UI; guests stay on parent.
 *
 * @package ATH_Course_12
 */

defined( 'ABSPATH' ) || exit;

/**
 * Allowed roles.
 *
 * @return string[]
 */
function ath_c12_allowed_roles() {
	return array( 'parent', 'teacher', 'admin' );
}

/**
 * Normalize a role string.
 *
 * @param string $role Raw role.
 * @return string
 */
function ath_c12_normalize_role( $role ) {
	$role = strtolower( trim( (string) $role ) );
	return in_array( $role, ath_c12_allowed_roles(), true ) ? $role : 'parent';
}

/**
 * Resolve which UI to show.
 *
 * Priority: shortcode/forced role → ?ath_c12_role= → logged-in admin → guest parent.
 *
 * Logged-in users (subscriber through administrator) get the admin UI:
 * Sessions bank, edit, Prepare, and In class. Guests stay on parent.
 * ?ath_c12_role=teacher|parent|admin still switches the view for either.
 *
 * @param string $forced Optional forced role.
 * @return string parent|teacher|admin
 */
function ath_c12_resolve_role( $forced = '' ) {
	if ( $forced !== '' ) {
		return ath_c12_normalize_role( $forced );
	}

	if ( isset( $_GET['ath_c12_role'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public view switch.
		return ath_c12_normalize_role( sanitize_key( wp_unslash( $_GET['ath_c12_role'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	if ( is_user_logged_in() ) {
		return 'admin';
	}

	return 'parent';
}
