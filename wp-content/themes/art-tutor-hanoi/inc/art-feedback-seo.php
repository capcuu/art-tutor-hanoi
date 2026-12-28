<?php
/**
 * Free art feedback pages/posts — GA4 art_feedback_* events, CTR title/meta, bottom trial CTA.
 *
 * Page bodies stay in WordPress (editor content). Titles/meta default to Rank Math
 * values stored in the DB; this file overrides them for the two slugs below (WordPress page or post).
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

/**
 * Page slugs handled here.
 *
 * @return string[]
 */
function ath_feedback_page_slugs() {
	return (array) apply_filters(
		'ath_feedback_page_slugs',
		array( 'free-art-feedback', 'rate-my-art-online-free' )
	);
}

/**
 * Title + meta description tuned for CTR (real human artist critique, free, not AI).
 *
 * @return array<string, array{title: string, description: string}>
 */
function ath_feedback_seo_copy() {
	return array(
		'free-art-feedback'       => array(
			'title'       => 'Free Art Feedback from Real Artists | Art Tutor Hanoi',
			'description' => 'Get free art feedback online from real artists at Art Tutor Hanoi, not AI. Upload your drawing or painting, or order a guaranteed critique in 24 hours.',
		),
		'rate-my-art-online-free' => array(
			'title'       => 'Rate My Art Online Free | Real Artist Critique',
			'description' => 'Rate my art online for free: share your drawing or painting and get honest critique from real artists at Art Tutor Hanoi. Fast, friendly, no AI.',
		),
	);
}

/**
 * Feedback page slug for the current request, or ''.
 *
 * @return string
 */
function ath_feedback_current_slug() {
	if ( is_admin() || ! is_singular( array( 'page', 'post' ) ) ) {
		return '';
	}

	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) {
		return '';
	}

	$slugs = ath_feedback_page_slugs();
	if ( in_array( $post->post_name, $slugs, true ) ) {
		return $post->post_name;
	}

	return '';
}

/**
 * Whether GA4 events should load (feedback pages and their receipt child pages).
 *
 * @return bool
 */
function ath_feedback_tracking_applies() {
	if ( is_admin() ) {
		return false;
	}

	if ( '' !== ath_feedback_current_slug() ) {
		return true;
	}

	if ( is_singular( 'page' ) ) {
		foreach ( get_post_ancestors( get_queried_object_id() ) as $ancestor_id ) {
			if ( in_array( get_post_field( 'post_name', $ancestor_id ), ath_feedback_page_slugs(), true ) ) {
				return true;
			}
		}
	}

	$path = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( wp_unslash( (string) $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
	$path = is_string( $path ) ? trim( $path, '/' ) : '';
	foreach ( ath_feedback_page_slugs() as $slug ) {
		if ( $path === $slug || 0 === strpos( $path, $slug . '/' ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Enqueue art_feedback_* tracking.
 */
function ath_feedback_enqueue_tracking() {
	if ( ! ath_feedback_tracking_applies() ) {
		return;
	}

	$path = ATH_THEME_DIR . '/assets/js/ath-feedback-events.js';
	$ver  = is_readable( $path ) ? (string) filemtime( $path ) : ATH_THEME_VERSION;

	wp_enqueue_script(
		'ath-feedback-events',
		ATH_THEME_URI . '/assets/js/ath-feedback-events.js',
		array( 'jquery' ),
		$ver,
		true
	);

	wp_localize_script(
		'ath-feedback-events',
		'athFeedbackEvents',
		array(
			'measurementId' => function_exists( 'ath_ga4_measurement_id' ) ? ath_ga4_measurement_id() : 'G-5NBD91RK6N',
			'freeFormId'    => (string) apply_filters( 'ath_feedback_free_form_id', 41 ),
		)
	);
}

add_action( 'wp_enqueue_scripts', 'ath_feedback_enqueue_tracking', 30 );

/**
 * Keep optimizers (Autoptimize, WP Rocket, Cloudflare) from deferring or merging the tracker.
 *
 * @param string $tag    Script tag.
 * @param string $handle Script handle.
 * @return string
 */
function ath_feedback_exclude_tracker_from_optimizers( $tag, $handle ) {
	if ( 'ath-feedback-events' !== $handle ) {
		return $tag;
	}

	return str_replace( '<script ', '<script data-noptimize="1" data-no-optimize="1" data-no-defer="1" data-cfasync="false" ', $tag );
}

add_filter( 'script_loader_tag', 'ath_feedback_exclude_tracker_from_optimizers', 10, 2 );

/**
 * Override Rank Math title for the feedback pages.
 *
 * @param string $title Title.
 * @return string
 */
function ath_feedback_rank_math_title( $title ) {
	$slug = ath_feedback_current_slug();
	$copy = ath_feedback_seo_copy();

	return isset( $copy[ $slug ] ) ? $copy[ $slug ]['title'] : $title;
}

/**
 * Override Rank Math meta description for the feedback pages.
 *
 * @param string $description Description.
 * @return string
 */
function ath_feedback_rank_math_description( $description ) {
	$slug = ath_feedback_current_slug();
	$copy = ath_feedback_seo_copy();

	return isset( $copy[ $slug ] ) ? $copy[ $slug ]['description'] : $description;
}

add_filter( 'rank_math/frontend/title', 'ath_feedback_rank_math_title', 30 );
add_filter( 'rank_math/frontend/description', 'ath_feedback_rank_math_description', 30 );

/**
 * Final document title for the feedback pages and posts.
 *
 * Runs after the theme's late single-post title (`<post title> — Art Tutor Hanoi`,
 * priority 99) and after Rank Math, so the CTR title wins on pages and posts.
 *
 * @param string $title Title.
 * @return string
 */
function ath_feedback_document_title( $title ) {
	$slug = ath_feedback_current_slug();
	$copy = ath_feedback_seo_copy();

	return isset( $copy[ $slug ] ) ? $copy[ $slug ]['title'] : $title;
}

add_filter( 'pre_get_document_title', 'ath_feedback_document_title', PHP_INT_MAX );

/**
 * Bottom "Book a trial" CTA (studio trial booking URL used across the theme).
 *
 * @return string
 */
function ath_feedback_trial_cta_html() {
	$url = function_exists( 'ath_book_url' ) ? ath_book_url( 'adult' ) : home_url( '/book/?tab=adult' );

	return '<section class="ath-trial-cta" aria-labelledby="ath-trial-cta-title" data-ath-trial-cta-block>'
		. '<h2 id="ath-trial-cta-title" class="ath-trial-cta__title">Want feedback in person?</h2>'
		. '<p class="ath-trial-cta__text">Draw and paint with our artists at the Tay Ho studio. Classes are taught in English for adults and kids.</p>'
		. '<a class="ath-trial-cta__btn" href="' . esc_url( $url ) . '" data-ath-trial-cta data-ath-link-name="Book a trial">Book a trial</a>'
		. '</section>';
}

/**
 * Append the trial CTA after the editor content on the feedback pages.
 *
 * @param string $content Post content.
 * @return string
 */
function ath_feedback_append_trial_cta( $content ) {
	if ( ! in_the_loop() || ! is_main_query() || '' === ath_feedback_current_slug() ) {
		return $content;
	}

	if ( false !== strpos( $content, 'data-ath-trial-cta-block' ) ) {
		return $content;
	}

	return $content . ath_feedback_trial_cta_html();
}

add_filter( 'the_content', 'ath_feedback_append_trial_cta', 30 );
