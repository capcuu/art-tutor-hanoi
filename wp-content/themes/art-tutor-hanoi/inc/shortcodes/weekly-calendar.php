<?php
/**
 * Weekly calendar embed — [ath_weekly_calendar]
 *
 * Renders the same live occupancy heatmap as /weekly-calendar/
 * (partials/studio-occupancy.php — Google Sheet This week / Next week).
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shortcode: live weekly art class calendar.
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function ath_weekly_calendar_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'note' => '1',
		),
		$atts,
		'ath_weekly_calendar'
	);

	$partial = ATH_THEME_DIR . '/partials/studio-occupancy.php';
	$url     = function_exists( 'ath_page_url' ) ? ath_page_url( 'calendar' ) : home_url( '/weekly-calendar/' );

	if ( ! is_readable( $partial ) ) {
		return '<p class="ath-weekly-calendar__fallback"><a href="' . esc_url( $url ) . '">' . esc_html__( 'View the live weekly calendar', 'art-tutor-hanoi' ) . '</a></p>';
	}

	ob_start();
	echo '<div class="calendar-occupancy ath-weekly-calendar-embed">';
	if ( ! empty( $atts['note'] ) && (string) $atts['note'] === '1' ) {
		echo '<p class="ath-weekly-calendar__note">';
		echo esc_html__( 'Live class availability (Kid class slots labelled). Updates when the studio calendar is updated.', 'art-tutor-hanoi' );
		echo ' <a href="' . esc_url( $url ) . '">' . esc_html__( 'Open full weekly calendar', 'art-tutor-hanoi' ) . '</a>';
		echo '</p>';
	}
	require $partial;
	echo '</div>';
	return (string) ob_get_clean();
}

// Skip if a Code Snippet (or earlier include) already registered the shortcode.
if ( ! shortcode_exists( 'ath_weekly_calendar' ) ) {
	add_shortcode( 'ath_weekly_calendar', 'ath_weekly_calendar_shortcode' );
}
