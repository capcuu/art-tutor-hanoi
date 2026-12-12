<?php
/**
 * Kids contest prep — Gutenberg pages under /kids-contest-prep/.
 *
 * One fixed 6-session framework. A contest is a data fill: name, theme,
 * sample art, examples, exercises, plus short facts. First fill is Global Canvas.
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

define( 'ATH_KIDS_CONTEST_PREP_VERSION', '2' );

/**
 * Contest-prep data (shell, catalog, seeded contests).
 *
 * @return array<string, mixed>
 */
function ath_kids_contest_prep_data() {
	static $data = null;

	if ( $data === null ) {
		$path = ATH_THEME_DIR . '/data/kids-contest-prep.php';
		$data = is_readable( $path ) ? require $path : array();
		if ( ! is_array( $data ) ) {
			$data = array();
		}
	}

	return $data;
}

/**
 * Fixed session definitions. Same slugs for every contest.
 *
 * @return array<int, array<string, mixed>>
 */
function ath_kids_contest_session_defs() {
	return array(
		array(
			'slug'   => 'session-1-theme-research',
			'title'  => 'Buổi 1 — Nghiên cứu theme, phát triển ý tưởng',
			'nav'    => 'Buổi 1',
			'step'   => 'Nghiên cứu theme cuộc thi, phát triển ý tưởng',
			'theory' => array(
				'Đọc đề và nghiên cứu theme của kỳ này. Phát triển vài hướng ý; chọn một ý đi suốt sáu buổi.',
				'Ghi nhóm tuổi trên lớp: 6–9, 10–14 hoặc 15–18. Đối chiếu với tuổi trên thể lệ của kỳ.',
				'Chủ đề kỳ này: {theme}.',
			),
		),
		array(
			'slug'   => 'session-2-subject-study',
			'title'  => 'Buổi 2 — Nghiên cứu vật thể / chủ đề',
			'nav'    => 'Buổi 2',
			'step'   => 'Nhận biết và nghiên cứu để vẽ được vật thể / chủ đề (nhiều tư thế, biến thể)',
			'theory' => array(
				'Nhận biết hình của vật thể hoặc chủ đề đã chọn. Nghiên cứu nhiều tư thế và biến thể trước khi vào bố cục.',
				'Ảnh tham chiếu do giáo viên chọn. Chưa xếp trang bài chính. Chưa tô màu.',
			),
		),
		array(
			'slug'   => 'session-3-line-composition',
			'title'  => 'Buổi 3 — Bố cục và bản nét',
			'nav'    => 'Buổi 3',
			'step'   => 'Đưa hình vào bố cục hoàn chỉnh — hoàn thiện bản nét',
			'theory' => array(
				'Đưa hình nghiên cứu buổi 2 vào bố cục hoàn chỉnh trên tờ bài chính. Vẫn một ý.',
				'Thử hai cách xếp, chọn một, hoàn thiện bản nét trước khi lên màu.',
			),
		),
		array(
			'slug'   => 'session-4-base-color',
			'title'  => 'Buổi 4 — Lên màu cơ bản',
			'nav'    => 'Buổi 4',
			'step'   => 'Lên màu cơ bản, tổng thể từ từ, chưa chi tiết',
			'theory' => array(
				'Dùng chất liệu 2D có trong studio. Lên màu cơ bản, xây tổng thể từ từ.',
				'Chưa chi tiết mắt, lông, vảy hay họa tiết nhỏ. Khổ giấy và danh mục chất liệu là quy ước lớp cho đến khi checklist của kỳ ghi khác.',
			),
		),
		array(
			'slug'   => 'session-5-detail-color',
			'title'  => 'Buổi 5 — Lên màu chi tiết',
			'nav'    => 'Buổi 5',
			'step'   => 'Lên màu chi tiết cẩn thận',
			'theory' => array(
				'Lên màu chi tiết cẩn thận trên tổng thể buổi 4.',
				'Chi tiết phục vụ ý đã chọn; không làm mất khối lớn và quan hệ màu tổng thể.',
			),
		),
		array(
			'slug'   => 'session-6-critique-submit',
			'title'  => 'Buổi 6 — Đánh giá, submit và gửi tranh',
			'nav'    => 'Buổi 6',
			'step'   => 'Đánh giá và hoàn thiện; giáo viên khác góp ý; submit; thu thông tin học viên và gửi tranh đi',
			'theory' => array(
				'Đánh giá bài đã làm. Một giáo viên khác góp ý thêm (critique chéo).',
				'Hoàn thiện theo góp ý, chọn bài gửi, thu thông tin học viên, rồi submit / gửi tranh theo checklist của kỳ này.',
			),
		),
	);
}

/**
 * Old session slugs from curriculum v1 → current slugs (same index).
 *
 * Used once when renaming live pages after the founder-locked rewrite.
 *
 * @return array<string, string>
 */
