<?php
/**
 * Teacher after-class form (UI mock — does not save).
 *
 * @package ATH_Course_12
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="after-class" aria-labelledby="ath-c12-after-class-title">
	<h2 id="ath-c12-after-class-title"><?php esc_html_e( 'After class', 'ath-course-12' ); ?></h2>
	<p><?php esc_html_e( 'Mark 1, 2, or 3 stars for each line, then write a short note for the parent. This form is a sample and does not save.', 'ath-course-12' ); ?></p>
	<form class="after-class__form">
		<fieldset class="after-class__checks">
			<legend><?php esc_html_e( 'Evaluation', 'ath-course-12' ); ?></legend>
			<div class="star-row">
				<p id="ath-c12-mark-a"><?php esc_html_e( '1. Warm-up completed', 'ath-course-12' ); ?></p>
				<div class="star-pick" role="radiogroup" aria-labelledby="ath-c12-mark-a">
					<label><input type="radio" name="ath_c12_a" value="1" aria-label="1 star"><span aria-hidden="true">★☆☆</span></label>
					<label><input type="radio" name="ath_c12_a" value="2" aria-label="2 stars"><span aria-hidden="true">★★☆</span></label>
					<label><input type="radio" name="ath_c12_a" value="3" aria-label="3 stars"><span aria-hidden="true">★★★</span></label>
				</div>
			</div>
			<div class="star-row">
				<p id="ath-c12-mark-b"><?php esc_html_e( '2. Main drawing finished', 'ath-course-12' ); ?></p>
				<div class="star-pick" role="radiogroup" aria-labelledby="ath-c12-mark-b">
					<label><input type="radio" name="ath_c12_b" value="1" aria-label="1 star"><span aria-hidden="true">★☆☆</span></label>
					<label><input type="radio" name="ath_c12_b" value="2" aria-label="2 stars"><span aria-hidden="true">★★☆</span></label>
					<label><input type="radio" name="ath_c12_b" value="3" aria-label="3 stars"><span aria-hidden="true">★★★</span></label>
				</div>
			</div>
			<div class="star-row">
				<p id="ath-c12-mark-c"><?php esc_html_e( '3. Color finished', 'ath-course-12' ); ?></p>
				<div class="star-pick" role="radiogroup" aria-labelledby="ath-c12-mark-c">
					<label><input type="radio" name="ath_c12_c" value="1" aria-label="1 star"><span aria-hidden="true">★☆☆</span></label>
					<label><input type="radio" name="ath_c12_c" value="2" aria-label="2 stars"><span aria-hidden="true">★★☆</span></label>
					<label><input type="radio" name="ath_c12_c" value="3" aria-label="3 stars"><span aria-hidden="true">★★★</span></label>
				</div>
			</div>
		</fieldset>
		<label><?php esc_html_e( 'What is done', 'ath-course-12' ); ?>
			<input type="text" name="done" placeholder="<?php esc_attr_e( 'What the child finished', 'ath-course-12' ); ?>">
		</label>
		<label><?php esc_html_e( 'What worked', 'ath-course-12' ); ?>
			<input type="text" name="strength" placeholder="<?php esc_attr_e( 'What went well', 'ath-course-12' ); ?>">
		</label>
		<label><?php esc_html_e( 'What to fix', 'ath-course-12' ); ?>
			<input type="text" name="fix" placeholder="<?php esc_attr_e( 'What to practice', 'ath-course-12' ); ?>">
		</label>
		<label><?php esc_html_e( 'Next time', 'ath-course-12' ); ?>
			<input type="text" name="next" placeholder="<?php esc_attr_e( 'What to do next time', 'ath-course-12' ); ?>">
		</label>
		<label class="after-class__file"><?php esc_html_e( 'Photo of the drawing', 'ath-course-12' ); ?>
			<input type="file" accept="image/*" name="photo">
		</label>
		<img class="after-class__preview" alt="" hidden>
		<p class="hint"><?php esc_html_e( 'Preview only. Live notes still go through the WordPress comment form on the student page.', 'ath-course-12' ); ?></p>
		<button class="btn" type="submit"><?php esc_html_e( 'Save note', 'ath-course-12' ); ?></button>
		<p class="after-class__status" role="status"></p>
		<p><a class="after-class__jump" href="#comments"><?php esc_html_e( 'Open the live comments', 'ath-course-12' ); ?></a></p>
	</form>
</section>
