<?php
/**
 * Role resolution for the course block.
 *
 * One URL. A shortcode attribute wins. Guests always see the parent view.
 * A logged-in user can switch with ?ath_c12_role=; otherwise they see admin.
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
 * Priority: shortcode/forced role → guest parent → ?ath_c12_role= → logged-in admin.
 *
 * Guests see only the parent view. A role query does not open Teacher or Admin
 * for a guest. Logged-in users (subscriber through administrator) get the admin
 * UI, and ?ath_c12_role=teacher|parent|admin still switches that view.
 *
 * @param string $forced Optional forced role.
 * @return string parent|teacher|admin
 */
function ath_c12_resolve_role( $forced = '' ) {
	if ( $forced !== '' ) {
		return ath_c12_normalize_role( $forced );
	}

	if ( ! is_user_logged_in() ) {
		return 'parent';
	}

	if ( isset( $_GET['ath_c12_role'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- logged-in view switch.
		return ath_c12_normalize_role( sanitize_key( wp_unslash( $_GET['ath_c12_role'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	return 'admin';
}