function ath_kids_contest_session_slug_aliases() {
	return array(
		'session-1-read-the-brief' => 'session-1-theme-research',
		'session-2-form'           => 'session-2-subject-study',
		'session-3-composition'    => 'session-3-line-composition',
		'session-4-color'          => 'session-4-base-color',
		'session-5-detail-mock-up' => 'session-5-detail-color',
		'session-6-timed-mock'     => 'session-6-critique-submit',
	);
}

/**
 * Session slugs (shared by every instance).
 *
 * @return string[]
 */
function ath_kids_contest_session_slugs() {
	$slugs = array();
	foreach ( ath_kids_contest_session_defs() as $def ) {
		$slugs[] = (string) $def['slug'];
	}

	return $slugs;
}

/**
 * Contest row by slug.
 *
 * @param string $slug Contest slug.
 * @return array<string, mixed>|null
 */
function ath_kids_contest_by_slug( $slug ) {
	$data     = ath_kids_contest_prep_data();
	$contests = isset( $data['contests'] ) && is_array( $data['contests'] ) ? $data['contests'] : array();
	$slug     = (string) $slug;

	if ( ! isset( $contests[ $slug ] ) || ! is_array( $contests[ $slug ] ) ) {
		return null;
	}

	return $contests[ $slug ];
}

/**
 * Slugs that should get a page tree. Others stay catalog text.
 *
 * @return string[]
 */
function ath_kids_contest_seed_slugs() {
	$data     = ath_kids_contest_prep_data();
	$contests = isset( $data['contests'] ) && is_array( $data['contests'] ) ? $data['contests'] : array();
	$slugs    = array();

	foreach ( $contests as $slug => $contest ) {
		if ( ! is_array( $contest ) || empty( $contest['seed'] ) ) {
			continue;
		}
		$slugs[] = (string) $slug;
	}

	return $slugs;
}

/**
 * Public URL for the shell or a child path.
 *
 * @param string[] $parts Path parts after /kids-contest-prep/.
 */
function ath_kids_contest_url( array $parts = array() ) {
	$path = 'kids-contest-prep';

	foreach ( $parts as $part ) {
		$part = trim( (string) $part, '/' );
		if ( $part === '' ) {
			continue;
		}
		$path .= '/' . $part;
	}

	return home_url( '/' . $path . '/' );
}

/**
 * Replace {theme} and {name} in framework copy.
 *
 * @param string               $text    Template text.
 * @param array<string, mixed> $contest Contest row.
 */
function ath_kids_contest_fill_text( $text, array $contest ) {
	return strtr(
		(string) $text,
		array(
			'{theme}' => (string) ( $contest['theme'] ?? '' ),
			'{name}'  => (string) ( $contest['name'] ?? '' ),
		)
	);
}

/**
 * List block. Items are plain strings, or arrays with text, optional url, optional after.
 *
 * @param array<int, string|array<string, string>> $items List items.
 * @param string                                   $class Optional class.
 */
function ath_kids_contest_list( array $items, $class = '' ) {
	$attrs      = $class !== '' ? array( 'className' => $class ) : array();
	$list_class = 'wp-block-list' . ( $class !== '' ? ' ' . esc_attr( $class ) : '' );
	$inner      = '';

	foreach ( $items as $item ) {
		if ( is_array( $item ) ) {
			$text  = (string) ( $item['text'] ?? '' );
			$url   = (string) ( $item['url'] ?? '' );
			$after = (string) ( $item['after'] ?? '' );
			if ( $text === '' && $after === '' ) {
				continue;
			}
			$html  = $url !== '' ? '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>' : esc_html( $text );
			$html .= esc_html( $after );
		} else {
			$html = esc_html( (string) $item );
		}

		$inner .= "<!-- wp:list-item -->\n<li>{$html}</li>\n<!-- /wp:list-item -->\n";
	}

	return '<!-- wp:list' . ath_gutenberg_block_attrs( $attrs ) . " -->\n<ul class=\"{$list_class}\">{$inner}</ul>\n<!-- /wp:list -->";
}

/**
 * Age-band lines for examples or difficulty. Missing bands stay visible for the editor.
 *
 * @param array<string, string> $bands Keyed by 6–9, 10–14, 15–18.
 * @return string[]
 */
function ath_kids_contest_age_lines( array $bands ) {
	$lines = array();

	foreach ( array( '6–9', '10–14', '15–18' ) as $band ) {
		$text    = trim( (string) ( $bands[ $band ] ?? '' ) );
		$lines[] = $band . ': ' . ( $text !== '' ? $text : 'Chưa điền.' );
	}

	return $lines;
}

/**
 * Fallback difficulty when a contest row omits it.
 *
 * @return array<string, string>
 */
function ath_kids_contest_default_difficulty() {
	return array(
		'6–9'   => 'Giữ hình rõ, ít chi tiết.',
		'10–14' => 'Thêm khối và màu.',
		'15–18' => 'Siết ánh sáng, chất bề mặt và bố cục.',
	);
}

/**
 * Kids Art Exhibition lines. Button only when a URL is stored.
 *
 * @return string[]
 */
