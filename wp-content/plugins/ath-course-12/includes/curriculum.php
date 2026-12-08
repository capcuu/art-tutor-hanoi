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
 * Allowed course id for a bank card. Demo ids 1–12 are pencil basic 1; c2-* are kids.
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
	if ( strpos( $id, 'c2-' ) === 0 ) {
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
 * Course 2 bank lessons (extra templates). Kids.
 *
 * @return array<int, array<string, mixed>>
 */
function ath_c12_course2_lessons() {
	return ath_c12_stamp_course(
		array(
		array(
			'id'     => 'c2-1',
			'name'   => 'Soft hard',
			'nameVi' => 'Mềm cứng',
			'goal'   => 'The child makes one soft mark and one hard mark on purpose.',
			'done'   => 'You can point to a soft mark and a hard mark on the page.',
		),
		array(
			'id'     => 'c2-2',
			'name'   => 'Fast sketch',
			'nameVi' => 'Phác nhanh',
			'goal'   => 'The child sketches the big shape quickly before adding detail.',
			'done'   => 'One quick outline of the whole subject is on the page.',
		),
		array(
			'id'     => 'c2-3',
			'name'   => 'Big small',
			'nameVi' => 'To nhỏ',
			'goal'   => 'The child draws one large object and one small object on the same page.',
			'done'   => 'One shape is clearly larger than the other.',
		),
		array(
			'id'     => 'c2-4',
			'name'   => 'Behind',
			'nameVi' => 'Phía sau',
			'goal'   => 'The child draws one object partly hidden behind another.',
			'done'   => 'The back object is partly covered by the front one.',
		),
		array(
			'id'     => 'c2-5',
			'name'   => 'Soft shadow',
			'nameVi' => 'Bóng mềm',
			'goal'   => 'The child adds a soft shadow next to a simple object.',
			'done'   => 'A soft dark area sits beside the object.',
		),
		array(
			'id'     => 'c2-6',
			'name'   => 'Happy sad color',
			'nameVi' => 'Màu vui buồn',
			'goal'   => 'The child chooses warm colors for a happy feeling and cool colors for a quiet feeling.',
			'done'   => 'Two areas use different color feelings.',
		),
		array(
			'id'     => 'c2-7',
			'name'   => 'Mix two',
			'nameVi' => 'Trộn hai màu',
			'goal'   => 'The child mixes two colors to make a third on the page.',
			'done'   => 'A mixed color appears between or over the two starting colors.',
		),
		array(
			'id'     => 'c2-8',
			'name'   => 'Repeat',
			'nameVi' => 'Lặp lại',
			'goal'   => 'The child repeats one simple mark or shape across the page.',
			'done'   => 'The same mark appears several times in a clear pattern.',
		),
		array(
			'id'     => 'c2-9',
			'name'   => 'Simple face',
			'nameVi' => 'Khuôn mặt đơn giản',
			'goal'   => 'The child draws a simple face with eyes, nose, and mouth in place.',
			'done'   => 'A face with the main features is on the page.',
		),
		array(
			'id'     => 'c2-10',
			'name'   => 'My day',
			'nameVi' => 'Ngày của em',
			'goal'   => 'The child draws one moment from their day with a clear subject.',
			'done'   => 'The picture shows one moment you can name.',
		),
		array(
			'id'     => 'c2-11',
			'name'   => 'Favorite things',
			'nameVi' => 'Điều yêu thích',
			'goal'   => 'The child draws two favorite things with a clear outline and color.',
			'done'   => 'Two favorite subjects are clear on the page.',
		),
		array(
			'id'     => 'c2-12',
			'name'   => 'Show piece',
			'nameVi' => 'Tác phẩm trưng bày',
			'goal'   => 'The child finishes one careful picture to show the class.',
			'done'   => 'One finished picture is ready to show.',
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
