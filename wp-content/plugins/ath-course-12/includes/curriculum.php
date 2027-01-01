<?php
/**
 * Lesson bank (session templates) for Basic Course 5–8.
 *
 * Active strip instances reference these by lesson id. The bank stays fixed;
 * Active can grow beyond 12.
 *
 * @package ATH_Course_12
 */

defined( 'ABSPATH' ) || exit;

/**
 * Courses a Sessions card can belong to. One card, one course.
 *
 * @return array<int, array{id: string, name: string}>
 */
function ath_c12_courses() {
	if ( function_exists( 'ath_c12_saved_courses' ) ) {
		$saved = ath_c12_saved_courses();
		if ( $saved ) {
			return $saved;
		}
	}
	return array(
		array(
			'id'   => 'kids',
			'name' => 'kids',
		),
		array(
			'id'   => 'pencil-basic-1',
			'name' => 'pencil basic 1',
		),
	);
}

/**
 * Stamp one course id onto each lesson row.
 *
 * @param array<int, array<string, mixed>> $lessons Lessons.
 * @param string                            $course  Course id.
 * @return array<int, array<string, mixed>>
 */
function ath_c12_stamp_course( $lessons, $course ) {
	$out = array();
	foreach ( $lessons as $lesson ) {
		$lesson['course'] = $course;
		$out[]            = $lesson;
	}
	return $out;
}

/**
 * Allowed course id for a bank card. Demo ids 1–12 are pencil basic 1; a1–a12 are kids.
 *
 * @param string $course   Raw course.
 * @param string $lesson_id Lesson id.
 * @return string
 */
function ath_c12_normalize_course( $course, $lesson_id ) {
	$raw = strtolower( trim( (string) $course ) );
	foreach ( ath_c12_courses() as $row ) {
		if ( $raw === $row['id'] || $raw === $row['name'] ) {
			return $row['id'];
		}
	}
	$id = (string) $lesson_id;
	if ( strpos( $id, 'c2-' ) === 0 || preg_match( '/^a\d+$/', $id ) ) {
		return 'kids';
	}
	if ( preg_match( '/^\d+$/', $id ) ) {
		return 'pencil-basic-1';
	}
	return 'kids';
}

/**
 * Course 1 default active lessons (12 templates). Pencil basic 1.
 *
 * @return array<int, array<string, mixed>>
 */
function ath_c12_course1_lessons() {
	return ath_c12_stamp_course(
		array(
		array(
			'id'     => '1',
			'name'   => 'Skill check',
			'nameVi' => 'Kiểm tra kỹ năng',
			'goal'   => 'The teacher watches how the child holds the pencil, looks, and colors, then names a program that fits.',
			'done'   => 'You have seen the pencil grip, the line, and the coloring, and you have named a program that fits.',
		),
		array(
			'id'     => '2',
			'name'   => 'Observation',
			'nameVi' => 'Quan sát',
			'goal'   => 'The child looks closely at each apple, then draws the whole group.',
			'done'   => 'The picture shows the whole group of apples, each apple has its own place, and the color is on.',
		),
		array(
			'id'     => '3',
			'name'   => 'Pencil control',
			'nameVi' => 'Kiểm soát bút',
			'goal'   => 'The child can draw a straight line, a curve, and a zigzag on purpose.',
			'done'   => 'The straight line, the curve, and the zigzag are even, and one line drawing has been copied.',
		),
		array(
			'id'     => '4',
			'name'   => 'Big shape',
			'nameVi' => 'Hình lớn',
			'goal'   => 'The child draws the largest outline first, so the whole object sits inside one shape.',
			'done'   => 'One object has a closed outline that fits the page, before any small details.',
		),
		array(
			'id'     => '5',
			'name'   => 'Parts',
			'nameVi' => 'Các phần',
			'goal'   => 'The child adds the main parts, such as a stem or a handle, after the big shape.',
			'done'   => 'The big shape is still visible, and at least one part sits in the right place.',
		),
		array(
			'id'     => '6',
			'name'   => 'Color',
			'nameVi' => 'Màu sắc',
			'goal'   => 'The child fills color inside the outline and leaves the paper around it clear.',
			'done'   => 'The color stays mostly inside the outline.',
		),
		array(
			'id'     => '7',
			'name'   => 'Light and dark',
			'nameVi' => 'Sáng tối',
			'goal'   => 'The child puts one light area and one dark area on a simple object.',
			'done'   => 'You can point to a light part and a dark part on the same object.',
		),
		array(
			'id'     => '8',
			'name'   => 'Near and far',
			'nameVi' => 'Gần xa',
			'goal'   => 'The child makes one object larger and lower, and another smaller and higher.',
			'done'   => 'Two objects read as near and far.',
		),
		array(
			'id'     => '9',
			'name'   => 'In front',
			'nameVi' => 'Phía trước',
			'goal'   => 'The child draws one object overlapping another, so you can tell which is in front.',
			'done'   => 'The front object covers part of the one behind it.',
		),
		array(
			'id'     => '10',
			'name'   => 'Texture',
			'nameVi' => 'Chất liệu',
			'goal'   => 'The child uses a different mark for a rough surface and a smooth surface.',
			'done'   => 'Two surfaces on the page do not look the same.',
		),
		array(
			'id'     => '11',
			'name'   => 'From memory',
			'nameVi' => 'Từ trí nhớ',
			'goal'   => 'The child looks, covers the object, and draws the main shape from memory.',
			'done'   => 'The drawing still has the main shape after the object is covered.',
		),
		array(
			'id'     => '12',
			'name'   => 'My picture',
			'nameVi' => 'Bức tranh của em',
			'goal'   => 'The child makes one picture that uses looking, a clear line, and color.',
			'done'   => 'The picture has a subject, a line you can follow, and color.',
		),
		),
		'pencil-basic-1'
	);
}