function ath_kids_contest_exhibition_blocks() {
	$data = ath_kids_contest_prep_data();
	$url  = trim( (string) ( $data['exhibition_url'] ?? '' ) );

	$blocks   = array();
	$blocks[] = ath_gutenberg_paragraph( 'Sau critique, studio mở Kids Art Exhibition. Giáo viên và trẻ đã chọn một bài ở buổi 6.' );

	if ( $url !== '' ) {
		$blocks[] = ath_gutenberg_btn( 'Kids Art Exhibition', $url, 'view' );
	} else {
		$blocks[] = ath_gutenberg_paragraph( 'Nút triển lãm gắn khi studio có đường dẫn Kids Art Exhibition.' );
	}

	return $blocks;
}

/**
 * Shell page blocks.
 */
function ath_kids_contest_shell_blocks() {
	$data  = ath_kids_contest_prep_data();
	$shell = isset( $data['shell'] ) && is_array( $data['shell'] ) ? $data['shell'] : array();

	$blocks   = array();
	$blocks[] = ath_gutenberg_paragraph( (string) ( $shell['intro'] ?? '' ) );
	$blocks[] = ath_gutenberg_list( isset( $shell['steps'] ) && is_array( $shell['steps'] ) ? $shell['steps'] : array() );
	$blocks[] = ath_gutenberg_paragraph( (string) ( $shell['framework_note'] ?? '' ) );

	$catalog_items = array();
	$catalog       = isset( $data['catalog'] ) && is_array( $data['catalog'] ) ? $data['catalog'] : array();
	foreach ( $catalog as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$slug    = (string) ( $row['slug'] ?? '' );
		$contest = $slug !== '' ? ath_kids_contest_by_slug( $slug ) : null;
		$url     = ( $contest && ! empty( $contest['seed'] ) ) ? ath_kids_contest_url( array( $slug ) ) : '';
		$catalog_items[] = array(
			'text'  => (string) ( $row['text'] ?? '' ),
			'after' => (string) ( $row['after'] ?? '' ),
			'url'   => $url,
		);
	}
	$blocks[] = ath_kids_contest_list( $catalog_items );

	$book = function_exists( 'ath_book_url' ) ? ath_book_url( 'kids' ) : home_url( '/book/?tab=kids' );
	$blocks[] = ath_gutenberg_btn( 'Đặt lịch lớp Kids', $book, 'cta' );

	return trim( implode( "\n\n", array_filter( $blocks ) ) );
}

/**
 * Instance landing blocks.
 *
 * @param array<string, mixed> $contest Contest row.
 */
function ath_kids_contest_landing_blocks( array $contest ) {
	$slug   = (string) ( $contest['slug'] ?? '' );
	$blocks = array();

	$intro   = array();
	$intro[] = ath_gutenberg_paragraph( (string) ( $contest['summary'] ?? '' ) );
	$intro[] = ath_gutenberg_paragraph( 'Mỗi buổi: lý thuyết, ví dụ, bài tập, nộp ảnh, giáo viên đánh giá.' );
	$blocks[] = ath_gutenberg_group( implode( "\n\n", $intro ), 'kids-contest-prep__intro' );

	$facts = isset( $contest['facts'] ) && is_array( $contest['facts'] ) ? $contest['facts'] : array();
	if ( $facts ) {
		$blocks[] = ath_gutenberg_list( $facts );
	}

	if ( ! empty( $contest['ages_note'] ) ) {
		$blocks[] = ath_gutenberg_paragraph( (string) $contest['ages_note'] );
	}

	$image = isset( $contest['sample_image'] ) && is_array( $contest['sample_image'] ) ? $contest['sample_image'] : array();
	$image_url = trim( (string) ( $image['url'] ?? '' ) );
	if ( $image_url !== '' ) {
		$blocks[] = ath_gutenberg_image( $image_url, (string) ( $image['alt'] ?? (string) ( $contest['theme'] ?? '' ) ) );
	} else {
		$blocks[] = ath_gutenberg_paragraph( 'Ảnh đề: giáo viên gắn trong trình sửa trang. Lần seed chưa có file tranh mẫu.' );
	}

	$session_items = array();
	foreach ( ath_kids_contest_session_defs() as $def ) {
		$session_items[] = array(
			'text' => (string) $def['title'],
			'url'  => ath_kids_contest_url( array( $slug, (string) $def['slug'] ) ),
		);
	}
	$blocks[] = ath_kids_contest_list( $session_items );

	$schedule = isset( $contest['schedule'] ) && is_array( $contest['schedule'] ) ? $contest['schedule'] : array();
	if ( $schedule ) {
		$body = array();
		foreach ( $schedule as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$body[] = array(
				array( 'content' => (string) ( $row[0] ?? '' ) ),
				array( 'content' => (string) ( $row[1] ?? '' ) ),
				array( 'content' => (string) ( $row[2] ?? '' ) ),
			);
		}
		$blocks[] = ath_gutenberg_table(
			array(
				array(
					array( 'content' => 'Mốc', 'tag' => 'th' ),
					array( 'content' => 'Ngày', 'tag' => 'th' ),
					array( 'content' => 'Việc', 'tag' => 'th' ),
				),
			),
			$body,
			'kids-contest-prep__timeline',
			(string) ( $contest['schedule_caption'] ?? '' )
		);
	} else {
		$blocks[] = ath_gutenberg_paragraph( 'Lịch tuần của kỳ này chưa điền.' );
	}

	$blocks[] = ath_gutenberg_btn( 'Lộ trình 6 buổi', ath_kids_contest_url( array( $slug, 'sessions' ) ), 'view' );
	$blocks[] = ath_gutenberg_btn( 'Checklist nộp', ath_kids_contest_url( array( $slug, 'mailing-checklist' ) ), 'view' );
	$blocks[] = ath_gutenberg_btn( 'Về luyện thi Kids', ath_kids_contest_url(), 'view' );

	return trim( implode( "\n\n", array_filter( $blocks ) ) );
}

