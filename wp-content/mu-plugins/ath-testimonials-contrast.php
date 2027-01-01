<?php
/**
 * Plugin Name: ATH Testimonials Title Contrast
 * Description: Keeps the testimonials heading white on the dark panel. Lives outside the theme so a main.css deploy cannot remove it.
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

/**
 * Print after theme stylesheets. High specificity plus !important so a later navy h2 rule still loses.
 */
add_action(
	'wp_footer',
	static function () {
		echo "<style id=\"ath-testimonials-contrast\">body .testimonials-section .testimonials-panel .testimonials-panel__heading,body .testimonials-section .testimonials-panel :is(h1,h2,h3,h4,h5,h6){color:#fff!important}</style>\n";
	},
	9999
);