/**
 * Kids bank lessons A1–A12.
 *
 * @return array<int, array<string, mixed>>
 */
function ath_c12_course2_lessons() {
	return ath_c12_stamp_course(
		array(
		array(
			'id'     => 'a1',
			'name'   => 'A1 Skill check',
			'nameVi' => 'Kiểm tra kỹ năng',
			'goal'   => 'Bảng đánh giá dựa theo kĩ năng: 3 sao / Tốt- khá- chưa tốt.',
			'done'   => 'Chấm theo PhieuDanhGia; Gửi phụ huynh; Gợi ý chương trình theo năng lực',
		),
		array(
			'id'     => 'a2',
			'name'   => 'A2 Observation',
			'nameVi' => 'Quan sát',
			'goal'   => '1. Tập trung quan sát để đọc thông tin. 2. Nhận xét phân biệt đặc điểm các vật.',
			'done'   => 'Bổ trợ; Nét tĩnh vật táo; Lên màu',
		),
		array(
			'id'     => 'a3',
			'name'   => 'A3 Tool handling',
			'nameVi' => 'Kiểm soát bút',
			'goal'   => 'Làm quen cách kiểm soát bút',
			'done'   => 'Bổ trợ; Nét chép hình; Lên màu',
		),
		array(
			'id'     => 'a4',
			'name'   => 'A4 Construction',
			'nameVi' => 'Dựng hình',
			'goal'   => 'Làm quen quan sát dựng hình từ đường bao / hình cơ bản.',
			'done'   => 'Bổ trợ; Dựng hình; Tô ≥50%',
		),
		array(
			'id'     => 'a5',
			'name'   => 'A5 Value scale',
			'nameVi' => 'Sáng tối',
			'goal'   => 'Làm quen phân tích và kiểm soát sáng tối',
			'done'   => 'Bổ trợ đúng; Tĩnh vật đúng; Đủ 3 khối',
		),
		array(
			'id'     => 'a6',
			'name'   => 'A6 Color wheel',
			'nameVi' => 'Vòng tròn màu',
			'goal'   => 'Làm quen vòng tròn màu và quan hệ màu sắc.',
			'done'   => 'Bổ trợ đúng thứ tự; Vòng tròn màu; Photo of the drawing',
		),
		array(
			'id'     => 'a7',
			'name'   => 'A7 Warm and cool',
			'nameVi' => 'Màu nóng lạnh',
			'goal'   => 'Làm quen khái niệm màu nóng lạnh.',
			'done'   => 'Phân loại đúng; 1 bài nóng/lạnh; Đủ 2 bài',
		),
		array(
			'id'     => 'a8',
			'name'   => 'A8 Colour schemes',
			'nameVi' => 'Phối màu',
			'goal'   => 'Làm quen phương pháp phối màu',
			'done'   => 'Chọn đúng bộ màu; Chọn màu tranh đúng; Hoàn thành tranh',
		),
		array(
			'id'     => 'a9',
			'name'   => 'A9 Colour blocks',
			'nameVi' => 'Block màu',
			'goal'   => 'Làm quen tổ chức hình và đặt mảng màu.',
			'done'   => 'Tô đúng màu bổ trợ; Chia block; Tô kín',
		),
		array(
			'id'     => 'a10',
			'name'   => 'A10 Focal point',
			'nameVi' => 'Điểm nhấn',
			'goal'   => 'Làm quen tạo điểm thu hút bằng nhấn tương phản',
			'done'   => 'Có focal point; Nhiều loại tương phản; Hoàn thành',
		),
		array(
			'id'     => 'a11',
			'name'   => 'A11 Mini project',
			'nameVi' => 'Mini project',
			'goal'   => 'Ôn tất cả kĩ năng đã học và làm tác phẩm',
			'done'   => 'PhieuDanhGia so với buổi 1; Chụp quá trình; Trao đổi PH',
		),
		array(
			'id'     => 'a12',
			'name'   => 'A12 Free theme drawing',
			'nameVi' => 'Vẽ chủ đề tự do',
			'goal'   => 'HV chọn chủ đề tự do và hoàn thành một bài vẽ.',
			'done'   => 'Hoàn thành bài chủ đề tự do; Chụp + gửi nhận xét PH; Note for the parent',
		),
		),
		'kids'
	);
}

/**
 * Full Sessions bank (lesson templates).
 *
 * @return array<int, array<string, mixed>>
 */
function ath_c12_lesson_bank() {
	return array_merge( ath_c12_course1_lessons(), ath_c12_course2_lessons() );
}

/**
 * Default Active strip: one slot per Course 1 lesson.
 *
 * @return array<int, array<string, string>>
 */
function ath_c12_default_active_slots() {
	$slots = array();
	foreach ( ath_c12_course1_lessons() as $i => $lesson ) {
		$slots[] = array(
			'sid'       => 'default-' . $lesson['id'],
			'lessonId'  => (string) $lesson['id'],
			'artworkId' => 'art-default-' . $lesson['id'],
			'n'         => (string) ( $i + 1 ),
		);
	}
	return $slots;
}

/**
 * Course display title.
 *
 * @return string
 */
function ath_c12_course_title() {
	return __( 'Basic Course 5–8', 'ath-course-12' );
}