/**
 * Session hub blocks.
 *
 * @param array<string, mixed> $contest Contest row.
 */
function ath_kids_contest_hub_blocks( array $contest ) {
	$slug    = (string) ( $contest['slug'] ?? '' );
	$theme   = (string) ( $contest['theme'] ?? '' );
	$blocks  = array();
	$blocks[] = ath_gutenberg_paragraph( 'Một ý — ' . $theme . ' — đi suốt sáu buổi. Buổi 6 đánh giá, góp ý chéo, submit và gửi tranh.' );

	foreach ( ath_kids_contest_session_defs() as $def ) {
		$card    = array(
			ath_gutenberg_heading( (string) $def['title'], 2 ),
			ath_gutenberg_paragraph( (string) $def['step'] ),
			ath_gutenberg_btn(
				(string) $def['nav'],
				ath_kids_contest_url( array( $slug, (string) $def['slug'] ) ),
				'view'
			),
		);
		$blocks[] = ath_gutenberg_group( implode( "\n\n", $card ), 'kids-contest-prep__session' );
	}

	$blocks = array_merge( $blocks, ath_kids_contest_exhibition_blocks() );
	$blocks[] = ath_gutenberg_btn( 'Về trang cuộc thi', ath_kids_contest_url( array( $slug ) ), 'view' );

	return trim( implode( "\n\n", array_filter( $blocks ) ) );
}

/**
 * One session page. Index matches ath_kids_contest_session_defs().
 *
 * @param array<string, mixed> $contest Contest row.
 * @param int                  $index   Session index.
 */
