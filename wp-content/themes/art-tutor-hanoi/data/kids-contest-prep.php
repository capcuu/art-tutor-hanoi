<?php
/**
 * Kids contest prep — one 6-session framework, per-contest data.
 *
 * Seeded instance: Global Canvas 2027 only.
 * Later contests: copy the global-canvas entry, set seed to true, and fill
 * name, theme, sample image, examples, exercises, and the short facts.
 * Add a catalog line. Same child slugs. No new page template.
 *
 * Label list and official form URL stay empty until a primary source exists.
 * exhibition_url stays empty until the Kids Art Exhibition URL is confirmed.
 *
 * @package Art_Tutor_Hanoi
 */

return array(
	'exhibition_url' => '',
	'shell'          => array(
		'title' => 'Luyện thi Kids',
		'intro' => 'Luyện thi cho học viên 6–18 tuổi. Khoảng sáu cuộc thi mỗi năm. Mỗi kỳ một ý bài, đi suốt sáu buổi.',
		'steps' => array(
			'Đọc đề và chọn ý',
			'Hình khối, trước bố cục',
			'Bố cục',
			'Màu và chất liệu',
			'Chi tiết và mock-up',
			'Thi thử có giờ, critique ngắn, rồi chọn bài',
			'Mỗi buổi đi một vòng: lý thuyết, ví dụ, bài tập, nộp ảnh, giáo viên đánh giá',
		),
		'framework_note' => 'Mọi cuộc dùng cùng khuôn sáu buổi. Mỗi cuộc chỉ đổi tên, chủ đề, tranh mẫu, ví dụ và bài tập. Hạn, tuổi và cách nộp là facts ngắn trên trang cuộc và checklist. Ô 6 còn trống.',
	),
	'catalog'        => array(
		array(
			'slug'  => 'global-canvas',
			'text'  => 'Global Canvas 2027',
			'after' => ' — David Shepherd Wildlife Foundation, Anh. Đề Ecosystem Engineers. Hạn 16/2/2027.',
		),
		array(
			'text' => 'ARTEFFECT 2027 — Mỹ, hạn 19/4/2027 (23:59 giờ Thái Bình Dương). Trang kỳ điền sau vào cùng khuôn.',
		),
		array(
			'text' => 'Blue Planet Awareness Contest 2027 (Bow Seat) — Mỹ, hạn 7/6/2027 (23:59 giờ miền Đông). Trang kỳ điền sau vào cùng khuôn.',
		),
		array(
			'text' => 'Peace Pals International — thể lệ 2027 chưa đăng (mốc 2026: 31/8). Trang kỳ điền sau vào cùng khuôn.',
		),
		array(
			'text' => 'Happy DEGART International KIDS — lịch 2027 chưa đăng (kỳ 2026 đóng khoảng 1–2/9). Trang kỳ điền sau vào cùng khuôn.',
		),
		array(
			'text' => 'Ô 6 còn trống — cần một cuộc online châu Âu, Úc hoặc Mỹ sau tháng 9, nhận thí sinh Hàn Quốc, Nhật Bản và Việt Nam. Chưa có trang.',
		),
		array(
			'text' => 'Lưu trữ: danh sách PDF gửi tranh (Lidice, World School Children’s Art Exhibition, JQA, Joy of Europe, Japan World Children’s Art Exhibition, IMAJ) không phải kỳ trên trang này.',
		),
	),
	'contests'       => array(
		'global-canvas' => array(
			'seed'          => true,
			'slug'          => 'global-canvas',
			'title'         => 'Global Canvas 2027',
			'name'          => 'Global Canvas 2027',
			'theme'         => 'Ecosystem Engineers',
			'organizer_url' => 'https://davidshepherd.org/wildlife-art/competitions/global-canvas/',
			'sample_image'  => array(
				'url' => '',
				'alt' => 'Tranh mẫu Global Canvas 2027, chủ đề Ecosystem Engineers',
			),
			'label_list'    => '',
			'form_url'      => '',
			'summary'       => 'Sáu buổi cho một ý: Ecosystem Engineers. Cuối kỳ chọn một bài và nộp ảnh hoặc scan theo checklist.',
			'ages_note'     => 'Chương trình studio nhận 6–18 tuổi, nhóm 6–9, 10–14 và 15–18. Cùng sáu buổi và cùng bài tập. Ví dụ và độ khó đổi theo nhóm. Kỳ này dừng ở 16 tuổi, nên học viên 17 và 18 tuổi không nộp.',
			'facts'         => array(
				'Tên: Global Canvas 2027 (David Shepherd Wildlife Foundation).',
				'Nơi: Anh.',
				'Chủ đề: Ecosystem Engineers.',
				'Mở đơn: 6/10/2026.',
				'Hạn nộp: 16/2/2027.',
				'Tuổi trên thể lệ: 4–16 (4–7, 8–11, 12–16).',
				'Nộp: ảnh hoặc scan qua form online. Vòng xét nhận file.',
				'Chất liệu: mọi chất liệu 2D.',
				'Chứng chỉ: chỉ người thắng.',
				'Voucher đồ vẽ có thể không giao được một số nước. Bài vẫn được xét.',
				'Cá nhân hoặc nhóm. Người lớn trên 18 tuổi nộp hộ.',
			),
			'schedule_caption' => 'Hạn 16/2/2027 là hạn ban tổ chức. Ngày buổi 1–6 để trống cho đến khi studio chốt lịch lớp.',
			'schedule'         => array(
				array( 'Mở đơn', '6/10/2026', 'Ban tổ chức nhận bài' ),
				array( 'Buổi 1', 'Chưa chốt', 'Đọc đề và chọn ý' ),
				array( 'Buổi 2', 'Chưa chốt', 'Hình khối' ),
				array( 'Buổi 3', 'Chưa chốt', 'Bố cục' ),
				array( 'Buổi 4', 'Chưa chốt', 'Màu và chất liệu' ),
				array( 'Buổi 5', 'Chưa chốt', 'Chi tiết và mock-up' ),
				array( 'Buổi 6', 'Chưa chốt', 'Thi thử, critique, chọn bài' ),
				array( 'Hạn nộp', '16/2/2027', 'Ảnh hoặc scan qua form online' ),
			),
			'checklist_steps'  => array(
				'Học sáu buổi trên trang kỳ này.',
				'Sau critique buổi 6, chọn một bài: bài ở xưởng hoặc bản thi thử.',
				'Chụp hoặc scan bài đã chọn.',
				'Khi có URL form, phụ huynh nộp file trên form ban tổ chức. Ô URL đang để trống.',
				'Vòng xét dùng file ảnh hoặc scan.',
			),
			'session_notes'    => array(
				'session-1-read-the-brief' => 'Ví dụ lớp cho chủ đề Ecosystem Engineers. Giáo viên chọn ảnh tham chiếu.',
				'session-4-color'          => 'Thể lệ kỳ này nhận mọi chất liệu 2D. Lớp dùng chất liệu đang có trong studio.',
			),
			'sessions'         => array(
				'session-1-read-the-brief' => array(
					'examples'   => array(
						'6–9'   => 'Một con vật đang làm một việc dễ thấy: hải ly kéo cành, hoặc voi đứng cạnh hố nước. Một hình, nền trống.',
						'10–14' => 'Con vật và chỗ nó đang đổi (đập, đường, tổ). Thêm khối thân và khối công trình.',
						'15–18' => 'Cùng một khoảnh khắc. Thêm hướng sáng và chỗ con vật chạm vào đất, nước hoặc cành.',
					),
					'exercise'   => 'Vẽ 3–4 phác nhỏ về một loài đang thay đổi chỗ ở. Khoanh một ý. Viết một câu của trẻ.',
					'difficulty' => array(
						'6–9'   => 'Một hành động, hình rõ, không thêm loài thứ hai.',
						'10–14' => 'Có khối của con vật và khối của việc nó đang làm.',
						'15–18' => 'Vẫn một ý. Phác đã gợi hướng sáng.',
					),
				),
				'session-2-form'           => array(
					'examples'   => array(
						'6–9'   => 'Khối đầu, thân, chân. Việc nó làm là một khối riêng: cành, đất hoặc nước.',
						'10–14' => 'Thêm khối cổ, vai, và chỗ công trình nối vào con vật.',
						'15–18' => 'Khối lớn trước, chi tiết sau. Chưa vẽ lông hay vảy.',
					),
					'exercise'   => 'Làm một bản hình khối của ý buổi 1. Chưa màu, chưa xếp trang.',
					'difficulty' => array(
						'6–9'   => 'Ba khối lớn, hình đọc được từ xa.',
						'10–14' => 'Thêm khối chỗ con vật đang tác động.',
						'15–18' => 'Khối có hướng. Chưa chi tiết bề mặt.',
					),
				),
				'session-3-composition'    => array(
					'examples'   => array(
						'6–9'   => 'Con vật lớn, dễ thấy, gần giữa trang.',
						'10–14' => 'Con vật và công trình chia trang. Vẫn đọc được từ xa.',
						'15–18' => 'Chừa khoảng trống phía hướng con vật đang làm việc.',
					),
					'exercise'   => 'Vẽ hai phương án bố cục. Chọn một. Kẻ khung lên tờ bài chính.',
					'difficulty' => array(
						'6–9'   => 'Một hình chính, ít vật phụ.',
						'10–14' => 'Hai khối: con vật và công trình.',
						'15–18' => 'Có khoảng trống và hướng nhìn. Vẫn một ý.',
					),
				),
				'session-4-color'          => array(
					'examples'   => array(
						'6–9'   => 'Hai hoặc ba màu. Một màu cho con vật, một màu cho việc nó làm.',
						'10–14' => 'Màu thân khác màu đất hoặc nước.',
						'15–18' => 'Ít màu. Một màu nhấn ở chỗ con vật đang tác động.',
					),
					'exercise'   => 'Tô màu bài chính.',
					'difficulty' => array(
						'6–9'   => 'Ít màu, hình vẫn rõ.',
						'10–14' => 'Phân được màu con vật và màu chỗ nó sửa.',
						'15–18' => 'Một màu nhấn. Nền không tranh với ý chính.',
					),
				),
				'session-5-detail-mock-up' => array(
					'examples'   => array(
						'6–9'   => 'Siết mắt và việc đang làm. Ít lông, ít vảy.',
						'10–14' => 'Chất bề mặt của da hoặc lông, và của đất, gỗ hoặc nước.',
						'15–18' => 'Siết chỗ tiếp xúc giữa con vật và công trình.',
					),
					'exercise'   => 'Hoàn thiện chi tiết bài chính, và làm một mock-up nhỏ cùng ý.',
					'difficulty' => array(
						'6–9'   => 'Một điểm chi tiết chính. Mock-up là hình nhỏ, cùng ý.',
						'10–14' => 'Có chất bề mặt ở con vật và ở công trình.',
						'15–18' => 'Chi tiết nằm ở chỗ tiếp xúc. Mock-up giữ đúng bố cục đã chọn.',
					),
				),
				'session-6-timed-mock'     => array(
					'examples'   => array(
						'6–9'   => 'Bản có giờ, hình vẫn rõ. Bớt chi tiết nếu hết giờ.',
						'10–14' => 'Giữ khối và màu đã chọn ở buổi 4.',
						'15–18' => 'Giữ ánh sáng và chỗ tiếp xúc. Không đổi ý.',
					),
					'exercise'   => 'Nộp ảnh bản thi thử và ghi tên bài được chọn: bài ở xưởng hoặc bản thi thử.',
					'difficulty' => array(
						'6–9'   => 'Kịp một hình rõ trong giờ studio đặt.',
						'10–14' => 'Kịp khối và màu của ý đã chọn.',
						'15–18' => 'Kịp ánh sáng và chỗ tiếp xúc. Không thêm ý mới.',
					),
				),
			),
		),
	),
);
