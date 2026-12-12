<?php
/**
 * Kids contest prep — one 6-session framework, per-contest data.
 *
 * Seeded instance: Global Canvas 2027 only.
 * Later contests: copy the global-canvas entry, set seed to true, and fill
 * name, theme, sample image, examples, exercises, and the short facts.
 * Add a catalog line. Same child slugs. No new page template.
 *
 * Winner artworks: hotlinked from the official DSWF Global Canvas 2026
 * winners gallery (theme The Book of Life). Credit artist / year / award.
 * Rights remain with the artists and DSWF; studio does not host copies.
 *
 * @package Art_Tutor_Hanoi
 */

$gc2026 = 'https://davidshepherd.org/wp-content/uploads';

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
			'seed'            => true,
			'slug'            => 'global-canvas',
			'title'           => 'Global Canvas 2027',
			'name'            => 'Global Canvas 2027',
			'theme'           => 'Ecosystem Engineers',
			'organizer_url'   => 'https://davidshepherd.org/wildlife-art/competitions/global-canvas/',
			'form_url'        => 'https://davidshepherd.org/individual-entry/',
			'group_form_url'  => 'https://davidshepherd.org/group-entry/',
			'sample_image'    => array(
				'url'    => $gc2026 . '/2026/04/Josue-1st-place-4-7-individual.jpg',
				'alt'    => 'My Book of All Creatures — Josue, Global Canvas 2026, 1st place 4–7 Individual',
				'credit' => 'Josue · Global Canvas 2026 · 1st place, 4–7 Individual · The Book of Life · © artist / DSWF',
			),
			'label_list'      => '',
			'summary'         => 'Sáu buổi cho một ý: Ecosystem Engineers — loài “kỹ sư hệ sinh thái” xây, sửa và giữ môi trường sống. Buổi 1–5 lý thuyết + ví dụ thắng cuộc năm trước + bài tập. Buổi 6 đánh giá, chỉnh sửa và gửi theo checklist.',
			'ages_note'       => 'Chương trình studio nhận 6–18 tuổi, nhóm 6–9, 10–14 và 15–18. Cùng sáu buổi và cùng bài tập. Ví dụ và độ khó đổi theo nhóm. Kỳ này dừng ở 16 tuổi, nên học viên 17 và 18 tuổi không nộp.',
			'facts'           => array(
				'Tên: Global Canvas 2027 (David Shepherd Wildlife Foundation).',
				'Nơi: Anh.',
				'Chủ đề: Ecosystem Engineers — Build. Shape. Thrive. Loài xây và định hình môi trường sống.',
				'Mở đơn: 6/10/2026.',
				'Hạn nộp: 16/2/2027, 23:59 giờ Anh.',
				'Tuổi trên thể lệ: 4–16 (4–7, 8–11, 12–16).',
				'Nộp: ảnh hoặc scan qua form online (cá nhân hoặc nhóm). Vòng xét nhận file.',
				'Form cá nhân: https://davidshepherd.org/individual-entry/',
				'Form nhóm: https://davidshepherd.org/group-entry/',
				'Chất liệu: mọi chất liệu 2D và 3D (vẽ, điêu khắc, collage, vải, vật liệu tái chế…).',
				'Chứng chỉ: chỉ người thắng / finalist. Không cấp chứng chỉ tham gia.',
				'Voucher đồ vẽ có thể không giao được một số nước. Bài vẫn được xét.',
				'Cá nhân hoặc nhóm (≥2). Người lớn trên 18 tuổi nộp hộ.',
				'Nguồn đề: https://davidshepherd.org/wildlife-art/competitions/global-canvas/',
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
				'Chụp hoặc scan bài đã chọn (ảnh rõ, đủ sáng, không che chữ).',
				'Thu đủ thông tin học viên theo form: họ tên, tuổi, quốc tịch, tên bài, chất liệu…',
				'Phụ huynh nộp file trên form cá nhân hoặc form nhóm của DSWF.',
				'Đọc và đồng ý terms & conditions trên trang ban tổ chức trước khi gửi.',
				'Vòng xét dùng file ảnh hoặc scan — không gửi bản gốc trừ khi ban tổ chức yêu cầu sau.',
			),
			'session_notes'    => array(
				'session-1-theme-research' => 'Đề 2027: Ecosystem Engineers. Ví dụ thắng cuộc bên dưới là Global Canvas 2026 (The Book of Life) — dùng để học cách kể một ý mạnh, không copy đề năm trước.',
				'session-2-subject-study'  => 'Xác định chủ thể (loài kỹ sư) và nội dung (nó đang xây / sửa / giữ gì). Nghiên cứu hình trước khi vào bố cục.',
				'session-3-line-composition' => 'Bản nét đen trắng trên tờ bài chính. Chưa lên màu.',
				'session-4-base-color'     => 'Thể lệ nhận mọi chất liệu. Lớp dùng chất liệu đang có trong studio. Buổi này chỉ màu tổng thể.',
				'session-5-detail-color'   => 'Chi tiết phục vụ ý Ecosystem Engineers — chỗ loài chạm đất, nước, gỗ, đá hoặc công trình.',
				'session-6-critique-submit' => 'Buổi ngắn: đánh giá, chỉnh sửa nhỏ, chụp ảnh và gửi form. Không mở bài mới.',
			),
			'sessions'         => array(
				'session-1-theme-research' => array(
					'theory'   => array(
						'Đọc đề Global Canvas 2027 trên trang David Shepherd Wildlife Foundation. Chủ đề: Ecosystem Engineers — Build. Shape. Thrive.',
						'Ecosystem engineers là những loài xây và định hình môi trường sống: tạo chỗ cho thực vật và động vật khác, giữ đất, nước và dinh dưỡng. Ví dụ trên đề: voi châu Phi đẩy cây mở không gian mới; bọ phân lăn và chôn phân giúp đất khỏe; hải ly, mối, san hô… cũng là kỹ sư hệ sinh thái.',
						'Phát triển vài hướng ý quanh một loài đang thay đổi chỗ ở. Chọn một ý đi suốt sáu buổi. Không vẽ “động vật đẹp” mà quên hành động xây / sửa môi trường.',
						'Ghi nhóm tuổi trên lớp: 6–9, 10–14 hoặc 15–18. Đối chiếu với tuổi trên thể lệ (4–16). Học viên 17–18 tuổi làm bài lớp nhưng không nộp kỳ này.',
					),
					'artworks' => array(
						array(
							'url'    => $gc2026 . '/2026/04/Josue-1st-place-4-7-individual.jpg',
							'alt'    => 'My Book of All Creatures by Josue',
							'credit' => 'Josue · Global Canvas 2026 · 1st, 4–7 Individual · The Book of Life',
							'note'   => 'Ý đề rõ từ xa: một “cuốn sách sự sống” chứa nhiều loài. Với Ecosystem Engineers, hãy làm tương tự — một hành động xây môi trường đọc được ngay.',
						),
						array(
							'url'    => $gc2026 . '/2026/04/1st-place-1728.Dylan-Zhang.jpeg',
							'alt'    => 'Who Will Save the Humans? by Dylan Zhang',
							'credit' => 'Dylan Zhang · Global Canvas 2026 · 1st, 8–11 Individual · The Book of Life',
							'note'   => 'Một khoảnh khắc kể chuyện, không liệt kê. Buổi 1: chọn một khoảnh khắc loài kỹ sư đang làm việc.',
						),
						array(
							'url'    => $gc2026 . '/2026/04/1st-place-97.ding-creative-workshops.jpg',
							'alt'    => 'Bees: The Keepers of Life by Ding Creative Workshops',
							'credit' => 'Ding Creative Workshops · Global Canvas 2026 · 1st, 8–11 Group · The Book of Life',
							'note'   => 'Loài (ong) gắn với hệ quả môi trường. Ecosystem Engineers cũng cần loài + chỗ nó đang đổi.',
						),
					),
					'examples'   => array(
						'6–9'   => 'Một loài dễ nhận đang làm một việc: hải ly kéo cành, voi đào hố nước, mối đắp tổ, san hô tạo rạn. Một ý, nền trống.',
						'10–14' => 'Loài và chỗ nó đang đổi (đập, đường mòn, tổ, rạn). Thêm khối thân và khối công trình.',
						'15–18' => 'Cùng một khoảnh khắc. Thêm hướng sáng và chỗ loài chạm đất, nước, gỗ hoặc đá.',
					),
					'exercise'   => 'Nghiên cứu Ecosystem Engineers. Vẽ 3–4 phác nhỏ về một loài đang thay đổi chỗ ở. Khoanh một ý. Viết một câu của trẻ: loài nào, đang làm gì, môi trường đổi ra sao.',
					'difficulty' => array(
						'6–9'   => 'Một hành động, hình rõ, không thêm loài thứ hai.',
						'10–14' => 'Có khối của loài và khối của việc nó đang làm.',
						'15–18' => 'Vẫn một ý. Phác đã gợi hướng sáng và chỗ tiếp xúc với môi trường.',
					),
				),
				'session-2-subject-study'  => array(
					'theory'   => array(
						'Nghiên cứu và xác định chủ thể cùng nội dung bài vẽ đã chọn ở buổi 1. Chủ thể = loài kỹ sư. Nội dung = hành động xây / sửa / giữ môi trường.',
						'Làm rõ hình để vẽ được: tỷ lệ thân, tư thế đang làm việc, vật liệu nó dùng (cành, đất, nước, đá…). Chưa xếp trang bài chính. Chưa tô màu.',
						'Ảnh tham chiếu do giáo viên chọn theo loài học viên đã khoanh. Tranh thắng cuộc bên dưới cho thấy chủ thể rõ và hành động đọc được.',
					),
					'artworks' => array(
						array(
							'url'    => $gc2026 . '/2026/04/1st-place-2428.Carson-Xu.jpeg',
							'alt'    => 'Artwork by Carson Xu, Global Canvas 2026 first place 12–16 Individual',
							'credit' => 'Carson Xu · Global Canvas 2026 · 1st, 12–16 Individual · The Book of Life',
							'note'   => 'Chủ thể lớn, tư thế và nội dung rõ. Buổi 2: nghiên cứu đủ góc để vẽ được khối trước khi vào bố cục.',
						),
						array(
							'url'    => $gc2026 . '/2026/04/3rd-PLace-155.Elaine-Fan.jpeg',
							'alt'    => "It's Not Just About Us by Elaine Fan",
							'credit' => 'Elaine Fan · Global Canvas 2026 · 3rd, 4–7 Individual · The Book of Life',
							'note'   => 'Hình đơn giản vẫn kể được mối quan hệ loài–môi trường. Nhóm nhỏ: giữ chủ thể và hành động rõ, ít vật phụ.',
						),
					),
					'examples'   => array(
						'6–9'   => 'Chọn rõ chủ thể (một loài) và nội dung (nó đang làm gì). Vẽ 2–3 tư thế: đứng, ngồi / nằm, đang làm việc.',
						'10–14' => 'Chủ thể và nội dung trên cùng tờ nghiên cứu. Thêm góc: nghiêng, từ phía sau, hoặc khi đang chuyển động.',
						'15–18' => 'Chủ thể, hành động và môi trường liên quan. Có tư thế nghỉ, tư thế làm việc, và khối cấu trúc trước khi vào bố cục.',
					),
					'exercise'   => 'Xác định chủ thể và nội dung bài vẽ Ecosystem Engineers. Một tờ nghiên cứu: nhiều phác nhỏ cùng loài, khác tư thế hoặc góc. Chưa màu, chưa xếp trang bài chính.',
					'difficulty' => array(
						'6–9'   => 'Nói rõ chủ thể và nội dung; ít nhất hai tư thế đọc được từ xa.',
						'10–14' => 'Chủ thể và nội dung khớp nhau; ít nhất ba biến thể; khối lớn đúng trước chi tiết.',
						'15–18' => 'Chủ thể, nội dung và môi trường gắn với ý buổi 1; chưa vẽ lông, vảy hay họa tiết bề mặt.',
					),
				),
				'session-3-line-composition' => array(
					'theory'   => array(
						'Đưa hình nghiên cứu buổi 2 vào bố cục trên tờ bài chính. Vẫn một ý Ecosystem Engineers.',
						'Chọn chỗ đặt loài và chỗ đặt công trình / môi trường đang đổi. Thử hai phương án nhanh rồi chọn một.',
						'Hoàn thiện bản nét, vẽ đen trắng. Chưa lên màu. Bản nét phải đủ rõ để buổi 4 chỉ việc lên màu cơ bản.',
					),
					'artworks' => array(
						array(
							'url'    => $gc2026 . '/2026/04/2nd-place-76.Stephenian-Art-Team.jpg',
							'alt'    => 'Protect by Stephenian Art Team',
							'credit' => 'Stephenian Art Team · Global Canvas 2026 · 2nd, 12–16 Group · The Book of Life',
							'note'   => 'Hai khối lớn chia trang, khoảng trống có chủ đích. Buổi 3: loài và môi trường / công trình phải chia trang rõ.',
						),
						array(
							'url'    => $gc2026 . '/2026/05/Caroline-12-17-2nd-place-520.jpg',
							'alt'    => 'Wild Jungle Life in My Dream by Caroline',
							'credit' => 'Caroline · Global Canvas 2026 · 2nd, 12–16 Individual · The Book of Life',
							'note'   => 'Hướng nhìn và mật độ chi tiết có tầng bậc. Bản nét đen trắng nên giữ tầng bậc đó trước khi lên màu.',
						),
					),
					'examples'   => array(
						'6–9'   => 'Loài lớn, dễ thấy, gần giữa trang; bản nét đen trắng sạch, ít vật phụ.',
						'10–14' => 'Loài và công trình / môi trường chia trang. Bản nét đen trắng đọc được từ xa.',
						'15–18' => 'Chừa khoảng trống phía hướng loài đang làm việc. Hoàn thiện bản nét đen trắng trước khi lên màu.',
					),
					'exercise'   => 'Đưa hình nghiên cứu vào bố cục trên tờ bài chính. Thử hai phương án, chọn một, hoàn thiện bản nét đen trắng cho ý Ecosystem Engineers.',
					'difficulty' => array(
						'6–9'   => 'Một hình chính, bản nét đen trắng rõ, ít vật phụ.',
						'10–14' => 'Hai khối: loài và chỗ nó đang đổi. Chỉ đen trắng.',
						'15–18' => 'Có khoảng trống và hướng nhìn. Bản nét đen trắng đủ để buổi 4 lên màu cơ bản.',
					),
				),
				'session-4-base-color'     => array(
					'theory'   => array(
						'Dùng chất liệu 2D (hoặc bề mặt ảnh 3D) có trong studio. Lên màu cơ bản trên bản nét buổi 3 — xây tổng thể từ từ.',
						'Phân màu lớn: loài / công trình / nền. Quan hệ sáng–tối tổng thể trước. Chưa chi tiết mắt, lông, vảy hay họa tiết nhỏ.',
						'Khổ giấy và danh mục chất liệu là quy ước lớp. Thể lệ Global Canvas nhận nhiều chất liệu; collage và vật liệu tái chế được khuyến khích trên trang ban tổ chức.',
					),
					'artworks' => array(
						array(
							'url'    => $gc2026 . '/2026/04/1st-place-99a.Creative_Hearts_G01.jpg',
							'alt'    => 'Artwork by Creative Hearts G01',
							'credit' => 'Creative Hearts G01 · Global Canvas 2026 · 1st, 4–7 Group · The Book of Life',
							'note'   => 'Màu lớn rõ, ít vùng tranh nhau. Buổi 4: giữ 2–4 vùng màu chính đọc được từ xa.',
						),
						array(
							'url'    => $gc2026 . '/2026/04/oli-and-bella.jpg',
							'alt'    => 'Artwork by Oli and Bella',
							'credit' => 'Oli and Bella · Global Canvas 2026 · 1st, 12–16 Group · The Book of Life',
							'note'   => 'Tổng thể sáng–tối dẫn mắt trước khi thấy chi tiết. Đừng nhảy sang chi tiết buổi 5 sớm.',
						),
					),
					'examples'   => array(
						'6–9'   => 'Hai hoặc ba màu lớn. Một màu cho loài, một màu cho môi trường hoặc công trình.',
						'10–14' => 'Màu thân khác màu đất, nước hoặc gỗ. Tô đều vùng lớn trước.',
						'15–18' => 'Tổng thể từ từ: khối sáng–tối lớn trước. Chưa vẽ mắt, lông hay họa tiết nhỏ.',
					),
					'exercise'   => 'Lên màu cơ bản cho bài chính Ecosystem Engineers. Chỉ tổng thể, chưa chi tiết.',
					'difficulty' => array(
						'6–9'   => 'Ít màu, hình vẫn rõ từ xa.',
						'10–14' => 'Phân được màu loài và màu chỗ nó sửa.',
						'15–18' => 'Có quan hệ sáng–tối tổng thể. Nền không tranh với ý chính. Chưa chi tiết.',
					),
				),
				'session-5-detail-color'   => array(
					'theory'   => array(
						'Lên màu chi tiết trên tổng thể buổi 4. Chi tiết phục vụ ý Ecosystem Engineers — không trang trí kín trang.',
						'Ưu tiên chỗ tiếp xúc giữa loài và môi trường / công trình: chân trên đất, hàm kéo cành, càng đẩy phân, xúc tu trên đá…',
						'Giữ khối lớn và quan hệ màu tổng thể. Nếu chi tiết làm mất ý “đang xây / sửa”, bỏ hoặc giảm.',
					),
					'artworks' => array(
						array(
							'url'    => $gc2026 . '/2026/04/1st-place-97.ding-creative-workshops.jpg',
							'alt'    => 'Bees: The Keepers of Life — detail richness',
							'credit' => 'Ding Creative Workshops · Global Canvas 2026 · 1st, 8–11 Group · The Book of Life',
							'note'   => 'Chi tiết nằm trong cấu trúc lớn (ô tổ ong). Buổi 5: chi tiết nằm trong khối đã có, không phá bố cục.',
						),
						array(
							'url'    => $gc2026 . '/2026/04/3rd-place-1988.-Run-Xiong.jpg',
							'alt'    => 'One Rip at a Time by Run Xiong',
							'credit' => 'Run Xiong · Global Canvas 2026 · 3rd, 12–16 Individual · The Book of Life',
							'note'   => 'Điểm nhấn chi tiết dẫn mắt vào ý. Siết một–hai điểm chính thay vì phủ kín.',
						),
						array(
							'url'    => $gc2026 . '/2026/05/960.Jiyu-Choi.jpg',
							'alt'    => 'Artwork by Jiyu Choi, featured on Global Canvas',
							'credit' => 'Jiyu Choi · Featured on DSWF Global Canvas · © artist / DSWF',
							'note'   => 'Chất bề mặt và màu hỗ trợ hình chính. Dùng làm tham chiếu chất liệu / bề mặt, không copy đề năm trước.',
						),
					),
					'examples'   => array(
						'6–9'   => 'Siết mắt và chỗ đang làm việc. Ít lông, ít vảy, ít họa tiết.',
						'10–14' => 'Thêm chất bề mặt của da, lông hoặc vảy, và của đất, gỗ hoặc nước.',
						'15–18' => 'Siết chỗ tiếp xúc giữa loài và môi trường / công trình. Chi tiết phục vụ ý, không phủ kín trang.',
					),
					'exercise'   => 'Lên màu chi tiết trên bài đã có màu cơ bản buổi 4. Giữ ý Ecosystem Engineers đọc được từ xa.',
					'difficulty' => array(
						'6–9'   => 'Một điểm chi tiết chính; giữ màu lớn buổi 4.',
						'10–14' => 'Có chất bề mặt ở loài và ở môi trường.',
						'15–18' => 'Chi tiết nằm ở chỗ tiếp xúc và điểm nhìn chính. Không làm mất tổng thể.',
					),
				),
				'session-6-critique-submit' => array(
					'brief'    => true,
					'theory'   => array(
						'Buổi ngắn: đánh giá bài đã làm, chỉnh sửa theo nhận xét giáo viên, rồi chuẩn bị gửi.',
						'Không mở ý mới. Giữ một bài hoàn thiện cho Ecosystem Engineers.',
						'Chụp hoặc scan rõ; thu thông tin học viên; phụ huynh gửi form cá nhân hoặc nhóm trên trang DSWF trước hạn 16/2/2027 (23:59 giờ Anh).',
					),
					'examples'   => array(
						'6–9'   => 'Sửa 1–2 chỗ được góp ý; ảnh nộp rõ, đủ sáng.',
						'10–14' => 'Chỉnh theo đánh giá; đủ họ tên, tuổi, quốc tịch để phụ huynh điền form.',
						'15–18' => 'Khép bài; file và hồ sơ sẵn sàng trên form cá nhân hoặc nhóm.',
					),
					'exercise'   => 'Đánh giá với giáo viên → chỉnh sửa nhỏ → chọn bài gửi → chụp/scan → làm checklist nộp. Xem checklist và form trên trang kỳ này.',
					'difficulty' => array(
						'6–9'   => 'Sửa đúng chỗ được góp ý; ảnh rõ.',
						'10–14' => 'Chỉnh sửa xong; đủ thông tin học viên.',
						'15–18' => 'File + hồ sơ sẵn sàng gửi trước hạn.',
					),
				),
			),
		),
	),
);