function ath_kids_contest_session_blocks( array $contest, $index ) {
	$defs = ath_kids_contest_session_defs();
	$index = (int) $index;
	if ( ! isset( $defs[ $index ] ) ) {
		return '';
	}

	$def  = $defs[ $index ];
	$slug = (string) ( $contest['slug'] ?? '' );
	$key  = (string) $def['slug'];

	$fills   = isset( $contest['sessions'] ) && is_array( $contest['sessions'] ) ? $contest['sessions'] : array();
	$fill    = isset( $fills[ $key ] ) && is_array( $fills[ $key ] ) ? $fills[ $key ] : array();
	$notes   = isset( $contest['session_notes'] ) && is_array( $contest['session_notes'] ) ? $contest['session_notes'] : array();
	$blocks  = array();

	$nav = array(
		'<a href="' . esc_url( ath_kids_contest_url( array( $slug, 'sessions' ) ) ) . '">Lộ trình</a>',
	);
	if ( $index > 0 ) {
		$prev  = $defs[ $index - 1 ];
		$nav[] = '<a href="' . esc_url( ath_kids_contest_url( array( $slug, (string) $prev['slug'] ) ) ) . '">Buổi trước</a>';
	}
	if ( $index < count( $defs ) - 1 ) {
		$next  = $defs[ $index + 1 ];
		$nav[] = '<a href="' . esc_url( ath_kids_contest_url( array( $slug, (string) $next['slug'] ) ) ) . '">Buổi sau</a>';
	}
	$blocks[] = ath_gutenberg_paragraph_html( implode( ' <span aria-hidden="true">·</span> ', $nav ), 'kids-contest-prep__nav' );
	$blocks[] = ath_gutenberg_paragraph( ath_kids_contest_fill_text( '{name}. Chủ đề: {theme}.', $contest ) );

	$blocks[] = ath_gutenberg_heading( 'Lý thuyết', 2 );
	foreach ( (array) $def['theory'] as $paragraph ) {
		$blocks[] = ath_gutenberg_paragraph( ath_kids_contest_fill_text( (string) $paragraph, $contest ) );
	}
	$blocks[] = ath_gutenberg_paragraph( 'Video buổi học: giáo viên gắn block video khi có.' );

	if ( ! empty( $notes[ $key ] ) ) {
		$blocks[] = ath_gutenberg_paragraph( (string) $notes[ $key ] );
	}

	if ( $key === 'session-1-theme-research' ) {
		$image     = isset( $contest['sample_image'] ) && is_array( $contest['sample_image'] ) ? $contest['sample_image'] : array();
		$image_url = trim( (string) ( $image['url'] ?? '' ) );
		if ( $image_url !== '' ) {
			$blocks[] = ath_gutenberg_image( $image_url, (string) ( $image['alt'] ?? '' ) );
		}
	}

	$examples = isset( $fill['examples'] ) && is_array( $fill['examples'] ) ? $fill['examples'] : array();
	$blocks[] = ath_gutenberg_heading( 'Ví dụ', 2 );
	$blocks[] = ath_gutenberg_list( ath_kids_contest_age_lines( $examples ) );

	$difficulty = isset( $fill['difficulty'] ) && is_array( $fill['difficulty'] ) ? $fill['difficulty'] : array();
	if ( ! $difficulty ) {
		$difficulty = ath_kids_contest_default_difficulty();
	}

	$blocks[] = ath_gutenberg_heading( 'Bài tập', 2 );
	$exercise = trim( (string) ( $fill['exercise'] ?? '' ) );
	$blocks[] = ath_gutenberg_paragraph( $exercise !== '' ? $exercise : 'Bài tập của kỳ này chưa điền.' );
	$blocks[] = ath_gutenberg_list( ath_kids_contest_age_lines( $difficulty ) );

	$blocks[] = ath_gutenberg_heading( 'Nộp', 2 );
	$blocks[] = ath_gutenberg_paragraph( 'Gửi ảnh bài tập ở khung cuối trang. Cần đăng nhập. Ảnh nằm trong bài nộp.' );

	$blocks[] = ath_gutenberg_heading( 'Giáo viên đánh giá', 2 );
	$blocks[] = ath_gutenberg_paragraph( 'Giáo viên nhận xét trên bài đã nộp.' );

	if ( $key === 'session-6-critique-submit' ) {
		$blocks[] = ath_gutenberg_heading( 'Chọn bài và gửi', 2 );
		$blocks[] = ath_gutenberg_paragraph( 'Sau đánh giá và góp ý của giáo viên khác, chọn một bài hoàn thiện để gửi. Thu thông tin học viên, rồi submit theo checklist của kỳ này.' );
		$blocks   = array_merge( $blocks, ath_kids_contest_exhibition_blocks() );
	}

	return trim( implode( "\n\n", array_filter( $blocks ) ) );
}

/**
 * Submit explainer. Files are uploaded on session pages.
 *
 * @param array<string, mixed> $contest Contest row.
 */
function ath_kids_contest_submit_blocks( array $contest ) {
	$slug    = (string) ( $contest['slug'] ?? '' );
	$blocks  = array();
	$blocks[] = ath_gutenberg_paragraph( 'Nộp bài tập của lớp nằm trên từng trang buổi: đăng nhập, gửi ảnh ở cuối trang. Giáo viên trả lời trên bài nộp.' );
	$blocks[] = ath_gutenberg_paragraph( 'Trang này giải thích cách nộp. File gửi ban tổ chức làm theo checklist, khi đã có URL form.' );

	$items = array();
	foreach ( ath_kids_contest_session_defs() as $def ) {
		$items[] = array(
			'text' => (string) $def['title'],
			'url'  => ath_kids_contest_url( array( $slug, (string) $def['slug'] ) ),
		);
	}
	$blocks[] = ath_kids_contest_list( $items );
	$blocks[] = ath_gutenberg_btn( 'Checklist nộp', ath_kids_contest_url( array( $slug, 'mailing-checklist' ) ), 'view' );
	$blocks[] = ath_gutenberg_btn( 'Lộ trình 6 buổi', ath_kids_contest_url( array( $slug, 'sessions' ) ), 'view' );

	return trim( implode( "\n\n", array_filter( $blocks ) ) );
}

/**
 * Per-contest checklist. Label list and form URL stay blank until filled in data.
 *
 * @param array<string, mixed> $contest Contest row.
 */
