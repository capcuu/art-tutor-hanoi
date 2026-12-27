<?php
/**
 * Free Art Feedback page — Gutenberg seed and migration.
 *
 * Uses default page.php (see ath_generic_v2_page_slugs).
 * Native blocks only: heading, paragraph, list, group, image,
 * shortcode ([galleryFeedBack]) and [ath_btn].
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

/**
 * Free Art Feedback page data from theme file.
 *
 * @return array<string, mixed>
 */
function ath_free_art_feedback_data() {
	static $data = null;

	if ( $data === null ) {
		$path = ATH_THEME_DIR . '/data/free-art-feedback.php';
		$data = is_readable( $path ) ? require $path : array();
	}

	return is_array( $data ) ? $data : array();
}

/**
 * Fluent Forms block (Free Feedback form).
 *
 * @param int $form_id Fluent Forms ID.
 */
function ath_free_art_feedback_form_block( $form_id ) {
	$form_id = max( 1, (int) $form_id );

	return '<!-- wp:fluentfom/guten-block {"formId":"' . $form_id . '"} /-->';
}

/**
 * Build native Gutenberg blocks for /free-art-feedback/.
 */
function ath_free_art_feedback_to_gutenberg_blocks() {
	$data   = ath_free_art_feedback_data();
	$blocks = array();

	if ( ! empty( $data['banner']['url'] ) ) {
		$blocks[] = ath_gutenberg_image(
			(string) $data['banner']['url'],
			(string) ( $data['banner']['alt'] ?? '' )
		);
	}

	if ( ! empty( $data['badges'] ) ) {
		$blocks[] = ath_gutenberg_list( (array) $data['badges'], 'art-feedback-badges' );
	}

	if ( ! empty( $data['submit']['heading'] ) ) {
		$blocks[] = ath_gutenberg_heading( (string) $data['submit']['heading'], 2 );
	}

	foreach ( (array) ( $data['submit']['paragraphs'] ?? array() ) as $paragraph ) {
		$blocks[] = ath_gutenberg_paragraph( (string) $paragraph );
	}

	$form_id = ! empty( $data['submit']['form_id'] ) ? (int) $data['submit']['form_id'] : 41;
	$blocks[] = ath_free_art_feedback_form_block( $form_id );

	if ( ! empty( $data['submit']['note'] ) ) {
		$blocks[] = ath_gutenberg_paragraph( (string) $data['submit']['note'] );
	}

	if ( ! empty( $data['ai']['heading'] ) ) {
		$blocks[] = ath_gutenberg_heading( (string) $data['ai']['heading'], 2 );
	}

	foreach ( (array) ( $data['ai']['paragraphs'] ?? array() ) as $paragraph ) {
		$blocks[] = ath_gutenberg_paragraph( (string) $paragraph );
	}

	if ( ! empty( $data['paid_options_heading'] ) ) {
		$blocks[] = ath_gutenberg_heading( (string) $data['paid_options_heading'], 2 );
	}

	foreach ( (array) ( $data['paid_options'] ?? array() ) as $option ) {
		if ( ! is_array( $option ) ) {
			continue;
		}

		$inner = '';
		if ( ! empty( $option['title'] ) ) {
			$inner .= ath_gutenberg_heading( (string) $option['title'], 3 );
		}
		if ( ! empty( $option['desc'] ) ) {
			$inner .= "\n\n" . ath_gutenberg_paragraph( (string) $option['desc'] );
		}
		if ( ! empty( $option['paypal_url'] ) ) {
			$inner .= "\n\n" . ath_gutenberg_btn(
				(string) $option['title'],
				(string) $option['paypal_url'],
				'cta',
				'art-feedback-paid-options__btn'
			);
		}

		if ( $inner !== '' ) {
			$blocks[] = ath_gutenberg_group( $inner, 'art-feedback-paid-option' );
		}
	}

	if ( ! empty( $data['gallery']['heading'] ) ) {
		$blocks[] = ath_gutenberg_heading( (string) $data['gallery']['heading'], 2 );
	}

	if ( ! empty( $data['gallery']['paragraph'] ) ) {
		$blocks[] = ath_gutenberg_paragraph( (string) $data['gallery']['paragraph'] );
	}

	if ( ! empty( $data['gallery']['sheet_url'] ) ) {
		$blocks[] = ath_gutenberg_shortcode(
			'[galleryFeedBack sheet_url="' . esc_url( (string) $data['gallery']['sheet_url'] ) . '" date_column="Date" image_column="Image Upload" author_column="Name" description_column="Description" displayName_column="Display Your Name on Gallery?" teacherComment_column="Teacher comment" columns="3" items_per_page="9"]'
		);
	}

	foreach ( (array) ( $data['faqs'] ?? array() ) as $qa ) {
		if ( ! is_array( $qa ) ) {
			continue;
		}

		if ( ! empty( $qa['q'] ) ) {
			$blocks[] = ath_gutenberg_heading( (string) $qa['q'], 3, 'faq-qa__question' );
		}
		if ( ! empty( $qa['a'] ) ) {
			$blocks[] = ath_gutenberg_paragraph( (string) $qa['a'], 'faq-qa__answer' );
		}
	}

	$teacher_label = (string) ( $data['footer_teacher_label'] ?? 'Meet our teachers' );
	$blocks[] = ath_gutenberg_paragraph_html(
		'<a href="' . esc_url( ath_page_url( 'about-artists' ) ) . '">' . esc_html( $teacher_label ) . '</a>',
		'faq-section__footer'
	);

	return trim( implode( "\n\n", array_filter( $blocks ) ) );
}

/**
 * Migrate /free-art-feedback/ to native Gutenberg blocks.
 *
 * @param bool $overwrite Replace existing editor content.
 * @return array{updated: string[], skipped: string[], errors: string[]}
 */
function ath_migrate_free_art_feedback_page( $overwrite = false ) {
	$results = array(
		'updated' => array(),
		'skipped' => array(),
		'errors'  => array(),
	);

	$page = get_page_by_path( 'free-art-feedback' );
	if ( ! $page ) {
		$results['errors'][] = 'Free Art Feedback page not found.';
		return $results;
	}

	if ( ! $overwrite && ath_page_has_editor_content( $page ) ) {
		$results['skipped'][] = 'free-art-feedback';
		return $results;
	}

	$block_content = ath_free_art_feedback_to_gutenberg_blocks();
	if ( $block_content === '' ) {
		$results['errors'][] = 'No blocks built for Free Art Feedback page.';
		return $results;
	}

	ath_prepare_gutenberg_page( $page->ID, $block_content );
	$results['updated'][] = 'free-art-feedback';

	return $results;
}
