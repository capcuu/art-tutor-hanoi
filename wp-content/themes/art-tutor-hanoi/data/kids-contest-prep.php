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
			'Nghiên cứu chủ đề cuộc thi, phát triển ý tưởng',
			'Nghiên cứu và xác định chủ thể, nội dung bài vẽ',
			'Bố cục, bản nét, vẽ đen trắng',
			'Lên màu cơ bản',
			'Lên màu chi tiết',
			'Đánh giá, chỉnh sửa và gửi tranh',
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
			'summary'       => 'Sáu buổi cho một ý: Ecosystem Engineers. Buổi 6 đánh giá, chỉnh sửa và gửi tranh theo checklist.',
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
				array( 'Buổi 1', 'Chưa chốt', 'Nghiên cứu chủ đề, phát triển ý tưởng' ),
				array( 'Buổi 2', 'Chưa chốt', 'Xác định chủ thể, nội dung bài vẽ' ),
				array( 'Buổi 3', 'Chưa chốt', 'Bố cục, bản nét, vẽ đen trắng' ),
				array( 'Buổi 4', 'Chưa chốt', 'Lên màu cơ bản' ),
				array( 'Buổi 5', 'Chưa chốt', 'Lên màu chi tiết' ),
				array( 'Buổi 6', 'Chưa chốt', 'Đánh giá, chỉnh sửa và gửi tranh' ),
				array( 'Hạn nộp', '16/2/2027', 'Ảnh hoặc scan qua form online' ),
			),
			'checklist_steps'  => array(
				'Học sáu buổi trên trang kỳ này.',
				'Sau đánh giá và chỉnh sửa buổi 6, chọn một bài hoàn thiện để gửi.',
				'Chụp hoặc scan bài đã chọn.',
				'Thu đủ thông tin học viên theo yêu cầu ban tổ chức (họ tên, tuổi, quốc tịch…).',
				'Khi có URL form, phụ huynh nộp file trên form ban tổ chức. Ô URL đang để trống.',
				'Vòng xét dùng file ảnh hoặc scan.',
			),
			'session_notes'    => array(
				'session-1-theme-research' => 'Ví dụ lớp cho chủ đề Ecosystem Engineers (động vật hoang dã tạo hình môi trường). Giáo viên chọn ảnh tham chiếu theo loài học viên chọn.',
				'session-2-subject-study'  => 'Xác định chủ thể và nội dung bài vẽ; nghiên cứu hình của chủ thể trước khi vào bố cục.',
				'session-3-line-composition' => 'Bản nét đen trắng trên tờ bài chính. Chưa lên màu.',
				'session-4-base-color'     => 'Thể lệ kỳ này nhận mọi chất liệu 2D. Lớp dùng chất liệu đang có trong studio. Buổi này chỉ màu tổng thể, chưa chi tiết.',
			),
			'sessions'         => array(
				'session-1-theme-research' => array(
					'examples'   => array(
						'6–9'   => 'Một loài “kỹ sư hệ sinh thái” dễ nhận: hải ly kéo cành, voi đào hố nước, hoặc san hô tạo rạn. Một ý, nền trống.',
						'10–14' => 'Loài và chỗ nó đang đổi (đập, đường mòn, tổ mối, rạn). Thêm khối thân và khối công trình.',
						'15–18' => 'Cùng một khoảnh khắc. Thêm hướng sáng và chỗ loài chạm đất, nước, gỗ hoặc đá.',
					),
					'exercise'   => 'Nghiên cứu chủ đề Ecosystem Engineers. Vẽ 3–4 phác nhỏ về một loài đang thay đổi chỗ ở. Khoanh một ý. Viết một câu của trẻ.',
					'difficulty' => array(
						'6–9'   => 'Một hành động, hình rõ, không thêm loài thứ hai.',
						'10–14' => 'Có khối của loài và khối của việc nó đang làm.',
						'15–18' => 'Vẫn một ý. Phác đã gợi hướng sáng.',
					),
				),
				'session-2-subject-study'  => array(
					'examples'   => array(
						'6–9'   => 'Chọn rõ chủ thể (một loài) và nội dung (nó đang làm gì). Vẽ 2–3 tư thế đơn giản: đứng, ngồi / nằm, đang làm việc.',
						'10–14' => 'Chủ thể và nội dung rõ trên cùng tờ nghiên cứu. Thêm góc nhìn: nghiêng, từ phía sau, hoặc khi đang chuyển động.',
						'15–18' => 'Xác định chủ thể, hành động và môi trường liên quan. Có tư thế nghỉ, tư thế làm việc, và khối cấu trúc trước khi vào bố cục.',
					),
					'exercise'   => 'Xác định chủ thể và nội dung bài vẽ. Làm một tờ nghiên cứu: nhiều phác nhỏ cùng chủ thể, khác tư thế hoặc góc. Chưa màu, chưa xếp trang bài chính.',
					'difficulty' => array(
						'6–9'   => 'Nói rõ chủ thể và nội dung; ít nhất hai tư thế đọc được từ xa.',
						'10–14' => 'Chủ thể và nội dung khớp nhau; ít nhất ba biến thể; khối lớn đúng trước chi tiết.',
						'15–18' => 'Chủ thể, nội dung và môi trường gắn với ý buổi 1; chưa vẽ lông, vảy hay họa tiết bề mặt.',
					),
				),
				'session-3-line-composition' => array(
					'examples'   => array(
						'6–9'   => 'Loài lớn, dễ thấy, gần giữa trang; bản nét đen trắng sạch, ít vật phụ.',
						'10–14' => 'Loài và công trình / môi trường chia trang. Bản nét đen trắng đọc được từ xa.',
						'15–18' => 'Chừa khoảng trống phía hướng loài đang làm việc. Hoàn thiện bản nét đen trắng trước khi lên màu.',
					),
					'exercise'   => 'Đưa hình nghiên cứu vào bố cục trên tờ bài chính. Thử hai phương án, chọn một, hoàn thiện bản nét đen trắng.',
					'difficulty' => array(
						'6–9'   => 'Một hình chính, bản nét đen trắng rõ, ít vật phụ.',
						'10–14' => 'Hai khối: loài và chỗ nó đang đổi. Chỉ đen trắng.',
						'15–18' => 'Có khoảng trống và hướng nhìn. Bản nét đen trắng đủ để buổi 4 lên màu cơ bản.',
					),
				),
				'session-4-base-color'     => array(
					'examples'   => array(
						'6–9'   => 'Hai hoặc ba màu lớn. Một màu cho loài, một màu cho môi trường hoặc công trình.',
						'10–14' => 'Màu thân khác màu đất, nước hoặc gỗ. Tô đều vùng lớn trước.',
						'15–18' => 'Tổng thể từ từ: khối sáng–tối lớn trước. Chưa vẽ mắt, lông hay họa tiết nhỏ.',
					),
					'exercise'   => 'Lên màu cơ bản cho bài chính. Chỉ tổng thể, chưa chi tiết.',
					'difficulty' => array(
						'6–9'   => 'Ít màu, hình vẫn rõ từ xa.',
						'10–14' => 'Phân được màu loài và màu chỗ nó sửa.',
						'15–18' => 'Có quan hệ sáng–tối tổng thể. Nền không tranh với ý chính. Chưa chi tiết.',
					),
				),
				'session-5-detail-color'   => array(
					'examples'   => array(
						'6–9'   => 'Siết mắt và chỗ đang làm việc. Ít lông, ít vảy, ít họa tiết.',
						'10–14' => 'Thêm chất bề mặt của da, lông hoặc vảy, và của đất, gỗ hoặc nước.',
						'15–18' => 'Siết chỗ tiếp xúc giữa loài và môi trường / công trình. Chi tiết phục vụ ý, không phủ kín trang.',
					),
					'exercise'   => 'Lên màu chi tiết trên bài đã có màu cơ bản buổi 4.',
					'difficulty' => array(
						'6–9'   => 'Một điểm chi tiết chính; giữ màu lớn buổi 4.',
						'10–14' => 'Có chất bề mặt ở loài và ở môi trường.',
						'15–18' => 'Chi tiết nằm ở chỗ tiếp xúc và điểm nhìn chính. Không làm mất tổng thể.',
					),
				),
				'session-6-critique-submit' => array(
					'examples'   => array(
						'6–9'   => 'Bài đã rõ ý Ecosystem Engineers. Sửa nhỏ theo đánh giá rồi chụp ảnh.',
						'10–14' => 'Giữ bố cục và màu đã chọn; chỉnh chỗ giáo viên góp ý.',
						'15–18' => 'Hoàn thiện điểm yếu sau đánh giá. Chuẩn bị file và thông tin nộp.',
					),
					'exercise'   => 'Đánh giá bài với giáo viên. Chỉnh sửa theo nhận xét. Chọn bài gửi, thu thông tin học viên, nộp ảnh bài cuối và làm theo checklist gửi tranh.',
					'difficulty' => array(
						'6–9'   => 'Sửa đúng một–hai chỗ được góp ý; ảnh nộp rõ.',
						'10–14' => 'Chỉnh sửa theo đánh giá; đủ thông tin học viên để phụ huynh gửi form.',
						'15–18' => 'Khép bài sau đánh giá; file và hồ sơ sẵn sàng gửi form khi có URL.',
					),
				),
			),
		),
	),
);