function ath_kids_contest_checklist_blocks( array $contest ) {
	$blocks = array();
	$blocks[] = ath_gutenberg_paragraph( 'Luật nộp của kỳ này. Ô danh mục nhãn và URL form để trống đến khi có nguồn chính thức.' );

	$facts = isset( $contest['facts'] ) && is_array( $contest['facts'] ) ? $contest['facts'] : array();
	if ( $facts ) {
		$blocks[] = ath_gutenberg_list( $facts );
	}

	$organizer = trim( (string) ( $contest['organizer_url'] ?? '' ) );
	if ( $organizer !== '' ) {
		$blocks[] = ath_gutenberg_paragraph_html(
			'Trang ban tổ chức: <a href="' . esc_url( $organizer ) . '">' . esc_html( $organizer ) . '</a>'
		);
	}

	$label = trim( (string) ( $contest['label_list'] ?? '' ) );
	$form  = trim( (string) ( $contest['form_url'] ?? '' ) );
	$blocks[] = ath_gutenberg_paragraph(
		'Danh mục nhãn: ' . ( $label !== '' ? $label : 'để trống đến khi có nguồn chính thức.' )
	);
	if ( $form !== '' ) {
		$blocks[] = ath_gutenberg_paragraph_html(
			'URL form chính thức: <a href="' . esc_url( $form ) . '">' . esc_html( $form ) . '</a>'
		);
	} else {
		$blocks[] = ath_gutenberg_paragraph( 'URL form chính thức: để trống đến khi có nguồn chính thức.' );
	}

	$steps = isset( $contest['checklist_steps'] ) && is_array( $contest['checklist_steps'] ) ? $contest['checklist_steps'] : array();
	if ( $steps ) {
		$blocks[] = ath_gutenberg_heading( 'Các bước nộp', 2 );
		$blocks[] = ath_gutenberg_list( $steps );
	}

	$slug = (string) ( $contest['slug'] ?? '' );
	$blocks[] = ath_gutenberg_btn( 'Về trang cuộc thi', ath_kids_contest_url( array( $slug ) ), 'view' );
	$blocks[] = ath_gutenberg_btn( 'Lộ trình 6 buổi', ath_kids_contest_url( array( $slug, 'sessions' ) ), 'view' );

	return trim( implode( "\n\n", array_filter( $blocks ) ) );
}

/**
 * Create or reuse one page. Fills Gutenberg content only when the editor body is empty.
 *
 * @param string       $path      Page path.
 * @param string       $title     Page title.
 * @param int          $parent_id Parent page ID.
 * @param callable|string $content_callback Block markup, built only when needed.
 * @param array<string, mixed> $args comments, menu_order.
 * @return array{id: int, created: bool}
 */
function ath_kids_contest_place_page( $path, $title, $parent_id, $content_callback, array $args = array() ) {
	$path      = trim( (string) $path, '/' );
	$parent_id = (int) $parent_id;
	$open      = ! empty( $args['comments'] );
	$order     = isset( $args['menu_order'] ) ? (int) $args['menu_order'] : 0;
	$page      = get_page_by_path( $path );
	$created   = false;

	$build = static function () use ( $content_callback ) {
		if ( is_callable( $content_callback ) ) {
			return (string) call_user_func( $content_callback );
		}

		return (string) $content_callback;
	};

	if ( ! $page ) {
		$page_id = ath_insert_gutenberg_page(
			array(
				'post_title'   => $title,
				'post_name'    => basename( $path ),
				'post_parent'  => $parent_id,
				'post_content' => $build(),
				'post_status'  => 'publish',
			)
		);

		if ( is_wp_error( $page_id ) || ! $page_id ) {
			return array(
				'id'      => 0,
				'created' => false,
			);
		}

		$created = true;
		$page_id = (int) $page_id;

		if ( $order ) {
			wp_update_post(
				array(
					'ID'         => $page_id,
					'menu_order' => $order,
				)
			);
		}
	} else {
		$page_id = (int) $page->ID;

		if ( (int) $page->post_parent !== $parent_id ) {
			wp_update_post(
				array(
					'ID'          => $page_id,
					'post_parent' => $parent_id,
				)
			);
			$created = true;
		}

		if ( $page->post_status !== 'publish' ) {
			wp_update_post(
				array(
					'ID'          => $page_id,
					'post_status' => 'publish',
				)
			);
		}

		if ( get_page_template_slug( $page_id ) ) {
			ath_use_default_page_template( $page_id );
		}

		if ( ! ath_page_has_editor_content( $page ) ) {
			ath_prepare_gutenberg_page( $page_id, $build() );
		} elseif ( ! get_post_meta( $page_id, '_ath_gutenberg_migrated', true ) ) {
			ath_mark_page_gutenberg( $page_id );
		}
	}

	if ( $open ) {
		$status = $page ? (string) $page->comment_status : '';
		if ( ! $page ) {
			$fresh  = get_post( $page_id );
			$status = $fresh ? (string) $fresh->comment_status : '';
		}
		if ( $status !== 'open' ) {
			wp_update_post(
				array(
					'ID'             => $page_id,
					'comment_status' => 'open',
					'ping_status'    => 'closed',
				)
			);
		}
	}

	return array(
		'id'      => $page_id,
		'created' => $created,
	);
}

/**
 * Rename legacy session slugs in place when the new slug page does not exist yet.
 *
 * Must run before place/ensure so init seeding does not create duplicates.
 *
 * @return string[] Paths renamed (old→new).
 */
