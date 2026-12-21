<?php
/**
 * GA4 generate_lead tracking for Fluent Forms AJAX submissions.
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default GA4 measurement ID for arttutorhanoi.com.
 *
 * @return string
 */
function ath_ga4_measurement_id() {
	/**
	 * Filter the GA4 measurement ID used for Fluent Forms lead events.
	 *
	 * @param string $measurement_id Measurement ID (G-XXXXXXXX).
	 */
	return (string) apply_filters( 'ath_ga4_measurement_id', 'G-5NBD91RK6N' );
}

/**
 * Whether Fluent Forms appears active on this request.
 *
 * @return bool
 */
function ath_fluent_forms_is_active() {
	return function_exists( 'wpFluentForm' )
		|| class_exists( '\FluentForm\App\Models\Form', false )
		|| defined( 'FLUENTFORM' )
		|| defined( 'FLUENTFORM_VERSION' );
}

/**
 * Register + enqueue Fluent Forms → GA4 lead tracking.
 */
function ath_register_fluent_ga4_leads_assets() {
	$path = ATH_THEME_DIR . '/assets/js/fluent-ga4-leads.js';
	$ver  = is_readable( $path ) ? (string) filemtime( $path ) : ATH_THEME_VERSION;

	wp_register_script(
		'ath-fluent-ga4-leads',
		ATH_THEME_URI . '/assets/js/fluent-ga4-leads.js',
		array( 'jquery' ),
		$ver,
		true
	);
}

add_action( 'wp_enqueue_scripts', 'ath_register_fluent_ga4_leads_assets', 20 );

/**
 * Enqueue lead tracking when a Fluent Form renders.
 *
 * @param object $form Fluent Forms model.
 */
function ath_enqueue_fluent_ga4_leads_assets( $form = null ) {
	if ( is_admin() ) {
		return;
	}

	if ( ! ath_fluent_forms_is_active() && empty( $form ) ) {
		return;
	}

	if ( ! wp_script_is( 'ath-fluent-ga4-leads', 'registered' ) ) {
		ath_register_fluent_ga4_leads_assets();
	}

	wp_enqueue_script( 'ath-fluent-ga4-leads' );

	static $localized = false;
	if ( ! $localized ) {
		$localized = true;
		wp_localize_script(
			'ath-fluent-ga4-leads',
			'athFluentGa4',
			array(
				'measurementId' => ath_ga4_measurement_id(),
				'currency'      => 'USD',
			)
		);
	}
}

add_action( 'fluentform/before_form_render', 'ath_enqueue_fluent_ga4_leads_assets', 10, 1 );

/**
 * Fallback enqueue when Fluent Form assets are already present on the page.
 */
function ath_maybe_enqueue_fluent_ga4_leads_assets() {
	if ( is_admin() || ! ath_fluent_forms_is_active() ) {
		return;
	}

	if ( wp_script_is( 'fluent-form-submission', 'enqueued' )
		|| wp_script_is( 'fluentform-advanced', 'enqueued' )
		|| wp_script_is( 'fluent-form-styles', 'enqueued' )
	) {
		ath_enqueue_fluent_ga4_leads_assets();
	}
}

add_action( 'wp_enqueue_scripts', 'ath_maybe_enqueue_fluent_ga4_leads_assets', 100 );
