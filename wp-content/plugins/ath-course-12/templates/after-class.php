<?php
/**
 * Teacher after-class form (UI mock — does not save).
 *
 * @package ATH_Course_12
 */

defined( 'ABSPATH' ) || exit;

/**
 * English label, then Vietnamese.
 *
 * @param string $en English.
 * @param string $vi Vietnamese.
 */
$ath_c12_ui = static function ( $en, $vi ) {
	echo '<span class="lang-en">' . esc_html( $en ) . '</span> <span class="lang-vi">' . esc_html( $vi ) . '</span>';
};
?>
<section class="after-class" aria-labelledby="ath-c12-after-class-title">
	<h2 id="ath-c12-after-class-title"><?php $ath_c12_ui( 'After class', 'Sau buổi học' ); ?></h2>
	<p><?php $ath_c12_ui( 'Mark 1, 2, or 3 stars for each line, then write a short note for the parent. This form is a sample and does not save.', 'Chấm 1, 2 hoặc 3 sao cho từng dòng, rồi viết ghi chú ngắn cho phụ huynh. Form này là mẫu và không lưu.' ); ?></p>
	<form class="after-class__form">
		<fieldset class="after-class__checks">
			<legend><?php $ath_c12_ui( 'Evaluation', 'Đánh giá' ); ?></legend>
			<div class="star-row">
				<p id="ath-c12-mark-a"><?php $ath_c12_ui( '1. Warm-up completed', '1. Đã xong phần khởi động' ); ?></p>
				<div class="star-pick" role="radiogroup" aria-labelledby="ath-c12-mark-a">
					<label><input type="radio" name="ath_c12_a" value="1" aria-label="1 star / 1 sao"><span aria-hidden="true">★☆☆</span></label>
					<label><input type="radio" name="ath_c12_a" value="2" aria-label="2 stars / 2 sao"><span aria-hidden="true">★★☆</span></label>
					<label><input type="radio" name="ath_c12_a" value="3" aria-label="3 stars / 3 sao"><span aria-hidden="true">★★★</span></label>
				</div>
			</div>
			<div class="star-row">
				<p id="ath-c12-mark-b"><?php $ath_c12_ui( '2. Main drawing finished', '2. Đã xong bài vẽ chính' ); ?></p>
				<div class="star-pick" role="radiogroup" aria-labelledby="ath-c12-mark-b">
					<label><input type="radio" name="ath_c12_b" value="1" aria-label="1 star / 1 sao"><span aria-hidden="true">★☆☆</span></label>
					<label><input type="radio" name="ath_c12_b" value="2" aria-label="2 stars / 2 sao"><span aria-hidden="true">★★☆</span></label>
					<label><input type="radio" name="ath_c12_b" value="3" aria-label="3 stars / 3 sao"><span aria-hidden="true">★★★</span></label>
				</div>
			</div>
			<div class="star-row">
				<p id="ath-c12-mark-c"><?php $ath_c12_ui( '3. Color finished', '3. Đã tô xong màu' ); ?></p>
				<div class="star-pick" role="radiogroup" aria-labelledby="ath-c12-mark-c">
					<label><input type="radio" name="ath_c12_c" value="1" aria-label="1 star / 1 sao"><span aria-hidden="true">★☆☆</span></label>
					<label><input type="radio" name="ath_c12_c" value="2" aria-label="2 stars / 2 sao"><span aria-hidden="true">★★☆</span></label>
					<label><input type="radio" name="ath_c12_c" value="3" aria-label="3 stars / 3 sao"><span aria-hidden="true">★★★</span></label>
				</div>
			</div>
		</fieldset>
		<label><?php $ath_c12_ui( 'What is done', 'Đã làm được' ); ?>
			<input type="text" name="done" placeholder="<?php echo esc_attr( 'What the child finished / Việc học viên đã làm xong' ); ?>">
		</label>
		<label><?php $ath_c12_ui( 'What worked', 'Làm tốt' ); ?>
			<input type="text" name="strength" placeholder="<?php echo esc_attr( 'What went well / Điều đã làm tốt' ); ?>">
		</label>
		<label><?php $ath_c12_ui( 'What to fix', 'Cần sửa' ); ?>
			<input type="text" name="fix" placeholder="<?php echo esc_attr( 'What to practice / Điều cần luyện' ); ?>">
		</label>
		<label><?php $ath_c12_ui( 'Next time', 'Lần sau' ); ?>
			<input type="text" name="next" placeholder="<?php echo esc_attr( 'What to do next time / Việc làm lần sau' ); ?>">
		</label>
		<label class="after-class__file"><?php $ath_c12_ui( 'Photo of the drawing', 'Ảnh bài vẽ' ); ?>
			<input type="file" accept="image/*" name="photo">
		</label>
		<img class="after-class__preview" alt="" hidden>
		<p class="hint"><?php $ath_c12_ui( 'Preview only. Live notes still go through the WordPress comment form on the student page.', 'Chỉ xem trước. Ghi chú thật vẫn qua form bình luận WordPress trên trang học viên.' ); ?></p>
		<button class="btn" type="submit"><?php $ath_c12_ui( 'Save note', 'Lưu ghi chú' ); ?></button>
		<p class="after-class__status" role="status"></p>
		<p><a class="after-class__jump" href="#comments"><?php $ath_c12_ui( 'Open the live comments', 'Mở bình luận trên trang' ); ?></a></p>
	</form>
</section>