function ath_kids_contest_migrate_session_slugs() {
	$renamed = array();
	$aliases = ath_kids_contest_session_slug_aliases();

	foreach ( ath_kids_contest_seed_slugs() as $slug ) {
		$base = 'kids-contest-prep/' . $slug;
		foreach ( $aliases as $old_slug => $new_slug ) {
			if ( get_page_by_path( $base . '/' . $new_slug ) ) {
				continue;
			}
			$legacy = get_page_by_path( $base . '/' . $old_slug );
			if ( ! $legacy ) {
				continue;
			}
			wp_update_post(
				array(
					'ID'        => (int) $legacy->ID,
					'post_name' => $new_slug,
				)
			);
			clean_post_cache( (int) $legacy->ID );
			$renamed[] = $base . '/' . $old_slug . '→' . $new_slug;
		}
	}

	return $renamed;
}

/**
 * Create the shell and every seeded contest tree. Does not overwrite editor content.
 */
function ath_ensure_kids_contest_prep_pages() {
	ath_kids_contest_migrate_session_slugs();

	$shell = ath_kids_contest_place_page(
		'kids-contest-prep',
		(string) ( ath_kids_contest_prep_data()['shell']['title'] ?? 'Luyện thi Kids' ),
		0,
		'ath_kids_contest_shell_blocks'
	);

	if ( ! $shell['id'] ) {
		return;
	}

	$needs_flush = $shell['created'];

	foreach ( ath_kids_contest_seed_slugs() as $slug ) {
		$contest = ath_kids_contest_by_slug( $slug );
		if ( ! $contest ) {
			continue;
		}

		$instance = ath_kids_contest_place_page(
			'kids-contest-prep/' . $slug,
			(string) ( $contest['title'] ?? $slug ),
			$shell['id'],
			static function () use ( $contest ) {
				return ath_kids_contest_landing_blocks( $contest );
			}
		);

		if ( ! $instance['id'] ) {
			continue;
		}

		$needs_flush = $needs_flush || $instance['created'];
		$parent_id   = $instance['id'];

		$hub = ath_kids_contest_place_page(
			'kids-contest-prep/' . $slug . '/sessions',
			'Lộ trình 6 buổi',
			$parent_id,
			static function () use ( $contest ) {
				return ath_kids_contest_hub_blocks( $contest );
			},
			array( 'menu_order' => 1 )
		);
		$needs_flush = $needs_flush || $hub['created'];

		foreach ( ath_kids_contest_session_defs() as $index => $def ) {
			$placed = ath_kids_contest_place_page(
				'kids-contest-prep/' . $slug . '/' . $def['slug'],
				(string) $def['title'],
				$parent_id,
				static function () use ( $contest, $index ) {
					return ath_kids_contest_session_blocks( $contest, $index );
				},
				array(
					'comments'   => true,
					'menu_order' => $index + 2,
				)
			);
			$needs_flush = $needs_flush || $placed['created'];
		}

		$submit = ath_kids_contest_place_page(
			'kids-contest-prep/' . $slug . '/submit',
			'Cách nộp bài',
			$parent_id,
			static function () use ( $contest ) {
				return ath_kids_contest_submit_blocks( $contest );
			},
			array( 'menu_order' => 8 )
		);
		$needs_flush = $needs_flush || $submit['created'];

		$checklist = ath_kids_contest_place_page(
			'kids-contest-prep/' . $slug . '/mailing-checklist',
			'Checklist nộp bài',
			$parent_id,
			static function () use ( $contest ) {
				return ath_kids_contest_checklist_blocks( $contest );
			},
			array( 'menu_order' => 9 )
		);
		$needs_flush = $needs_flush || $checklist['created'];
	}

	$stored = (string) get_option( 'ath_kids_contest_prep_version', '' );
	if ( $needs_flush || $stored !== ATH_KIDS_CONTEST_PREP_VERSION ) {
		flush_rewrite_rules( false );
		update_option( 'ath_kids_contest_prep_version', ATH_KIDS_CONTEST_PREP_VERSION, false );
	}
}

/**
 * Force-update titles and Gutenberg bodies for shell + seeded contests.
 *
 * Call explicitly (wp eval) when curriculum copy changes. Seed create path
 * never overwrites non-empty editor content; this helper does.
 *
 * Also renames legacy v1 session slugs in place when those pages still exist.
 *
 * @return array<string, mixed> Summary for operators.
 */
function ath_force_update_kids_contest_prep_pages() {
	$updated = ath_kids_contest_migrate_session_slugs();

	ath_ensure_kids_contest_prep_pages();

	// If init already created new-slug pages beside legacy ones, trash the leftovers.
	$aliases = ath_kids_contest_session_slug_aliases();
	foreach ( ath_kids_contest_seed_slugs() as $slug ) {
		$base = 'kids-contest-prep/' . $slug;
		foreach ( $aliases as $old_slug => $new_slug ) {
			$legacy = get_page_by_path( $base . '/' . $old_slug );
			$fresh  = get_page_by_path( $base . '/' . $new_slug );
			if ( ! $legacy || ! $fresh || (int) $legacy->ID === (int) $fresh->ID ) {
				continue;
			}
			wp_trash_post( (int) $legacy->ID );
			$updated[] = 'trash:' . $base . '/' . $old_slug;
		}
	}

	$shell = get_page_by_path( 'kids-contest-prep' );
	if ( $shell ) {
		ath_prepare_gutenberg_page( (int) $shell->ID, ath_kids_contest_shell_blocks() );
		wp_update_post(
			array(
				'ID'         => (int) $shell->ID,
				'post_title' => (string) ( ath_kids_contest_prep_data()['shell']['title'] ?? 'Luyện thi Kids' ),
			)
		);
		$updated[] = 'kids-contest-prep';
	}

	foreach ( ath_kids_contest_seed_slugs() as $slug ) {
		$contest = ath_kids_contest_by_slug( $slug );
		if ( ! $contest ) {
			continue;
		}

		$base = 'kids-contest-prep/' . $slug;
		$map  = array(
			$base                        => array(
				'title'   => (string) ( $contest['title'] ?? $slug ),
				'content' => static function () use ( $contest ) {
					return ath_kids_contest_landing_blocks( $contest );
				},
			),
			$base . '/sessions'          => array(
				'title'   => 'Lộ trình 6 buổi',
				'content' => static function () use ( $contest ) {
					return ath_kids_contest_hub_blocks( $contest );
				},
			),
			$base . '/submit'            => array(
				'title'   => 'Cách nộp bài',
				'content' => static function () use ( $contest ) {
					return ath_kids_contest_submit_blocks( $contest );
				},
			),
			$base . '/mailing-checklist' => array(
				'title'   => 'Checklist nộp bài',
				'content' => static function () use ( $contest ) {
					return ath_kids_contest_checklist_blocks( $contest );
				},
			),
		);

		foreach ( ath_kids_contest_session_defs() as $index => $def ) {
			$map[ $base . '/' . $def['slug'] ] = array(
				'title'   => (string) $def['title'],
				'content' => static function () use ( $contest, $index ) {
					return ath_kids_contest_session_blocks( $contest, $index );
				},
			);
		}

		foreach ( $map as $path => $row ) {
			$page = get_page_by_path( $path );
			if ( ! $page ) {
				continue;
			}
			$content = is_callable( $row['content'] ) ? (string) call_user_func( $row['content'] ) : '';
			ath_prepare_gutenberg_page( (int) $page->ID, $content );
			wp_update_post(
				array(
					'ID'         => (int) $page->ID,
					'post_title' => (string) $row['title'],
				)
			);
			$updated[] = $path;
		}
	}

	flush_rewrite_rules( false );
	update_option( 'ath_kids_contest_prep_version', ATH_KIDS_CONTEST_PREP_VERSION, false );

	return array(
		'version' => ATH_KIDS_CONTEST_PREP_VERSION,
		'updated' => array_values( array_unique( $updated ) ),
	);
}

/**
 * Whether this page sits in the contest-prep tree.
 *
 * @param WP_Post|int|null $post Post object or ID.
 */
function ath_is_kids_contest_prep_page( $post = null ) {
	$post = get_post( $post );
	if ( ! $post || $post->post_type !== 'page' ) {
		return false;
	}

	if ( $post->post_name === 'kids-contest-prep' && ! (int) $post->post_parent ) {
		return true;
	}

	$root = get_page_by_path( 'kids-contest-prep' );
	if ( ! $root ) {
		return false;
	}

	$ancestors = get_post_ancestors( $post );

	return in_array( (int) $root->ID, array_map( 'intval', $ancestors ), true );
}

/**
 * Session pages take the homework photo. Other contest pages do not.
 *
 * @param WP_Post|int|null $post Post object or ID.
 */
function ath_is_kids_contest_session_page( $post = null ) {
	$post = get_post( $post );
	if ( ! $post || $post->post_type !== 'page' ) {
		return false;
	}

	if ( ! in_array( $post->post_name, ath_kids_contest_session_slugs(), true ) ) {
		return false;
	}

	return ath_is_kids_contest_prep_page( $post );
}

/**
 * Comment form for session pages, rendered by the page shell.
 */
function ath_kids_contest_render_session_submit() {
	if ( ! ath_is_kids_contest_session_page() ) {
		return;
	}

	if ( ! comments_open() && ! get_comments_number() ) {
		return;
	}

	echo '<section class="generic-page__body kids-contest-prep__submit student-artwork-page__comments" aria-label="Nộp bài">';
	echo '<div class="generic-page__inner">';
	comments_template();
	echo '</div></section>';
}

/**
 * Body class so session pages share the comment-upload styles.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function ath_kids_contest_body_class( $classes ) {
	if ( ath_is_kids_contest_prep_page() ) {
		$classes[] = 'kids-contest-prep';
	}

	if ( ath_is_kids_contest_session_page() ) {
		$classes[] = 'ath-kids-contest-session';
	}

	return $classes;
}

add_filter( 'body_class', 'ath_kids_contest_body_class' );

add_action( 'after_switch_theme', 'ath_ensure_kids_contest_prep_pages' );

add_action( 'init', 'ath_ensure_kids_contest_prep_pages', 5 );
